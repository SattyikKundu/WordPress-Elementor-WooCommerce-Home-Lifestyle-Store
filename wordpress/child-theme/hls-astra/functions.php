<?php
/** Load the project stylesheet after the Astra parent stylesheet. */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
function hls_astra_enqueue_styles() {
    wp_enqueue_style(
        'hls-astra-style',
        get_stylesheet_uri(),
        array( 'astra-theme-css' ),
        wp_get_theme()->get( 'Version' )
    );
}
add_action( 'wp_enqueue_scripts', 'hls_astra_enqueue_styles', 20 );
