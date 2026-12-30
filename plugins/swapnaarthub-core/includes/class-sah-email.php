<?php
/**
 * Email notification class.
 *
 * @package SwapnaArtHub
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class SAH_Email
 *
 * Handles all outgoing emails from the plugin using wp_mail().
 */
class SAH_Email {

	/**
	 * Get the admin/notification email address.
	 */
	public function get_admin_email(): string {
		return (string) get_option( 'admin_email', '' );
	}

	/**
	 * Send a low-stock alert email to the admin.
	 *
	 * @param int $product_id      WooCommerce product ID.
	 * @param int $remaining_stock Current remaining stock level.
	 */
	public function send_low_stock_alert( int $product_id, int $remaining_stock ): void {
		$product = wc_get_product( $product_id );
		if ( ! $product ) {
			return;
		}

		$admin_email = $this->get_admin_email();
		$subject     = sprintf(
			/* translators: %s: artwork title */
			__( '[Swapna Art Hub] Low Stock Alert: %s', 'swapnaarthub' ),
			$product->get_name()
		);

		$message = $this->get_email_wrapper(
			__( 'Low Stock Alert', 'swapnaarthub' ),
			sprintf(
				/* translators: 1: artwork title, 2: remaining stock count */
				'<p>' . __( 'The artwork <strong>%1$s</strong> has only <strong>%2$d</strong> unit(s) remaining in stock.', 'swapnaarthub' ) . '</p>
				<p><a href="%3$s">' . __( 'Manage Artwork', 'swapnaarthub' ) . '</a></p>',
				esc_html( $product->get_name() ),
				$remaining_stock,
				esc_url( admin_url( 'admin.php?page=sah-artwork&action=edit&product_id=' . $product_id ) )
			)
		);

		wp_mail( $admin_email, $subject, $message, $this->get_html_headers() );
	}

	/**
	 * Send an artwork-sold-offline notification to the admin.
	 *
	 * @param int $product_id WooCommerce product ID.
	 */
	public function send_sold_notification( int $product_id ): void {
		$product = wc_get_product( $product_id );
		if ( ! $product ) {
			return;
		}

		$admin_email = $this->get_admin_email();
		$sold_date   = get_post_meta( $product_id, '_sah_sold_date', true );

		$subject = sprintf(
			/* translators: %s: artwork title */
			__( '[Swapna Art Hub] Artwork Marked as Sold: %s', 'swapnaarthub' ),
			$product->get_name()
		);

		$message = $this->get_email_wrapper(
			__( 'Artwork Marked as Sold', 'swapnaarthub' ),
			sprintf(
				/* translators: 1: artwork title, 2: sold date */
				'<p>' . __( 'The artwork <strong>%1$s</strong> has been marked as sold offline on <strong>%2$s</strong>.', 'swapnaarthub' ) . '</p>
				<p>' . __( 'It will remain visible in the gallery but will no longer appear in the shop.', 'swapnaarthub' ) . '</p>
				<p><a href="%3$s">' . __( 'View Artwork', 'swapnaarthub' ) . '</a></p>',
				esc_html( $product->get_name() ),
				esc_html( $sold_date ?: current_time( 'Y-m-d' ) ),
				esc_url( admin_url( 'admin.php?page=sah-artwork&action=edit&product_id=' . $product_id ) )
			)
		);

		wp_mail( $admin_email, $subject, $message, $this->get_html_headers() );
	}

	/**
	 * Send a welcome email after WooCommerce customer registration.
	 *
	 * @param int $customer_id WC customer user ID.
	 */
	public function send_welcome_email( int $customer_id ): void {
		$user = get_userdata( $customer_id );
		if ( ! $user ) {
			return;
		}

		$subject = __( 'Welcome to Swapna Art Hub!', 'swapnaarthub' );

		$gallery_url = get_permalink( get_option( 'sah_gallery_page_id' ) );
		if ( ! $gallery_url ) {
			$gallery_url = home_url( '/gallery/' );
		}

		$message = $this->get_email_wrapper(
			__( 'Welcome!', 'swapnaarthub' ),
			sprintf(
				/* translators: 1: customer display name, 2: gallery URL */
				'<p>' . __( 'Hi %1$s,', 'swapnaarthub' ) . '</p>
				<p>' . __( 'Thank you for registering at Swapna Art Hub! We create unique handmade mandala artworks and are thrilled to have you join our community.', 'swapnaarthub' ) . '</p>
				<p><a href="%2$s">' . __( 'Browse Our Gallery', 'swapnaarthub' ) . '</a></p>',
				esc_html( $user->display_name ),
				esc_url( $gallery_url )
			)
		);

		wp_mail( $user->user_email, $subject, $message, $this->get_html_headers() );
	}

	/**
	 * Get HTML mail headers array.
	 *
	 * @return string[]
	 */
	private function get_html_headers(): array {
		return [ 'Content-Type: text/html; charset=UTF-8' ];
	}

	/**
	 * Wrap email body content in a simple HTML template.
	 *
	 * @param string $heading Email heading text.
	 * @param string $body    Email body HTML.
	 */
	private function get_email_wrapper( string $heading, string $body ): string {
		$site_name = get_bloginfo( 'name' );
		return '<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>' . esc_html( $heading ) . '</title>
<style>
	body { font-family: Arial, sans-serif; font-size: 14px; color: #333; background: #f9f9f9; margin: 0; padding: 0; }
	.wrapper { max-width: 600px; margin: 30px auto; background: #fff; border: 1px solid #ddd; border-radius: 4px; overflow: hidden; }
	.header { background: #1A1A1A; color: #fff; padding: 20px 30px; }
	.header h1 { margin: 0; font-size: 20px; }
	.body { padding: 30px; }
	.footer { background: #f4f4f4; padding: 15px 30px; font-size: 12px; color: #888; }
	a { color: #2E7D32; }
</style>
</head>
<body>
<div class="wrapper">
	<div class="header"><h1>' . esc_html( $heading ) . '</h1></div>
	<div class="body">' . wp_kses_post( $body ) . '</div>
	<div class="footer">' . sprintf(
			/* translators: %s: site name */
			esc_html__( 'This email was sent by %s.', 'swapnaarthub' ),
			esc_html( $site_name )
		) . '</div>
</div>
</body>
</html>';
	}
}
