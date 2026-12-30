<?php
/**
 * Homepage template.
 *
 * @package SwapnaArtHub
 */

get_header();

$hero_image      = sah_hero_image_url();
$hero_heading    = get_theme_mod( 'sah_hero_heading', __( 'Handcrafted Mandala Art', 'swapnaarthub' ) );
$hero_subheading = get_theme_mod( 'sah_hero_subheading', __( 'Original mandala artwork, each piece a unique meditation in line and form.', 'swapnaarthub' ) );
$hero_cta_text   = get_theme_mod( 'sah_hero_cta_text', __( 'View Gallery', 'swapnaarthub' ) );
$hero_cta_url    = get_theme_mod( 'sah_hero_cta_url', home_url( '/gallery/' ) );
$hero_cta2_text  = get_theme_mod( 'sah_hero_cta2_text', __( 'Shop Artwork', 'swapnaarthub' ) );
$hero_cta2_url   = get_theme_mod( 'sah_hero_cta2_url', '' );

if ( empty( $hero_cta2_url ) && function_exists( 'wc_get_page_permalink' ) ) {
	$hero_cta2_url = wc_get_page_permalink( 'shop' );
}
if ( empty( $hero_cta2_url ) ) {
	$hero_cta2_url = home_url( '/shop/' );
}

$show_featured  = get_theme_mod( 'sah_show_featured', true );
$show_about     = get_theme_mod( 'sah_show_about', true );
$show_instagram = get_theme_mod( 'sah_show_instagram', true );
$artist_name    = get_theme_mod( 'sah_artist_name', __( 'Swapna', 'swapnaarthub' ) );
$about_bio      = get_theme_mod( 'sah_about_bio', __( 'Swapna is a passionate mandala artist whose intricate geometric patterns blend traditional symbolism with contemporary aesthetics. Each piece is handcrafted with love, patience, and an unwavering attention to detail.', 'swapnaarthub' ) );
$about_image_id = get_theme_mod( 'sah_about_image', '' );
$instagram_url  = get_theme_mod( 'sah_instagram_url', '' );
?>

<main id="main-content" class="site-main home-page">

	<!-- =====================================================================
	     HERO SECTION
	     ================================================================== -->
	<section class="sah-hero" aria-label="<?php esc_attr_e( 'Hero', 'swapnaarthub' ); ?>"
		<?php if ( $hero_image ) : ?>
			style="--sah-hero-bg: url('<?php echo esc_url( $hero_image ); ?>')"
		<?php endif; ?>>
		<div class="sah-hero__overlay" aria-hidden="true"></div>
		<div class="sah-hero__content sah-animate-in">
			<span class="sah-hero__eyebrow"><?php esc_html_e( 'Original Handmade Art', 'swapnaarthub' ); ?></span>
			<h1 class="sah-hero__heading"><?php echo esc_html( $hero_heading ); ?></h1>
			<?php if ( $hero_subheading ) : ?>
				<p class="sah-hero__subheading"><?php echo esc_html( $hero_subheading ); ?></p>
			<?php endif; ?>
			<div class="sah-hero__ctas">
				<?php if ( $hero_cta_text && $hero_cta_url ) : ?>
					<a href="<?php echo esc_url( $hero_cta_url ); ?>" class="sah-btn sah-btn--light sah-btn--lg">
						<?php echo esc_html( $hero_cta_text ); ?>
					</a>
				<?php endif; ?>
				<?php if ( $hero_cta2_text && $hero_cta2_url ) : ?>
					<a href="<?php echo esc_url( $hero_cta2_url ); ?>" class="sah-btn sah-btn--outline-light sah-btn--lg">
						<?php echo esc_html( $hero_cta2_text ); ?>
					</a>
				<?php endif; ?>
			</div>
		</div>
		<!-- Scroll indicator -->
		<div class="sah-hero__scroll-indicator" aria-hidden="true">
			<span class="sah-hero__scroll-line"></span>
			<span class="sah-hero__scroll-label"><?php esc_html_e( 'Scroll', 'swapnaarthub' ); ?></span>
		</div>
	</section>

	<!-- =====================================================================
	     INTRO SECTION
	     ================================================================== -->
	<section class="sah-intro sah-section" aria-label="<?php esc_attr_e( 'Welcome', 'swapnaarthub' ); ?>">
		<div class="sah-container">
			<div class="sah-intro__grid">
				<div class="sah-intro__quote-col">
					<blockquote class="sah-intro__quote">
						<?php esc_html_e( 'Art is the language of the soul, spoken through pattern, symmetry, and silence.', 'swapnaarthub' ); ?>
					</blockquote>
				</div>
				<div class="sah-intro__text-col">
					<span class="eyebrow"><?php esc_html_e( 'Welcome', 'swapnaarthub' ); ?></span>
					<h2 class="sah-intro__heading"><?php esc_html_e( 'Welcome to Swapna Art Hub', 'swapnaarthub' ); ?></h2>
					<p><?php echo esc_html( wp_trim_words( $about_bio, 40, '...' ) ); ?></p>
					<a href="<?php echo esc_url( home_url( '/about/' ) ); ?>" class="sah-btn sah-btn--secondary">
						<?php esc_html_e( 'Meet the Artist', 'swapnaarthub' ); ?>
					</a>
				</div>
			</div>
		</div>
	</section>

	<!-- =====================================================================
	     FEATURED ARTWORK
	     ================================================================== -->
	<?php if ( $show_featured && class_exists( 'WooCommerce' ) ) :
		$featured_query = sah_get_featured_products( 3 );
		if ( $featured_query->have_posts() ) :
	?>
	<section class="sah-featured sah-section sah-bg-alt" aria-label="<?php esc_attr_e( 'Featured Artwork', 'swapnaarthub' ); ?>">
		<div class="sah-container">
			<div class="sah-section-heading sah-animate" data-animate="fade-up">
				<span class="eyebrow"><?php esc_html_e( 'Curated Collection', 'swapnaarthub' ); ?></span>
				<h2><?php esc_html_e( 'Featured Artwork', 'swapnaarthub' ); ?></h2>
				<p><?php esc_html_e( 'A selection of original works, each a meditation in symmetry and form.', 'swapnaarthub' ); ?></p>
			</div>

			<div class="sah-artwork-grid sah-artwork-grid--3">
				<?php while ( $featured_query->have_posts() ) : $featured_query->the_post(); ?>
					<?php
					$product_id  = get_the_ID();
					$product     = wc_get_product( $product_id );
					$is_sold     = sah_is_sold( $product_id );
					$thumb_id    = get_post_thumbnail_id( $product_id );
					$thumb_url   = $thumb_id ? wp_get_attachment_image_url( $thumb_id, 'artwork-thumbnail' ) : '';
					$thumb_alt   = $thumb_id ? get_post_meta( $thumb_id, '_wp_attachment_image_alt', true ) : get_the_title();
					?>
					<article class="sah-artwork-card<?php echo $is_sold ? ' sah-artwork-card--sold' : ''; ?> sah-animate" data-animate="fade-up">
						<a href="<?php the_permalink(); ?>" class="sah-artwork-card__image-link" tabindex="-1" aria-hidden="true">
							<div class="sah-artwork-card__image-wrap">
								<?php if ( $thumb_url ) : ?>
									<img
										src="<?php echo esc_url( $thumb_url ); ?>"
										alt="<?php echo esc_attr( $thumb_alt ); ?>"
										class="sah-artwork-card__image"
										loading="lazy"
										width="600"
										height="600"
									>
								<?php else : ?>
									<div class="sah-artwork-card__image-placeholder" aria-hidden="true"></div>
								<?php endif; ?>
								<?php if ( $is_sold ) : ?>
									<?php echo wp_kses_post( sah_artwork_sold_badge() ); ?>
								<?php endif; ?>
							</div>
						</a>
						<div class="sah-artwork-card__body">
							<h3 class="sah-artwork-card__title">
								<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
							</h3>
							<?php if ( $product && ! $is_sold ) : ?>
								<div class="sah-artwork-card__price">
									<?php echo $product->get_price_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								</div>
							<?php endif; ?>
							<a href="<?php the_permalink(); ?>" class="sah-artwork-card__link">
								<?php esc_html_e( 'View Artwork', 'swapnaarthub' ); ?>
								<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
							</a>
						</div>
					</article>
				<?php endwhile; wp_reset_postdata(); ?>
			</div>

			<div class="sah-featured__cta">
				<a href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>" class="sah-btn sah-btn--primary">
					<?php esc_html_e( 'View All Artwork', 'swapnaarthub' ); ?>
				</a>
			</div>
		</div>
	</section>
	<?php endif; endif; ?>

	<!-- =====================================================================
	     GALLERY PREVIEW
	     ================================================================== -->
	<?php if ( class_exists( 'WooCommerce' ) ) :
		$gallery_args = array(
			'post_type'      => 'product',
			'posts_per_page' => 6,
			'orderby'        => 'date',
			'order'          => 'DESC',
			'no_found_rows'  => true,
		);
		$gallery_query = new WP_Query( $gallery_args );

		if ( $gallery_query->have_posts() ) :
	?>
	<section class="sah-gallery-preview sah-section" aria-label="<?php esc_attr_e( 'Gallery Preview', 'swapnaarthub' ); ?>">
		<div class="sah-container">
			<div class="sah-section-heading sah-animate" data-animate="fade-up">
				<span class="eyebrow"><?php esc_html_e( 'The Collection', 'swapnaarthub' ); ?></span>
				<h2><?php esc_html_e( 'Explore the Gallery', 'swapnaarthub' ); ?></h2>
			</div>

			<div class="sah-gallery-grid">
				<?php $i = 0; while ( $gallery_query->have_posts() ) : $gallery_query->the_post(); $i++; ?>
					<?php
					$gal_id      = get_the_ID();
					$gal_product = wc_get_product( $gal_id );
					$gal_sold    = sah_is_sold( $gal_id );
					$gal_thumb   = get_post_thumbnail_id( $gal_id );
					$gal_url     = $gal_thumb ? wp_get_attachment_image_url( $gal_thumb, 'artwork-thumbnail' ) : '';
					$gal_alt     = $gal_thumb ? get_post_meta( $gal_thumb, '_wp_attachment_image_alt', true ) : get_the_title();
					$gal_class   = 'sah-gallery-item';
					if ( $i % 3 === 1 ) $gal_class .= ' sah-gallery-item--tall';
					?>
					<a href="<?php the_permalink(); ?>" class="<?php echo esc_attr( $gal_class ); ?>" aria-label="<?php echo esc_attr( get_the_title() ); ?>">
						<div class="sah-gallery-item__image-wrap">
							<?php if ( $gal_url ) : ?>
								<img
									src="<?php echo esc_url( $gal_url ); ?>"
									alt="<?php echo esc_attr( $gal_alt ); ?>"
									loading="lazy"
									width="600"
									height="600"
								>
							<?php else : ?>
								<div class="sah-gallery-item__placeholder" aria-hidden="true"></div>
							<?php endif; ?>
						</div>
						<div class="sah-gallery-item__overlay">
							<span class="sah-gallery-item__title"><?php the_title(); ?></span>
							<?php if ( $gal_sold ) : ?>
								<?php echo wp_kses_post( sah_artwork_sold_badge() ); ?>
							<?php elseif ( $gal_product ) : ?>
								<span class="sah-gallery-item__price"><?php echo $gal_product->get_price_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
							<?php endif; ?>
						</div>
					</a>
				<?php endwhile; wp_reset_postdata(); ?>
			</div>

			<div class="sah-gallery-preview__cta">
				<a href="<?php echo esc_url( home_url( '/gallery/' ) ); ?>" class="sah-btn sah-btn--secondary">
					<?php esc_html_e( 'Browse Full Gallery', 'swapnaarthub' ); ?>
				</a>
			</div>
		</div>
	</section>
	<?php endif; endif; ?>

	<!-- =====================================================================
	     ABOUT PREVIEW
	     ================================================================== -->
	<?php if ( $show_about ) : ?>
	<section class="sah-about-preview sah-section sah-bg-alt" aria-label="<?php esc_attr_e( 'About the Artist', 'swapnaarthub' ); ?>">
		<div class="sah-container">
			<div class="sah-about-preview__grid">
				<div class="sah-about-preview__image-col sah-animate" data-animate="fade-right">
					<?php if ( $about_image_id ) : ?>
						<?php echo wp_get_attachment_image( $about_image_id, 'artwork-medium', false, array( 'class' => 'sah-about-preview__image', 'alt' => esc_attr( $artist_name ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php else : ?>
						<div class="sah-about-preview__image-placeholder" aria-hidden="true">
							<svg xmlns="http://www.w3.org/2000/svg" width="80" height="80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1" aria-hidden="true">
								<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>
							</svg>
						</div>
					<?php endif; ?>
				</div>
				<div class="sah-about-preview__content sah-animate" data-animate="fade-left">
					<span class="eyebrow"><?php esc_html_e( 'The Artist', 'swapnaarthub' ); ?></span>
					<h2 class="sah-about-preview__name"><?php echo esc_html( $artist_name ); ?></h2>
					<p class="sah-about-preview__bio"><?php echo esc_html( $about_bio ); ?></p>
					<a href="<?php echo esc_url( home_url( '/about/' ) ); ?>" class="sah-btn sah-btn--primary">
						<?php esc_html_e( 'Meet the Artist', 'swapnaarthub' ); ?>
					</a>
				</div>
			</div>
		</div>
	</section>
	<?php endif; ?>

	<!-- =====================================================================
	     INSTAGRAM SECTION
	     ================================================================== -->
	<?php if ( $show_instagram ) : ?>
	<section class="sah-instagram sah-section" aria-label="<?php esc_attr_e( 'Instagram', 'swapnaarthub' ); ?>">
		<div class="sah-container">
			<div class="sah-section-heading sah-animate" data-animate="fade-up">
				<span class="eyebrow"><?php esc_html_e( 'Studio Life', 'swapnaarthub' ); ?></span>
				<h2>
					<?php
					$ig_handle = $instagram_url ? '@' . ltrim( basename( rtrim( $instagram_url, '/' ) ), '@' ) : '@SwapnaArtHub';
					printf(
						/* translators: %s: Instagram handle */
						esc_html__( 'Follow on Instagram %s', 'swapnaarthub' ),
						'<span class="sah-instagram__handle">' . esc_html( $ig_handle ) . '</span>'
					);
					?>
				</h2>
			</div>

			<div class="sah-instagram-grid">
				<?php for ( $i = 1; $i <= 6; $i++ ) :
					$ig_img_id  = get_theme_mod( 'sah_instagram_image_' . $i, '' );
					$ig_img_url = $ig_img_id ? wp_get_attachment_image_url( $ig_img_id, 'artwork-thumbnail' ) : '';
					$ig_img_alt = $ig_img_id ? get_post_meta( $ig_img_id, '_wp_attachment_image_alt', true ) : '';
					?>
					<div class="sah-instagram-tile">
						<?php if ( $ig_img_url ) : ?>
							<?php if ( $instagram_url ) : ?>
								<a href="<?php echo esc_url( $instagram_url ); ?>"
								   class="sah-instagram-tile__link"
								   target="_blank"
								   rel="noopener noreferrer"
								   aria-label="<?php esc_attr_e( 'View on Instagram', 'swapnaarthub' ); ?>">
									<img src="<?php echo esc_url( $ig_img_url ); ?>" alt="<?php echo esc_attr( $ig_img_alt ); ?>" loading="lazy" width="300" height="300">
									<div class="sah-instagram-tile__hover" aria-hidden="true">
										<svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="2" width="20" height="20" rx="5" ry="5"/><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/></svg>
									</div>
								</a>
							<?php else : ?>
								<img src="<?php echo esc_url( $ig_img_url ); ?>" alt="<?php echo esc_attr( $ig_img_alt ); ?>" loading="lazy" width="300" height="300">
							<?php endif; ?>
						<?php else : ?>
							<div class="sah-instagram-tile__placeholder" aria-hidden="true">
								<svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1" aria-hidden="true"><rect x="2" y="2" width="20" height="20" rx="5" ry="5"/><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/></svg>
								<span><?php esc_html_e( 'Add image in Customizer', 'swapnaarthub' ); ?></span>
							</div>
						<?php endif; ?>
					</div>
				<?php endfor; ?>
			</div>

			<?php if ( $instagram_url ) : ?>
				<div class="sah-instagram__cta">
					<a href="<?php echo esc_url( $instagram_url ); ?>"
					   class="sah-btn sah-btn--secondary"
					   target="_blank"
					   rel="noopener noreferrer">
						<?php esc_html_e( 'View Instagram Profile', 'swapnaarthub' ); ?>
					</a>
				</div>
			<?php endif; ?>
		</div>
	</section>
	<?php endif; ?>

	<!-- =====================================================================
	     COMMISSION CTA SECTION
	     ================================================================== -->
	<section class="sah-cta sah-section" aria-label="<?php esc_attr_e( 'Commission a piece', 'swapnaarthub' ); ?>">
		<div class="sah-container">
			<div class="sah-cta__inner sah-animate" data-animate="fade-up">
				<span class="eyebrow"><?php esc_html_e( 'Bespoke Artwork', 'swapnaarthub' ); ?></span>
				<h2 class="sah-cta__heading"><?php esc_html_e( 'Commission a Piece', 'swapnaarthub' ); ?></h2>
				<p class="sah-cta__text">
					<?php esc_html_e( 'Have something specific in mind? Every commission is a collaboration. Share your vision and I will craft a one-of-a-kind mandala artwork made just for you.', 'swapnaarthub' ); ?>
				</p>
				<a href="<?php echo esc_url( home_url( '/contact/' ) ); ?>" class="sah-btn sah-btn--primary sah-btn--lg">
					<?php esc_html_e( 'Get in Touch', 'swapnaarthub' ); ?>
				</a>
			</div>
		</div>
	</section>

</main>

<?php get_footer(); ?>
