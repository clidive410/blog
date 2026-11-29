<?php
/**
 * Plugin Name: Clidive local development
 * Description: Only mounted by dev/compose.yaml, never deployed. Loads the repo's mu-plugins and stands in for ACF so the theme's templates render on an empty site.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// The repo's wp-content/mu-plugins, mounted read-only at /opt/clidive/mu-plugins
// (not while `wp core install` runs: they write options before the tables exist).
if ( ! wp_installing() && is_blog_installed() ) {
	foreach ( glob( '/opt/clidive/mu-plugins/*.php' ) ?: array() as $clidive_dev_file ) {
		require_once $clidive_dev_file;
	}
}

/**
 * Minimal get_field() when Advanced Custom Fields is not installed. home.php reads the slider
 * from the 'image_slides' repeater; here it comes from the post meta 'dev_slides', a
 * comma-separated list of attachment IDs (dev/seed.sh sets it). Other fields are plain post meta.
 */
if ( ! function_exists( 'get_field' ) ) {
	function get_field( $name, $post_id = false ) {
		$post_id = $post_id ? $post_id : get_the_ID();
		if ( 'image_slides' === $name ) {
			$ids = array_filter( array_map( 'intval', explode( ',', (string) get_post_meta( $post_id, 'dev_slides', true ) ) ) );
			return array_map( static fn( $id ) => array( 'image' => $id ), array_values( $ids ) );
		}
		return get_post_meta( $post_id, $name, true );
	}
}

/** ACF's the_field(): prints a field (the Dive Programme page prints its intro with it). */
if ( ! function_exists( 'the_field' ) ) {
	function the_field( $name, $post_id = false ) {
		$value = get_field( $name, $post_id );
		echo is_scalar( $value ) ? wp_kses_post( (string) $value ) : '';
	}
}
