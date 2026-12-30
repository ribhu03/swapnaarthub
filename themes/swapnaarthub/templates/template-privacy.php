<?php
/**
 * Template Name: Privacy Policy
 *
 * GDPR-compliant privacy policy template.
 *
 * @package SwapnaArtHub
 */

get_header();

$contact_email = get_theme_mod( 'sah_contact_email', '' );
$site_name     = get_bloginfo( 'name' );
?>

<main id="main-content" class="site-main sah-policy-page">

	<?php while ( have_posts() ) : the_post(); ?>

	<div class="sah-page-header">
		<div class="sah-container">
			<?php sah_breadcrumb(); ?>
			<h1 class="sah-page-header__title"><?php the_title(); ?></h1>
			<p class="sah-page-header__meta">
				<?php
				printf(
					/* translators: %s: last updated date */
					esc_html__( 'Last updated: %s', 'swapnaarthub' ),
					esc_html( get_the_modified_date() )
				);
				?>
			</p>
		</div>
	</div>

	<div class="sah-container sah-section">
		<div class="sah-policy-content">

			<?php if ( get_the_content() ) : ?>
				<div class="entry-content"><?php the_content(); ?></div>
			<?php else : ?>

			<!-- Default GDPR Privacy Policy -->
			<section class="sah-policy-section">
				<h2><?php esc_html_e( '1. Introduction', 'swapnaarthub' ); ?></h2>
				<p>
					<?php
					printf(
						/* translators: %s: site name */
						esc_html__( 'Welcome to %s. We are committed to protecting your personal information and your right to privacy. This Privacy Policy explains how we collect, use, and safeguard your information when you visit our website and make purchases.', 'swapnaarthub' ),
						esc_html( $site_name )
					);
					?>
				</p>
			</section>

			<section class="sah-policy-section">
				<h2><?php esc_html_e( '2. Information We Collect', 'swapnaarthub' ); ?></h2>
				<p><?php esc_html_e( 'We collect personal information that you voluntarily provide to us when you:', 'swapnaarthub' ); ?></p>
				<ul class="sah-policy-list">
					<li><?php esc_html_e( 'Make a purchase through our online shop', 'swapnaarthub' ); ?></li>
					<li><?php esc_html_e( 'Contact us via the contact form or email', 'swapnaarthub' ); ?></li>
					<li><?php esc_html_e( 'Subscribe to any newsletter communications', 'swapnaarthub' ); ?></li>
					<li><?php esc_html_e( 'Create an account on our website', 'swapnaarthub' ); ?></li>
				</ul>
				<p><?php esc_html_e( 'The personal information we collect may include: name, email address, postal address, phone number, and payment information (processed securely by our payment provider, never stored by us).', 'swapnaarthub' ); ?></p>
			</section>

			<section class="sah-policy-section">
				<h2><?php esc_html_e( '3. How We Use Your Information', 'swapnaarthub' ); ?></h2>
				<p><?php esc_html_e( 'We use the personal information we collect to:', 'swapnaarthub' ); ?></p>
				<ul class="sah-policy-list">
					<li><?php esc_html_e( 'Process and fulfil your orders', 'swapnaarthub' ); ?></li>
					<li><?php esc_html_e( 'Communicate with you about your order status', 'swapnaarthub' ); ?></li>
					<li><?php esc_html_e( 'Respond to your enquiries and commissions', 'swapnaarthub' ); ?></li>
					<li><?php esc_html_e( 'Comply with legal obligations', 'swapnaarthub' ); ?></li>
					<li><?php esc_html_e( 'Improve our website and services', 'swapnaarthub' ); ?></li>
				</ul>
			</section>

			<section class="sah-policy-section">
				<h2><?php esc_html_e( '4. Cookies', 'swapnaarthub' ); ?></h2>
				<p><?php esc_html_e( 'Our website uses cookies to enhance your browsing experience. These include:', 'swapnaarthub' ); ?></p>
				<ul class="sah-policy-list">
					<li><?php esc_html_e( 'Essential cookies: required for the shopping cart and checkout to function.', 'swapnaarthub' ); ?></li>
					<li><?php esc_html_e( 'Performance cookies: help us understand how visitors interact with our website (analytics).', 'swapnaarthub' ); ?></li>
				</ul>
				<p><?php esc_html_e( 'You can control cookies through your browser settings. Disabling certain cookies may affect the functionality of the website.', 'swapnaarthub' ); ?></p>
			</section>

			<section class="sah-policy-section">
				<h2><?php esc_html_e( '5. Data Sharing', 'swapnaarthub' ); ?></h2>
				<p><?php esc_html_e( 'We do not sell, trade, or rent your personal information to third parties. We may share your information with:', 'swapnaarthub' ); ?></p>
				<ul class="sah-policy-list">
					<li><?php esc_html_e( 'Payment processors (Stripe) to complete transactions securely.', 'swapnaarthub' ); ?></li>
					<li><?php esc_html_e( 'Shipping carriers to deliver your order.', 'swapnaarthub' ); ?></li>
					<li><?php esc_html_e( 'Legal authorities where required by law.', 'swapnaarthub' ); ?></li>
				</ul>
			</section>

			<section class="sah-policy-section">
				<h2><?php esc_html_e( '6. Your Rights (GDPR)', 'swapnaarthub' ); ?></h2>
				<p><?php esc_html_e( 'Under GDPR, you have the following rights:', 'swapnaarthub' ); ?></p>
				<ul class="sah-policy-list">
					<li><?php esc_html_e( 'Right to access: request a copy of the personal data we hold about you.', 'swapnaarthub' ); ?></li>
					<li><?php esc_html_e( 'Right to rectification: request correction of inaccurate data.', 'swapnaarthub' ); ?></li>
					<li><?php esc_html_e( 'Right to erasure: request deletion of your personal data ("right to be forgotten").', 'swapnaarthub' ); ?></li>
					<li><?php esc_html_e( 'Right to restrict processing: request that we limit how we use your data.', 'swapnaarthub' ); ?></li>
					<li><?php esc_html_e( 'Right to data portability: request your data in a machine-readable format.', 'swapnaarthub' ); ?></li>
					<li><?php esc_html_e( 'Right to object: object to our processing of your personal data.', 'swapnaarthub' ); ?></li>
				</ul>
				<p>
					<?php esc_html_e( 'To exercise any of these rights, please contact us at:', 'swapnaarthub' ); ?>
					<?php if ( $contact_email ) : ?>
						<a href="mailto:<?php echo esc_attr( $contact_email ); ?>"><?php echo esc_html( $contact_email ); ?></a>
					<?php endif; ?>
				</p>
			</section>

			<section class="sah-policy-section">
				<h2><?php esc_html_e( '7. Data Retention', 'swapnaarthub' ); ?></h2>
				<p><?php esc_html_e( 'We retain your personal data for as long as necessary to fulfil the purposes outlined in this policy, unless a longer retention period is required by law. Order records are retained for 7 years for accounting and legal compliance purposes.', 'swapnaarthub' ); ?></p>
			</section>

			<section class="sah-policy-section">
				<h2><?php esc_html_e( '8. Contact Us', 'swapnaarthub' ); ?></h2>
				<p><?php esc_html_e( 'If you have questions about this Privacy Policy or our data practices, please contact us:', 'swapnaarthub' ); ?></p>
				<?php if ( $contact_email ) : ?>
					<p><strong><?php esc_html_e( 'Email:', 'swapnaarthub' ); ?></strong> <a href="mailto:<?php echo esc_attr( $contact_email ); ?>"><?php echo esc_html( $contact_email ); ?></a></p>
				<?php endif; ?>
			</section>

			<?php endif; ?>

		</div>
	</div>

	<?php endwhile; ?>

</main>

<?php get_footer(); ?>
