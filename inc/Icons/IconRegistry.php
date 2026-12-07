<?php
/**
 * SVG icon system.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Icons;

/**
 * Renders icons from `assets/icons/<name>.svg`.
 *
 * During a front-end page render each icon is a `<use>` reference; the
 * symbols actually used are printed once, as a hidden sprite, in the footer.
 * Anywhere else (REST block previews, admin, after the sprite was printed)
 * the full SVG is inlined so the icon still displays.
 *
 * Directories are searched in order, so a child theme can override or add
 * icons by placing files in its own `assets/icons/`.
 */
final class IconRegistry {

	private const NAME_PATTERN = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/';

	/**
	 * Root presentation attributes carried onto `<symbol>` / inline `<svg>`.
	 */
	private const PRESENTATION_ATTRS = array( 'fill', 'stroke', 'stroke-width', 'stroke-linecap', 'stroke-linejoin' );

	/**
	 * Parsed icons (null = not found or rejected).
	 *
	 * @var array<string, array{view_box: string, attrs: array<string, string>, body: string}|null>
	 */
	private array $parsed = array();

	/**
	 * Icons referenced since sprite mode started.
	 *
	 * @var array<string, true>
	 */
	private array $used = array();

	/**
	 * Whether `<use>` references are emitted (sprite printed later).
	 *
	 * @var bool
	 */
	private bool $sprite_mode = false;

	/**
	 * Constructor.
	 *
	 * @param string[] $dirs Icon directories, highest priority first.
	 * @phpstan-param list<string> $dirs
	 */
	public function __construct( private readonly array $dirs ) {}

	/**
	 * Hook into WordPress.
	 */
	public function register(): void {
		add_action( 'template_redirect', array( $this, 'start_sprite' ) );
		add_action( 'wp_footer', array( $this, 'print_sprite' ), 99 );
	}

	/**
	 * Switch to `<use>` references for the rest of this page render.
	 */
	public function start_sprite(): void {
		$this->sprite_mode = true;
	}

	/**
	 * Whether an icon file exists and is valid.
	 *
	 * @param string $name Icon name.
	 */
	public function has( string $name ): bool {
		return null !== $this->load( $name );
	}

	/**
	 * Icon markup, or '' for an unknown icon.
	 *
	 * @param string                                            $name Icon name, e.g. `bag`.
	 * @param array{size?: int, class?: string, label?: string} $args Options. `label` makes the icon
	 *                                                              meaningful (role="img"); without it the icon is decorative.
	 */
	public function render( string $name, array $args = array() ): string {
		$icon = $this->load( $name );
		if ( null === $icon ) {
			return '';
		}

		$size    = max( 1, (int) ( $args['size'] ?? 24 ) );
		$classes = trim( 'wub-icon wub-icon--' . $name . ' ' . ( $args['class'] ?? '' ) );
		$label   = trim( (string) ( $args['label'] ?? '' ) );

		$attrs = array(
			'class'     => $classes,
			'width'     => (string) $size,
			'height'    => (string) $size,
			'focusable' => 'false',
		);
		if ( '' === $label ) {
			$attrs['aria-hidden'] = 'true';
		} else {
			$attrs['role']       = 'img';
			$attrs['aria-label'] = $label;
		}

		if ( $this->sprite_mode ) {
			$this->used[ $name ] = true;
			return '<svg' . self::attributes( $attrs ) . '><use href="#wub-icon-' . $name . '"></use></svg>';
		}

		$attrs = array( 'xmlns' => 'http://www.w3.org/2000/svg' ) + $attrs + array( 'viewBox' => $icon['view_box'] ) + $icon['attrs'];
		return '<svg' . self::attributes( $attrs ) . '>' . $icon['body'] . '</svg>';
	}

	/**
	 * Sprite with one `<symbol>` per used icon, or '' when none were used.
	 * Ends sprite mode: later icons are inlined.
	 */
	public function sprite(): string {
		$this->sprite_mode = false;

		$symbols = '';
		foreach ( array_keys( $this->used ) as $name ) {
			$icon = $this->load( $name );
			if ( null !== $icon ) {
				$attrs    = array(
					'id'      => 'wub-icon-' . $name,
					'viewBox' => $icon['view_box'],
				) + $icon['attrs'];
				$symbols .= '<symbol' . self::attributes( $attrs ) . '>' . $icon['body'] . '</symbol>';
			}
		}
		$this->used = array();

		if ( '' === $symbols ) {
			return '';
		}
		return '<svg xmlns="http://www.w3.org/2000/svg" width="0" height="0" aria-hidden="true" style="position:absolute;overflow:hidden">' . $symbols . '</svg>';
	}

	/**
	 * Print the sprite (footer).
	 */
	public function print_sprite(): void {
		// Built only from theme icon files (validated in load()) and escaped attributes.
		echo $this->sprite(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Read and parse an icon file.
	 *
	 * @param string $name Icon name.
	 * @return array{view_box: string, attrs: array<string, string>, body: string}|null
	 */
	private function load( string $name ): ?array {
		if ( array_key_exists( $name, $this->parsed ) ) {
			return $this->parsed[ $name ];
		}
		$this->parsed[ $name ] = null;

		if ( 1 !== preg_match( self::NAME_PATTERN, $name ) ) {
			return null;
		}

		foreach ( $this->dirs as $dir ) {
			$file = rtrim( $dir, '/\\' ) . '/' . $name . '.svg';
			if ( is_readable( $file ) ) {
				$this->parsed[ $name ] = self::parse( (string) file_get_contents( $file ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local theme file.
				break;
			}
		}

		return $this->parsed[ $name ];
	}

	/**
	 * Split an SVG document into viewBox, presentation attributes and body.
	 * Rejects anything scriptable.
	 *
	 * @param string $svg SVG source.
	 * @return array{view_box: string, attrs: array<string, string>, body: string}|null
	 */
	public static function parse( string $svg ): ?array {
		if ( 1 === preg_match( '/<script|<foreignObject|\son[a-z]+\s*=|javascript:/i', $svg ) ) {
			return null;
		}
		if ( 1 !== preg_match( '#<svg\b([^>]*)>(.*)</svg>#is', $svg, $match ) ) {
			return null;
		}

		preg_match_all( '/([a-zA-Z-]+)\s*=\s*"([^"]*)"/', $match[1], $pairs, PREG_SET_ORDER );
		$root = array();
		foreach ( $pairs as $pair ) {
			$root[ $pair[1] ] = $pair[2];
		}

		$view_box = $root['viewBox'] ?? '';
		if ( 1 !== preg_match( '/^-?[\d.]+ -?[\d.]+ [\d.]+ [\d.]+$/', $view_box ) ) {
			return null;
		}

		$attrs = array();
		foreach ( self::PRESENTATION_ATTRS as $attr ) {
			if ( isset( $root[ $attr ] ) ) {
				$attrs[ $attr ] = $root[ $attr ];
			}
		}

		return array(
			'view_box' => $view_box,
			'attrs'    => $attrs,
			'body'     => trim( $match[2] ),
		);
	}

	/**
	 * Build an escaped attribute string.
	 *
	 * @param array<string, string> $attrs Attributes.
	 */
	private static function attributes( array $attrs ): string {
		$out = '';
		foreach ( $attrs as $key => $value ) {
			$out .= ' ' . $key . '="' . htmlspecialchars( $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' ) . '"';
		}
		return $out;
	}
}
