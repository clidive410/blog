<?php
/**
 * Plugin Name: Clidive SSO
 * Description: Signs people in through the membership portal (OpenID Connect) with the OpenID Connect Generic Client plugin, configured from the container environment (OIDC_ISSUER, OIDC_CLIENT_ID, OIDC_CLIENT_SECRET_FILE). Adds PKCE and nonce, maps portal roles to WordPress roles, keeps minimal users and turns password login off. Managed in the clidive410/blog repo.
 * Version: 1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const CLIDIVE_SSO_SCOPE         = 'openid email profile clidive offline_access';
const CLIDIVE_SSO_STATE_TTL     = 1800; // seconds a sign-in may take at the portal (an email link included)
const CLIDIVE_SSO_STALE_DAYS    = 400;  // clidive_member users not seen for this long lose their status
const CLIDIVE_SSO_CRON_HOOK     = 'clidive_sso_housekeeping';
const CLIDIVE_SSO_MEMBER_ROLE   = 'clidive_member';
const CLIDIVE_SSO_STATE_PREFIX  = 'openid-connect-generic-state--';

/**
 * Provider and client settings from the environment, or null when SSO is not configured
 * (for example in the WP-CLI container, which does not get the OIDC variables).
 *
 * @return array{issuer:string,client_id:string,client_secret:string}|null
 */
function clidive_sso_config(): ?array {
	static $config = false;
	if ( false !== $config ) {
		return $config;
	}
	$issuer    = rtrim( (string) getenv( 'OIDC_ISSUER' ), '/' );
	$client_id = (string) getenv( 'OIDC_CLIENT_ID' );
	$secret    = '';
	$file      = (string) getenv( 'OIDC_CLIENT_SECRET_FILE' );
	if ( '' !== $file && is_readable( $file ) ) {
		$secret = trim( (string) file_get_contents( $file ) );
	} elseif ( false !== getenv( 'OIDC_CLIENT_SECRET' ) ) {
		$secret = trim( (string) getenv( 'OIDC_CLIENT_SECRET' ) );
	}
	$config = ( '' !== $issuer && '' !== $client_id && '' !== $secret )
		? array( 'issuer' => $issuer, 'client_id' => $client_id, 'client_secret' => $secret )
		: null;
	return $config;
}

/** True when the OpenID Connect plugin is active and configured, i.e. members can actually sign in. */
function clidive_sso_ready(): bool {
	return null !== clidive_sso_config() && class_exists( 'OpenID_Connect_Generic' );
}

/** True for WP-CLI and WP-Cron, which must keep working without a browser sign-in. */
function clidive_sso_is_cli_or_cron(): bool {
	return ( defined( 'WP_CLI' ) && WP_CLI ) || wp_doing_cron();
}

/*
 * ---------------------------------------------------------------------------
 * Plugin configuration: everything comes from the environment; values saved on the
 * plugin's settings page are overridden. Endpoints are the portal's fixed paths.
 * ---------------------------------------------------------------------------
 */
add_filter( 'openid-connect-generic-settings', function ( $settings ) {
	$c = clidive_sso_config();
	if ( null === $c ) {
		return $settings;
	}
	$i = $c['issuer'];
	$values = array(
		'login_type'               => 'button',
		'login_button_text'        => 'Sign in with Clidive',
		'client_id'                => $c['client_id'],
		'client_secret'            => $c['client_secret'],
		'scope'                    => CLIDIVE_SSO_SCOPE,
		'endpoint_login'           => $i . '/oauth/authorize',
		'endpoint_userinfo'        => $i . '/oauth/userinfo',
		'endpoint_token'           => $i . '/oauth/token',
		'endpoint_end_session'     => $i . '/oauth/end_session',
		'endpoint_jwks'            => $i . '/oauth/jwks',
		'issuer'                   => $i,
		'acr_values'               => '',
		'identity_key'             => 'email',
		'nickname_key'             => 'name',
		'email_format'             => '{email}',
		'displayname_format'       => '{name}',
		'identify_with_username'   => false,
		'state_time_limit'         => CLIDIVE_SSO_STATE_TTL,
		'no_sslverify'             => 0,
		'allow_internal_idp'       => 0,
		'enforce_privacy'          => 0,
		'alternate_redirect_uri'   => 0,
		'token_refresh_enable'     => 1,
		'link_existing_users'      => 1,
		'create_if_does_not_exist' => 1,
		'redirect_user_back'       => 1,
		'redirect_on_logout'       => 1,
	);
	foreach ( $values as $key => $value ) {
		$settings->$key = $value;
	}
	return $settings;
} );

/*
 * ---------------------------------------------------------------------------
 * PKCE (S256) and nonce. The portal requires both; the plugin (3.11) sends neither,
 * so they are added through its hooks. The code verifier and nonce are kept with the
 * plugin's state transient, which lives until the browser comes back.
 * ---------------------------------------------------------------------------
 */
function clidive_sso_b64url( string $bytes ): string {
	return rtrim( strtr( base64_encode( $bytes ), '+/', '-_' ), '=' );
}

/** The stored state data for a state value, or null. */
function clidive_sso_state( string $state ): ?array {
	if ( ! preg_match( '/^[0-9a-f]{32}$/', $state ) ) {
		return null;
	}
	$value = get_transient( CLIDIVE_SSO_STATE_PREFIX . $state );
	return ( is_array( $value ) && isset( $value[ $state ] ) && is_array( $value[ $state ] ) ) ? $value[ $state ] : null;
}

/** The state of the authorization response being handled, or ''. */
function clidive_sso_callback_state(): string {
	if ( ! wp_doing_ajax() || ( $_GET['action'] ?? '' ) !== 'openid-connect-authorize' ) {
		return '';
	}
	return is_string( $_GET['state'] ?? null ) ? sanitize_text_field( wp_unslash( $_GET['state'] ) ) : '';
}

add_filter( 'openid-connect-generic-new-state-value', function ( $state_value ) {
	foreach ( $state_value as $state => $data ) {
		$state_value[ $state ]['clidive_code_verifier'] = clidive_sso_b64url( random_bytes( 32 ) );
		$state_value[ $state ]['clidive_nonce']         = clidive_sso_b64url( random_bytes( 24 ) );
	}
	return $state_value;
} );

add_filter( 'openid-connect-generic-auth-url', function ( $url ) {
	parse_str( (string) wp_parse_url( $url, PHP_URL_QUERY ), $query );
	$data = clidive_sso_state( (string) ( $query['state'] ?? '' ) );
	if ( null === $data || empty( $data['clidive_code_verifier'] ) ) {
		return $url;
	}
	return $url
		. '&code_challenge=' . clidive_sso_b64url( hash( 'sha256', $data['clidive_code_verifier'], true ) )
		. '&code_challenge_method=S256'
		. '&nonce=' . rawurlencode( $data['clidive_nonce'] );
}, 10 );

add_filter( 'openid-connect-generic-alter-request', function ( $request, $operation ) {
	if ( 'get-authentication-token' === $operation ) {
		$data = clidive_sso_state( clidive_sso_callback_state() );
		if ( null !== $data && ! empty( $data['clidive_code_verifier'] ) ) {
			$request['body']['code_verifier'] = $data['clidive_code_verifier'];
		}
	}
	return $request;
}, 10, 2 );

add_filter( 'openid-connect-modify-id-token-claim-before-validation', function ( $claim ) {
	$state = clidive_sso_callback_state();
	if ( '' === $state || ! is_array( $claim ) ) {
		return $claim;
	}
	$data = clidive_sso_state( $state );
	$want = (string) ( $data['clidive_nonce'] ?? '' );
	if ( '' === $want || ! is_string( $claim['nonce'] ?? null ) || ! hash_equals( $want, $claim['nonce'] ) ) {
		return new WP_Error( 'invalid-nonce', 'The sign-in response did not match this request. Please try again.' );
	}
	return $claim;
} );

/*
 * ---------------------------------------------------------------------------
 * Minimal users: role from the portal roles, four meta values, nothing else.
 * ---------------------------------------------------------------------------
 */
add_action( 'init', function () {
	if ( null === get_role( CLIDIVE_SSO_MEMBER_ROLE ) ) {
		add_role( CLIDIVE_SSO_MEMBER_ROLE, 'Club member', array( 'read' => true ) );
	}
}, 1 );

/** WordPress role for a set of portal roles. */
function clidive_sso_wp_role( array $portal_roles ): string {
	if ( in_array( 'admin', $portal_roles, true ) ) {
		return 'administrator';
	}
	if ( in_array( 'editor', $portal_roles, true ) ) {
		return 'editor';
	}
	return CLIDIVE_SSO_MEMBER_ROLE;
}

/** Applies the claims of a successful sign-in to the WordPress user (runs on every sign-in). */
function clidive_sso_apply_claims( $user, $claim ): void {
	if ( ! $user instanceof WP_User || ! is_array( $claim ) ) {
		return;
	}
	$roles = array_values( array_filter( (array) ( $claim['roles'] ?? array() ), 'is_string' ) );
	$role  = clidive_sso_wp_role( $roles );
	if ( array_values( $user->roles ) !== array( $role ) ) {
		$user->set_role( $role );
	}

	$status = (string) ( $claim['membership_status'] ?? 'none' );
	if ( ! in_array( $status, array( 'active', 'expired', 'none' ), true ) ) {
		$status = 'none';
	}
	$member_id = $claim['member_id'] ?? '';
	update_user_meta( $user->ID, 'clidive_member_id', is_scalar( $member_id ) ? (string) $member_id : '' );
	update_user_meta( $user->ID, 'clidive_membership_status', $status );
	update_user_meta( $user->ID, 'clidive_roles', wp_json_encode( $roles ) );
	update_user_meta( $user->ID, 'clidive_last_sso', time() );

	$name = is_string( $claim['name'] ?? null ) ? trim( $claim['name'] ) : '';
	if ( '' !== $name && $name !== $user->display_name ) {
		wp_update_user( array( 'ID' => $user->ID, 'display_name' => $name ) );
	}
}
add_action( 'openid-connect-generic-update-user-using-current-claim', 'clidive_sso_apply_claims', 10, 2 );

/** SSO users never sign in with a password: new users and existing users taken over by SSO get a random one. */
function clidive_sso_unusable_password( int $user_id ): void {
	wp_set_password( wp_generate_password( 64, true, true ), $user_id );
}
add_action( 'openid-connect-generic-user-create', function ( $user ) {
	if ( $user instanceof WP_User ) {
		clidive_sso_unusable_password( $user->ID );
	}
} );
add_action( 'openid-connect-generic-user-update', function ( $uid ) {
	clidive_sso_unusable_password( (int) $uid );
} );

/** New users get only login, email, nickname and display name: no first or last name. */
add_filter( 'openid-connect-generic-alter-user-data', function ( $data ) {
	unset( $data['first_name'], $data['last_name'] );
	return $data;
} );

/**
 * The plugin keeps the last ID token and userinfo claims in user meta; reduce them to what it
 * reads later (issuer and subject). The token response is kept as is: its ID token is the
 * id_token_hint for the portal logout and its refresh token keeps the session aligned.
 */
add_action( 'openid-connect-generic-user-logged-in', function ( $user ) {
	if ( ! $user instanceof WP_User ) {
		return;
	}
	$id_claim = get_user_option( 'openid-connect-generic-last-id-token-claim', $user->ID );
	if ( is_array( $id_claim ) ) {
		update_user_option( $user->ID, 'openid-connect-generic-last-id-token-claim', array_intersect_key( $id_claim, array_flip( array( 'iss', 'sub', 'aud', 'exp', 'iat' ) ) ) );
	}
	$user_claim = get_user_option( 'openid-connect-generic-last-user-claim', $user->ID );
	if ( is_array( $user_claim ) ) {
		update_user_option( $user->ID, 'openid-connect-generic-last-user-claim', array_intersect_key( $user_claim, array( 'sub' => true ) ) );
	}
} );

/*
 * ---------------------------------------------------------------------------
 * No password login. Only active once SSO works, so a missing plugin or secret never locks
 * everyone out; WP-CLI and cron are never affected.
 * ---------------------------------------------------------------------------
 */

/** wp-login.php (GET): only the "Sign in with Clidive" button, which the plugin adds through login_message. */
add_action( 'login_form_login', function () {
	if ( ! clidive_sso_ready() || 'GET' !== ( $_SERVER['REQUEST_METHOD'] ?? 'GET' ) ) {
		return;
	}
	$notice = '';
	if ( isset( $_GET['loggedout'] ) ) {
		$notice = '<p class="message">You are now signed out.</p>';
	}
	login_header( 'Sign in', $notice );
	echo '<p style="text-align:center">Members, committee and website editors sign in with their Clidive membership portal account.</p>';
	login_footer();
	exit;
} );

/** After a refused POST WordPress shows its form again: hide it, the button stays. */
add_action( 'login_head', function () {
	if ( clidive_sso_ready() ) {
		echo '<style>#loginform,#nav,.privacy-policy-page-link{display:none}</style>';
	}
} );

/** Refuse every password sign-in (wp-login.php, WP-Members forms, XML-RPC), except from WP-CLI and cron. */
add_filter( 'authenticate', function ( $user, $username, $password ) {
	if ( ! clidive_sso_ready() || clidive_sso_is_cli_or_cron() ) {
		return $user;
	}
	if ( '' === (string) $username && '' === (string) $password ) {
		return $user;
	}
	return new WP_Error( 'clidive_sso_only', '<strong>Password sign-in is turned off.</strong> Use “Sign in with Clidive”.' );
}, 100, 3 );

/** No password reset, no registration, no application passwords. */
add_filter( 'allow_password_reset', function ( $allow ) {
	return ( clidive_sso_ready() && ! clidive_sso_is_cli_or_cron() ) ? false : $allow;
} );
add_filter( 'option_users_can_register', '__return_zero' );
add_filter( 'wp_is_application_passwords_available', '__return_false' );
foreach ( array( 'lostpassword', 'retrievepassword', 'resetpass', 'rp', 'register' ) as $clidive_sso_action ) {
	add_action( 'login_form_' . $clidive_sso_action, function () {
		if ( clidive_sso_ready() ) {
			wp_safe_redirect( site_url( 'wp-login.php', 'login' ) );
			exit;
		}
	} );
}
unset( $clidive_sso_action );

/**
 * Logout goes on to the portal's end_session (the plugin's logout_redirect filter adds the
 * id_token_hint) and the portal returns to the site home, its registered post-logout URI.
 */
add_filter( 'logout_redirect', function ( $redirect_to, $requested, $user ) {
	if ( clidive_sso_ready() && $user instanceof WP_User && get_user_option( 'openid-connect-generic-last-token-response', $user->ID ) ) {
		return home_url( '/' );
	}
	return $redirect_to;
}, 10, 3 );

/*
 * ---------------------------------------------------------------------------
 * Members do not use the dashboard: no toolbar, and wp-admin sends them home
 * (admin-ajax.php stays reachable: it is the OIDC callback).
 * ---------------------------------------------------------------------------
 */
add_filter( 'show_admin_bar', function ( $show ) {
	return current_user_can( 'edit_posts' ) ? $show : false;
} );
add_action( 'admin_init', function () {
	if ( wp_doing_ajax() || clidive_sso_is_cli_or_cron() || ! is_user_logged_in() || current_user_can( 'edit_posts' ) ) {
		return;
	}
	if ( 'admin-post.php' === ( $GLOBALS['pagenow'] ?? '' ) ) {
		return;
	}
	wp_safe_redirect( home_url( '/' ) );
	exit;
} );

/*
 * ---------------------------------------------------------------------------
 * Housekeeping: once a day, members not signed in for 400 days lose their status.
 * Nothing is deleted.
 * ---------------------------------------------------------------------------
 */
add_action( 'init', function () {
	if ( ! wp_next_scheduled( CLIDIVE_SSO_CRON_HOOK ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', CLIDIVE_SSO_CRON_HOOK );
	}
} );

/** Sets clidive_membership_status=none for clidive_member users whose last SSO sign-in is too old. Returns the count. */
function clidive_sso_expire_stale_members(): int {
	$ids = get_users( array(
		'role'       => CLIDIVE_SSO_MEMBER_ROLE,
		'fields'     => 'ID',
		'number'     => -1,
		'meta_query' => array(
			'relation' => 'AND',
			array(
				'key'     => 'clidive_last_sso',
				'value'   => time() - CLIDIVE_SSO_STALE_DAYS * DAY_IN_SECONDS,
				'compare' => '<',
				'type'    => 'NUMERIC',
			),
			array(
				'key'     => 'clidive_membership_status',
				'value'   => 'none',
				'compare' => '!=',
			),
		),
	) );
	foreach ( $ids as $id ) {
		update_user_meta( (int) $id, 'clidive_membership_status', 'none' );
	}
	return count( $ids );
}
add_action( CLIDIVE_SSO_CRON_HOOK, 'clidive_sso_expire_stale_members' );
