<?php
/**
 * Admin UI – Artwork management screens and WP_List_Table.
 *
 * @package SwapnaArtHub
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class SAH_Artwork_Admin
 *
 * Registers the top-level Artwork admin menu and all subpages.
 * Handles Add/Edit artwork forms and AJAX actions.
 */
class SAH_Artwork_Admin {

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
	 * Register admin hooks.
	 */
	public function init(): void {
		add_action( 'admin_menu', [ $this, 'register_menus' ] );
		add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_assets' ] );

		// AJAX handlers.
		add_action( 'wp_ajax_sah_mark_sold', [ $this, 'ajax_mark_sold' ] );
		add_action( 'wp_ajax_sah_restore_available', [ $this, 'ajax_restore_available' ] );
		add_action( 'wp_ajax_sah_save_artwork', [ $this, 'ajax_save_artwork' ] );
		add_action( 'wp_ajax_sah_inline_stock', [ $this, 'ajax_inline_stock' ] );
	}

	// -------------------------------------------------------------------------
	// Menus
	// -------------------------------------------------------------------------

	/**
	 * Register the Artwork top-level menu and submenus.
	 */
	public function register_menus(): void {
		add_menu_page(
			__( 'Artwork', 'swapnaarthub' ),
			__( 'Artwork', 'swapnaarthub' ),
			'manage_woocommerce',
			'sah-artwork',
			[ $this, 'render_artwork_list_page' ],
			'dashicons-art',
			58
		);

		add_submenu_page(
			'sah-artwork',
			__( 'All Artwork', 'swapnaarthub' ),
			__( 'All Artwork', 'swapnaarthub' ),
			'manage_woocommerce',
			'sah-artwork',
			[ $this, 'render_artwork_list_page' ]
		);

		add_submenu_page(
			'sah-artwork',
			__( 'Add Artwork', 'swapnaarthub' ),
			__( 'Add Artwork', 'swapnaarthub' ),
			'manage_woocommerce',
			'sah-add-artwork',
			[ $this, 'render_add_artwork_page' ]
		);

		add_submenu_page(
			'sah-artwork',
			__( 'Categories', 'swapnaarthub' ),
			__( 'Categories', 'swapnaarthub' ),
			'manage_woocommerce',
			'edit-tags.php?taxonomy=product_cat&post_type=product',
			null
		);
	}

	// -------------------------------------------------------------------------
	// Assets
	// -------------------------------------------------------------------------

	/**
	 * Enqueue admin CSS and JS on artwork pages only.
	 *
	 * @param string $hook_suffix Current admin page hook.
	 */
	public function enqueue_assets( string $hook_suffix ): void {
		$sah_pages = [
			'toplevel_page_sah-artwork',
			'artwork_page_sah-add-artwork',
			'artwork_page_sah-redirects',
		];

		$is_edit_page = isset( $_GET['page'] ) && 'sah-artwork' === $_GET['page']
			&& isset( $_GET['action'] ) && 'edit' === $_GET['action'];

		if ( ! in_array( $hook_suffix, $sah_pages, true ) && ! $is_edit_page ) {
			return;
		}

		wp_enqueue_style(
			'sah-admin',
			SAH_PLUGIN_URL . 'assets/css/admin.css',
			[],
			SAH_VERSION
		);

		wp_enqueue_media();

		wp_enqueue_editor();

		wp_enqueue_script(
			'sah-admin',
			SAH_PLUGIN_URL . 'assets/js/admin.js',
			[ 'jquery', 'wp-util' ],
			SAH_VERSION,
			true
		);

		wp_localize_script(
			'sah-admin',
			'sahAdmin',
			[
				'ajaxUrl'              => admin_url( 'admin-ajax.php' ),
				'nonceSold'            => wp_create_nonce( 'sah_mark_sold' ),
				'nonceRestore'         => wp_create_nonce( 'sah_restore_available' ),
				'nonceSave'            => wp_create_nonce( 'sah_save_artwork' ),
				'nonceStock'           => wp_create_nonce( 'sah_inline_stock' ),
				'confirmSold'          => __( 'Mark this artwork as sold? It will be removed from the shop.', 'swapnaarthub' ),
				'confirmRestore'       => __( 'Restore this artwork to available? It will reappear in the shop.', 'swapnaarthub' ),
				'confirmDelete'        => __( 'Permanently delete this artwork? This cannot be undone.', 'swapnaarthub' ),
				'unsavedChanges'       => __( 'You have unsaved changes. Are you sure you want to leave?', 'swapnaarthub' ),
				'i18n'                 => [
					'sold'          => __( 'Sold', 'swapnaarthub' ),
					'available'     => __( 'Available', 'swapnaarthub' ),
					'restore'       => __( 'Restore', 'swapnaarthub' ),
					'markAsSold'    => __( 'Mark as Sold', 'swapnaarthub' ),
					'saving'        => __( 'Saving…', 'swapnaarthub' ),
					'saved'         => __( 'Saved!', 'swapnaarthub' ),
					'error'         => __( 'An error occurred.', 'swapnaarthub' ),
					'uploading'     => __( 'Upload Image', 'swapnaarthub' ),
					'useImage'      => __( 'Use this image', 'swapnaarthub' ),
					'selectImages'  => __( 'Select Gallery Images', 'swapnaarthub' ),
					'useImages'     => __( 'Use selected images', 'swapnaarthub' ),
				],
			]
		);
	}

	// -------------------------------------------------------------------------
	// Page renderers
	// -------------------------------------------------------------------------

	/**
	 * Render the artwork list page (or dispatch to edit page).
	 */
	public function render_artwork_list_page(): void {
		$action = isset( $_GET['action'] ) ? sanitize_text_field( wp_unslash( $_GET['action'] ) ) : '';

		if ( 'edit' === $action ) {
			$this->render_edit_artwork_page();
			return;
		}

		if ( ! class_exists( 'WP_List_Table' ) ) {
			require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
		}

		// Handle bulk actions before rendering the table.
		$this->process_bulk_actions();

		$list_table = new SAH_Artwork_List_Table( $this->artwork_manager );
		$list_table->prepare_items();

		$current_filter = isset( $_GET['sah_filter'] ) ? sanitize_key( $_GET['sah_filter'] ) : 'all';

		?>
		<div class="wrap sah-artwork-wrap">
			<h1 class="wp-heading-inline"><?php esc_html_e( 'Artwork', 'swapnaarthub' ); ?></h1>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=sah-add-artwork' ) ); ?>" class="page-title-action"><?php esc_html_e( 'Add Artwork', 'swapnaarthub' ); ?></a>
			<hr class="wp-header-end">

			<?php $this->render_admin_notices(); ?>

			<!-- Filter tabs -->
			<ul class="subsubsub">
				<?php
				$filter_counts = $this->get_filter_counts();
				$filters       = [
					'all'       => __( 'All', 'swapnaarthub' ),
					'publish'   => __( 'Published', 'swapnaarthub' ),
					'draft'     => __( 'Draft', 'swapnaarthub' ),
					'available' => __( 'Available', 'swapnaarthub' ),
					'sold'      => __( 'Sold', 'swapnaarthub' ),
				];

				$filter_links = [];
				foreach ( $filters as $key => $label ) {
					$url   = admin_url( 'admin.php?page=sah-artwork&sah_filter=' . $key );
					$class = ( $current_filter === $key ) ? 'current' : '';
					$count = $filter_counts[ $key ] ?? 0;

					$filter_links[] = sprintf(
						'<li><a href="%s" class="%s">%s <span class="count">(%d)</span></a>',
						esc_url( $url ),
						esc_attr( $class ),
						esc_html( $label ),
						$count
					);
				}
				echo wp_kses_post( implode( ' | ', $filter_links ) );
				?>
			</ul>

			<form id="sah-artwork-list-form" method="get">
				<input type="hidden" name="page" value="sah-artwork">
				<?php
				$list_table->search_box( __( 'Search Artwork', 'swapnaarthub' ), 'sah-artwork-search' );
				$list_table->display();
				?>
			</form>
		</div>
		<?php
	}

	/**
	 * Render the Add Artwork form page.
	 */
	public function render_add_artwork_page(): void {
		?>
		<div class="wrap sah-artwork-wrap">
			<h1><?php esc_html_e( 'Add Artwork', 'swapnaarthub' ); ?></h1>
			<?php $this->render_admin_notices(); ?>
			<form id="sah-artwork-form" method="post" class="sah-artwork-form">
				<?php wp_nonce_field( 'sah_save_artwork', 'sah_artwork_nonce' ); ?>
				<input type="hidden" name="product_id" value="0">
				<?php $this->render_artwork_form_fields( null ); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * Render the Edit Artwork form page (pre-populated with existing data).
	 */
	public function render_edit_artwork_page(): void {
		$product_id = isset( $_GET['product_id'] ) ? absint( $_GET['product_id'] ) : 0;

		if ( ! $product_id ) {
			wp_die( esc_html__( 'No artwork ID specified.', 'swapnaarthub' ) );
		}

		$product = wc_get_product( $product_id );
		if ( ! $product ) {
			wp_die( esc_html__( 'Artwork not found.', 'swapnaarthub' ) );
		}

		?>
		<div class="wrap sah-artwork-wrap">
			<h1>
				<?php
				echo esc_html(
					sprintf(
						/* translators: %s: artwork title */
						__( 'Edit Artwork: %s', 'swapnaarthub' ),
						$product->get_name()
					)
				);
				?>
			</h1>
			<a href="<?php echo esc_url( get_permalink( $product_id ) ); ?>" class="page-title-action" target="_blank">
				<?php esc_html_e( 'View', 'swapnaarthub' ); ?>
			</a>
			<hr class="wp-header-end">
			<?php $this->render_admin_notices(); ?>
			<form id="sah-artwork-form" method="post" class="sah-artwork-form">
				<?php wp_nonce_field( 'sah_save_artwork', 'sah_artwork_nonce' ); ?>
				<input type="hidden" name="product_id" value="<?php echo esc_attr( $product_id ); ?>">
				<?php $this->render_artwork_form_fields( $product ); ?>
			</form>
		</div>
		<?php
	}

	// -------------------------------------------------------------------------
	// Form fields
	// -------------------------------------------------------------------------

	/**
	 * Render all form field sections for Add/Edit artwork.
	 *
	 * @param WC_Product|null $product Existing product for edit, null for add.
	 */
	private function render_artwork_form_fields( ?WC_Product $product ): void {
		$meta       = $product ? $this->artwork_manager->get_artwork_meta( $product->get_id() ) : [];
		$categories = $this->artwork_manager->get_categories();

		$val = function ( string $key, mixed $default = '' ) use ( $product, $meta ): mixed {
			if ( isset( $meta[ $key ] ) && '' !== $meta[ $key ] ) {
				return $meta[ $key ];
			}
			if ( $product ) {
				return match ( $key ) {
					'title'             => $product->get_name(),
					'description'       => $product->get_description(),
					'short_description' => $product->get_short_description(),
					'regular_price'     => $product->get_regular_price(),
					'sku'               => $product->get_sku(),
					'stock_quantity'    => $product->get_stock_quantity(),
					'status'            => $product->get_status(),
					'image_id'          => $product->get_image_id(),
					'gallery_image_ids' => $product->get_gallery_image_ids(),
					default             => $default,
				};
			}
			return $default;
		};

		$current_cats = [];
		if ( $product ) {
			$current_cats = wp_get_object_terms( $product->get_id(), 'product_cat', [ 'fields' => 'ids' ] );
		}

		$is_featured = ( 'yes' === ( $meta['featured'] ?? '' ) );
		$is_draft    = ( $product && 'draft' === $product->get_status() );
		?>

		<div class="sah-form-layout">
			<div class="sah-form-main">

				<!-- Section: Basic Info -->
				<div class="sah-form-section">
					<h2 class="sah-section-title"><?php esc_html_e( 'Basic Info', 'swapnaarthub' ); ?></h2>

					<div class="sah-form-row">
						<label for="sah_title"><?php esc_html_e( 'Title', 'swapnaarthub' ); ?> <span class="required">*</span></label>
						<input type="text" id="sah_title" name="sah_title" value="<?php echo esc_attr( $val( 'title' ) ); ?>" required class="sah-input-full">
					</div>

					<div class="sah-form-row">
						<label for="sah_short_description"><?php esc_html_e( 'Short Description', 'swapnaarthub' ); ?></label>
						<textarea id="sah_short_description" name="sah_short_description" rows="3" class="sah-input-full"><?php echo wp_kses_post( $val( 'short_description' ) ); ?></textarea>
					</div>

					<div class="sah-form-row">
						<label><?php esc_html_e( 'Full Description', 'swapnaarthub' ); ?></label>
						<?php
						wp_editor(
							wp_kses_post( $val( 'description', '' ) ),
							'sah_description',
							[
								'textarea_name' => 'sah_description',
								'textarea_rows' => 8,
								'media_buttons' => true,
							]
						);
						?>
					</div>
				</div>

				<!-- Section: Media -->
				<div class="sah-form-section">
					<h2 class="sah-section-title"><?php esc_html_e( 'Media', 'swapnaarthub' ); ?></h2>

					<div class="sah-form-row">
						<label><?php esc_html_e( 'Main Image', 'swapnaarthub' ); ?></label>
						<div class="sah-image-uploader" id="sah-main-image-wrap">
							<?php
							$image_id = $val( 'image_id', 0 );
							if ( $image_id ) {
								echo wp_get_attachment_image( $image_id, 'thumbnail', false, [ 'id' => 'sah-main-image-preview' ] );
							} else {
								echo '<img id="sah-main-image-preview" src="" style="display:none; max-width:150px;">';
							}
							?>
							<input type="hidden" id="sah_image_id" name="sah_image_id" value="<?php echo esc_attr( $image_id ); ?>">
							<button type="button" class="button sah-upload-image" data-target="sah_image_id" data-preview="sah-main-image-preview"><?php esc_html_e( 'Upload / Select Image', 'swapnaarthub' ); ?></button>
							<?php if ( $image_id ) : ?>
								<button type="button" class="button sah-remove-image" data-target="sah_image_id" data-preview="sah-main-image-preview"><?php esc_html_e( 'Remove', 'swapnaarthub' ); ?></button>
							<?php endif; ?>
						</div>
					</div>

					<div class="sah-form-row">
						<label><?php esc_html_e( 'Gallery Images', 'swapnaarthub' ); ?></label>
						<div class="sah-gallery-uploader" id="sah-gallery-wrap">
							<?php
							$gallery_ids = $val( 'gallery_image_ids', [] );
							if ( ! is_array( $gallery_ids ) ) {
								$gallery_ids = [];
							}
							foreach ( $gallery_ids as $gid ) {
								echo '<div class="sah-gallery-thumb" data-id="' . esc_attr( $gid ) . '">';
								echo wp_get_attachment_image( $gid, 'thumbnail' );
								echo '<button type="button" class="sah-remove-gallery-image" data-id="' . esc_attr( $gid ) . '" title="' . esc_attr__( 'Remove', 'swapnaarthub' ) . '">×</button>';
								echo '</div>';
							}
							?>
						</div>
						<input type="hidden" id="sah_gallery_ids" name="sah_gallery_ids" value="<?php echo esc_attr( implode( ',', $gallery_ids ) ); ?>">
						<button type="button" class="button sah-upload-gallery"><?php esc_html_e( 'Add Gallery Images', 'swapnaarthub' ); ?></button>
					</div>

					<div class="sah-form-row">
						<label for="sah_video_url"><?php esc_html_e( 'Video URL', 'swapnaarthub' ); ?></label>
						<input type="url" id="sah_video_url" name="sah_video_url" value="<?php echo esc_attr( $val( 'video_url', $meta['video_url'] ?? '' ) ); ?>" class="sah-input-full" placeholder="https://www.youtube.com/watch?v=...">
						<div id="sah-video-preview" class="sah-video-preview"></div>
						<p class="description"><?php esc_html_e( 'YouTube or Vimeo URL.', 'swapnaarthub' ); ?></p>
					</div>
				</div>

				<!-- Section: Pricing & Inventory -->
				<div class="sah-form-section">
					<h2 class="sah-section-title"><?php esc_html_e( 'Pricing & Inventory', 'swapnaarthub' ); ?></h2>

					<div class="sah-form-row sah-form-row--inline">
						<div class="sah-form-col">
							<label for="sah_regular_price"><?php esc_html_e( 'Price (EUR)', 'swapnaarthub' ); ?> <span class="required">*</span></label>
							<input type="number" id="sah_regular_price" name="sah_regular_price" value="<?php echo esc_attr( $val( 'regular_price' ) ); ?>" min="0" step="0.01" class="sah-input-price" placeholder="0.00">
						</div>
						<div class="sah-form-col">
							<label for="sah_sku_ref"><?php esc_html_e( 'SKU / Reference', 'swapnaarthub' ); ?></label>
							<input type="text" id="sah_sku_ref" name="sah_sku_ref" value="<?php echo esc_attr( $meta['sku_ref'] ?? $val( 'sku' ) ); ?>" placeholder="SAH-001">
						</div>
					</div>

					<div class="sah-form-row sah-form-row--inline">
						<div class="sah-form-col">
							<label for="sah_stock_quantity"><?php esc_html_e( 'Quantity', 'swapnaarthub' ); ?></label>
							<input type="number" id="sah_stock_quantity" name="sah_stock_quantity" value="<?php echo esc_attr( $val( 'stock_quantity', 1 ) ); ?>" min="0" step="1" class="sah-input-qty">
						</div>
						<div class="sah-form-col">
							<label for="sah_low_stock_threshold"><?php esc_html_e( 'Low Stock Threshold', 'swapnaarthub' ); ?></label>
							<input type="number" id="sah_low_stock_threshold" name="sah_low_stock_threshold" value="<?php echo esc_attr( $product ? (string) get_post_meta( $product->get_id(), '_sah_low_stock_threshold', true ) : '2' ); ?>" min="1" step="1" class="sah-input-qty">
						</div>
					</div>
				</div>

				<!-- Section: Artwork Details -->
				<div class="sah-form-section">
					<h2 class="sah-section-title"><?php esc_html_e( 'Artwork Details', 'swapnaarthub' ); ?></h2>

					<div class="sah-form-row sah-form-row--inline">
						<div class="sah-form-col">
							<label for="sah_medium"><?php esc_html_e( 'Medium', 'swapnaarthub' ); ?></label>
							<input type="text" id="sah_medium" name="sah_medium" value="<?php echo esc_attr( $meta['medium'] ?? '' ); ?>" placeholder="<?php esc_attr_e( 'Acrylic on canvas', 'swapnaarthub' ); ?>">
						</div>
						<div class="sah-form-col">
							<label for="sah_dimensions"><?php esc_html_e( 'Dimensions', 'swapnaarthub' ); ?></label>
							<input type="text" id="sah_dimensions" name="sah_dimensions" value="<?php echo esc_attr( $meta['dimensions'] ?? '' ); ?>" placeholder="<?php esc_attr_e( '30cm × 30cm', 'swapnaarthub' ); ?>">
						</div>
					</div>

					<div class="sah-form-row sah-form-row--inline">
						<div class="sah-form-col">
							<label for="sah_year"><?php esc_html_e( 'Year', 'swapnaarthub' ); ?></label>
							<input type="number" id="sah_year" name="sah_year" value="<?php echo esc_attr( $meta['year'] ?? '' ); ?>" min="2000" max="<?php echo esc_attr( (string) ( (int) current_time( 'Y' ) + 1 ) ); ?>" placeholder="<?php echo esc_attr( current_time( 'Y' ) ); ?>">
						</div>
						<div class="sah-form-col">
							<label for="sah_category"><?php esc_html_e( 'Additional Category', 'swapnaarthub' ); ?></label>
							<select id="sah_category" name="sah_extra_category_ids[]" multiple>
								<?php foreach ( $categories as $term ) : ?>
									<?php if ( 'artwork' === $term->slug ) continue; ?>
									<option value="<?php echo esc_attr( $term->term_id ); ?>"
										<?php echo in_array( $term->term_id, (array) $current_cats, true ) ? 'selected' : ''; ?>>
										<?php echo esc_html( $term->name ); ?>
									</option>
								<?php endforeach; ?>
							</select>
						</div>
					</div>

					<div class="sah-form-row">
						<label for="sah_instagram_url"><?php esc_html_e( 'Instagram Post URL', 'swapnaarthub' ); ?></label>
						<input type="url" id="sah_instagram_url" name="sah_instagram_url" value="<?php echo esc_attr( $meta['instagram_url'] ?? '' ); ?>" class="sah-input-full" placeholder="https://www.instagram.com/p/...">
					</div>
				</div>

			</div><!-- /.sah-form-main -->

			<div class="sah-form-sidebar">

				<!-- Section: Publishing -->
				<div class="sah-form-section sah-form-section--publish">
					<h2 class="sah-section-title"><?php esc_html_e( 'Publishing', 'swapnaarthub' ); ?></h2>

					<div class="sah-form-row">
						<label for="sah_status"><?php esc_html_e( 'Status', 'swapnaarthub' ); ?></label>
						<select id="sah_status" name="sah_status">
							<option value="publish" <?php selected( ! $is_draft ); ?>><?php esc_html_e( 'Published', 'swapnaarthub' ); ?></option>
							<option value="draft" <?php selected( $is_draft ); ?>><?php esc_html_e( 'Draft', 'swapnaarthub' ); ?></option>
						</select>
					</div>

					<div class="sah-form-row">
						<label class="sah-checkbox-label">
							<input type="checkbox" id="sah_featured" name="sah_featured" value="yes" <?php checked( $is_featured ); ?>>
							<?php esc_html_e( 'Featured artwork', 'swapnaarthub' ); ?>
						</label>
					</div>

					<?php if ( $product ) : ?>
						<div class="sah-form-row">
							<strong><?php esc_html_e( 'Availability', 'swapnaarthub' ); ?></strong><br>
							<?php if ( $this->artwork_manager->is_sold( $product->get_id() ) ) : ?>
								<span class="sah-status-sold"><?php esc_html_e( 'Sold', 'swapnaarthub' ); ?></span>
								<button type="button" class="button sah-btn-restore" data-product-id="<?php echo esc_attr( $product->get_id() ); ?>"><?php esc_html_e( 'Restore to Available', 'swapnaarthub' ); ?></button>
							<?php else : ?>
								<span class="sah-status-available"><?php esc_html_e( 'Available', 'swapnaarthub' ); ?></span>
								<button type="button" class="button sah-btn-sold" data-product-id="<?php echo esc_attr( $product->get_id() ); ?>"><?php esc_html_e( 'Mark as Sold', 'swapnaarthub' ); ?></button>
							<?php endif; ?>
						</div>
					<?php endif; ?>

					<div class="sah-form-actions">
						<button type="submit" id="sah-save-btn" class="button button-primary sah-save-btn">
							<span class="sah-btn-label"><?php esc_html_e( 'Save Artwork', 'swapnaarthub' ); ?></span>
							<span class="sah-btn-loading" style="display:none"><?php esc_html_e( 'Saving…', 'swapnaarthub' ); ?></span>
						</button>
						<?php if ( $product ) : ?>
							<a href="<?php echo esc_url( get_permalink( $product->get_id() ) ); ?>" class="button" target="_blank"><?php esc_html_e( 'Preview', 'swapnaarthub' ); ?></a>
						<?php endif; ?>
					</div>
				</div>

			</div><!-- /.sah-form-sidebar -->
		</div><!-- /.sah-form-layout -->
		<?php
	}

	// -------------------------------------------------------------------------
	// AJAX handlers
	// -------------------------------------------------------------------------

	/**
	 * AJAX: Mark artwork as sold.
	 */
	public function ajax_mark_sold(): void {
		check_ajax_referer( 'sah_mark_sold', 'nonce' );

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error( [ 'message' => __( 'Permission denied.', 'swapnaarthub' ) ] );
		}

		$product_id = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
		if ( ! $product_id ) {
			wp_send_json_error( [ 'message' => __( 'Invalid product ID.', 'swapnaarthub' ) ] );
		}

		$result = $this->artwork_manager->mark_as_sold( $product_id );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( [ 'message' => $result->get_error_message() ] );
		}

		wp_send_json_success(
			[
				'message'      => __( 'Artwork marked as sold.', 'swapnaarthub' ),
				'product_id'   => $product_id,
				'availability' => __( 'Sold', 'swapnaarthub' ),
				'badge_html'   => '<span class="sah-status-badge sah-status-sold">' . esc_html__( 'Sold', 'swapnaarthub' ) . '</span>',
			]
		);
	}

	/**
	 * AJAX: Restore artwork to available.
	 */
	public function ajax_restore_available(): void {
		check_ajax_referer( 'sah_restore_available', 'nonce' );

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error( [ 'message' => __( 'Permission denied.', 'swapnaarthub' ) ] );
		}

		$product_id = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
		if ( ! $product_id ) {
			wp_send_json_error( [ 'message' => __( 'Invalid product ID.', 'swapnaarthub' ) ] );
		}

		$result = $this->artwork_manager->restore_to_available( $product_id );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( [ 'message' => $result->get_error_message() ] );
		}

		wp_send_json_success(
			[
				'message'      => __( 'Artwork restored to available.', 'swapnaarthub' ),
				'product_id'   => $product_id,
				'availability' => __( 'Available', 'swapnaarthub' ),
				'badge_html'   => '<span class="sah-status-badge sah-status-available">' . esc_html__( 'Available', 'swapnaarthub' ) . '</span>',
			]
		);
	}

	/**
	 * AJAX: Save artwork form (create or update).
	 */
	public function ajax_save_artwork(): void {
		check_ajax_referer( 'sah_save_artwork', 'nonce' );

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error( [ 'message' => __( 'Permission denied.', 'swapnaarthub' ) ] );
		}

		$product_id = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;

		$gallery_ids_raw = isset( $_POST['sah_gallery_ids'] ) ? sanitize_text_field( wp_unslash( $_POST['sah_gallery_ids'] ) ) : '';
		$gallery_ids     = array_filter( array_map( 'absint', explode( ',', $gallery_ids_raw ) ) );

		$extra_cats_raw = isset( $_POST['sah_extra_category_ids'] ) ? (array) $_POST['sah_extra_category_ids'] : [];
		$extra_cats     = array_map( 'absint', $extra_cats_raw );

		$data = [
			'title'               => isset( $_POST['sah_title'] ) ? sanitize_text_field( wp_unslash( $_POST['sah_title'] ) ) : '',
			'short_description'   => isset( $_POST['sah_short_description'] ) ? wp_kses_post( wp_unslash( $_POST['sah_short_description'] ) ) : '',
			'description'         => isset( $_POST['sah_description'] ) ? wp_kses_post( wp_unslash( $_POST['sah_description'] ) ) : '',
			'regular_price'       => isset( $_POST['sah_regular_price'] ) ? wc_format_decimal( wp_unslash( $_POST['sah_regular_price'] ) ) : '',
			'sku_ref'             => isset( $_POST['sah_sku_ref'] ) ? sanitize_text_field( wp_unslash( $_POST['sah_sku_ref'] ) ) : '',
			'sku'                 => isset( $_POST['sah_sku_ref'] ) ? sanitize_text_field( wp_unslash( $_POST['sah_sku_ref'] ) ) : '',
			'stock_quantity'      => isset( $_POST['sah_stock_quantity'] ) ? absint( $_POST['sah_stock_quantity'] ) : 1,
			'status'              => isset( $_POST['sah_status'] ) && 'draft' === $_POST['sah_status'] ? 'draft' : 'publish',
			'featured'            => isset( $_POST['sah_featured'] ) && 'yes' === $_POST['sah_featured'],
			'image_id'            => isset( $_POST['sah_image_id'] ) ? absint( $_POST['sah_image_id'] ) : 0,
			'gallery_image_ids'   => $gallery_ids,
			'medium'              => isset( $_POST['sah_medium'] ) ? sanitize_text_field( wp_unslash( $_POST['sah_medium'] ) ) : '',
			'dimensions'          => isset( $_POST['sah_dimensions'] ) ? sanitize_text_field( wp_unslash( $_POST['sah_dimensions'] ) ) : '',
			'year'                => isset( $_POST['sah_year'] ) ? sanitize_text_field( wp_unslash( $_POST['sah_year'] ) ) : '',
			'video_url'           => isset( $_POST['sah_video_url'] ) ? esc_url_raw( wp_unslash( $_POST['sah_video_url'] ) ) : '',
			'instagram_url'       => isset( $_POST['sah_instagram_url'] ) ? esc_url_raw( wp_unslash( $_POST['sah_instagram_url'] ) ) : '',
			'extra_category_ids'  => $extra_cats,
		];

		if ( isset( $_POST['sah_low_stock_threshold'] ) ) {
			update_post_meta( $product_id, '_sah_low_stock_threshold', absint( $_POST['sah_low_stock_threshold'] ) );
		}

		if ( $product_id ) {
			$result = $this->artwork_manager->update_artwork( $product_id, $data );
			$edit_url = admin_url( 'admin.php?page=sah-artwork&action=edit&product_id=' . $product_id );
		} else {
			$result = $this->artwork_manager->create_artwork( $data );
			if ( ! is_wp_error( $result ) ) {
				$product_id = $result;
				$edit_url   = admin_url( 'admin.php?page=sah-artwork&action=edit&product_id=' . $product_id );
			} else {
				$edit_url = '';
			}
		}

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( [ 'message' => $result->get_error_message() ] );
		}

		wp_send_json_success(
			[
				'message'    => __( 'Artwork saved successfully.', 'swapnaarthub' ),
				'product_id' => $product_id,
				'edit_url'   => $edit_url,
			]
		);
	}

	/**
	 * AJAX: Inline stock quantity update from list table.
	 */
	public function ajax_inline_stock(): void {
		check_ajax_referer( 'sah_inline_stock', 'nonce' );

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error( [ 'message' => __( 'Permission denied.', 'swapnaarthub' ) ] );
		}

		$product_id = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
		$quantity   = isset( $_POST['quantity'] ) ? absint( $_POST['quantity'] ) : 0;

		$product = wc_get_product( $product_id );
		if ( ! $product ) {
			wp_send_json_error( [ 'message' => __( 'Product not found.', 'swapnaarthub' ) ] );
		}

		wc_update_product_stock( $product, $quantity, 'set' );
		update_post_meta( $product_id, '_stock_status', $quantity > 0 ? 'instock' : 'outofstock' );
		wc_delete_product_transients( $product_id );

		wp_send_json_success( [ 'quantity' => $quantity ] );
	}

	// -------------------------------------------------------------------------
	// Bulk action processing
	// -------------------------------------------------------------------------

	/**
	 * Process bulk actions submitted on the artwork list page.
	 */
	private function process_bulk_actions(): void {
		$action = isset( $_POST['action'] ) ? sanitize_key( $_POST['action'] ) : '';
		if ( ! $action || '-1' === $action ) {
			$action = isset( $_POST['action2'] ) ? sanitize_key( $_POST['action2'] ) : '';
		}

		if ( empty( $action ) || '-1' === $action ) {
			return;
		}

		if ( ! isset( $_POST['sah_bulk_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['sah_bulk_nonce'] ), 'sah_bulk_action' ) ) {
			return;
		}

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$product_ids = isset( $_POST['product_ids'] ) ? array_map( 'absint', (array) $_POST['product_ids'] ) : [];
		if ( empty( $product_ids ) ) {
			return;
		}

		foreach ( $product_ids as $pid ) {
			switch ( $action ) {
				case 'mark_sold':
					$this->artwork_manager->mark_as_sold( $pid );
					break;
				case 'restore_available':
					$this->artwork_manager->restore_to_available( $pid );
					break;
				case 'publish':
					$product = wc_get_product( $pid );
					if ( $product ) {
						$product->set_status( 'publish' );
						$product->save();
					}
					break;
				case 'unpublish':
					$product = wc_get_product( $pid );
					if ( $product ) {
						$product->set_status( 'draft' );
						$product->save();
					}
					break;
			}
		}

		wp_redirect( add_query_arg( 'bulk_done', count( $product_ids ), remove_query_arg( [ 'action', 'action2', 'product_ids', 'sah_bulk_nonce' ] ) ) );
		exit;
	}

	// -------------------------------------------------------------------------
	// Admin notices
	// -------------------------------------------------------------------------

	/**
	 * Render any admin notices for the artwork screens.
	 */
	private function render_admin_notices(): void {
		if ( isset( $_GET['bulk_done'] ) ) {
			$count = absint( $_GET['bulk_done'] );
			printf(
				'<div class="notice notice-success is-dismissible"><p>%s</p></div>',
				esc_html(
					sprintf(
						/* translators: %d: number of artworks */
						_n( '%d artwork updated.', '%d artworks updated.', $count, 'swapnaarthub' ),
						$count
					)
				)
			);
		}
	}

	// -------------------------------------------------------------------------
	// Filter counts helper
	// -------------------------------------------------------------------------

	/**
	 * Get counts for each filter tab.
	 *
	 * @return array<string,int>
	 */
	private function get_filter_counts(): array {
		$counts = [
			'all'       => 0,
			'publish'   => 0,
			'draft'     => 0,
			'available' => 0,
			'sold'      => 0,
		];

		$artwork_term = get_term_by( 'slug', 'artwork', 'product_cat' );
		if ( ! $artwork_term ) {
			return $counts;
		}

		// All.
		$all = get_posts(
			[
				'post_type'      => 'product',
				'post_status'    => [ 'publish', 'draft' ],
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'tax_query'      => [
					[
						'taxonomy' => 'product_cat',
						'field'    => 'slug',
						'terms'    => 'artwork',
					],
				],
			]
		);

		$counts['all'] = count( $all );

		foreach ( $all as $pid ) {
			$post_status = get_post_status( $pid );
			if ( 'publish' === $post_status ) {
				$counts['publish']++;
			}
			if ( 'draft' === $post_status ) {
				$counts['draft']++;
			}
			if ( get_post_meta( $pid, '_sah_is_sold_offline', true ) ) {
				$counts['sold']++;
			} else {
				$counts['available']++;
			}
		}

		return $counts;
	}
}

// =============================================================================
// WP_List_Table subclass
// =============================================================================

if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

/**
 * Class SAH_Artwork_List_Table
 *
 * Custom WP_List_Table for artwork management.
 */
class SAH_Artwork_List_Table extends WP_List_Table {

	/** @var SAH_Artwork_Manager */
	private SAH_Artwork_Manager $artwork_manager;

	/** @var WC_Product[] */
	private array $products = [];

	/**
	 * Constructor.
	 *
	 * @param SAH_Artwork_Manager $artwork_manager Artwork manager instance.
	 */
	public function __construct( SAH_Artwork_Manager $artwork_manager ) {
		parent::__construct(
			[
				'singular' => 'artwork',
				'plural'   => 'artworks',
				'ajax'     => true,
			]
		);
		$this->artwork_manager = $artwork_manager;
	}

	/**
	 * Get list of columns.
	 *
	 * @return array<string,string>
	 */
	public function get_columns(): array {
		return [
			'cb'           => '<input type="checkbox">',
			'thumbnail'    => __( 'Image', 'swapnaarthub' ),
			'title'        => __( 'Title', 'swapnaarthub' ),
			'price'        => __( 'Price', 'swapnaarthub' ),
			'quantity'     => __( 'Qty', 'swapnaarthub' ),
			'status'       => __( 'Status', 'swapnaarthub' ),
			'availability' => __( 'Availability', 'swapnaarthub' ),
			'actions'      => __( 'Actions', 'swapnaarthub' ),
		];
	}

	/**
	 * Get sortable columns.
	 *
	 * @return array<string,array{string,bool}>
	 */
	protected function get_sortable_columns(): array {
		return [
			'title'    => [ 'title', false ],
			'price'    => [ 'price', false ],
			'quantity' => [ 'stock_quantity', false ],
		];
	}

	/**
	 * Get bulk actions.
	 *
	 * @return array<string,string>
	 */
	protected function get_bulk_actions(): array {
		return [
			'mark_sold'         => __( 'Mark as Sold', 'swapnaarthub' ),
			'restore_available' => __( 'Restore to Available', 'swapnaarthub' ),
			'publish'           => __( 'Publish', 'swapnaarthub' ),
			'unpublish'         => __( 'Unpublish', 'swapnaarthub' ),
		];
	}

	/**
	 * Prepare list table items.
	 */
	public function prepare_items(): void {
		$this->_column_headers = [
			$this->get_columns(),
			[],
			$this->get_sortable_columns(),
		];

		$per_page     = 20;
		$current_page = $this->get_pagenum();
		$filter       = isset( $_GET['sah_filter'] ) ? sanitize_key( $_GET['sah_filter'] ) : 'all';
		$search       = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
		$orderby      = isset( $_GET['orderby'] ) ? sanitize_key( $_GET['orderby'] ) : 'date';
		$order        = isset( $_GET['order'] ) && 'asc' === strtolower( $_GET['order'] ) ? 'ASC' : 'DESC';

		$query_args = [
			'limit'   => -1,
			'orderby' => $orderby,
			'order'   => $order,
		];

		// Status filter.
		switch ( $filter ) {
			case 'publish':
				$query_args['status'] = 'publish';
				break;
			case 'draft':
				$query_args['status'] = 'draft';
				break;
			default:
				$query_args['status'] = [ 'publish', 'draft' ];
		}

		// Search.
		if ( $search ) {
			$query_args['s'] = $search;
		}

		$all_products = $this->artwork_manager->get_artworks( $query_args );

		// PHP-side filter for available/sold.
		if ( 'available' === $filter ) {
			$all_products = array_filter(
				$all_products,
				fn( $p ) => ! $this->artwork_manager->is_sold( $p->get_id() )
			);
			$all_products = array_values( $all_products );
		} elseif ( 'sold' === $filter ) {
			$all_products = array_filter(
				$all_products,
				fn( $p ) => $this->artwork_manager->is_sold( $p->get_id() )
			);
			$all_products = array_values( $all_products );
		}

		$total_items = count( $all_products );

		$this->set_pagination_args(
			[
				'total_items' => $total_items,
				'per_page'    => $per_page,
			]
		);

		$offset          = ( $current_page - 1 ) * $per_page;
		$this->products  = array_slice( $all_products, $offset, $per_page );
		$this->items     = $this->products;
	}

	/**
	 * Render the checkbox column.
	 *
	 * @param WC_Product $item Product.
	 * @return string
	 */
	protected function column_cb( $item ): string {
		return sprintf(
			'<input type="checkbox" name="product_ids[]" value="%s">',
			esc_attr( $item->get_id() )
		);
	}

	/**
	 * Render the thumbnail column.
	 *
	 * @param WC_Product $item Product.
	 * @return string
	 */
	public function column_thumbnail( WC_Product $item ): string {
		$image_id = $item->get_image_id();
		if ( $image_id ) {
			return wp_get_attachment_image( $image_id, [ 60, 60 ], false, [ 'class' => 'sah-list-thumb' ] );
		}
		return '<span class="sah-no-thumb">—</span>';
	}

	/**
	 * Render the title column with row actions.
	 *
	 * @param WC_Product $item Product.
	 * @return string
	 */
	public function column_title( WC_Product $item ): string {
		$pid      = $item->get_id();
		$edit_url = admin_url( 'admin.php?page=sah-artwork&action=edit&product_id=' . $pid );
		$del_url  = add_query_arg(
			[
				'page'       => 'sah-artwork',
				'action'     => 'delete',
				'product_id' => $pid,
				'_wpnonce'   => wp_create_nonce( 'sah_delete_' . $pid ),
			],
			admin_url( 'admin.php' )
		);

		$is_sold  = $this->artwork_manager->is_sold( $pid );
		$is_draft = ( 'draft' === $item->get_status() );

		$title = sprintf(
			'<a href="%s" class="row-title"><strong>%s</strong></a>',
			esc_url( $edit_url ),
			esc_html( $item->get_name() )
		);

		if ( $is_draft ) {
			$title .= ' <span class="post-state">' . __( '— Draft', 'swapnaarthub' ) . '</span>';
		}

		$row_actions = [
			'edit'   => sprintf( '<a href="%s">%s</a>', esc_url( $edit_url ), esc_html__( 'Edit', 'swapnaarthub' ) ),
			'view'   => sprintf( '<a href="%s" target="_blank">%s</a>', esc_url( (string) get_permalink( $pid ) ), esc_html__( 'View', 'swapnaarthub' ) ),
			'delete' => sprintf( '<a href="%s" class="submitdelete" onclick="return confirm(\'%s\')">%s</a>', esc_url( $del_url ), esc_js( __( 'Delete permanently?', 'swapnaarthub' ) ), esc_html__( 'Delete', 'swapnaarthub' ) ),
		];

		if ( $is_sold ) {
			$row_actions['restore'] = sprintf(
				'<a href="#" class="sah-row-restore" data-product-id="%d">%s</a>',
				$pid,
				esc_html__( 'Restore', 'swapnaarthub' )
			);
		} else {
			$row_actions['mark_sold'] = sprintf(
				'<a href="#" class="sah-row-mark-sold" data-product-id="%d">%s</a>',
				$pid,
				esc_html__( 'Mark as Sold', 'swapnaarthub' )
			);
		}

		return $title . $this->row_actions( $row_actions );
	}

	/**
	 * Render the price column.
	 *
	 * @param WC_Product $item Product.
	 * @return string
	 */
	public function column_price( WC_Product $item ): string {
		$price = $item->get_regular_price();
		if ( $price ) {
			return '<span class="sah-price">' . esc_html( wc_price( $price ) ) . '</span>';
		}
		return '<span class="sah-no-price">—</span>';
	}

	/**
	 * Render the quantity column with inline edit.
	 *
	 * @param WC_Product $item Product.
	 * @return string
	 */
	public function column_quantity( WC_Product $item ): string {
		$pid   = $item->get_id();
		$stock = $item->get_stock_quantity();
		return sprintf(
			'<span class="sah-stock-display" data-product-id="%d">%s</span>
			<input type="number" class="sah-inline-stock" data-product-id="%d" data-nonce="%s" value="%s" min="0" style="display:none;width:60px;">
			<a href="#" class="sah-edit-stock" data-product-id="%d" title="%s">✎</a>',
			$pid,
			esc_html( (string) $stock ),
			$pid,
			esc_attr( wp_create_nonce( 'sah_inline_stock' ) ),
			esc_attr( (string) $stock ),
			$pid,
			esc_attr__( 'Edit quantity', 'swapnaarthub' )
		);
	}

	/**
	 * Render the status column.
	 *
	 * @param WC_Product $item Product.
	 * @return string
	 */
	public function column_status( WC_Product $item ): string {
		if ( 'publish' === $item->get_status() ) {
			return '<span class="sah-status-badge sah-status-published">' . esc_html__( 'Published', 'swapnaarthub' ) . '</span>';
		}
		return '<span class="sah-status-badge sah-status-draft">' . esc_html__( 'Draft', 'swapnaarthub' ) . '</span>';
	}

	/**
	 * Render the availability column.
	 *
	 * @param WC_Product $item Product.
	 * @return string
	 */
	public function column_availability( WC_Product $item ): string {
		$pid = $item->get_id();
		if ( $this->artwork_manager->is_sold( $pid ) ) {
			return '<span class="sah-status-badge sah-status-sold" id="sah-avail-' . esc_attr( $pid ) . '">' . esc_html__( 'Sold', 'swapnaarthub' ) . '</span>';
		}
		return '<span class="sah-status-badge sah-status-available" id="sah-avail-' . esc_attr( $pid ) . '">' . esc_html__( 'Available', 'swapnaarthub' ) . '</span>';
	}

	/**
	 * Render the actions column.
	 *
	 * @param WC_Product $item Product.
	 * @return string
	 */
	public function column_actions( WC_Product $item ): string {
		$pid     = $item->get_id();
		$is_sold = $this->artwork_manager->is_sold( $pid );

		$edit_url = admin_url( 'admin.php?page=sah-artwork&action=edit&product_id=' . $pid );
		$view_url = (string) get_permalink( $pid );

		$out  = '<div class="sah-row-actions-wrap">';
		$out .= sprintf( '<a href="%s" class="button button-small">%s</a> ', esc_url( $edit_url ), esc_html__( 'Edit', 'swapnaarthub' ) );

		if ( $is_sold ) {
			$out .= sprintf(
				'<button type="button" class="button button-small sah-btn-restore" data-product-id="%d" id="sah-btn-%d">%s</button> ',
				$pid,
				$pid,
				esc_html__( 'Restore', 'swapnaarthub' )
			);
		} else {
			$out .= sprintf(
				'<button type="button" class="button button-small sah-btn-sold" data-product-id="%d" id="sah-btn-%d">%s</button> ',
				$pid,
				$pid,
				esc_html__( 'Mark as Sold', 'swapnaarthub' )
			);
		}

		$out .= sprintf( '<a href="%s" class="button button-small" target="_blank">%s</a>', esc_url( $view_url ), esc_html__( 'View', 'swapnaarthub' ) );
		$out .= '</div>';

		return $out;
	}

	/**
	 * Default column renderer.
	 *
	 * @param WC_Product $item        Product.
	 * @param string     $column_name Column key.
	 * @return string
	 */
	protected function column_default( $item, $column_name ): string {
		return '—';
	}

	/**
	 * Display the table with bulk-action nonce.
	 */
	public function display(): void {
		wp_nonce_field( 'sah_bulk_action', 'sah_bulk_nonce' );
		parent::display();
	}

	/**
	 * Message when no artworks exist.
	 */
	public function no_items(): void {
		esc_html_e( 'No artworks found. Add your first artwork above.', 'swapnaarthub' );
	}
}
