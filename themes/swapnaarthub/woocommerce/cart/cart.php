<?php
/**
 * WooCommerce template override.
 * @see https://docs.woocommerce.com/document/template-structure/
 * @version 7.9.0
 *
 * Custom cart page.
 *
 * @package SwapnaArtHub
 */

defined( 'ABSPATH' ) || exit;
?>

<div class="sah-cart-page">
	<div class="sah-container sah-section--sm">

		<?php if ( function_exists( 'sah_breadcrumb' ) ) : ?>
			<?php sah_breadcrumb(); ?>
		<?php endif; ?>

		<h1 class="sah-cart-page__title"><?php esc_html_e( 'Your Cart', 'swapnaarthub' ); ?></h1>

		<?php do_action( 'woocommerce_before_cart' ); ?>

		<form class="sah-cart-form woocommerce-cart-form" action="<?php echo esc_url( wc_get_cart_url() ); ?>" method="post">

			<?php do_action( 'woocommerce_before_cart_table' ); ?>

			<div class="sah-cart-layout">

				<!-- Cart Items -->
				<div class="sah-cart-items-col">
					<table class="sah-cart-table" cellspacing="0">
						<thead>
							<tr>
								<th class="sah-cart-table__col-remove" aria-label="<?php esc_attr_e( 'Remove item', 'swapnaarthub' ); ?>"></th>
								<th class="sah-cart-table__col-image" aria-label="<?php esc_attr_e( 'Artwork', 'swapnaarthub' ); ?>"></th>
								<th class="sah-cart-table__col-name"><?php esc_html_e( 'Artwork', 'swapnaarthub' ); ?></th>
								<th class="sah-cart-table__col-price"><?php esc_html_e( 'Price', 'swapnaarthub' ); ?></th>
								<th class="sah-cart-table__col-qty"><?php esc_html_e( 'Quantity', 'swapnaarthub' ); ?></th>
								<th class="sah-cart-table__col-subtotal"><?php esc_html_e( 'Subtotal', 'swapnaarthub' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php do_action( 'woocommerce_before_cart_contents' ); ?>

							<?php
							foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) :
								$_product   = apply_filters( 'woocommerce_cart_item_product', $cart_item['data'], $cart_item, $cart_item_key );
								$product_id = apply_filters( 'woocommerce_cart_item_product_id', $cart_item['product_id'], $cart_item, $cart_item_key );
								$product_name = apply_filters( 'woocommerce_cart_item_name', $_product->get_name(), $cart_item, $cart_item_key );

								if ( $_product && $_product->exists() && $cart_item['quantity'] > 0 && apply_filters( 'woocommerce_cart_item_visible', true, $cart_item, $cart_item_key ) ) :

									$product_permalink = apply_filters( 'woocommerce_cart_item_permalink', $_product->is_visible() ? $_product->get_permalink( $cart_item ) : '', $cart_item, $cart_item_key );
									?>
									<tr class="sah-cart-table__row woocommerce-cart-form__cart-item <?php echo esc_attr( apply_filters( 'woocommerce_cart_item_class', 'cart_item', $cart_item, $cart_item_key ) ); ?>">

										<td class="sah-cart-table__cell sah-cart-table__cell--remove">
											<?php
											echo apply_filters(  // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
												'woocommerce_cart_item_remove_link',
												sprintf(
													'<a href="%s" class="sah-cart-remove remove" aria-label="%s" data-product_id="%s" data-product_sku="%s">
														<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
													</a>',
													esc_url( wc_get_cart_remove_url( $cart_item_key ) ),
													/* translators: %s: product name */
													esc_attr( sprintf( __( 'Remove %s from cart', 'swapnaarthub' ), wp_strip_all_tags( $product_name ) ) ),
													esc_attr( $product_id ),
													esc_attr( $_product->get_sku() )
												),
												$cart_item_key
											);
											?>
										</td>

										<td class="sah-cart-table__cell sah-cart-table__cell--image">
											<?php
											$thumbnail = apply_filters( 'woocommerce_cart_item_thumbnail', $_product->get_image( 'artwork-thumbnail' ), $cart_item, $cart_item_key );
											if ( ! $product_permalink ) {
												echo $thumbnail; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
											} else {
												printf( '<a href="%s" class="sah-cart-thumbnail">%s</a>', esc_url( $product_permalink ), $thumbnail ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
											}
											?>
										</td>

										<td class="sah-cart-table__cell sah-cart-table__cell--name" data-title="<?php esc_attr_e( 'Artwork', 'swapnaarthub' ); ?>">
											<?php
											if ( ! $product_permalink ) {
												echo wp_kses_post( $product_name );
											} else {
												printf( '<a href="%s" class="sah-cart-name">%s</a>', esc_url( $product_permalink ), wp_kses_post( $product_name ) );
											}
											?>
											<?php echo wc_get_formatted_cart_item_data( $cart_item ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
										</td>

										<td class="sah-cart-table__cell sah-cart-table__cell--price" data-title="<?php esc_attr_e( 'Price', 'swapnaarthub' ); ?>">
											<?php echo apply_filters( 'woocommerce_cart_item_price', WC()->cart->get_product_price( $_product ), $cart_item, $cart_item_key ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
										</td>

										<td class="sah-cart-table__cell sah-cart-table__cell--qty" data-title="<?php esc_attr_e( 'Quantity', 'swapnaarthub' ); ?>">
											<?php
											if ( $_product->is_sold_individually() ) {
												$product_quantity = sprintf( '1 <input type="hidden" name="cart[%s][qty]" value="1" />', $cart_item_key );
											} else {
												$product_quantity = woocommerce_quantity_input(
													array(
														'input_name'   => "cart[{$cart_item_key}][qty]",
														'input_value'  => $cart_item['quantity'],
														'max_value'    => $_product->get_max_purchase_quantity(),
														'min_value'    => '0',
														'product_name' => $product_name,
													),
													$_product,
													false
												);
											}
											echo apply_filters( 'woocommerce_cart_item_quantity', $product_quantity, $cart_item_key, $cart_item ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
											?>
										</td>

										<td class="sah-cart-table__cell sah-cart-table__cell--subtotal" data-title="<?php esc_attr_e( 'Subtotal', 'swapnaarthub' ); ?>">
											<?php echo apply_filters( 'woocommerce_cart_item_subtotal', WC()->cart->get_product_subtotal( $_product, $cart_item['quantity'] ), $cart_item, $cart_item_key ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
										</td>

									</tr>
								<?php
								endif;
							endforeach;
							?>

							<?php do_action( 'woocommerce_cart_contents' ); ?>

						</tbody>
					</table>

					<div class="sah-cart-actions">
						<?php do_action( 'woocommerce_cart_actions' ); ?>
						<?php wp_nonce_field( 'woocommerce-cart', 'woocommerce-cart-nonce' ); ?>
						<button type="submit" class="sah-btn sah-btn--secondary sah-btn--sm" name="update_cart" value="<?php esc_attr_e( 'Update cart', 'swapnaarthub' ); ?>">
							<?php esc_html_e( 'Update Cart', 'swapnaarthub' ); ?>
						</button>
					</div>

					<?php do_action( 'woocommerce_after_cart_contents' ); ?>
				</div>

				<!-- Cart Totals -->
				<div class="sah-cart-totals-col">
					<?php
					/**
					 * Hook: woocommerce_cart_collaterals.
					 * Outputs cart totals.
					 */
					do_action( 'woocommerce_cart_collaterals' );
					?>
				</div>

			</div><!-- .sah-cart-layout -->

		</form>

		<?php do_action( 'woocommerce_after_cart' ); ?>

	</div>
</div>
