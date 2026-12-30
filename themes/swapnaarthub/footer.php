<?php
/**
 * Footer template.
 *
 * @package SwapnaArtHub
 */

$footer_tagline  = get_theme_mod( 'sah_footer_tagline', __( 'Handcrafted mandala art for your space.', 'swapnaarthub' ) );
$copyright_text  = get_theme_mod( 'sah_copyright_text', '' );
$contact_email   = get_theme_mod( 'sah_contact_email', '' );
$contact_phone   = get_theme_mod( 'sah_contact_phone', '' );
$studio_address  = get_theme_mod( 'sah_studio_address', '' );
$studio_city     = get_theme_mod( 'sah_studio_city', '' );
$social_links    = sah_get_social_links();

if ( empty( $copyright_text ) ) {
	$copyright_text = sprintf(
		/* translators: %1$s: year, %2$s: site name */
		__( '&copy; %1$s %2$s. All rights reserved.', 'swapnaarthub' ),
		'{year}',
		get_bloginfo( 'name' )
	);
}

$copyright_text = str_replace( '{year}', gmdate( 'Y' ), $copyright_text );
?>

<footer class="site-footer" role="contentinfo">
	<div class="site-footer__main">
		<div class="sah-container">
			<div class="site-footer__grid">

				<!-- Column 1: About / Logo -->
				<div class="site-footer__col site-footer__col--about">
					<?php if ( has_custom_logo() ) : ?>
						<div class="site-footer__logo">
							<?php the_custom_logo(); ?>
						</div>
					<?php else : ?>
						<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="site-footer__brand">
							<?php bloginfo( 'name' ); ?>
						</a>
					<?php endif; ?>

					<?php if ( $footer_tagline ) : ?>
						<p class="site-footer__tagline"><?php echo esc_html( $footer_tagline ); ?></p>
					<?php endif; ?>

					<?php if ( ! empty( $social_links ) ) : ?>
						<div class="site-footer__social" role="list" aria-label="<?php esc_attr_e( 'Social media links', 'swapnaarthub' ); ?>">
							<?php foreach ( $social_links as $platform => $link ) : ?>
								<a href="<?php echo esc_url( $link['url'] ); ?>"
								   class="site-footer__social-link"
								   aria-label="<?php echo esc_attr( $link['label'] ); ?>"
								   target="_blank"
								   rel="noopener noreferrer"
								   role="listitem">
									<?php sah_social_icon( $platform ); ?>
								</a>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
				</div>

				<!-- Column 2: Navigation -->
				<div class="site-footer__col site-footer__col--nav">
					<h3 class="site-footer__col-heading"><?php esc_html_e( 'Explore', 'swapnaarthub' ); ?></h3>
					<?php
					wp_nav_menu(
						array(
							'theme_location' => 'footer-links',
							'menu_class'     => 'site-footer__nav',
							'container'      => false,
							'depth'          => 1,
							'fallback_cb'    => 'sah_footer_fallback_nav',
						)
					);
					?>
				</div>

				<!-- Column 3: Newsletter / Info -->
				<div class="site-footer__col site-footer__col--newsletter">
					<h3 class="site-footer__col-heading"><?php esc_html_e( 'Stay Connected', 'swapnaarthub' ); ?></h3>
					<p class="site-footer__newsletter-desc">
						<?php esc_html_e( 'Be the first to know about new artwork releases, exhibitions, and exclusive commissions.', 'swapnaarthub' ); ?>
					</p>
					<div class="site-footer__newsletter-note">
						<p><?php esc_html_e( 'Follow on Instagram for daily studio updates and new artwork previews.', 'swapnaarthub' ); ?></p>
						<?php
						$instagram = get_theme_mod( 'sah_instagram_url', '' );
						if ( $instagram ) :
						?>
							<a href="<?php echo esc_url( $instagram ); ?>"
							   class="sah-btn sah-btn--secondary sah-btn--sm"
							   target="_blank"
							   rel="noopener noreferrer">
								<?php esc_html_e( 'Follow on Instagram', 'swapnaarthub' ); ?>
							</a>
						<?php endif; ?>
					</div>
				</div>

				<!-- Column 4: Contact -->
				<div class="site-footer__col site-footer__col--contact">
					<h3 class="site-footer__col-heading"><?php esc_html_e( 'Get in Touch', 'swapnaarthub' ); ?></h3>
					<address class="site-footer__contact" aria-label="<?php esc_attr_e( 'Contact information', 'swapnaarthub' ); ?>">
						<?php if ( $studio_address ) : ?>
							<div class="site-footer__contact-item">
								<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
									<path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/>
								</svg>
								<span>
									<?php echo esc_html( $studio_address ); ?>
									<?php if ( $studio_city ) : ?>
										<br><?php echo esc_html( $studio_city ); ?>
									<?php endif; ?>
								</span>
							</div>
						<?php endif; ?>

						<?php if ( $contact_email ) : ?>
							<div class="site-footer__contact-item">
								<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
									<path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/>
								</svg>
								<a href="mailto:<?php echo esc_attr( $contact_email ); ?>">
									<?php echo esc_html( $contact_email ); ?>
								</a>
							</div>
						<?php endif; ?>

						<?php if ( $contact_phone ) : ?>
							<div class="site-footer__contact-item">
								<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
									<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07A19.5 19.5 0 0 1 4.69 13 19.79 19.79 0 0 1 1.62 4.4 2 2 0 0 1 3.59 2.18h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L7.91 9.91a16 16 0 0 0 6.09 6.09l.91-.91a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 21.73 17z"/>
								</svg>
								<a href="tel:<?php echo esc_attr( preg_replace( '/[^+\d]/', '', $contact_phone ) ); ?>">
									<?php echo esc_html( $contact_phone ); ?>
								</a>
							</div>
						<?php endif; ?>
					</address>
				</div>

			</div><!-- .site-footer__grid -->
		</div><!-- .sah-container -->
	</div><!-- .site-footer__main -->

	<!-- Footer Bottom Bar -->
	<div class="site-footer__bottom">
		<div class="sah-container">
			<div class="site-footer__bottom-inner">
				<p class="site-footer__copyright">
					<?php echo wp_kses_post( $copyright_text ); ?>
				</p>

				<!-- Legal Nav -->
				<nav class="site-footer__legal-nav" aria-label="<?php esc_attr_e( 'Legal navigation', 'swapnaarthub' ); ?>">
					<?php
					wp_nav_menu(
						array(
							'theme_location' => 'footer-legal',
							'menu_class'     => 'site-footer__legal-menu',
							'container'      => false,
							'depth'          => 1,
							'fallback_cb'    => '__return_false',
						)
					);
					?>
				</nav>

				<!-- Payment icons -->
				<div class="site-footer__payment" aria-label="<?php esc_attr_e( 'Accepted payment methods', 'swapnaarthub' ); ?>">
					<svg class="site-footer__payment-icon" viewBox="0 0 50 32" width="40" height="26" aria-label="<?php esc_attr_e( 'Visa', 'swapnaarthub' ); ?>" role="img">
						<rect width="50" height="32" rx="4" fill="#1A1F71"/>
						<text x="8" y="22" font-size="14" fill="#FFFFFF" font-weight="bold" font-family="Arial">VISA</text>
					</svg>
					<svg class="site-footer__payment-icon" viewBox="0 0 50 32" width="40" height="26" aria-label="<?php esc_attr_e( 'Mastercard', 'swapnaarthub' ); ?>" role="img">
						<rect width="50" height="32" rx="4" fill="#252525"/>
						<circle cx="19" cy="16" r="10" fill="#EB001B"/>
						<circle cx="31" cy="16" r="10" fill="#F79E1B"/>
						<path d="M25 9.3a10 10 0 0 1 0 13.4A10 10 0 0 1 25 9.3z" fill="#FF5F00"/>
					</svg>
					<svg class="site-footer__payment-icon" viewBox="0 0 50 32" width="40" height="26" aria-label="<?php esc_attr_e( 'Stripe', 'swapnaarthub' ); ?>" role="img">
						<rect width="50" height="32" rx="4" fill="#6772E5"/>
						<text x="8" y="22" font-size="11" fill="#FFFFFF" font-weight="600" font-family="Arial">stripe</text>
					</svg>
				</div>
			</div>
		</div>
	</div><!-- .site-footer__bottom -->
</footer>

<!-- Back to Top Button -->
<button
	class="sah-back-to-top"
	id="back-to-top"
	aria-label="<?php esc_attr_e( 'Back to top', 'swapnaarthub' ); ?>"
	hidden
>
	<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
		<polyline points="18 15 12 9 6 15"/>
	</svg>
</button>

<?php wp_footer(); ?>
</body>
</html>
<?php

/**
 * Footer fallback nav.
 */
function sah_footer_fallback_nav( $args ) {
	echo '<ul class="site-footer__nav">';

	$pages = array(
		__( 'Shop', 'swapnaarthub' )    => '/shop/',
		__( 'Gallery', 'swapnaarthub' ) => '/gallery/',
		__( 'About', 'swapnaarthub' )   => '/about/',
		__( 'Contact', 'swapnaarthub' ) => '/contact/',
	);

	foreach ( $pages as $label => $path ) {
		echo '<li><a href="' . esc_url( home_url( $path ) ) . '">' . esc_html( $label ) . '</a></li>';
	}

	echo '</ul>';
}
