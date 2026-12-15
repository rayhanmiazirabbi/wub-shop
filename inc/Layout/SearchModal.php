<?php
/**
 * Header live-search modal.
 *
 * @package WubShop
 */

declare( strict_types=1 );

namespace WubShop\Layout;

use WubShop\Core\Theme;

/**
 * Progressive enhancement over the header product search bar: opens a centered
 * `<dialog>` with live Store API product previews and suggestion chips, matching
 * a storefront modal pattern while keeping the native `<form>` functional without JS.
 */
final class SearchModal {

	/**
	 * Script module ID.
	 */
	public const MODULE_ID = '@wub-shop/search-modal';

	/**
	 * Register hooks and assets.
	 */
	public function register(): void {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_style' ) );
		add_action( 'wp_footer', array( $this, 'render_dialog' ) );
		add_filter( 'script_module_data_' . self::MODULE_ID, array( $this, 'script_data' ) );
		add_filter( 'render_block_core/query-title', array( $this, 'filter_query_title' ), 10, 1 );
		add_filter( 'document_title_parts', array( $this, 'filter_document_title' ) );

		Theme::instance()->assets()->add_module(
			self::MODULE_ID,
			'search-modal',
			static fn(): bool => self::is_active()
		);
	}

	/**
	 * Whether the search modal should load on the current request.
	 */
	public static function is_active(): bool {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return false;
		}
		return ! ( function_exists( 'is_checkout' ) && is_checkout() );
	}

	/**
	 * Enqueue modal stylesheet only when the modal is active.
	 */
	public function enqueue_style(): void {
		if ( ! self::is_active() ) {
			return;
		}
		$file = 'assets/css/search-modal.css';
		wp_enqueue_style(
			'wub-shop-search-modal',
			get_theme_file_uri( $file ),
			array(),
			(string) filemtime( get_theme_file_path( $file ) )
		);
	}

	/**
	 * Data passed to the search modal module.
	 *
	 * @return array<string, mixed>
	 */
	public function script_data(): array {
		$chips = array();
		$terms = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => true,
				'orderby'    => 'count',
				'order'      => 'DESC',
				'number'     => 6,
				'exclude'    => array( (int) get_option( 'default_product_cat' ) ),
			)
		);
		if ( is_array( $terms ) ) {
			foreach ( $terms as $term ) {
				$url = get_term_link( $term );
				if ( is_string( $url ) ) {
					$chips[] = array(
						'label' => wp_strip_all_tags( $term->name ),
						'url'   => $url,
					);
				}
			}
		}

		return array(
			'storeApiUrl' => rest_url( 'wc/store/v1/products' ),
			'homeUrl'     => home_url( '/' ),
			'placeholder' => wc_placeholder_img_src( 'woocommerce_thumbnail' ),
			'chips'       => $chips,
			'i18n'        => array(
				'products'    => __( 'Products', 'wub-shop' ),
				'viewAll'     => __( 'View all', 'wub-shop' ),
				'clear'       => __( 'Clear', 'wub-shop' ),
				'noResults'   => __( 'No matching products found.', 'wub-shop' ),
				'loading'     => __( 'Searching…', 'wub-shop' ),
				/* translators: %d: number of results. */
				'resultCount' => __( '%d results available', 'wub-shop' ),
			),
		);
	}

	/**
	 * Render the modal dialog shell in the footer.
	 */
	public function render_dialog(): void {
		if ( ! self::is_active() ) {
			return;
		}
		?>
		<dialog id="wub-search-modal" class="wub-search-modal" aria-label="<?php esc_attr_e( 'Search products', 'wub-shop' ); ?>">
			<div class="wub-search-modal__shell">
				<form class="wub-search-modal__header" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>" data-wub-instant="1">
					<span class="wub-search-modal__icon" aria-hidden="true">
						<?php wub_shop_the_icon( 'search', array( 'size' => 18 ) ); ?>
					</span>
					<label class="screen-reader-text" for="wub-search-modal-input"><?php esc_html_e( 'Search products', 'wub-shop' ); ?></label>
					<input
						id="wub-search-modal-input"
						class="wub-search-modal__input"
						type="search"
						name="s"
						placeholder="<?php esc_attr_e( 'Search products…', 'wub-shop' ); ?>"
						autocomplete="off"
						role="combobox"
						aria-autocomplete="list"
						aria-haspopup="listbox"
						aria-expanded="false"
						aria-controls="wub-search-modal-results"
					>
					<input type="hidden" name="post_type" value="product">
					<button type="button" class="wub-search-modal__clear" data-wub-search-clear hidden><?php esc_html_e( 'Clear', 'wub-shop' ); ?></button>
					<button type="button" class="wub-search-modal__close" data-wub-search-close aria-label="<?php esc_attr_e( 'Close search', 'wub-shop' ); ?>">
						<?php wub_shop_the_icon( 'close', array( 'size' => 18 ) ); ?>
					</button>
				</form>
				<div class="wub-search-modal__body" data-wub-search-body>
					<div class="wub-search-modal__recent" data-wub-search-recent hidden>
						<p class="wub-search-modal__heading">
							<span><?php esc_html_e( 'Recent searches', 'wub-shop' ); ?></span>
							<button type="button" class="wub-search-modal__recent-clear" data-wub-search-recent-clear><?php esc_html_e( 'Clear recent searches', 'wub-shop' ); ?></button>
						</p>
						<div class="wub-search-modal__chips" data-wub-search-recent-list></div>
					</div>
					<div class="wub-search-modal__chips" data-wub-search-chips hidden></div>
					<p class="wub-search-modal__heading" data-wub-search-heading hidden><?php esc_html_e( 'Products', 'wub-shop' ); ?></p>
					<p class="wub-search-modal__status" data-wub-search-status></p>
					<p class="screen-reader-text" role="status" aria-live="polite" data-wub-search-live></p>
					<ul id="wub-search-modal-results" class="wub-search-modal__grid" role="listbox" aria-label="<?php esc_attr_e( 'Product suggestions', 'wub-shop' ); ?>" data-wub-search-grid></ul>
					<div class="wub-search-modal__footer" data-wub-search-footer hidden>
						<a class="wub-search-modal__view-all wp-element-button" data-wub-search-all href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"><?php esc_html_e( 'View all', 'wub-shop' ); ?></a>
					</div>
				</div>
			</div>
		</dialog>
		<?php
	}

	/**
	 * Whether the current request is the shop sorted by newest.
	 */
	private static function is_new_arrivals(): bool {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only display of a public sort parameter.
		$orderby = isset( $_GET['orderby'] ) ? sanitize_key( wp_unslash( (string) $_GET['orderby'] ) ) : '';
		return 'date' === $orderby && function_exists( 'is_shop' ) && is_shop() && ! is_search();
	}

	/**
	 * Show "N results for “q”" on search results and "New arrivals" on the newest-sorted shop.
	 *
	 * @param string $content Rendered block HTML.
	 */
	public function filter_query_title( string $content ): string {
		if ( is_search() ) {
			global $wp_query;
			$count = (int) $wp_query->found_posts;
			$text  = sprintf(
				/* translators: 1: number of results, 2: search query. */
				_n( '%1$s result for “%2$s”', '%1$s results for “%2$s”', $count, 'wub-shop' ),
				number_format_i18n( $count ),
				get_search_query( false )
			);
			return self::replace_heading( $content, esc_html( $text ) );
		}
		if ( self::is_new_arrivals() ) {
			$text = esc_html__( 'New arrivals', 'wub-shop' );
			return self::replace_heading( $content, $text );
		}
		return $content;
	}

	/**
	 * Keep the document title in step with the visible heading.
	 *
	 * @param array<string, string> $parts Title parts.
	 * @return array<string, string>
	 */
	public function filter_document_title( array $parts ): array {
		if ( self::is_new_arrivals() ) {
			$parts['title'] = __( 'New arrivals', 'wub-shop' );
		}
		return $parts;
	}

	/**
	 * Replace the inner HTML of the first heading in a block.
	 *
	 * @param string $content Block HTML.
	 * @param string $inner   Already-escaped replacement HTML.
	 */
	private static function replace_heading( string $content, string $inner ): string {
		return (string) preg_replace_callback(
			'#(<h[1-6][^>]*>).*?(</h[1-6]>)#s',
			static fn( array $m ): string => $m[1] . $inner . $m[2],
			$content,
			1
		);
	}
}
