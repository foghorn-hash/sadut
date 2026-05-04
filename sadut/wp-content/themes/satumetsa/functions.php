<?php
/**
 * Satumetsa-teeman toiminnot.
 */

if (!defined('ABSPATH')) {
    exit;
}

function satumetsa_setup(): void
{
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('automatic-feed-links');
    add_theme_support('custom-logo', [
        'height'      => 80,
        'width'       => 240,
        'flex-height' => true,
        'flex-width'  => true,
    ]);

    register_nav_menus([
        'primary' => __('Paaivalikko', 'satumetsa'),
    ]);
}
add_action('after_setup_theme', 'satumetsa_setup');

function satumetsa_enqueue_assets(): void
{
    wp_enqueue_style(
        'satumetsa-fonts',
        'https://fonts.googleapis.com/css2?family=Baloo+2:wght@500;700;800&family=Nunito:wght@400;600;700;800&display=swap',
        [],
        null
    );

    wp_enqueue_style(
        'satumetsa-style',
        get_stylesheet_uri(),
        ['satumetsa-fonts'],
        wp_get_theme()->get('Version')
    );
}
add_action('wp_enqueue_scripts', 'satumetsa_enqueue_assets');

function satumetsa_widgets_init(): void
{
    register_sidebar([
        'name'          => __('Sivupalkki', 'satumetsa'),
        'id'            => 'sidebar-1',
        'description'   => __('Lisaa tahan esimerkiksi kirjoittajan esittely tai satukategoriat.', 'satumetsa'),
        'before_widget' => '<section id="%1$s" class="widget %2$s">',
        'after_widget'  => '</section>',
        'before_title'  => '<h2 class="widget-title">',
        'after_title'   => '</h2>',
    ]);
}
add_action('widgets_init', 'satumetsa_widgets_init');

function satumetsa_customize_register(WP_Customize_Manager $wp_customize): void
{
    $wp_customize->add_section('satumetsa_footer_section', [
        'title'       => __('Footer', 'satumetsa'),
        'priority'    => 160,
        'description' => __('Footerin lisatiedot.', 'satumetsa'),
    ]);

    $wp_customize->add_setting('satumetsa_footer_business_id', [
        'default'           => '',
        'sanitize_callback' => 'sanitize_text_field',
        'transport'         => 'refresh',
    ]);

    $wp_customize->add_control('satumetsa_footer_business_id', [
        'label'       => __('Y-tunnus', 'satumetsa'),
        'section'     => 'satumetsa_footer_section',
        'type'        => 'text',
        'input_attrs' => [
            'placeholder' => '1234567-8',
        ],
    ]);

    $wp_customize->add_setting('satumetsa_footer_vat_registered', [
        'default'           => '',
        'sanitize_callback' => 'sanitize_text_field',
        'transport'         => 'refresh',
    ]);

    $wp_customize->add_control('satumetsa_footer_vat_registered', [
        'label'       => __('ALV rek.', 'satumetsa'),
        'section'     => 'satumetsa_footer_section',
        'type'        => 'text',
        'input_attrs' => [
            'placeholder' => __('Kyllä / Ei', 'satumetsa'),
        ],
    ]);

    $wp_customize->add_setting('satumetsa_footer_copyright_text', [
        'default'           => '(c) i4ware Software. Kaikki oikeudet pidetaan.',
        'sanitize_callback' => 'sanitize_text_field',
        'transport'         => 'refresh',
    ]);

    $wp_customize->add_control('satumetsa_footer_copyright_text', [
        'label'       => __('Tekijanoikeusteksti', 'satumetsa'),
        'section'     => 'satumetsa_footer_section',
        'type'        => 'text',
        'input_attrs' => [
            'placeholder' => '(c) i4ware Software. Kaikki oikeudet pidetaan.',
        ],
    ]);
}
add_action('customize_register', 'satumetsa_customize_register');
