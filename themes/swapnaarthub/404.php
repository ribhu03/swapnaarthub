<?php
/**
 * 404 Not Found template.
 *
 * @package SwapnaArtHub
 */

get_header();
?>

<main id="main-content" class="site-main sah-404-page">
	<div class="sah-container">
		<div class="sah-404__inner">
			<!-- Decorative mandala SVG -->
			<div class="sah-404__artwork" aria-hidden="true">
				<svg viewBox="0 0 200 200" xmlns="http://www.w3.org/2000/svg" class="sah-404__mandala" aria-hidden="true">
					<circle cx="100" cy="100" r="90" fill="none" stroke="#E5E0D8" stroke-width="1"/>
					<circle cx="100" cy="100" r="70" fill="none" stroke="#E5E0D8" stroke-width="1"/>
					<circle cx="100" cy="100" r="50" fill="none" stroke="#C8A26A" stroke-width="1.5"/>
					<circle cx="100" cy="100" r="30" fill="none" stroke="#E5E0D8" stroke-width="1"/>
					<circle cx="100" cy="100" r="10" fill="#C8A26A" opacity="0.3"/>
					<?php
					for ( $angle = 0; $angle < 360; $angle += 30 ) :
						$rad = $angle * M_PI / 180;
						$x1 = round( 100 + 50 * cos( $rad ), 2 );
						$y1 = round( 100 + 50 * sin( $rad ), 2 );
						$x2 = round( 100 + 90 * cos( $rad ), 2 );
						$y2 = round( 100 + 90 * sin( $rad ), 2 );
						echo '<line x1="' . esc_attr( $x1 ) . '" y1="' . esc_attr( $y1 ) . '" x2="' . esc_attr( $x2 ) . '" y2="' . esc_attr( $y2 ) . '" stroke="#E5E0D8" stroke-width="0.75"/>';
					endfor;
					?>
					<?php
					for ( $angle = 0; $angle < 360; $angle += 45 ) :
						$rad = $angle * M_PI / 180;
						$cx  = round( 100 + 70 * cos( $rad ), 2 );
						$cy  = round( 100 + 70 * sin( $rad ), 2 );
						echo '<circle cx="' . esc_attr( $cx ) . '" cy="' . esc_attr( $cy ) . '" r="4" fill="none" stroke="#C8A26A" stroke-width="1"/>';
					endfor;
					?>
				</svg>
				<span class="sah-404__number" aria-hidden="true">404</span>
			</div>

			<div class="sah-404__content">
				<h1 class="sah-404__title"><?php esc_html_e( 'Page Not Found', 'swapnaarthub' ); ?></h1>
				<p class="sah-404__description">
					<?php esc_html_e( 'It seems this piece has wandered off. Perhaps it found a new home, or perhaps the path you followed led somewhere unexpected.', 'swapnaarthub' ); ?>
				</p>

				<div class="sah-404__actions">
					<?php if ( function_exists( 'wc_get_page_permalink' ) ) : ?>
						<a href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>" class="sah-btn sah-btn--primary">
							<?php esc_html_e( 'Browse the Gallery', 'swapnaarthub' ); ?>
						</a>
					<?php endif; ?>
					<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="sah-btn sah-btn--secondary">
						<?php esc_html_e( 'Return Home', 'swapnaarthub' ); ?>
					</a>
				</div>

				<div class="sah-404__search">
					<p><?php esc_html_e( 'Or try searching for what you need:', 'swapnaarthub' ); ?></p>
					<form role="search" method="get" class="sah-search-form" action="<?php echo esc_url( home_url( '/' ) ); ?>">
						<label for="404-search" class="screen-reader-text"><?php esc_html_e( 'Search for:', 'swapnaarthub' ); ?></label>
						<input
							type="search"
							id="404-search"
							class="sah-search-form__input"
							placeholder="<?php esc_attr_e( 'Search artwork...', 'swapnaarthub' ); ?>"
							name="s"
						>
						<button type="submit" class="sah-search-form__submit">
							<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
								<circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
							</svg>
							<span class="screen-reader-text"><?php esc_html_e( 'Search', 'swapnaarthub' ); ?></span>
						</button>
					</form>
				</div>
			</div>

		</div>
	</div>
</main>

<?php get_footer(); ?>
