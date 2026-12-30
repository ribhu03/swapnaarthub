<?php
/**
 * Gallery – shortcode and REST API endpoint.
 *
 * @package SwapnaArtHub
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class SAH_Gallery
 *
 * Powers the [sah_gallery] shortcode and the /wp-json/sah/v1/gallery REST endpoint.
 */
class SAH_Gallery {

	/** @var SAH_Artwork_Manager */
	private SAH_Artwork_Manager $artwork_manager;

	/**
	 * Constructor.
	 *
	 * @param SAH_Artwork_Manager $artwork_manager Artwork manager instance.
	 */
	public function __construct( SAH_Artwork_Manager $artwork_manager ) {
		$this->artwork_manager = $artwork_manager;
	}

	/**
	 * Register hooks and shortcodes.
	 */
	public function init(): void {
		add_shortcode( 'sah_gallery', [ $this, 'render_shortcode' ] );
		add_action( 'rest_api_init', [ $this, 'register_routes' ] );
		add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_assets' ] );
	}

	/**
	 * Enqueue frontend assets on pages that use the gallery.
	 */
	public function enqueue_assets(): void {
		wp_enqueue_style(
			'sah-frontend',
			SAH_PLUGIN_URL . 'assets/css/frontend.css',
			[],
			SAH_VERSION
		);
		wp_enqueue_script(
			'sah-frontend',
			SAH_PLUGIN_URL . 'assets/js/frontend.js',
			[ 'jquery' ],
			SAH_VERSION,
			true
		);
		wp_localize_script(
			'sah-frontend',
			'sahFrontend',
			[
				'ajaxUrl'   => admin_url( 'admin-ajax.php' ),
				'restUrl'   => esc_url_raw( rest_url( 'sah/v1/gallery' ) ),
				'restNonce' => wp_create_nonce( 'wp_rest' ),
				'i18n'      => [
					'loadMore'  => __( 'Load More', 'swapnaarthub' ),
					'loading'   => __( 'Loading…', 'swapnaarthub' ),
					'noMore'    => __( 'No more artworks.', 'swapnaarthub' ),
					'error'     => __( 'An error occurred. Please try again.', 'swapnaarthub' ),
					'sending'   => __( 'Sending…', 'swapnaarthub' ),
					'sent'      => __( 'Message sent! We\'ll be in touch soon.', 'swapnaarthub' ),
				],
			]
		);
	}

	// -------------------------------------------------------------------------
	// Shortcode
	// -------------------------------------------------------------------------

	/**
	 * Render the [sah_gallery] shortcode.
	 *
	 * @param array<string,mixed>|string $atts Shortcode attributes.
	 * @return string
	 */
	public function render_shortcode( array|string $atts ): string {
		$atts = shortcode_atts(
			[
				'category'    => '',
				'status'      => 'all',
				'columns'     => 3,
				'limit'       => 24,
				'orderby'     => 'date',
				'show_price'  => 'yes',
				'show_filter' => 'yes',
			],
			$atts,
			'sah_gallery'
		);

		$products = $this->fetch_products( $atts );

		ob_start();
		include SAH_PLUGIN_DIR . 'templates/artwork-grid.php';
		return (string) ob_get_clean();
	}

	// -------------------------------------------------------------------------
	// REST API
	// -------------------------------------------------------------------------

	/**
	 * Register the /sah/v1/gallery REST endpoint.
	 */
	public function register_routes(): void {
		register_rest_route(
			'sah/v1',
			'/gallery',
			[
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => [ $this, 'rest_get_gallery' ],
				'permission_callback' => '__return_true',
				'args'                => [
					'category'   => [
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_text_field',
						'default'           => '',
					],
					'status'     => [
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_text_field',
						'default'           => 'all',
						'enum'              => [ 'all', 'available', 'sold' ],
					],
					'columns'    => [
						'type'              => 'integer',
						'sanitize_callback' => 'absint',
						'default'           => 3,
					],
					'limit'      => [
						'type'              => 'integer',
						'sanitize_callback' => 'absint',
						'default'           => 24,
					],
					'page'       => [
						'type'              => 'integer',
						'sanitize_callback' => 'absint',
						'default'           => 1,
					],
					'orderby'    => [
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_text_field',
						'default'           => 'date',
						'enum'              => [ 'date', 'title', 'price', 'rand' ],
					],
					'show_price' => [
						'type'    => 'string',
						'default' => 'yes',
					],
				],
			]
		);
	}

	/**
	 * REST API callback.
	 *
	 * @param WP_REST_Request $request REST request.
	 * @return WP_REST_Response
	 */
	public function rest_get_gallery( WP_REST_Request $request ): WP_REST_Response {
		$atts = [
			'category'   => $request->get_param( 'category' ),
			'status'     => $request->get_param( 'status' ),
			'columns'    => (int) $request->get_param( 'columns' ),
			'limit'      => (int) $request->get_param( 'limit' ),
			'orderby'    => $request->get_param( 'orderby' ),
			'show_price' => $request->get_param( 'show_price' ),
		];

		$page     = max( 1, (int) $request->get_param( 'page' ) );
		$products = $this->fetch_products( $atts, $page );

		$data = [];
		foreach ( $products as $product ) {
			$pid       = $product->get_id();
			$is_sold   = $this->artwork_manager->is_sold( $pid );
			$image_url = '';

			if ( $product->get_image_id() ) {
				$image_url = (string) wp_get_attachment_image_url( $product->get_image_id(), 'medium' );
			}

			$terms    = get_the_terms( $pid, 'product_cat' );
			$cat_slugs = [];
			if ( $terms && ! is_wp_error( $terms ) ) {
				$cat_slugs = wp_list_pluck( $terms, 'slug' );
			}

			$data[] = [
				'id'          => $pid,
				'title'       => $product->get_name(),
				'permalink'   => get_permalink( $pid ),
				'image_url'   => $image_url,
				'price_html'  => $product->get_price_html(),
				'is_sold'     => $is_sold,
				'categories'  => $cat_slugs,
				'status'      => $is_sold ? 'sold' : 'available',
			];
		}

		return rest_ensure_response(
			[
				'artworks' => $data,
				'page'     => $page,
				'has_more' => count( $products ) >= $atts['limit'],
			]
		);
	}

	// -------------------------------------------------------------------------
	// Private helpers
	// -------------------------------------------------------------------------

	/**
	 * Build a products array from gallery attributes.
	 *
	 * @param array<string,mixed> $atts Gallery attributes.
	 * @param int                 $page Page number for pagination.
	 * @return WC_Product[]
	 */
	public function fetch_products( array $atts, int $page = 1 ): array {
		$query_args = [
			'status'  => 'publish',
			'limit'   => max( 1, (int) $atts['limit'] ),
			'page'    => $page,
			'orderby' => $this->sanitize_orderby( $atts['orderby'] ?? 'date' ),
			'order'   => 'DESC',
		];

		// Category filter.
		if ( ! empty( $atts['category'] ) ) {
			$query_args['category'] = [ sanitize_title( $atts['category'] ) ];
		} else {
			$query_args['category'] = [ 'artwork' ];
		}

		// For 'available' status filter, exclude sold-offline via meta.
		if ( isset( $atts['status'] ) && 'available' === $atts['status'] ) {
			$query_args['meta_query'] = [
				'relation' => 'OR',
				[
					'key'     => '_sah_is_sold_offline',
					'compare' => 'NOT EXISTS',
				],
				[
					'key'     => '_sah_is_sold_offline',
					'value'   => '1',
					'compare' => '!=',
				],
			];
		}

		$products = $this->artwork_manager->get_artworks( $query_args );

		// For 'sold' filter, we need to filter in PHP.
		if ( isset( $atts['status'] ) && 'sold' === $atts['status'] ) {
			$products = array_filter(
				$products,
				fn( $p ) => $this->artwork_manager->is_sold( $p->get_id() )
			);
			$products = array_values( $products );
		}

		return $products;
	}

	/**
	 * Sanitize orderby parameter to allowed values.
	 *
	 * @param string $orderby Raw orderby value.
	 */
	private function sanitize_orderby( string $orderby ): string {
		return match ( $orderby ) {
			'title'  => 'title',
			'price'  => 'price',
			'rand'   => 'rand',
			default  => 'date',
		};
	}
}
