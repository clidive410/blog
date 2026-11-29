<?php
/**
 * Plugin Name: Clidive Members
 * Description: Members-only content gating for the theme. A visitor is a member when they signed in through the membership portal (clidive-sso.php) and the portal reported an active membership; WordPress editors and administrators see members content too. /login starts the portal sign-in. Managed in the clidive410/blog repo.
 * Version: 2.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The membership portal (the OpenID Connect issuer). */
function clidive_portal_url(): string {
	$issuer = rtrim( (string) getenv( 'OIDC_ISSUER' ), '/' );
	return '' !== $issuer ? $issuer : 'https://members.clidive.org';
}

/** 'active', 'expired' or 'none' as reported by the portal at the last sign-in; '' when not signed in. */
function clidive_member_status(): string {
	if ( ! is_user_logged_in() ) {
		return '';
	}
	$status = get_user_meta( get_current_user_id(), 'clidive_membership_status', true );
	return is_string( $status ) && '' !== $status ? $status : 'none';
}

/** True when the signed-in user is a club member with an active membership. */
function clidive_is_member(): bool {
	return 'active' === clidive_member_status();
}

/** Members-only content is visible to active members and to WordPress editors/admins. */
function clidive_can_view_members_content(): bool {
	return clidive_is_member() || current_user_can( 'edit_posts' );
}

/**
 * Sign-in URL that returns the visitor to $return_to (default: the current page) afterwards.
 * It goes through wp-login.php?force_redirect=1, where the OpenID Connect plugin creates the
 * state and sends the browser to the portal. Only URLs on this site are passed on.
 */
function clidive_login_url( string $return_to = '' ): string {
	if ( '' === $return_to ) {
		$return_to = home_url( add_query_arg( null, null ) );
	}
	$site = wp_parse_url( home_url( '/' ), PHP_URL_HOST );
	if ( wp_parse_url( $return_to, PHP_URL_HOST ) !== $site ) {
		$return_to = home_url( '/' );
	}
	return add_query_arg(
		array(
			'redirect_to'    => rawurlencode( $return_to ),
			'force_redirect' => '1',
		),
		site_url( 'wp-login.php', 'login' )
	);
}

/**
 * The note shown where the "members should login" note would be, for a signed-in user who
 * cannot see members content (expired, or no membership on the portal account). '' otherwise.
 */
function clidive_inactive_member_note(): string {
	if ( ! is_user_logged_in() || clidive_can_view_members_content() ) {
		return '';
	}
	$portal = esc_url( clidive_portal_url() . '/' );
	if ( 'expired' === clidive_member_status() ) {
		return '<b>Note:</b> Your membership has expired, so members-only details are hidden. You can renew through the <a href="' . $portal . '">membership portal</a>.';
	}
	return '<b>Note:</b> Your account has no current club membership, so members-only details are hidden. See the <a href="' . $portal . '">membership portal</a>.';
}

/**
 * The old WP-Members /login page starts the portal sign-in and returns to the page the visitor
 * came from (or to ?redirect_to=). WP-Members actions on that page (?a=logout) are left alone.
 */
add_action( 'template_redirect', function () {
	if ( ! is_page( 'login' ) || isset( $_REQUEST['a'] ) ) {
		return;
	}
	$back = isset( $_GET['redirect_to'] ) ? esc_url_raw( wp_unslash( $_GET['redirect_to'] ) ) : wp_get_referer();
	$back = $back ? $back : home_url( '/' );
	if ( is_user_logged_in() ) {
		wp_safe_redirect( wp_validate_redirect( $back, home_url( '/' ) ), 302 );
		exit;
	}
	wp_redirect( clidive_login_url( $back ), 302 );
	exit;
} );

/** Pages for signed-in users vary by user: keep them out of shared caches. */
add_action( 'send_headers', function () {
	if ( is_user_logged_in() ) {
		header( 'Cache-Control: private, no-store' );
	}
} );

/**
 * Signed-in users get a "Membership Portal" link to their record on the portal, first in the
 * header's `loggedin` menu (the theme prints that menu only for signed-in users).
 */
add_filter( 'wp_nav_menu_items', function ( $items, $args ) {
	if ( ! is_user_logged_in() || ! isset( $args->menu ) || 'loggedin' !== $args->menu ) {
		return $items;
	}
	$link = '<li class="menu-item menu-item-portal"><a href="' . esc_url( clidive_portal_url() . '/me' ) . '">Membership Portal</a></li>';
	return $link . $items;
}, 10, 2 );
