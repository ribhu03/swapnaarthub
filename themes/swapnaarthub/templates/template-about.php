<?php
/**
 * Template Name: About
 *
 * Artist biography and story template.
 *
 * @package SwapnaArtHub
 */

get_header();

$artist_name   = get_theme_mod( 'sah_artist_name', __( 'Swapna', 'swapnaarthub' ) );
$about_bio     = get_theme_mod( 'sah_about_bio', '' );
$about_img_id  = get_theme_mod( 'sah_about_image', '' );
?>

<main id="main-content" class="site-main sah-about-page">

	<?php while ( have_posts() ) : the_post(); ?>

	<!-- Page Header -->
	<?php if ( has_post_thumbnail() ) : ?>
		<div class="sah-page-hero">
			<div class="sah-page-hero__image-wrap">
				<?php the_post_thumbnail( 'artwork-hero', array( 'alt' => get_the_title() ) ); ?>
			</div>
			<div class="sah-page-hero__overlay" aria-hidden="true"></div>
			<div class="sah-container sah-page-hero__content">
				<span class="eyebrow" style="color: rgba(255,255,255,0.8)"><?php esc_html_e( 'The Artist', 'swapnaarthub' ); ?></span>
				<h1 class="sah-page-hero__title"><?php the_title(); ?></h1>
			</div>
		</div>
	<?php else : ?>
		<div class="sah-page-header">
			<div class="sah-container">
				<?php sah_breadcrumb(); ?>
				<span class="eyebrow"><?php esc_html_e( 'The Story', 'swapnaarthub' ); ?></span>
				<h1 class="sah-page-header__title"><?php the_title(); ?></h1>
			</div>
		</div>
	<?php endif; ?>

	<!-- Biography Section -->
	<section class="sah-about-bio sah-section" aria-label="<?php esc_attr_e( 'Artist biography', 'swapnaarthub' ); ?>">
		<div class="sah-container">
			<div class="sah-about-bio__grid">

				<div class="sah-about-bio__image-col sah-animate" data-animate="fade-right">
					<?php if ( $about_img_id ) : ?>
						<?php echo wp_get_attachment_image( $about_img_id, 'artwork-medium', false, array( 'class' => 'sah-about-bio__image', 'alt' => esc_attr( $artist_name ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php elseif ( has_post_thumbnail() ) : ?>
						<?php the_post_thumbnail( 'artwork-medium', array( 'class' => 'sah-about-bio__image', 'alt' => esc_attr( $artist_name ) ) ); ?>
					<?php else : ?>
						<div class="sah-about-bio__image-placeholder" aria-hidden="true"></div>
					<?php endif; ?>
				</div>

				<div class="sah-about-bio__content sah-animate" data-animate="fade-left">
					<span class="eyebrow"><?php esc_html_e( 'Biography', 'swapnaarthub' ); ?></span>
					<h2 class="sah-about-bio__name"><?php echo esc_html( $artist_name ); ?></h2>

					<?php if ( $about_bio ) : ?>
						<div class="sah-about-bio__text">
							<?php echo wp_kses_post( wpautop( $about_bio ) ); ?>
						</div>
					<?php endif; ?>

					<?php
					$social_links = sah_get_social_links();
					if ( ! empty( $social_links ) ) :
					?>
						<div class="sah-about-bio__social">
							<?php foreach ( $social_links as $platform => $link ) : ?>
								<a href="<?php echo esc_url( $link['url'] ); ?>"
								   class="sah-about-bio__social-link"
								   aria-label="<?php echo esc_attr( $link['label'] ); ?>"
								   target="_blank"
								   rel="noopener noreferrer">
									<?php sah_social_icon( $platform ); ?>
									<?php echo esc_html( $link['label'] ); ?>
								</a>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
				</div>
			</div>
		</div>
	</section>

	<!-- Story Section (from page content) -->
	<?php if ( get_the_content() ) : ?>
	<section class="sah-about-story sah-section sah-bg-alt" aria-label="<?php esc_attr_e( 'Artist story', 'swapnaarthub' ); ?>">
		<div class="sah-container sah-container--narrow">
			<div class="sah-section-heading">
				<span class="eyebrow"><?php esc_html_e( 'The Journey', 'swapnaarthub' ); ?></span>
				<h2><?php esc_html_e( 'My Story', 'swapnaarthub' ); ?></h2>
			</div>
			<div class="entry-content sah-about-story__content">
				<?php the_content(); ?>
			</div>
		</div>
	</section>
	<?php endif; ?>

	<!-- Process Section -->
	<section class="sah-about-process sah-section" aria-label="<?php esc_attr_e( 'Artistic process', 'swapnaarthub' ); ?>">
		<div class="sah-container">
			<div class="sah-section-heading sah-animate" data-animate="fade-up">
				<span class="eyebrow"><?php esc_html_e( 'Craft', 'swapnaarthub' ); ?></span>
				<h2><?php esc_html_e( 'The Process', 'swapnaarthub' ); ?></h2>
				<p><?php esc_html_e( 'Each artwork begins with silence and a single dot.', 'swapnaarthub' ); ?></p>
			</div>

			<div class="sah-process-steps">
				<?php
				$steps = array(
					array(
						'number' => '01',
						'title'  => __( 'Intention', 'swapnaarthub' ),
						'desc'   => __( 'Every mandala begins with an intention – a theme, a feeling, or a moment of stillness. The first mark is always the center.', 'swapnaarthub' ),
					),
					array(
						'number' => '02',
						'title'  => __( 'Structure', 'swapnaarthub' ),
						'desc'   => __( 'Using compass and ruler, the foundational geometry is laid. Circles and grids form the invisible architecture beneath each design.', 'swapnaarthub' ),
					),
					array(
						'number' => '03',
						'title'  => __( 'Detail', 'swapnaarthub' ),
						'desc'   => __( 'Working from center outward, each layer of pattern is drawn freehand in archival ink. Hours of focused, meditative work.', 'swapnaarthub' ),
					),
					array(
						'number' => '04',
						'title'  => __( 'Completion', 'swapnaarthub' ),
						'desc'   => __( 'The final artwork is signed, documented, and carefully packaged. Ready to bring calm and beauty to its new home.', 'swapnaarthub' ),
					),
				);
				foreach ( $steps as $step ) :
				?>
					<div class="sah-process-step sah-animate" data-animate="fade-up">
						<span class="sah-process-step__number"><?php echo esc_html( $step['number'] ); ?></span>
						<h3 class="sah-process-step__title"><?php echo esc_html( $step['title'] ); ?></h3>
						<p class="sah-process-step__desc"><?php echo esc_html( $step['desc'] ); ?></p>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
	</section>

	<!-- Awards / Exhibitions Section -->
	<section class="sah-about-exhibitions sah-section sah-bg-alt" aria-label="<?php esc_attr_e( 'Exhibitions', 'swapnaarthub' ); ?>">
		<div class="sah-container sah-container--narrow">
			<div class="sah-section-heading sah-animate" data-animate="fade-up">
				<span class="eyebrow"><?php esc_html_e( 'Recognition', 'swapnaarthub' ); ?></span>
				<h2><?php esc_html_e( 'Exhibitions & Awards', 'swapnaarthub' ); ?></h2>
			</div>

			<div class="sah-exhibitions-list">
				<?php
				// Placeholder exhibitions – admin can update this via page content above.
				$exhibitions = array(
					array(
						'year'  => '2024',
						'title' => __( 'Solo Exhibition – The Mandala Within', 'swapnaarthub' ),
						'venue' => __( 'Local Art Gallery', 'swapnaarthub' ),
					),
					array(
						'year'  => '2023',
						'title' => __( 'Group Show – Sacred Geometry', 'swapnaarthub' ),
						'venue' => __( 'Community Arts Centre', 'swapnaarthub' ),
					),
					array(
						'year'  => '2022',
						'title' => __( 'Online Exhibition – Meditative Art', 'swapnaarthub' ),
						'venue' => __( 'Instagram / Online', 'swapnaarthub' ),
					),
				);
				foreach ( $exhibitions as $exhibition ) :
				?>
					<div class="sah-exhibition-item">
						<span class="sah-exhibition-item__year"><?php echo esc_html( $exhibition['year'] ); ?></span>
						<div class="sah-exhibition-item__details">
							<h4 class="sah-exhibition-item__title"><?php echo esc_html( $exhibition['title'] ); ?></h4>
							<span class="sah-exhibition-item__venue"><?php echo esc_html( $exhibition['venue'] ); ?></span>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
	</section>

	<!-- Contact CTA -->
	<section class="sah-cta sah-section" aria-label="<?php esc_attr_e( 'Commission a piece', 'swapnaarthub' ); ?>">
		<div class="sah-container">
			<div class="sah-cta__inner sah-animate" data-animate="fade-up">
				<span class="eyebrow"><?php esc_html_e( 'Work Together', 'swapnaarthub' ); ?></span>
				<h2 class="sah-cta__heading"><?php esc_html_e( 'Commission Your Artwork', 'swapnaarthub' ); ?></h2>
				<p class="sah-cta__text">
					<?php esc_html_e( 'Interested in a custom piece made just for you? Get in touch to discuss your vision.', 'swapnaarthub' ); ?>
				</p>
				<a href="<?php echo esc_url( home_url( '/contact/' ) ); ?>" class="sah-btn sah-btn--primary sah-btn--lg">
					<?php esc_html_e( 'Start a Conversation', 'swapnaarthub' ); ?>
				</a>
			</div>
		</div>
	</section>

	<?php endwhile; ?>

</main>

<?php get_footer(); ?>
