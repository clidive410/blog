<?php
/**
 * Plugin Name: Clidive Members
 * Description: Recognises signed-in club members from the headers Caddy adds after forward_auth to the membership portal (X-Clidive-Member, X-Clidive-Member-Status, X-Clidive-Member-Id), and sends /login to the portal. Managed in the clidive410/blog repo.
 * Version: 1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const CLIDIVE_PORTAL_URL = 'https://members.clidive.org';

/** True when the visitor carries a valid membership-portal session (set by Caddy, never by the client). */
function clidive_is_member(): bool {
	return isset( $_SERVER['HTTP_X_CLIDIVE_MEMBER'] ) && '1' === $_SERVER['HTTP_X_CLIDIVE_MEMBER'];
}

/** 'active', 'expired', or '' when not a member. */
function clidive_member_status(): string {
	return clidive_is_member() ? (string) ( $_SERVER['HTTP_X_CLIDIVE_MEMBER_STATUS'] ?? '' ) : '';
}

/** Members-only content is visible to portal members and to WordPress editors/admins. */
function clidive_can_view_members_content(): bool {
	return clidive_is_member() || is_user_logged_in();
}

/** The old WP-Members /login page now hands over to the portal. */
add_action( 'template_redirect', function () {
	if ( is_page( 'login' ) && ! is_user_logged_in() ) {
		wp_redirect( CLIDIVE_PORTAL_URL . '/login', 302 );
		exit;
	}
} );

/** Make member pages uncacheable by intermediaries, since content varies by session. */
add_action( 'send_headers', function () {
	if ( clidive_is_member() ) {
		header( 'Cache-Control: private, no-store' );
	}
} );
