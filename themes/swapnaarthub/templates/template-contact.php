<?php
/**
 * Template Name: Contact
 *
 * Contact page template.
 *
 * @package SwapnaArtHub
 */

get_header();

$contact_email  = get_theme_mod( 'sah_contact_email', '' );
$contact_phone  = get_theme_mod( 'sah_contact_phone', '' );
$studio_address = get_theme_mod( 'sah_studio_address', '' );
$studio_city    = get_theme_mod( 'sah_studio_city', '' );
$social_links   = sah_get_social_links();
?>

<main id="main-content" class="site-main sah-contact-page">

	<?php while ( have_posts() ) : the_post(); ?>

	<!-- Page Header -->
	<div class="sah-page-header">
		<div class="sah-container">
			<?php sah_breadcrumb(); ?>
			<span class="eyebrow"><?php esc_html_e( 'Reach Out', 'swapnaarthub' ); ?></span>
			<h1 class="sah-page-header__title"><?php the_title(); ?></h1>
		</div>
	</div>

	<div class="sah-container sah-section">
		<div class="sah-contact-grid">

			<!-- Contact Form -->
			<div class="sah-contact-form-col">
				<h2 class="sah-contact-form-col__heading"><?php esc_html_e( 'Send a Message', 'swapnaarthub' ); ?></h2>
				<p><?php esc_html_e( 'Whether you have a commission in mind, want to know more about a piece, or simply want to say hello – I would love to hear from you.', 'swapnaarthub' ); ?></p>

				<?php
				// Render page content (Contact Form 7 shortcode, etc.)
				if ( get_the_content() ) :
					the_content();
				else :
					// Native fallback form.
				?>
				<form class="sah-contact-native-form" id="sah-contact-form" method="post" novalidate>
					<?php wp_nonce_field( 'sah_contact', 'sah_contact_nonce' ); ?>

					<div class="sah-form-group">
						<label for="contact-name"><?php esc_html_e( 'Your Name', 'swapnaarthub' ); ?> <span aria-hidden="true">*</span></label>
						<input
							type="text"
							id="contact-name"
							name="contact_name"
							class="sah-input"
							required
							autocomplete="name"
							aria-required="true"
						>
					</div>

					<div class="sah-form-group">
						<label for="contact-email"><?php esc_html_e( 'Email Address', 'swapnaarthub' ); ?> <span aria-hidden="true">*</span></label>
						<input
							type="email"
							id="contact-email"
							name="contact_email"
							class="sah-input"
							required
							autocomplete="email"
							aria-required="true"
						>
					</div>

					<div class="sah-form-group">
						<label for="contact-subject"><?php esc_html_e( 'Subject', 'swapnaarthub' ); ?></label>
						<select id="contact-subject" name="contact_subject" class="sah-select">
							<option value=""><?php esc_html_e( 'Select a topic...', 'swapnaarthub' ); ?></option>
							<option value="commission"><?php esc_html_e( 'Commission a Piece', 'swapnaarthub' ); ?></option>
							<option value="purchase"><?php esc_html_e( 'Purchase Enquiry', 'swapnaarthub' ); ?></option>
							<option value="shipping"><?php esc_html_e( 'Shipping Question', 'swapnaarthub' ); ?></option>
							<option value="general"><?php esc_html_e( 'General Enquiry', 'swapnaarthub' ); ?></option>
						</select>
					</div>

					<div class="sah-form-group">
						<label for="contact-message"><?php esc_html_e( 'Message', 'swapnaarthub' ); ?> <span aria-hidden="true">*</span></label>
						<textarea
							id="contact-message"
							name="contact_message"
							class="sah-textarea"
							rows="6"
							required
							aria-required="true"
							placeholder="<?php esc_attr_e( 'Tell me about your project, the artwork you are interested in, or anything else on your mind...', 'swapnaarthub' ); ?>"
						></textarea>
					</div>

					<div class="sah-form-group sah-form-group--checkbox">
						<label class="sah-checkbox-label">
							<input type="checkbox" name="privacy_consent" required aria-required="true">
							<span>
								<?php
								printf(
									/* translators: %s: privacy policy link */
									wp_kses(
										__( 'I have read and agree to the <a href="%s">Privacy Policy</a>.', 'swapnaarthub' ),
										array( 'a' => array( 'href' => array() ) )
									),
									esc_url( get_privacy_policy_url() )
								);
								?>
							</span>
						</label>
					</div>

					<button type="submit" class="sah-btn sah-btn--primary">
						<?php esc_html_e( 'Send Message', 'swapnaarthub' ); ?>
					</button>
				</form>
				<?php endif; ?>
			</div>

			<!-- Contact Details -->
			<div class="sah-contact-info-col">
				<div class="sah-contact-card">
					<h3 class="sah-contact-card__heading"><?php esc_html_e( 'Get in Touch', 'swapnaarthub' ); ?></h3>

					<?php if ( $contact_email ) : ?>
						<div class="sah-contact-card__item">
							<div class="sah-contact-card__icon" aria-hidden="true">
								<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
									<path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/>
								</svg>
							</div>
							<div class="sah-contact-card__content">
								<span class="sah-contact-card__label"><?php esc_html_e( 'Email', 'swapnaarthub' ); ?></span>
								<a href="mailto:<?php echo esc_attr( $contact_email ); ?>" class="sah-contact-card__value">
									<?php echo esc_html( $contact_email ); ?>
								</a>
							</div>
						</div>
					<?php endif; ?>

					<?php if ( $contact_phone ) : ?>
						<div class="sah-contact-card__item">
							<div class="sah-contact-card__icon" aria-hidden="true">
								<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
									<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07A19.5 19.5 0 0 1 4.69 13 19.79 19.79 0 0 1 1.62 4.4 2 2 0 0 1 3.59 2.18h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L7.91 9.91a16 16 0 0 0 6.09 6.09l.91-.91a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 21.73 17z"/>
								</svg>
							</div>
							<div class="sah-contact-card__content">
								<span class="sah-contact-card__label"><?php esc_html_e( 'Phone', 'swapnaarthub' ); ?></span>
								<a href="tel:<?php echo esc_attr( preg_replace( '/[^+\d]/', '', $contact_phone ) ); ?>" class="sah-contact-card__value">
									<?php echo esc_html( $contact_phone ); ?>
								</a>
							</div>
						</div>
					<?php endif; ?>

					<?php if ( $studio_address || $studio_city ) : ?>
						<div class="sah-contact-card__item">
							<div class="sah-contact-card__icon" aria-hidden="true">
								<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
									<path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/>
								</svg>
							</div>
							<div class="sah-contact-card__content">
								<span class="sah-contact-card__label"><?php esc_html_e( 'Studio', 'swapnaarthub' ); ?></span>
								<address class="sah-contact-card__value" style="font-style: normal;">
									<?php if ( $studio_address ) echo esc_html( $studio_address ) . '<br>'; ?>
									<?php if ( $studio_city ) echo esc_html( $studio_city ); ?>
								</address>
							</div>
						</div>

						<!-- Map placeholder -->
						<div class="sah-contact-map-placeholder" aria-label="<?php esc_attr_e( 'Studio location', 'swapnaarthub' ); ?>">
							<svg xmlns="http://www.w3.org/2000/svg" width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1" aria-hidden="true">
								<path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/>
							</svg>
							<p>
								<?php if ( $studio_address ) echo esc_html( $studio_address ); ?>
								<?php if ( $studio_city ) echo '<br>' . esc_html( $studio_city ); ?>
							</p>
						</div>
					<?php endif; ?>

					<?php if ( ! empty( $social_links ) ) : ?>
						<div class="sah-contact-card__social">
							<span class="sah-contact-card__label"><?php esc_html_e( 'Follow', 'swapnaarthub' ); ?></span>
							<div class="sah-contact-card__social-links">
								<?php foreach ( $social_links as $platform => $link ) : ?>
									<a href="<?php echo esc_url( $link['url'] ); ?>"
									   aria-label="<?php echo esc_attr( $link['label'] ); ?>"
									   target="_blank"
									   rel="noopener noreferrer"
									   class="sah-contact-card__social-link">
										<?php sah_social_icon( $platform ); ?>
									</a>
								<?php endforeach; ?>
							</div>
						</div>
					<?php endif; ?>
				</div><!-- .sah-contact-card -->

				<!-- Response time note -->
				<div class="sah-contact-note">
					<p>
						<strong><?php esc_html_e( 'Response time:', 'swapnaarthub' ); ?></strong>
						<?php esc_html_e( 'I aim to respond to all messages within 48 hours. For commission inquiries, please allow up to 5 business days for a detailed proposal.', 'swapnaarthub' ); ?>
					</p>
				</div>
			</div>

		</div><!-- .sah-contact-grid -->
	</div>

	<?php endwhile; ?>

</main>

<?php get_footer(); ?>
