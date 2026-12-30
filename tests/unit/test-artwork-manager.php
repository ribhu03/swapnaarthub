<?php
/**
 * Tests for SAH_Artwork_Manager.
 *
 * These integration tests require a working WordPress + WooCommerce install.
 * Run via: docker compose exec wordpress vendor/bin/phpunit --testsuite unit
 */

use PHPUnit\Framework\TestCase;

class Test_SAH_Artwork_Manager extends WP_UnitTestCase {

    private SAH_Artwork_Manager $manager;
    private int $artwork_id;

    public function set_up(): void {
        parent::set_up();

        if ( ! class_exists( 'SAH_Artwork_Manager' ) ) {
            $this->markTestSkipped( 'SAH_Artwork_Manager not available' );
        }

        $this->manager = new SAH_Artwork_Manager( new SAH_Email() );

        // Create a test artwork product.
        $product = new WC_Product_Simple();
        $product->set_name( 'Test Mandala #1' );
        $product->set_regular_price( '250.00' );
        $product->set_stock_quantity( 1 );
        $product->set_manage_stock( true );
        $product->set_backorders( 'no' );
        $product->set_status( 'publish' );
        $this->artwork_id = $product->save();

        // Tag it as artwork via category.
        $term = get_term_by( 'slug', 'artwork', 'product_cat' );
        if ( $term ) {
            wp_set_post_terms( $this->artwork_id, [ $term->term_id ], 'product_cat' );
        }
    }

    public function tear_down(): void {
        wp_delete_post( $this->artwork_id, true );
        parent::tear_down();
    }

    // ----------------------------------------------------------------
    // is_sold()
    // ----------------------------------------------------------------

    public function test_is_sold_returns_false_for_new_artwork(): void {
        $this->assertFalse( $this->manager->is_sold( $this->artwork_id ) );
    }

    public function test_is_sold_returns_true_after_mark_as_sold(): void {
        $this->manager->mark_as_sold( $this->artwork_id );
        $this->assertTrue( $this->manager->is_sold( $this->artwork_id ) );
    }

    public function test_is_sold_returns_false_after_restore(): void {
        $this->manager->mark_as_sold( $this->artwork_id );
        $this->manager->restore_to_available( $this->artwork_id );
        $this->assertFalse( $this->manager->is_sold( $this->artwork_id ) );
    }

    // ----------------------------------------------------------------
    // mark_as_sold()
    // ----------------------------------------------------------------

    public function test_mark_as_sold_sets_offline_meta(): void {
        $this->manager->mark_as_sold( $this->artwork_id );
        $this->assertEquals( '1', get_post_meta( $this->artwork_id, '_sah_is_sold_offline', true ) );
    }

    public function test_mark_as_sold_sets_sold_date(): void {
        $this->manager->mark_as_sold( $this->artwork_id );
        $date = get_post_meta( $this->artwork_id, '_sah_sold_date', true );
        $this->assertMatchesRegularExpression( '/^\d{4}-\d{2}-\d{2}$/', $date );
    }

    public function test_mark_as_sold_zeroes_stock(): void {
        $this->manager->mark_as_sold( $this->artwork_id );
        $product = wc_get_product( $this->artwork_id );
        $this->assertEquals( 0, $product->get_stock_quantity() );
    }

    public function test_mark_as_sold_keeps_product_published(): void {
        $this->manager->mark_as_sold( $this->artwork_id );
        $post = get_post( $this->artwork_id );
        $this->assertEquals( 'publish', $post->post_status );
    }

    public function test_mark_as_sold_fires_action(): void {
        $fired = false;
        add_action( 'sah_artwork_marked_sold', function( $id ) use ( &$fired, &$fired_id ) {
            $fired    = true;
            $fired_id = $id;
        } );

        $this->manager->mark_as_sold( $this->artwork_id );
        $this->assertTrue( $fired );
    }

    // ----------------------------------------------------------------
    // restore_to_available()
    // ----------------------------------------------------------------

    public function test_restore_clears_offline_sold_meta(): void {
        $this->manager->mark_as_sold( $this->artwork_id );
        $this->manager->restore_to_available( $this->artwork_id );
        $this->assertEmpty( get_post_meta( $this->artwork_id, '_sah_is_sold_offline', true ) );
    }

    public function test_restore_restores_stock(): void {
        $this->manager->mark_as_sold( $this->artwork_id );
        $this->manager->restore_to_available( $this->artwork_id );
        $product = wc_get_product( $this->artwork_id );
        $this->assertGreaterThan( 0, (int) $product->get_stock_quantity() );
    }

    // ----------------------------------------------------------------
    // get_artwork_meta()
    // ----------------------------------------------------------------

    public function test_get_artwork_meta_returns_array(): void {
        $meta = $this->manager->get_artwork_meta( $this->artwork_id );
        $this->assertIsArray( $meta );
    }

    public function test_get_artwork_meta_contains_expected_keys(): void {
        $meta = $this->manager->get_artwork_meta( $this->artwork_id );
        $this->assertArrayHasKey( 'medium', $meta );
        $this->assertArrayHasKey( 'dimensions', $meta );
        $this->assertArrayHasKey( 'year', $meta );
        $this->assertArrayHasKey( 'video_url', $meta );
        $this->assertArrayHasKey( 'is_sold_offline', $meta );
    }

    // ----------------------------------------------------------------
    // get_artworks()
    // ----------------------------------------------------------------

    public function test_get_artworks_returns_array(): void {
        $artworks = $this->manager->get_artworks();
        $this->assertIsArray( $artworks );
    }

    public function test_get_artworks_includes_sold(): void {
        $this->manager->mark_as_sold( $this->artwork_id );
        $artworks = $this->manager->get_artworks( [ 'include_sold' => true ] );
        $ids      = array_column( $artworks, 'id' );
        $this->assertContains( $this->artwork_id, $ids );
    }
}
