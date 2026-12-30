<?php
/**
 * Integration tests: WooCommerce + SAH plugin interaction.
 *
 * Tests the full flow: add to cart → checkout → stock decrement.
 */

class Test_WooCommerce_Integration extends WP_UnitTestCase {

    private int $product_id;

    public function set_up(): void {
        parent::set_up();

        if ( ! class_exists( 'WooCommerce' ) ) {
            $this->markTestSkipped( 'WooCommerce not active' );
        }

        WC()->cart->empty_cart();

        $product = new WC_Product_Simple();
        $product->set_name( 'Integration Test Artwork' );
        $product->set_regular_price( '400.00' );
        $product->set_stock_quantity( 2 );
        $product->set_manage_stock( true );
        $product->set_backorders( 'no' );
        $product->set_status( 'publish' );
        $this->product_id = $product->save();
    }

    public function tear_down(): void {
        WC()->cart->empty_cart();
        wp_delete_post( $this->product_id, true );
        parent::tear_down();
    }

    public function test_add_available_artwork_to_cart(): void {
        $result = WC()->cart->add_to_cart( $this->product_id, 1 );
        $this->assertNotFalse( $result, 'Should be able to add available artwork to cart.' );
    }

    public function test_cannot_add_sold_artwork_to_cart(): void {
        $manager = new SAH_Artwork_Manager( new SAH_Email() );
        $manager->mark_as_sold( $this->product_id );

        $result = WC()->cart->add_to_cart( $this->product_id, 1 );
        $this->assertFalse( $result, 'Should not be able to add sold artwork to cart.' );
    }

    public function test_cart_respects_stock_limit(): void {
        // Try to add more than available (stock is 2)
        WC()->cart->add_to_cart( $this->product_id, 2 );
        $result = WC()->cart->add_to_cart( $this->product_id, 1 );
        // Should fail or reduce to available quantity
        $cart_quantity = 0;
        foreach ( WC()->cart->get_cart() as $item ) {
            if ( $item['product_id'] === $this->product_id ) {
                $cart_quantity = $item['quantity'];
            }
        }
        $this->assertLessThanOrEqual( 2, $cart_quantity );
    }

    public function test_artwork_stock_decrements_on_order_completion(): void {
        $initial_stock = wc_get_product( $this->product_id )->get_stock_quantity();

        // Create a completed order for 1 unit
        $order = wc_create_order();
        $order->add_product( wc_get_product( $this->product_id ), 1 );
        $order->calculate_totals();
        $order->update_status( 'completed' );

        wc_delete_product_transients( $this->product_id );
        $after_stock = wc_get_product( $this->product_id )->get_stock_quantity();

        $this->assertEquals( $initial_stock - 1, $after_stock,
            'Stock should decrement by 1 after order completion.' );
    }

    public function test_sold_artwork_url_is_accessible(): void {
        // Product page URL should return 200 even when sold
        $manager = new SAH_Artwork_Manager( new SAH_Email() );
        $manager->mark_as_sold( $this->product_id );

        $product = wc_get_product( $this->product_id );
        $url     = $product->get_permalink();

        $this->assertNotEmpty( $url );
        // URL should not 404 (product still published)
        $post = get_post( $this->product_id );
        $this->assertEquals( 'publish', $post->post_status );
    }
}
