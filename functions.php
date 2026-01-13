<?php
if ( ! defined( 'ABSPATH' ) ) exit;

function ambassador_theme_setup() {
    add_theme_support( 'title-tag' );
    add_theme_support( 'post-thumbnails' );

    // Custom logo support - increased default height to match larger logo display
    add_theme_support( 'custom-logo', array(
        'height'      => 160,
        'width'       => 400,
        'flex-width'  => true,
        'flex-height' => true,
    ) );

    // Menus: Primary (header) and Floor Menu (used on home)
    register_nav_menus( array(
        'primary'    => __( 'Primary Menu', 'ambassador-theme' ),
        'floor_menu' => __( 'Floor Menu', 'ambassador-theme' ),
    ) );
}
add_action( 'after_setup_theme', 'ambassador_theme_setup' );

function ambassador_theme_scripts() {
    wp_enqueue_style( 'ambassador-style', get_stylesheet_uri(), array(), '1.5' );
}
add_action( 'wp_enqueue_scripts', 'ambassador_theme_scripts' );

/**
 * Prepend floor term icon to menu items for the 'floor_menu' location.
 */
function ambassador_floor_menu_icon( $title, $item, $args, $depth ) {
    if ( isset( $args->theme_location ) && 'floor_menu' === $args->theme_location ) {
        if ( isset( $item->object ) && 'floor' === $item->object ) {
            $term_id = intval( $item->object_id );
            if ( $term_id ) {
                $icon_id = get_term_meta( $term_id, 'floor_icon', true );
                if ( $icon_id ) {
                    $img = wp_get_attachment_image( $icon_id, array(20,20), false, array( 'class' => 'floor-icon' ) );
                    if ( $img ) {
                        $title = $img . ' ' . $title;
                    }
                }
            }
        }
    }
    return $title;
}
add_filter( 'nav_menu_item_title', 'ambassador_floor_menu_icon', 10, 4 );

/**
 * Override or provide a robust [ambassador_floor] shortcode if plugin shortcode is missing or unreliable.
 * This runs at init priority 20 to allow plugin to register first (so we can override).
 */
add_action( 'init', function() {
    // Remove plugin shortcode if present and re-register with our robust handler
    if ( shortcode_exists( 'ambassador_floor' ) ) {
        remove_shortcode( 'ambassador_floor' );
    }
    add_shortcode( 'ambassador_floor', 'ambassador_floor_shortcode_override' );
}, 20 );

/**
 * Shortcode implementation that reliably outputs shop logo left of text.
 */
function ambassador_floor_shortcode_override( $atts ) {
    $atts = shortcode_atts( array( 'floor' => '' ), $atts, 'ambassador_floor' );
    $floor = $atts['floor'];
    if ( empty( $floor ) ) return '<p>No floor specified.</p>';
    $term = get_term_by( 'name', $floor, 'floor' );
    if ( ! $term ) return '<p>Floor not found.</p>';

    $args = array(
        'post_type' => 'shop',
        'tax_query' => array( array( 'taxonomy' => 'floor', 'field' => 'term_id', 'terms' => $term->term_id ) ),
        'posts_per_page' => -1,
        'post_status' => 'publish',
    );
    $q = new WP_Query( $args );
    if ( ! $q->have_posts() ) return '<p>No shops found on this floor.</p>';

    $out = '<div class="ambassador-floor-list">';
    while ( $q->have_posts() ) {
        $q->the_post();
        $phone = get_post_meta( get_the_ID(), '_shop_phone', true );
        $phone_html = $phone ? '<a href="tel:' . esc_attr( $phone ) . '">' . esc_html( $phone ) . '</a>' : '';
        $excerpt = has_excerpt() ? get_the_excerpt() : wp_trim_words( get_the_content(), 20 );

        // Get featured image robustly
        $thumb_id = get_post_thumbnail_id( get_the_ID() );
        $thumb = '';
        if ( $thumb_id ) {
            $thumb = wp_get_attachment_image( $thumb_id, array(80,80), false, array( 'class' => 'shop-logo' ) );
        }

        $out .= '<div class="ambassador-shop">';
        if ( $thumb ) {
            $out .= '<div class="ambassador-shop-logo">' . $thumb . '</div>';
        }
        $out .= '<div class="shop-content">';
        $out .= '<h3 class="ambassador-shop-name">' . esc_html( get_the_title() ) . '</h3>';
        $out .= '<div class="ambassador-shop-desc">' . wp_kses_post( wpautop( $excerpt ) ) . '</div>';
        if ( $phone_html ) {
            $out .= '<div class="ambassador-shop-phone">' . $phone_html . '</div>';
        }
        $out .= '</div>'; // .shop-content
        $out .= '</div>'; // .ambassador-shop
    }
    wp_reset_postdata();
    $out .= '</div>';
    return $out;
}