<?php
/**
 * Template Name: Terms & Conditions
 *
 * @package SwapnaArtHub
 */

get_header();

$contact_email = get_theme_mod( 'sah_contact_email', '' );
$site_name     = get_bloginfo( 'name' );
$site_url      = home_url( '/' );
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

			<!-- Default Terms & Conditions -->
			<section class="sah-policy-section">
				<h2><?php esc_html_e( '1. Agreement to Terms', 'swapnaarthub' ); ?></h2>
				<p>
					<?php
					printf(
						/* translators: %s: site name */
						esc_html__( 'By accessing and using %s, you accept and agree to be bound by these Terms and Conditions. If you do not agree to these terms, please do not use this website.', 'swapnaarthub' ),
						esc_html( $site_name )
					);
					?>
				</p>
			</section>

			<section class="sah-policy-section">
				<h2><?php esc_html_e( '2. Products and Artwork', 'swapnaarthub' ); ?></h2>
				<p><?php esc_html_e( 'All artwork listed on this website is handmade and original. Due to the handcrafted nature of the work, slight variations may exist. We make every effort to accurately represent artworks through photography.', 'swapnaarthub' ); ?></p>
				<p><?php esc_html_e( 'Each artwork is a unique, one-of-a-kind piece. Once sold, it is no longer available.', 'swapnaarthub' ); ?></p>
			</section>

			<section class="sah-policy-section">
				<h2><?php esc_html_e( '3. Pricing', 'swapnaarthub' ); ?></h2>
				<p><?php esc_html_e( 'All prices are displayed in Euros (€) and include applicable VAT where required. We reserve the right to change prices without notice. The price charged will be the price displayed at the time of your order.', 'swapnaarthub' ); ?></p>
			</section>

			<section class="sah-policy-section">
				<h2><?php esc_html_e( '4. Orders and Payment', 'swapnaarthub' ); ?></h2>
				<p><?php esc_html_e( 'By placing an order, you are making an offer to purchase artwork. We reserve the right to decline or cancel any order. Payment is processed securely through Stripe. We accept major credit and debit cards.', 'swapnaarthub' ); ?></p>
				<p><?php esc_html_e( 'Your order is confirmed once payment is successfully processed. You will receive a confirmation email with your order details.', 'swapnaarthub' ); ?></p>
			</section>

			<section class="sah-policy-section">
				<h2><?php esc_html_e( '5. Intellectual Property', 'swapnaarthub' ); ?></h2>
				<p>
					<?php
					printf(
						/* translators: %s: site name */
						esc_html__( 'All artwork, images, and content on this website are the intellectual property of %s and protected by copyright law. The purchase of an artwork transfers ownership of the physical piece only – not the copyright.', 'swapnaarthub' ),
						esc_html( $site_name )
					);
					?>
				</p>
				<p><?php esc_html_e( 'You may not reproduce, distribute, or create derivative works from any artwork or content without prior written permission.', 'swapnaarthub' ); ?></p>
			</section>

			<section class="sah-policy-section">
				<h2><?php esc_html_e( '6. Commissions', 'swapnaarthub' ); ?></h2>
				<p><?php esc_html_e( 'Commission agreements are subject to a separate contract. A deposit is required to begin commissioned work. The deposit is non-refundable once work has commenced. Full payment is required before the finished piece is shipped.', 'swapnaarthub' ); ?></p>
			</section>

			<section class="sah-policy-section">
				<h2><?php esc_html_e( '7. Limitation of Liability', 'swapnaarthub' ); ?></h2>
				<p>
					<?php
					printf(
						/* translators: %s: site name */
						esc_html__( '%s shall not be liable for any indirect, incidental, or consequential damages arising from the use of this website or the purchase of artwork. Our total liability shall not exceed the amount paid for the specific artwork in question.', 'swapnaarthub' ),
						esc_html( $site_name )
					);
					?>
				</p>
			</section>

			<section class="sah-policy-section">
				<h2><?php esc_html_e( '8. Governing Law', 'swapnaarthub' ); ?></h2>
				<p><?php esc_html_e( 'These terms shall be governed by and construed in accordance with applicable law. Any disputes shall be subject to the exclusive jurisdiction of the relevant courts.', 'swapnaarthub' ); ?></p>
			</section>

			<section class="sah-policy-section">
				<h2><?php esc_html_e( '9. Contact', 'swapnaarthub' ); ?></h2>
				<p><?php esc_html_e( 'For questions about these Terms and Conditions, please contact us:', 'swapnaarthub' ); ?></p>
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
