<?php
/**
 * Theme Customizer.
 *
 * @package SwapnaArtHub
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register customizer settings.
 *
 * @param WP_Customize_Manager $wp_customize Customize manager instance.
 */
function sah_customize_register( $wp_customize ) {

	// =========================================================================
	// PANEL: Swapna Art Hub Settings
	// =========================================================================

	$wp_customize->add_panel(
		'sah_settings',
		array(
			'title'       => __( 'Swapna Art Hub Settings', 'swapnaarthub' ),
			'description' => __( 'Customize your Swapna Art Hub website.', 'swapnaarthub' ),
			'priority'    => 160,
		)
	);

	// =========================================================================
	// SECTION: Branding
	// =========================================================================

	$wp_customize->add_section(
		'sah_branding',
		array(
			'title'    => __( 'Branding', 'swapnaarthub' ),
			'panel'    => 'sah_settings',
			'priority' => 10,
		)
	);

	// Site tagline (uses built-in blogdescription).
	$wp_customize->get_setting( 'blogdescription' )->transport = 'postMessage';

	// Header logo height.
	$wp_customize->add_setting(
		'sah_logo_height',
		array(
			'default'           => 60,
			'sanitize_callback' => 'absint',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'sah_logo_height',
		array(
			'label'       => __( 'Logo Height (px)', 'swapnaarthub' ),
			'section'     => 'sah_branding',
			'type'        => 'number',
			'input_attrs' => array(
				'min'  => 30,
				'max'  => 120,
				'step' => 2,
			),
		)
	);

	// =========================================================================
	// SECTION: Hero
	// =========================================================================

	$wp_customize->add_section(
		'sah_hero',
		array(
			'title'    => __( 'Hero Section', 'swapnaarthub' ),
			'panel'    => 'sah_settings',
			'priority' => 20,
		)
	);

	// Hero image (attachment ID).
	$wp_customize->add_setting(
		'sah_hero_image',
		array(
			'default'           => '',
			'sanitize_callback' => 'absint',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Media_Control(
			$wp_customize,
			'sah_hero_image',
			array(
				'label'         => __( 'Hero Background Image', 'swapnaarthub' ),
				'section'       => 'sah_hero',
				'mime_type'     => 'image',
				'button_labels' => array(
					'select'       => __( 'Select Hero Image', 'swapnaarthub' ),
					'change'       => __( 'Change Hero Image', 'swapnaarthub' ),
					'remove'       => __( 'Remove', 'swapnaarthub' ),
					'placeholder'  => __( 'No image selected', 'swapnaarthub' ),
					'frame_title'  => __( 'Select Hero Image', 'swapnaarthub' ),
					'frame_button' => __( 'Choose Image', 'swapnaarthub' ),
				),
			)
		)
	);

	// Hero heading.
	$wp_customize->add_setting(
		'sah_hero_heading',
		array(
			'default'           => __( 'Handcrafted Mandala Art', 'swapnaarthub' ),
			'sanitize_callback' => 'sanitize_text_field',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'sah_hero_heading',
		array(
			'label'   => __( 'Hero Heading', 'swapnaarthub' ),
			'section' => 'sah_hero',
			'type'    => 'text',
		)
	);

	// Hero subheading.
	$wp_customize->add_setting(
		'sah_hero_subheading',
		array(
			'default'           => __( 'Original mandala artwork, each piece a unique meditation in line and form.', 'swapnaarthub' ),
			'sanitize_callback' => 'sanitize_textarea_field',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'sah_hero_subheading',
		array(
			'label'   => __( 'Hero Subheading', 'swapnaarthub' ),
			'section' => 'sah_hero',
			'type'    => 'textarea',
		)
	);

	// Hero CTA 1 text.
	$wp_customize->add_setting(
		'sah_hero_cta_text',
		array(
			'default'           => __( 'View Gallery', 'swapnaarthub' ),
			'sanitize_callback' => 'sanitize_text_field',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'sah_hero_cta_text',
		array(
			'label'   => __( 'Primary CTA Button Text', 'swapnaarthub' ),
			'section' => 'sah_hero',
			'type'    => 'text',
		)
	);

	// Hero CTA 1 URL.
	$wp_customize->add_setting(
		'sah_hero_cta_url',
		array(
			'default'           => '',
			'sanitize_callback' => 'esc_url_raw',
		)
	);
	$wp_customize->add_control(
		'sah_hero_cta_url',
		array(
			'label'   => __( 'Primary CTA URL', 'swapnaarthub' ),
			'section' => 'sah_hero',
			'type'    => 'url',
		)
	);

	// Hero CTA 2 text.
	$wp_customize->add_setting(
		'sah_hero_cta2_text',
		array(
			'default'           => __( 'Shop Artwork', 'swapnaarthub' ),
			'sanitize_callback' => 'sanitize_text_field',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'sah_hero_cta2_text',
		array(
			'label'   => __( 'Secondary CTA Button Text', 'swapnaarthub' ),
			'section' => 'sah_hero',
			'type'    => 'text',
		)
	);

	// Hero CTA 2 URL.
	$wp_customize->add_setting(
		'sah_hero_cta2_url',
		array(
			'default'           => '',
			'sanitize_callback' => 'esc_url_raw',
		)
	);
	$wp_customize->add_control(
		'sah_hero_cta2_url',
		array(
			'label'   => __( 'Secondary CTA URL', 'swapnaarthub' ),
			'section' => 'sah_hero',
			'type'    => 'url',
		)
	);

	// =========================================================================
	// SECTION: Social Media
	// =========================================================================

	$wp_customize->add_section(
		'sah_social',
		array(
			'title'    => __( 'Social Media', 'swapnaarthub' ),
			'panel'    => 'sah_settings',
			'priority' => 30,
		)
	);

	$social_platforms = array(
		'instagram' => __( 'Instagram URL', 'swapnaarthub' ),
		'facebook'  => __( 'Facebook URL', 'swapnaarthub' ),
		'pinterest' => __( 'Pinterest URL', 'swapnaarthub' ),
	);

	foreach ( $social_platforms as $platform => $label ) {
		$wp_customize->add_setting(
			'sah_' . $platform . '_url',
			array(
				'default'           => '',
				'sanitize_callback' => 'esc_url_raw',
			)
		);
		$wp_customize->add_control(
			'sah_' . $platform . '_url',
			array(
				'label'   => $label,
				'section' => 'sah_social',
				'type'    => 'url',
			)
		);
	}

	// =========================================================================
	// SECTION: Contact Info
	// =========================================================================

	$wp_customize->add_section(
		'sah_contact',
		array(
			'title'    => __( 'Contact Information', 'swapnaarthub' ),
			'panel'    => 'sah_settings',
			'priority' => 40,
		)
	);

	$contact_fields = array(
		'sah_contact_phone'   => __( 'Phone Number', 'swapnaarthub' ),
		'sah_contact_email'   => __( 'Email Address', 'swapnaarthub' ),
		'sah_studio_address'  => __( 'Studio Address', 'swapnaarthub' ),
		'sah_studio_city'     => __( 'City / State', 'swapnaarthub' ),
	);

	foreach ( $contact_fields as $setting_id => $label ) {
		$wp_customize->add_setting(
			$setting_id,
			array(
				'default'           => '',
				'sanitize_callback' => 'sanitize_text_field',
			)
		);
		$wp_customize->add_control(
			$setting_id,
			array(
				'label'   => $label,
				'section' => 'sah_contact',
				'type'    => 'text',
			)
		);
	}

	// =========================================================================
	// SECTION: About / Artist
	// =========================================================================

	$wp_customize->add_section(
		'sah_about',
		array(
			'title'    => __( 'About the Artist', 'swapnaarthub' ),
			'panel'    => 'sah_settings',
			'priority' => 45,
		)
	);

	// Artist name.
	$wp_customize->add_setting(
		'sah_artist_name',
		array(
			'default'           => __( 'Swapna', 'swapnaarthub' ),
			'sanitize_callback' => 'sanitize_text_field',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'sah_artist_name',
		array(
			'label'   => __( 'Artist Name', 'swapnaarthub' ),
			'section' => 'sah_about',
			'type'    => 'text',
		)
	);

	// Artist bio.
	$wp_customize->add_setting(
		'sah_about_bio',
		array(
			'default'           => __( 'Swapna is a passionate mandala artist whose intricate geometric patterns blend traditional symbolism with contemporary aesthetics. Each piece is handcrafted with love, patience, and an unwavering attention to detail.', 'swapnaarthub' ),
			'sanitize_callback' => 'wp_kses_post',
		)
	);
	$wp_customize->add_control(
		'sah_about_bio',
		array(
			'label'   => __( 'Short Bio (Homepage)', 'swapnaarthub' ),
			'section' => 'sah_about',
			'type'    => 'textarea',
		)
	);

	// About image.
	$wp_customize->add_setting(
		'sah_about_image',
		array(
			'default'           => '',
			'sanitize_callback' => 'absint',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Media_Control(
			$wp_customize,
			'sah_about_image',
			array(
				'label'     => __( 'Artist Photo', 'swapnaarthub' ),
				'section'   => 'sah_about',
				'mime_type' => 'image',
			)
		)
	);

	// =========================================================================
	// SECTION: Homepage Sections
	// =========================================================================

	$wp_customize->add_section(
		'sah_homepage',
		array(
			'title'    => __( 'Homepage Sections', 'swapnaarthub' ),
			'panel'    => 'sah_settings',
			'priority' => 50,
		)
	);

	$wp_customize->add_setting(
		'sah_show_featured',
		array(
			'default'           => true,
			'sanitize_callback' => 'rest_sanitize_boolean',
		)
	);
	$wp_customize->add_control(
		'sah_show_featured',
		array(
			'label'   => __( 'Show Featured Artwork Section', 'swapnaarthub' ),
			'section' => 'sah_homepage',
			'type'    => 'checkbox',
		)
	);

	$wp_customize->add_setting(
		'sah_show_about',
		array(
			'default'           => true,
			'sanitize_callback' => 'rest_sanitize_boolean',
		)
	);
	$wp_customize->add_control(
		'sah_show_about',
		array(
			'label'   => __( 'Show About Section', 'swapnaarthub' ),
			'section' => 'sah_homepage',
			'type'    => 'checkbox',
		)
	);

	$wp_customize->add_setting(
		'sah_show_instagram',
		array(
			'default'           => true,
			'sanitize_callback' => 'rest_sanitize_boolean',
		)
	);
	$wp_customize->add_control(
		'sah_show_instagram',
		array(
			'label'   => __( 'Show Instagram Section', 'swapnaarthub' ),
			'section' => 'sah_homepage',
			'type'    => 'checkbox',
		)
	);

	// Instagram preview images (up to 6).
	for ( $i = 1; $i <= 6; $i++ ) {
		$wp_customize->add_setting(
			'sah_instagram_image_' . $i,
			array(
				'default'           => '',
				'sanitize_callback' => 'absint',
			)
		);
		$wp_customize->add_control(
			new WP_Customize_Media_Control(
				$wp_customize,
				'sah_instagram_image_' . $i,
				array(
					/* translators: %d: image number */
					'label'     => sprintf( __( 'Instagram Preview Image %d', 'swapnaarthub' ), $i ),
					'section'   => 'sah_homepage',
					'mime_type' => 'image',
				)
			)
		);
	}

	// =========================================================================
	// SECTION: Footer
	// =========================================================================

	$wp_customize->add_section(
		'sah_footer',
		array(
			'title'    => __( 'Footer', 'swapnaarthub' ),
			'panel'    => 'sah_settings',
			'priority' => 60,
		)
	);

	$wp_customize->add_setting(
		'sah_footer_tagline',
		array(
			'default'           => __( 'Handcrafted mandala art for your space.', 'swapnaarthub' ),
			'sanitize_callback' => 'sanitize_text_field',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'sah_footer_tagline',
		array(
			'label'   => __( 'Footer Tagline', 'swapnaarthub' ),
			'section' => 'sah_footer',
			'type'    => 'text',
		)
	);

	$wp_customize->add_setting(
		'sah_copyright_text',
		array(
			'default'           => '',
			'sanitize_callback' => 'sanitize_text_field',
			'transport'         => 'postMessage',
		)
	);
	$wp_customize->add_control(
		'sah_copyright_text',
		array(
			'label'       => __( 'Copyright Text', 'swapnaarthub' ),
			'description' => __( 'Leave empty to use default. Use {year} for current year.', 'swapnaarthub' ),
			'section'     => 'sah_footer',
			'type'        => 'text',
		)
	);
}
add_action( 'customize_register', 'sah_customize_register' );

/**
 * Binds JS handlers to make Theme Customizer preview reload changes asynchronously.
 */
function sah_customize_preview_js() {
	wp_enqueue_script(
		'swapnaarthub-customizer',
		SAH_URI . '/assets/js/customizer.js',
		array( 'customize-preview' ),
		SAH_VERSION,
		true
	);
}
add_action( 'customize_preview_init', 'sah_customize_preview_js' );
