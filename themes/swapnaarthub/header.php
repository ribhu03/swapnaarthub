<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<link rel="profile" href="https://gmpg.org/xfn/11">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<a class="skip-link screen-reader-text" href="#main-content"><?php esc_html_e( 'Skip to content', 'swapnaarthub' ); ?></a>

<header class="site-header<?php echo is_front_page() ? ' site-header--transparent' : ''; ?>" role="banner" id="site-header">
	<div class="site-header__inner">

		<!-- Logo / Site Identity -->
		<div class="site-header__branding">
			<?php if ( has_custom_logo() ) : ?>
				<div class="site-header__logo">
					<?php the_custom_logo(); ?>
				</div>
			<?php else : ?>
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="site-header__title-link" rel="home">
					<span class="site-header__title"><?php bloginfo( 'name' ); ?></span>
				</a>
			<?php endif; ?>
		</div>

		<!-- Primary Navigation -->
		<nav class="site-nav" id="site-nav" role="navigation" aria-label="<?php esc_attr_e( 'Primary navigation', 'swapnaarthub' ); ?>">
			<?php
			wp_nav_menu(
				array(
					'theme_location'  => 'primary',
					'menu_id'         => 'primary-menu',
					'menu_class'      => 'site-nav__menu',
					'container'       => false,
					'fallback_cb'     => 'sah_fallback_nav',
					'items_wrap'      => '<ul id="%1$s" class="%2$s" role="menubar">%3$s</ul>',
				)
			);
			?>
		</nav>

		<!-- Header Actions -->
		<div class="site-header__actions">
			<!-- Cart icon (WooCommerce) -->
			<?php if ( function_exists( 'WC' ) ) : ?>
				<?php
				$cart_count = WC()->cart ? WC()->cart->get_cart_contents_count() : 0;
				$cart_url   = function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/cart/' );
				?>
				<a href="<?php echo esc_url( $cart_url ); ?>"
				   class="site-header__cart"
				   aria-label="<?php echo esc_attr( sprintf( _n( 'View cart (%d item)', 'View cart (%d items)', $cart_count, 'swapnaarthub' ), $cart_count ) ); ?>">
					<svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
						<path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/>
					</svg>
					<span class="sah-cart-count" data-count="<?php echo esc_attr( $cart_count ); ?>"<?php echo $cart_count > 0 ? '' : ' hidden'; ?>>
						<?php echo esc_html( $cart_count ); ?>
					</span>
				</a>
			<?php endif; ?>

			<!-- Hamburger button -->
			<button
				class="site-header__hamburger"
				id="hamburger-btn"
				aria-label="<?php esc_attr_e( 'Open navigation menu', 'swapnaarthub' ); ?>"
				aria-expanded="false"
				aria-controls="mobile-nav-drawer"
			>
				<span class="hamburger-bar"></span>
				<span class="hamburger-bar"></span>
				<span class="hamburger-bar"></span>
			</button>
		</div>
	</div><!-- .site-header__inner -->
</header>

<!-- Mobile Navigation Drawer -->
<div class="mobile-nav-overlay" id="mobile-nav-overlay" aria-hidden="true"></div>
<div class="mobile-nav-drawer" id="mobile-nav-drawer" role="dialog" aria-label="<?php esc_attr_e( 'Navigation menu', 'swapnaarthub' ); ?>" aria-modal="true" hidden>
	<div class="mobile-nav-drawer__header">
		<?php if ( has_custom_logo() ) : ?>
			<?php the_custom_logo(); ?>
		<?php else : ?>
			<span class="mobile-nav-drawer__title"><?php bloginfo( 'name' ); ?></span>
		<?php endif; ?>
		<button
			class="mobile-nav-drawer__close"
			id="mobile-nav-close"
			aria-label="<?php esc_attr_e( 'Close navigation menu', 'swapnaarthub' ); ?>"
		>
			<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
				<line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
			</svg>
		</button>
	</div>

	<nav class="mobile-nav" aria-label="<?php esc_attr_e( 'Mobile navigation', 'swapnaarthub' ); ?>">
		<?php
		wp_nav_menu(
			array(
				'theme_location' => 'primary',
				'menu_id'        => 'mobile-menu',
				'menu_class'     => 'mobile-nav__menu',
				'container'      => false,
				'fallback_cb'    => 'sah_fallback_nav',
			)
		);
		?>
	</nav>

	<?php $social_links = sah_get_social_links(); ?>
	<?php if ( ! empty( $social_links ) ) : ?>
		<div class="mobile-nav-drawer__social">
			<?php foreach ( $social_links as $platform => $link ) : ?>
				<a href="<?php echo esc_url( $link['url'] ); ?>"
				   class="mobile-nav-drawer__social-link"
				   aria-label="<?php echo esc_attr( $link['label'] ); ?>"
				   target="_blank"
				   rel="noopener noreferrer">
					<?php sah_social_icon( $platform ); ?>
				</a>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
</div>
<?php

/**
 * Fallback for nav menus when no menu is assigned.
 *
 * @param array $args Nav args.
 */
function sah_fallback_nav( $args ) {
	echo '<ul class="' . esc_attr( $args['menu_class'] ) . '">';
	echo '<li><a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html__( 'Home', 'swapnaarthub' ) . '</a></li>';

	if ( function_exists( 'wc_get_page_permalink' ) ) {
		echo '<li><a href="' . esc_url( wc_get_page_permalink( 'shop' ) ) . '">' . esc_html__( 'Shop', 'swapnaarthub' ) . '</a></li>';
	}

	echo '<li><a href="' . esc_url( home_url( '/about/' ) ) . '">' . esc_html__( 'About', 'swapnaarthub' ) . '</a></li>';
	echo '<li><a href="' . esc_url( home_url( '/contact/' ) ) . '">' . esc_html__( 'Contact', 'swapnaarthub' ) . '</a></li>';
	echo '</ul>';
}
