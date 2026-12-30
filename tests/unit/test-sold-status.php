<?php
/**
 * Tests for SAH_Sold_Status – purchasability and shop exclusion.
 */

class Test_SAH_Sold_Status extends WP_UnitTestCase {

    private int $product_id;
    private SAH_Artwork_Manager $manager;

    public function set_up(): void {
        parent::set_up();

        if ( ! class_exists( 'SAH_Artwork_Manager' ) || ! class_exists( 'SAH_Sold_Status' ) ) {
            $this->markTestSkipped( 'Plugin classes not available' );
        }

        $this->manager = new SAH_Artwork_Manager( new SAH_Email() );

        $product = new WC_Product_Simple();
        $product->set_name( 'Sold Status Test Artwork' );
        $product->set_regular_price( '350.00' );
        $product->set_stock_quantity( 1 );
        $product->set_manage_stock( true );
        $product->set_backorders( 'no' );
        $product->set_status( 'publish' );
        $this->product_id = $product->save();
    }

    public function tear_down(): void {
        wp_delete_post( $this->product_id, true );
        parent::tear_down();
    }

    public function test_available_artwork_is_purchasable(): void {
        $product = wc_get_product( $this->product_id );
        $this->assertTrue( $product->is_purchasable() );
    }

    public function test_sold_offline_artwork_is_not_purchasable(): void {
        $this->manager->mark_as_sold( $this->product_id );
        // Clear product cache
        wc_delete_product_transients( $this->product_id );
        $product = wc_get_product( $this->product_id );
        $this->assertFalse( $product->is_purchasable() );
    }

    public function test_sold_artwork_post_stays_published(): void {
        $this->manager->mark_as_sold( $this->product_id );
        $post = get_post( $this->product_id );
        $this->assertEquals( 'publish', $post->post_status,
            'Sold artwork must remain published so it appears in the gallery.' );
    }

    public function test_adding_sold_item_to_cart_is_blocked(): void {
        $this->manager->mark_as_sold( $this->product_id );

        // Simulate the validation filter
        $valid = apply_filters( 'woocommerce_add_to_cart_validation', true, $this->product_id, 1 );
        $this->assertFalse( $valid, 'Filter should return false for sold-offline products.' );
    }
}
