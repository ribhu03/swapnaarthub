<?php
/**
 * Template Name: Shipping & Returns
 *
 * @package SwapnaArtHub
 */

get_header();

$contact_email = get_theme_mod( 'sah_contact_email', '' );
?>

<main id="main-content" class="site-main sah-policy-page">

	<?php while ( have_posts() ) : the_post(); ?>

	<div class="sah-page-header">
		<div class="sah-container">
			<?php sah_breadcrumb(); ?>
			<h1 class="sah-page-header__title"><?php the_title(); ?></h1>
		</div>
	</div>

	<div class="sah-container sah-section">
		<div class="sah-policy-content">

			<?php if ( get_the_content() ) : ?>
				<div class="entry-content"><?php the_content(); ?></div>
			<?php else : ?>

			<!-- Default Shipping Policy Content -->
			<section class="sah-policy-section">
				<h2><?php esc_html_e( 'Shipping Policy', 'swapnaarthub' ); ?></h2>
				<p><?php esc_html_e( 'All artwork is carefully packaged by hand to ensure it arrives safely and in perfect condition. Each piece is wrapped in archival tissue, placed in a rigid cardboard sleeve, and shipped in a reinforced box with corner protectors.', 'swapnaarthub' ); ?></p>

				<h3><?php esc_html_e( 'Shipping Options', 'swapnaarthub' ); ?></h3>
				<div class="sah-policy-table-wrap">
					<table class="sah-policy-table">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Service', 'swapnaarthub' ); ?></th>
								<th><?php esc_html_e( 'Destination', 'swapnaarthub' ); ?></th>
								<th><?php esc_html_e( 'Estimated Time', 'swapnaarthub' ); ?></th>
								<th><?php esc_html_e( 'Cost', 'swapnaarthub' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<tr>
								<td><?php esc_html_e( 'Standard Shipping', 'swapnaarthub' ); ?></td>
								<td><?php esc_html_e( 'Domestic', 'swapnaarthub' ); ?></td>
								<td><?php esc_html_e( '3–5 business days', 'swapnaarthub' ); ?></td>
								<td><?php esc_html_e( 'From €8', 'swapnaarthub' ); ?></td>
							</tr>
							<tr>
								<td><?php esc_html_e( 'Express Shipping', 'swapnaarthub' ); ?></td>
								<td><?php esc_html_e( 'Domestic', 'swapnaarthub' ); ?></td>
								<td><?php esc_html_e( '1–2 business days', 'swapnaarthub' ); ?></td>
								<td><?php esc_html_e( 'From €18', 'swapnaarthub' ); ?></td>
							</tr>
							<tr>
								<td><?php esc_html_e( 'Standard International', 'swapnaarthub' ); ?></td>
								<td><?php esc_html_e( 'European Union', 'swapnaarthub' ); ?></td>
								<td><?php esc_html_e( '5–10 business days', 'swapnaarthub' ); ?></td>
								<td><?php esc_html_e( 'From €22', 'swapnaarthub' ); ?></td>
							</tr>
							<tr>
								<td><?php esc_html_e( 'International Tracked', 'swapnaarthub' ); ?></td>
								<td><?php esc_html_e( 'Worldwide', 'swapnaarthub' ); ?></td>
								<td><?php esc_html_e( '7–21 business days', 'swapnaarthub' ); ?></td>
								<td><?php esc_html_e( 'From €35', 'swapnaarthub' ); ?></td>
							</tr>
						</tbody>
					</table>
				</div>

				<p class="sah-policy-note">
					<strong><?php esc_html_e( 'Please note:', 'swapnaarthub' ); ?></strong>
					<?php esc_html_e( 'Delivery times are estimates and do not include production time. Custom/commission pieces require 2–4 weeks production time before shipping.', 'swapnaarthub' ); ?>
				</p>
			</section>

			<section class="sah-policy-section">
				<h2><?php esc_html_e( 'Processing Time', 'swapnaarthub' ); ?></h2>
				<p><?php esc_html_e( 'Ready-to-ship artworks are dispatched within 2–3 business days of payment confirmation. You will receive a shipping confirmation email with tracking information once your order is on its way.', 'swapnaarthub' ); ?></p>
				<p><?php esc_html_e( 'Commission pieces are produced to order and require additional production time as agreed during the commission process.', 'swapnaarthub' ); ?></p>
			</section>

			<section class="sah-policy-section">
				<h2><?php esc_html_e( 'Packaging', 'swapnaarthub' ); ?></h2>
				<p><?php esc_html_e( 'Each artwork is packaged with care using archival materials that protect the work during transit. Packaging is kept as eco-friendly as possible using recyclable and compostable materials where available.', 'swapnaarthub' ); ?></p>
			</section>

			<section class="sah-policy-section">
				<h2><?php esc_html_e( 'Returns & Refunds', 'swapnaarthub' ); ?></h2>
				<p><?php esc_html_e( 'Your satisfaction matters. If you are not completely happy with your purchase, please review the following policy:', 'swapnaarthub' ); ?></p>

				<h3><?php esc_html_e( 'Eligibility', 'swapnaarthub' ); ?></h3>
				<ul class="sah-policy-list">
					<li><?php esc_html_e( 'Returns accepted within 14 days of delivery.', 'swapnaarthub' ); ?></li>
					<li><?php esc_html_e( 'Artwork must be returned in its original packaging and condition.', 'swapnaarthub' ); ?></li>
					<li><?php esc_html_e( 'Please contact us before returning any item to receive return instructions.', 'swapnaarthub' ); ?></li>
					<li><?php esc_html_e( 'Commission pieces cannot be returned unless damaged in transit.', 'swapnaarthub' ); ?></li>
				</ul>

				<h3><?php esc_html_e( 'Damaged Items', 'swapnaarthub' ); ?></h3>
				<p><?php esc_html_e( 'In the unlikely event your artwork arrives damaged, please photograph the damage and packaging immediately and contact us within 48 hours of receipt. We will arrange a replacement or full refund.', 'swapnaarthub' ); ?></p>

				<h3><?php esc_html_e( 'Refund Process', 'swapnaarthub' ); ?></h3>
				<p><?php esc_html_e( 'Refunds are processed to the original payment method within 5–10 business days of receiving the returned artwork.', 'swapnaarthub' ); ?></p>
				<p><?php esc_html_e( 'Return shipping costs are the responsibility of the buyer unless the item was damaged or incorrectly sent.', 'swapnaarthub' ); ?></p>
			</section>

			<section class="sah-policy-section">
				<h2><?php esc_html_e( 'Questions?', 'swapnaarthub' ); ?></h2>
				<p>
					<?php esc_html_e( 'If you have any questions about shipping or returns, please do not hesitate to contact us.', 'swapnaarthub' ); ?>
					<?php if ( $contact_email ) : ?>
						<?php
						printf(
							/* translators: %s: email address */
							esc_html__( 'Email us at %s', 'swapnaarthub' ),
							'<a href="mailto:' . esc_attr( $contact_email ) . '">' . esc_html( $contact_email ) . '</a>'
						);
						?>
					<?php endif; ?>
				</p>
			</section>

			<?php endif; ?>

		</div>
	</div>

	<?php endwhile; ?>

</main>

<?php get_footer(); ?>
