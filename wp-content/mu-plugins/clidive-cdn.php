<?php
/**
 * Plugin Name: Clidive CDN
 * Description: Serves static files from the Lightsail CDN (static.clidive.org) by rewriting their URLs in front-end HTML. Managed in the clidive410/blog repo; deployed to wp-content/mu-plugins.
 * Version: 1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CDN hostname, or '' to leave URLs alone. Only the live site uses the CDN, so
 * local WordPress stays self-contained.
 */
function clidive_cdn_host(): string {
	$host = 'www.clidive.org' === wp_parse_url( home_url(), PHP_URL_HOST ) ? 'static.clidive.org' : '';
	return (string) apply_filters( 'clidive_cdn_host', $host );
}

/**
 * Point this site's static file URLs at the CDN.
 *
 * Works on the finished HTML because URLs reach the page in many ways: enqueued
 * assets, ACF slider fields, hardcoded theme paths, srcset and old post content.
 *
 * The paths and extensions must stay within what Caddy serves on the CDN host
 * (Caddyfile.tftpl in clidive410/infra), and `ver` is the only query string the
 * CDN forwards, so a URL with any other query string is left on the main site.
 */
function clidive_cdn_rewrite( string $html, string $cdn_host ): string {
	$site    = preg_replace( '~^https?://(?:www\.)?~i', '', untrailingslashit( home_url() ) );
	$pattern = '~https?://(?:www\.)?' . preg_quote( $site, '~' )
		. '(/(?:wp-content/(?:uploads|themes|plugins)|wp-includes)/[^\s"\'<>()?#]+'
		. '\.(?:png|jpe?g|gif|webp|avif|svg|ico|css|js|woff2?|ttf|otf|eot|mov|mp4|m4v|webm))'
		. '(\?ver=[\w.+%-]*)?(?![\w./?&#%=-])~i';

	$rewritten = preg_replace_callback(
		$pattern,
		function ( array $match ) use ( $cdn_host ): string {
			return 'https://' . $cdn_host . $match[1] . clidive_cdn_version( $match[1], $match[2] ?? '' );
		},
		$html
	);

	return null === $rewritten ? $html : $rewritten;
}

/**
 * The CDN host caches `?ver=` files for a year, but theme code pins some
 * versions (style.css is always 1.8.4), so an edited file would keep its URL.
 * Version theme CSS and JS by modification time instead.
 */
function clidive_cdn_version( string $path, string $query ): string {
	if ( ! preg_match( '~^/wp-content(/themes/.+\.(?:css|js))$~i', $path, $match ) ) {
		return $query;
	}
	$file = WP_CONTENT_DIR . rawurldecode( $match[1] );
	return is_file( $file ) ? '?ver=' . filemtime( $file ) : $query;
}

/**
 * The Spotlight Instagram feed gets its image URLs from the REST API after the
 * page loads, so they never appear in the HTML rewritten below. Objects stay
 * objects on the way through JSON: an empty {} must not become [].
 */
add_filter( 'rest_post_dispatch', function ( $response, $server, $request ) {
	$cdn_host = clidive_cdn_host();
	if (
		'' === $cdn_host
		|| ! in_array( $request->get_route(), array( '/sl-insta/media', '/sl-insta/media/feed' ), true )
		|| ! $response instanceof WP_REST_Response
		|| $response->is_error()
	) {
		return $response;
	}

	$json = wp_json_encode( $response->get_data(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
	$data = false === $json ? null : json_decode( clidive_cdn_rewrite( $json, $cdn_host ) );
	if ( null !== $data ) {
		$response->set_data( $data );
	}
	return $response;
}, 10, 3 );

add_action( 'template_redirect', function () {
	$cdn_host = clidive_cdn_host();
	if ( '' === $cdn_host || is_feed() || is_robots() || is_trackback() || is_customize_preview() ) {
		return;
	}
	ob_start( function ( string $buffer ) use ( $cdn_host ): string {
		// Not a page (a sitemap, for example): leave it as it is.
		return false === stripos( $buffer, '<html' ) ? $buffer : clidive_cdn_rewrite( $buffer, $cdn_host );
	} );
} );
