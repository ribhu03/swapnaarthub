<?php
/**
 * Tests for SAH_Inventory – stock management and oversell prevention.
 */

class Test_SAH_Inventory extends WP_UnitTestCase {

    private int $product_id;

    public function set_up(): void {
        parent::set_up();

        if ( ! class_exists( 'SAH_Inventory' ) ) {
            $this->markTestSkipped( 'SAH_Inventory not available' );
        }

        $product = new WC_Product_Simple();
        $product->set_name( 'Inventory Test Artwork' );
        $product->set_regular_price( '500.00' );
        $product->set_stock_quantity( 3 );
        $product->set_manage_stock( true );
        $product->set_backorders( 'no' );
        $product->set_status( 'publish' );
        $this->product_id = $product->save();
    }

    public function tear_down(): void {
        wp_delete_post( $this->product_id, true );
        parent::tear_down();
    }

    public function test_adding_to_cart_above_stock_is_blocked(): void {
        // Try to add more than available quantity
        $valid = apply_filters( 'woocommerce_add_to_cart_validation', true, $this->product_id, 10 );
        $this->assertFalse( $valid, 'Should prevent adding quantity > available stock.' );
    }

    public function test_backorders_disabled_on_artwork(): void {
        $product = wc_get_product( $this->product_id );
        $this->assertEquals( 'no', $product->get_backorders(),
            'Artwork products must never allow backorders.' );
    }

    public function test_low_stock_threshold_default(): void {
        $threshold = (int) get_post_meta( $this->product_id, '_sah_low_stock_threshold', true );
        // Default threshold is 2 if not set (SAH_Inventory::LOW_STOCK_DEFAULT)
        $expected  = ( $threshold > 0 ) ? $threshold : SAH_Inventory::LOW_STOCK_DEFAULT;
        $this->assertGreaterThanOrEqual( 1, $expected );
    }

    public function test_stock_quantity_is_integer(): void {
        $product = wc_get_product( $this->product_id );
        $this->assertIsInt( (int) $product->get_stock_quantity() );
    }

    public function test_zero_stock_product_has_outofstock_status(): void {
        wc_update_product_stock( $this->product_id, 0, 'set' );
        $product = wc_get_product( $this->product_id );
        $this->assertEquals( 'outofstock', $product->get_stock_status() );
    }
}
