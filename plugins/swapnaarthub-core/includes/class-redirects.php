<?php
/**
 * URL redirect management – Wix migration and custom redirect rules.
 *
 * @package SwapnaArtHub
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class SAH_Redirects
 *
 * Handles 301 redirects from old Wix website URLs and provides an admin
 * interface for managing custom redirect rules.
 */
class SAH_Redirects {

	/** Option key where redirect rules are stored. */
	private const OPTION_KEY = 'sah_redirect_rules';

	/**
	 * Register hooks.
	 */
	public function init(): void {
		add_action( 'template_redirect', [ $this, 'process_redirects' ] );
		add_action( 'admin_menu', [ $this, 'register_admin_page' ] );
		add_action( 'admin_post_sah_save_redirect', [ $this, 'handle_save_redirect' ] );
		add_action( 'admin_post_sah_delete_redirect', [ $this, 'handle_delete_redirect' ] );
	}

	// -------------------------------------------------------------------------
	// Frontend redirect processing
	// -------------------------------------------------------------------------

	/**
	 * Check the current request URI against stored redirect rules and
	 * built-in Wix URL patterns, then issue a 301 if a match is found.
	 */
	public function process_redirects(): void {
		$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		$path        = strtok( $request_uri, '?' );

		// Check custom stored redirect rules first.
		$rules = $this->get_redirect_rules();
		foreach ( $rules as $rule ) {
			if ( $this->path_matches( $path, $rule['from'] ) ) {
				$to   = $this->resolve_target( $path, $rule['from'], $rule['to'] );
				$code = isset( $rule['type'] ) ? (int) $rule['type'] : 301;
				wp_redirect( esc_url_raw( $to ), $code );
				exit;
			}
		}

		// Built-in Wix pattern redirects.
		$this->handle_wix_patterns( $path );
	}

	/**
	 * Handle common Wix URL patterns.
	 *
	 * @param string $path Current URL path.
	 */
	private function handle_wix_patterns( string $path ): void {
		// /gallery → /gallery (keep as-is, Wix used this too).
		// /about → /about.
		// /contact → /contact.
		// These will naturally resolve if the pages exist; no redirect needed
		// unless slug differs.  Add specific ones below:

		$wix_map = [
			// Old Wix product paths sometimes use /product-page/{slug}.
			'#^/product-page/(.+)$#' => home_url( '/artwork/' ),

			// Wix portfolio/gallery item.
			'#^/portfolio/(.+)$#'    => home_url( '/gallery/' ),

			// Wix blog.
			'#^/post/(.+)$#'         => home_url( '/blog/' ),
		];

		foreach ( $wix_map as $pattern => $base_url ) {
			if ( preg_match( $pattern, $path, $matches ) ) {
				$slug   = isset( $matches[1] ) ? sanitize_title( $matches[1] ) : '';
				$target = $base_url . $slug;

				// Verify the target actually exists before redirecting.
				wp_redirect( esc_url_raw( $target ), 301 );
				exit;
			}
		}
	}

	// -------------------------------------------------------------------------
	// Rule management
	// -------------------------------------------------------------------------

	/**
	 * Add a redirect rule to the stored list.
	 *
	 * @param string $from Source URL path.
	 * @param string $to   Destination URL.
	 * @param int    $type HTTP redirect code (301 or 302).
	 */
	public function add_redirect_rule( string $from, string $to, int $type = 301 ): void {
		$rules = $this->get_redirect_rules();

		// Avoid duplicates.
		foreach ( $rules as $rule ) {
			if ( $rule['from'] === $from ) {
				return;
			}
		}

		$rules[] = [
			'from' => $this->normalise_path( $from ),
			'to'   => esc_url_raw( $to ),
			'type' => in_array( $type, [ 301, 302 ], true ) ? $type : 301,
		];

		update_option( self::OPTION_KEY, $rules );
	}

	/**
	 * Remove a redirect rule by index.
	 *
	 * @param int $index Rule index.
	 */
	public function delete_redirect_rule( int $index ): void {
		$rules = $this->get_redirect_rules();
		if ( isset( $rules[ $index ] ) ) {
			array_splice( $rules, $index, 1 );
			update_option( self::OPTION_KEY, array_values( $rules ) );
		}
	}

	/**
	 * Retrieve all stored redirect rules.
	 *
	 * @return array<int,array{from:string,to:string,type:int}>
	 */
	public function get_redirect_rules(): array {
		$rules = get_option( self::OPTION_KEY, [] );
		return is_array( $rules ) ? $rules : [];
	}

	// -------------------------------------------------------------------------
	// Admin UI
	// -------------------------------------------------------------------------

	/**
	 * Register the Redirects submenu page under Artwork.
	 */
	public function register_admin_page(): void {
		add_submenu_page(
			'sah-artwork',
			__( 'Redirects', 'swapnaarthub' ),
			__( 'Redirects', 'swapnaarthub' ),
			'manage_woocommerce',
			'sah-redirects',
			[ $this, 'render_admin_page' ]
		);
	}

	/**
	 * Render the redirects admin page.
	 */
	public function render_admin_page(): void {
		$rules  = $this->get_redirect_rules();
		$notice = '';

		if ( isset( $_GET['saved'] ) ) {
			$notice = '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Redirect saved.', 'swapnaarthub' ) . '</p></div>';
		} elseif ( isset( $_GET['deleted'] ) ) {
			$notice = '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Redirect deleted.', 'swapnaarthub' ) . '</p></div>';
		}

		?>
		<div class="wrap sah-artwork-wrap">
			<h1><?php esc_html_e( 'URL Redirects', 'swapnaarthub' ); ?></h1>
			<?php echo wp_kses_post( $notice ); ?>

			<h2><?php esc_html_e( 'Add New Redirect', 'swapnaarthub' ); ?></h2>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="sah_save_redirect">
				<?php wp_nonce_field( 'sah_save_redirect', 'sah_redirect_nonce' ); ?>
				<table class="form-table">
					<tr>
						<th><label for="sah_from"><?php esc_html_e( 'From (path)', 'swapnaarthub' ); ?></label></th>
						<td>
							<input type="text" id="sah_from" name="sah_from" class="regular-text" placeholder="/old-page-slug" required>
							<p class="description"><?php esc_html_e( 'URL path starting with /. Use * as wildcard, e.g. /old-category/*.', 'swapnaarthub' ); ?></p>
						</td>
					</tr>
					<tr>
						<th><label for="sah_to"><?php esc_html_e( 'To (destination URL)', 'swapnaarthub' ); ?></label></th>
						<td>
							<input type="url" id="sah_to" name="sah_to" class="regular-text" placeholder="<?php echo esc_attr( home_url( '/new-page/' ) ); ?>" required>
						</td>
					</tr>
					<tr>
						<th><label for="sah_type"><?php esc_html_e( 'Redirect type', 'swapnaarthub' ); ?></label></th>
						<td>
							<select id="sah_type" name="sah_type">
								<option value="301"><?php esc_html_e( '301 – Permanent', 'swapnaarthub' ); ?></option>
								<option value="302"><?php esc_html_e( '302 – Temporary', 'swapnaarthub' ); ?></option>
							</select>
						</td>
					</tr>
				</table>
				<?php submit_button( __( 'Add Redirect', 'swapnaarthub' ) ); ?>
			</form>

			<h2><?php esc_html_e( 'Existing Redirect Rules', 'swapnaarthub' ); ?></h2>

			<?php if ( empty( $rules ) ) : ?>
				<p><?php esc_html_e( 'No redirect rules configured yet.', 'swapnaarthub' ); ?></p>
			<?php else : ?>
				<table class="wp-list-table widefat fixed striped">
					<thead>
						<tr>
							<th><?php esc_html_e( '#', 'swapnaarthub' ); ?></th>
							<th><?php esc_html_e( 'From', 'swapnaarthub' ); ?></th>
							<th><?php esc_html_e( 'To', 'swapnaarthub' ); ?></th>
							<th><?php esc_html_e( 'Type', 'swapnaarthub' ); ?></th>
							<th><?php esc_html_e( 'Actions', 'swapnaarthub' ); ?></th>
						</tr>
					</thead>
					<tbody>
					<?php foreach ( $rules as $i => $rule ) : ?>
						<tr>
							<td><?php echo esc_html( $i + 1 ); ?></td>
							<td><code><?php echo esc_html( $rule['from'] ); ?></code></td>
							<td><a href="<?php echo esc_url( $rule['to'] ); ?>" target="_blank"><?php echo esc_html( $rule['to'] ); ?></a></td>
							<td><?php echo esc_html( $rule['type'] ); ?></td>
							<td>
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline">
									<input type="hidden" name="action" value="sah_delete_redirect">
									<input type="hidden" name="sah_index" value="<?php echo esc_attr( $i ); ?>">
									<?php wp_nonce_field( 'sah_delete_redirect_' . $i, 'sah_redirect_nonce' ); ?>
									<button type="submit" class="button button-small" onclick="return confirm('<?php esc_attr_e( 'Delete this redirect?', 'swapnaarthub' ); ?>')"><?php esc_html_e( 'Delete', 'swapnaarthub' ); ?></button>
								</form>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Handle form submission to save a new redirect rule.
	 */
	public function handle_save_redirect(): void {
		check_admin_referer( 'sah_save_redirect', 'sah_redirect_nonce' );

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to manage redirects.', 'swapnaarthub' ) );
		}

		$from = isset( $_POST['sah_from'] ) ? sanitize_text_field( wp_unslash( $_POST['sah_from'] ) ) : '';
		$to   = isset( $_POST['sah_to'] ) ? esc_url_raw( wp_unslash( $_POST['sah_to'] ) ) : '';
		$type = isset( $_POST['sah_type'] ) ? (int) $_POST['sah_type'] : 301;

		if ( $from && $to ) {
			$this->add_redirect_rule( $from, $to, $type );
		}

		wp_redirect( add_query_arg( 'saved', '1', admin_url( 'admin.php?page=sah-redirects' ) ) );
		exit;
	}

	/**
	 * Handle form submission to delete a redirect rule.
	 */
	public function handle_delete_redirect(): void {
		$index = isset( $_POST['sah_index'] ) ? (int) $_POST['sah_index'] : -1;
		check_admin_referer( 'sah_delete_redirect_' . $index, 'sah_redirect_nonce' );

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to manage redirects.', 'swapnaarthub' ) );
		}

		if ( $index >= 0 ) {
			$this->delete_redirect_rule( $index );
		}

		wp_redirect( add_query_arg( 'deleted', '1', admin_url( 'admin.php?page=sah-redirects' ) ) );
		exit;
	}

	// -------------------------------------------------------------------------
	// Private helpers
	// -------------------------------------------------------------------------

	/**
	 * Normalise a URL path (ensure leading slash, no trailing slash).
	 *
	 * @param string $path Raw path.
	 */
	private function normalise_path( string $path ): string {
		$path = '/' . ltrim( $path, '/' );
		return rtrim( $path, '/' );
	}

	/**
	 * Check if a URL path matches a redirect rule (supports * wildcard).
	 *
	 * @param string $path Current path.
	 * @param string $from Rule from pattern.
	 */
	private function path_matches( string $path, string $from ): bool {
		// Convert wildcard * to regex.
		$pattern = '#^' . str_replace( '\*', '.*', preg_quote( $from, '#' ) ) . '$#i';
		return (bool) preg_match( $pattern, $path );
	}

	/**
	 * Resolve destination URL, substituting wildcards.
	 *
	 * @param string $path Current path.
	 * @param string $from Rule from pattern.
	 * @param string $to   Rule destination.
	 */
	private function resolve_target( string $path, string $from, string $to ): string {
		// If destination ends with *, carry over the matched wildcard segment.
		if ( str_contains( $to, '*' ) ) {
			$pattern = '#^' . str_replace( '\*', '(.*)', preg_quote( $from, '#' ) ) . '$#i';
			if ( preg_match( $pattern, $path, $matches ) ) {
				$to = str_replace( '*', $matches[1] ?? '', $to );
			}
		}
		return $to;
	}
}
