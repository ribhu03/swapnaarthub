<?php
/**
 * Additional shortcodes.
 *
 * @package SwapnaArtHub
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class SAH_Shortcodes
 *
 * Registers miscellaneous shortcodes used across the site.
 */
class SAH_Shortcodes {

	/** @var SAH_Artwork_Manager */
	private SAH_Artwork_Manager $artwork_manager;

	/** @var SAH_Gallery */
	private SAH_Gallery $gallery;

	/**
	 * Constructor.
	 *
	 * @param SAH_Artwork_Manager $artwork_manager Artwork manager.
	 * @param SAH_Gallery         $gallery         Gallery instance.
	 */
	public function __construct( SAH_Artwork_Manager $artwork_manager, SAH_Gallery $gallery ) {
		$this->artwork_manager = $artwork_manager;
		$this->gallery         = $gallery;
	}

	/**
	 * Register all shortcodes and hooks.
	 */
	public function init(): void {
		add_shortcode( 'sah_featured_artwork', [ $this, 'render_featured_artwork' ] );
		add_shortcode( 'sah_instagram_feed', [ $this, 'render_instagram_feed' ] );
		add_shortcode( 'sah_artwork_meta', [ $this, 'render_artwork_meta' ] );
		add_shortcode( 'sah_contact_form', [ $this, 'render_contact_form' ] );

		// AJAX handlers for contact form.
		add_action( 'wp_ajax_sah_contact_form', [ $this, 'handle_contact_form' ] );
		add_action( 'wp_ajax_nopriv_sah_contact_form', [ $this, 'handle_contact_form' ] );
	}

	// -------------------------------------------------------------------------
	// [sah_featured_artwork]
	// -------------------------------------------------------------------------

	/**
	 * Render a grid of featured artworks.
	 *
	 * @param array<string,mixed>|string $atts Shortcode attributes.
	 * @return string
	 */
	public function render_featured_artwork( array|string $atts ): string {
		$atts = shortcode_atts(
			[
				'limit'   => 3,
				'columns' => 3,
			],
			$atts,
			'sah_featured_artwork'
		);

		$products = wc_get_products(
			[
				'status'     => 'publish',
				'limit'      => max( 1, (int) $atts['limit'] ),
				'category'   => [ 'artwork' ],
				'meta_key'   => '_sah_featured',
				'meta_value' => 'yes',
				'orderby'    => 'date',
				'order'      => 'DESC',
			]
		);

		if ( empty( $products ) ) {
			return '';
		}

		$columns = max( 1, min( 4, (int) $atts['columns'] ) );

		ob_start();
		?>
		<div class="sah-gallery sah-featured-artworks" data-columns="<?php echo esc_attr( $columns ); ?>">
			<div class="sah-gallery__grid sah-gallery__grid--cols-<?php echo esc_attr( $columns ); ?>">
				<?php
				foreach ( $products as $product ) {
					$this->render_product_card( $product, true );
				}
				?>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	// -------------------------------------------------------------------------
	// [sah_instagram_feed]
	// -------------------------------------------------------------------------

	/**
	 * Render an Instagram placeholder / link to the profile.
	 *
	 * @param array<string,mixed>|string $atts Shortcode attributes.
	 * @return string
	 */
	public function render_instagram_feed( array|string $atts ): string {
		$atts = shortcode_atts(
			[
				'username' => 'swapnaarthub',
				'label'    => __( 'Follow us on Instagram', 'swapnaarthub' ),
			],
			$atts,
			'sah_instagram_feed'
		);

		$username    = sanitize_text_field( $atts['username'] );
		$profile_url = 'https://www.instagram.com/' . rawurlencode( $username ) . '/';

		ob_start();
		?>
		<div class="sah-instagram-placeholder">
			<a href="<?php echo esc_url( $profile_url ); ?>" target="_blank" rel="noopener noreferrer" class="sah-instagram-link">
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false">
					<path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zM12 0C8.741 0 8.333.014 7.053.072 2.695.272.273 2.69.073 7.052.014 8.333 0 8.741 0 12c0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98C8.333 23.986 8.741 24 12 24c3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98C15.668.014 15.259 0 12 0zm0 5.838a6.162 6.162 0 100 12.324 6.162 6.162 0 000-12.324zM12 16a4 4 0 110-8 4 4 0 010 8zm6.406-11.845a1.44 1.44 0 100 2.881 1.44 1.44 0 000-2.881z"/>
				</svg>
				<span><?php echo esc_html( $atts['label'] ); ?></span>
				<span class="sah-instagram-handle">@<?php echo esc_html( $username ); ?></span>
			</a>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	// -------------------------------------------------------------------------
	// [sah_artwork_meta id="X"]
	// -------------------------------------------------------------------------

	/**
	 * Display custom artwork meta (medium, dimensions, year).
	 *
	 * @param array<string,mixed>|string $atts Shortcode attributes.
	 * @return string
	 */
	public function render_artwork_meta( array|string $atts ): string {
		$atts = shortcode_atts(
			[ 'id' => 0 ],
			$atts,
			'sah_artwork_meta'
		);

		$product_id = absint( $atts['id'] );
		if ( ! $product_id ) {
			$product_id = get_the_ID();
		}

		if ( ! $product_id ) {
			return '';
		}

		$meta = $this->artwork_manager->get_artwork_meta( $product_id );

		$fields = [
			'medium'     => __( 'Medium', 'swapnaarthub' ),
			'dimensions' => __( 'Dimensions', 'swapnaarthub' ),
			'year'       => __( 'Year', 'swapnaarthub' ),
		];

		$rows = '';
		foreach ( $fields as $key => $label ) {
			if ( ! empty( $meta[ $key ] ) ) {
				$rows .= '<tr class="sah-meta-row sah-meta-' . esc_attr( $key ) . '">'
					. '<th>' . esc_html( $label ) . '</th>'
					. '<td>' . esc_html( $meta[ $key ] ) . '</td>'
					. '</tr>';
			}
		}

		if ( ! $rows ) {
			return '';
		}

		return '<table class="sah-artwork-meta"><tbody>' . $rows . '</tbody></table>';
	}

	// -------------------------------------------------------------------------
	// [sah_contact_form]
	// -------------------------------------------------------------------------

	/**
	 * Render the contact form.
	 *
	 * @param array<string,mixed>|string $atts Shortcode attributes.
	 * @return string
	 */
	public function render_contact_form( array|string $atts ): string {
		ob_start();
		?>
		<div class="sah-contact-form-wrap">
			<form id="sah-contact-form" class="sah-contact-form" novalidate>
				<?php wp_nonce_field( 'sah_contact_form', 'sah_contact_nonce' ); ?>

				<!-- Honeypot field for spam prevention -->
				<div style="display:none" aria-hidden="true">
					<label for="sah_hp"><?php esc_html_e( 'Leave this empty', 'swapnaarthub' ); ?></label>
					<input type="text" id="sah_hp" name="sah_hp" tabindex="-1" autocomplete="off">
				</div>

				<div class="sah-form-row">
					<label for="sah_name"><?php esc_html_e( 'Your Name', 'swapnaarthub' ); ?> <span aria-hidden="true">*</span></label>
					<input type="text" id="sah_name" name="sah_name" required autocomplete="name" placeholder="<?php esc_attr_e( 'Jane Smith', 'swapnaarthub' ); ?>">
				</div>

				<div class="sah-form-row">
					<label for="sah_email"><?php esc_html_e( 'Email Address', 'swapnaarthub' ); ?> <span aria-hidden="true">*</span></label>
					<input type="email" id="sah_email" name="sah_email" required autocomplete="email" placeholder="<?php esc_attr_e( 'jane@example.com', 'swapnaarthub' ); ?>">
				</div>

				<div class="sah-form-row">
					<label for="sah_subject"><?php esc_html_e( 'Subject', 'swapnaarthub' ); ?></label>
					<input type="text" id="sah_subject" name="sah_subject" placeholder="<?php esc_attr_e( 'Enquiry about an artwork…', 'swapnaarthub' ); ?>">
				</div>

				<div class="sah-form-row">
					<label for="sah_message"><?php esc_html_e( 'Message', 'swapnaarthub' ); ?> <span aria-hidden="true">*</span></label>
					<textarea id="sah_message" name="sah_message" rows="6" required placeholder="<?php esc_attr_e( 'Tell us about your enquiry…', 'swapnaarthub' ); ?>"></textarea>
				</div>

				<div class="sah-form-row sah-form-submit">
					<button type="submit" class="button sah-submit-btn">
						<span class="sah-btn-label"><?php esc_html_e( 'Send Message', 'swapnaarthub' ); ?></span>
						<span class="sah-btn-loading" style="display:none"><?php esc_html_e( 'Sending…', 'swapnaarthub' ); ?></span>
					</button>
				</div>

				<div class="sah-form-notice" role="alert" aria-live="polite" style="display:none"></div>
			</form>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * AJAX handler for the contact form submission.
	 */
	public function handle_contact_form(): void {
		// Verify nonce.
		if ( ! check_ajax_referer( 'sah_contact_form', 'sah_contact_nonce', false ) ) {
			wp_send_json_error( [ 'message' => __( 'Security check failed.', 'swapnaarthub' ) ] );
		}

		// Honeypot check.
		$hp = isset( $_POST['sah_hp'] ) ? sanitize_text_field( wp_unslash( $_POST['sah_hp'] ) ) : '';
		if ( $hp ) {
			wp_send_json_error( [ 'message' => __( 'Spam detected.', 'swapnaarthub' ) ] );
		}

		// Collect and sanitise.
		$name    = isset( $_POST['sah_name'] ) ? sanitize_text_field( wp_unslash( $_POST['sah_name'] ) ) : '';
		$email   = isset( $_POST['sah_email'] ) ? sanitize_email( wp_unslash( $_POST['sah_email'] ) ) : '';
		$subject = isset( $_POST['sah_subject'] ) ? sanitize_text_field( wp_unslash( $_POST['sah_subject'] ) ) : '';
		$message = isset( $_POST['sah_message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['sah_message'] ) ) : '';

		if ( ! $name || ! $email || ! $message ) {
			wp_send_json_error( [ 'message' => __( 'Please fill in all required fields.', 'swapnaarthub' ) ] );
		}

		if ( ! is_email( $email ) ) {
			wp_send_json_error( [ 'message' => __( 'Please provide a valid email address.', 'swapnaarthub' ) ] );
		}

		$admin_email = get_option( 'admin_email' );
		$site_name   = get_bloginfo( 'name' );

		$mail_subject = sprintf(
			/* translators: 1: site name, 2: message subject */
			__( '[%1$s] Contact: %2$s', 'swapnaarthub' ),
			$site_name,
			$subject ?: __( 'General Enquiry', 'swapnaarthub' )
		);

		$mail_body = sprintf(
			/* translators: 1: name, 2: email, 3: subject, 4: message */
			__( "Name: %1\$s\nEmail: %2\$s\nSubject: %3\$s\n\nMessage:\n%4\$s", 'swapnaarthub' ),
			$name,
			$email,
			$subject,
			$message
		);

		$headers = [
			'Content-Type: text/plain; charset=UTF-8',
			sprintf( 'Reply-To: %s <%s>', $name, $email ),
		];

		$sent = wp_mail( $admin_email, $mail_subject, $mail_body, $headers );

		if ( $sent ) {
			wp_send_json_success( [ 'message' => __( "Thank you! We'll be in touch soon.", 'swapnaarthub' ) ] );
		} else {
			wp_send_json_error( [ 'message' => __( 'Sorry, something went wrong. Please try again or email us directly.', 'swapnaarthub' ) ] );
		}
	}

	// -------------------------------------------------------------------------
	// Private helpers
	// -------------------------------------------------------------------------

	/**
	 * Render a single product card (used by featured_artwork shortcode).
	 *
	 * @param WC_Product $product    WC product object.
	 * @param bool       $show_price Whether to show price.
	 */
	private function render_product_card( WC_Product $product, bool $show_price = true ): void {
		$pid     = $product->get_id();
		$is_sold = $this->artwork_manager->is_sold( $pid );
		$terms   = get_the_terms( $pid, 'product_cat' );
		$cats    = [];
		if ( $terms && ! is_wp_error( $terms ) ) {
			$cats = wp_list_pluck( $terms, 'slug' );
		}

		$variables = [
			'product'     => $product,
			'is_sold'     => $is_sold,
			'show_price'  => $show_price,
			'link_target' => '_self',
			'categories'  => $cats,
		];

		extract( $variables ); // phpcs:ignore WordPress.PHP.DontExtract.extract_extract

		include SAH_PLUGIN_DIR . 'templates/artwork-card.php';
	}
}
