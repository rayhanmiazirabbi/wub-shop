<?php
/**
 * Removes unneeded core output from the front-end `<head>`.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Performance;

/**
 * Each cleanup is a named toggle. Defaults remove output that costs bytes or
 * requests without helping shoppers; anything other code may rely on (REST
 * discovery link, extra feed links) stays on by default.
 *
 * Toggles are adjustable with the `wub_shop_head_cleanup` filter until the
 * theme options page takes over.
 */
final class HeadCleanup {

	/**
	 * Default toggles. `true` = remove that output.
	 *
	 * @var array<string, bool>
	 */
	public const DEFAULTS = array(
		'emoji'            => true,
		'oembed_discovery' => true,
		'generator'        => true,
		'rsd'              => true,
		'shortlink'        => true,
		'rest_link'        => false,
		'feed_links_extra' => false,
	);

	/**
	 * Merge overrides onto the defaults, dropping unknown keys.
	 *
	 * @param array<mixed> $overrides Toggle overrides.
	 * @return array<string, bool>
	 */
	public static function resolve( array $overrides ): array {
		$resolved = self::DEFAULTS;
		foreach ( self::DEFAULTS as $key => $default ) {
			if ( array_key_exists( $key, $overrides ) ) {
				$resolved[ $key ] = (bool) $overrides[ $key ];
			}
		}
		return $resolved;
	}

	/**
	 * Apply the enabled cleanups.
	 */
	public function register(): void {
		$filtered = apply_filters( 'wub_shop_head_cleanup', self::DEFAULTS );
		$toggles  = self::resolve( is_array( $filtered ) ? $filtered : array() );

		if ( $toggles['emoji'] ) {
			remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
			remove_action( 'wp_enqueue_scripts', 'wp_enqueue_emoji_styles' );
			// Core normally removes the legacy callback inside wp_enqueue_emoji_styles().
			remove_action( 'wp_print_styles', 'print_emoji_styles' );
			remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
			remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
			remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );
			add_filter( 'emoji_svg_url', '__return_false' );
		}

		if ( $toggles['oembed_discovery'] ) {
			remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
		}

		if ( $toggles['generator'] ) {
			remove_action( 'wp_head', 'wp_generator' );
		}

		if ( $toggles['rsd'] ) {
			remove_action( 'wp_head', 'rsd_link' );
		}

		if ( $toggles['shortlink'] ) {
			remove_action( 'wp_head', 'wp_shortlink_wp_head' );
			remove_action( 'template_redirect', 'wp_shortlink_header', 11 );
		}

		if ( $toggles['rest_link'] ) {
			remove_action( 'wp_head', 'rest_output_link_wp_head' );
			remove_action( 'template_redirect', 'rest_output_link_header', 11 );
		}

		if ( $toggles['feed_links_extra'] ) {
			remove_action( 'wp_head', 'feed_links_extra', 3 );
		}
	}
}
