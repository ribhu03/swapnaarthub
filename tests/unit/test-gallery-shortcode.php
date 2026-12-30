<?php
/**
 * Tests for SAH_Gallery – [sah_gallery] shortcode.
 */

class Test_SAH_Gallery extends WP_UnitTestCase {

    private array $product_ids = [];

    public function set_up(): void {
        parent::set_up();

        if ( ! class_exists( 'SAH_Gallery' ) ) {
            $this->markTestSkipped( 'SAH_Gallery not available' );
        }

        // Create 3 test artworks: 2 available, 1 sold
        $term = get_term_by( 'slug', 'artwork', 'product_cat' );

        for ( $i = 1; $i <= 3; $i++ ) {
            $product = new WC_Product_Simple();
            $product->set_name( "Test Artwork {$i}" );
            $product->set_regular_price( strval( $i * 100 ) );
            $product->set_stock_quantity( 1 );
            $product->set_manage_stock( true );
            $product->set_status( 'publish' );
            $id = $product->save();
            if ( $term ) {
                wp_set_post_terms( $id, [ $term->term_id ], 'product_cat' );
            }
            $this->product_ids[] = $id;
        }

        // Mark third artwork as sold
        $manager = new SAH_Artwork_Manager( new SAH_Email() );
        $manager->mark_as_sold( $this->product_ids[2] );
    }

    public function tear_down(): void {
        foreach ( $this->product_ids as $id ) {
            wp_delete_post( $id, true );
        }
        parent::tear_down();
    }

    public function test_shortcode_is_registered(): void {
        $this->assertTrue( shortcode_exists( 'sah_gallery' ) );
    }

    public function test_gallery_output_is_string(): void {
        $output = do_shortcode( '[sah_gallery]' );
        $this->assertIsString( $output );
        $this->assertNotEmpty( $output );
    }

    public function test_gallery_includes_sold_artwork(): void {
        $output = do_shortcode( '[sah_gallery status="all"]' );
        // The sold artwork should still appear
        $product = wc_get_product( $this->product_ids[2] );
        $this->assertStringContainsString( $product->get_name(), $output );
    }

    public function test_gallery_sold_filter_excludes_available(): void {
        $output = do_shortcode( '[sah_gallery status="sold"]' );
        // Available products should not appear, sold one should
        $available = wc_get_product( $this->product_ids[0] );
        $sold      = wc_get_product( $this->product_ids[2] );
        $this->assertStringContainsString( $sold->get_name(), $output );
        $this->assertStringNotContainsString( $available->get_name(), $output );
    }

    public function test_gallery_available_filter_excludes_sold(): void {
        $output = do_shortcode( '[sah_gallery status="available"]' );
        $sold = wc_get_product( $this->product_ids[2] );
        $this->assertStringNotContainsString( $sold->get_name(), $output );
    }

    public function test_gallery_sold_item_has_sold_badge(): void {
        $output = do_shortcode( '[sah_gallery]' );
        $this->assertStringContainsString( 'sah-sold-badge', $output );
    }

    public function test_gallery_output_contains_valid_links(): void {
        $output = do_shortcode( '[sah_gallery]' );
        $product = wc_get_product( $this->product_ids[0] );
        $this->assertStringContainsString( get_permalink( $product->get_id() ), $output );
    }
}
