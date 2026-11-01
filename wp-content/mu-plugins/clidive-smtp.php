<?php
/**
 * Plugin Name: Clidive SMTP
 * Description: Sends WordPress mail through SES SMTP using settings from the container environment (SMTP_HOST, SMTP_PORT, SMTP_USER_FILE, SMTP_PASS_FILE, MAIL_FROM, MAIL_FROM_NAME). Managed in the clidive410/blog repo; deployed to wp-content/mu-plugins.
 * Version: 1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function clidive_env( string $name, string $default = '' ): string {
	$file = getenv( $name . '_FILE' );
	if ( $file && is_readable( $file ) ) {
		return trim( (string) file_get_contents( $file ) );
	}
	$value = getenv( $name );
	return false === $value ? $default : $value;
}

add_action( 'phpmailer_init', function ( $phpmailer ) {
	$host = clidive_env( 'SMTP_HOST' );
	$user = clidive_env( 'SMTP_USER' );
	$pass = clidive_env( 'SMTP_PASS' );
	if ( '' === $host || '' === $user || '' === $pass ) {
		return; // not configured: leave PHP mail() in place
	}
	$phpmailer->isSMTP();
	$phpmailer->Host       = $host;
	$phpmailer->Port       = (int) clidive_env( 'SMTP_PORT', '587' );
	$phpmailer->SMTPSecure = 'tls';
	$phpmailer->SMTPAuth   = true;
	$phpmailer->AuthType   = 'LOGIN'; // relays such as Brevo advertise CRAM-MD5 but SMTP keys only work with LOGIN/PLAIN
	$phpmailer->Username   = $user;
	$phpmailer->Password   = $pass;
	$phpmailer->Timeout    = 15;
} );

add_filter( 'wp_mail_from', function ( $from ) {
	$configured = clidive_env( 'MAIL_FROM' );
	return '' !== $configured ? $configured : $from;
} );

add_filter( 'wp_mail_from_name', function ( $name ) {
	$configured = clidive_env( 'MAIL_FROM_NAME' );
	return '' !== $configured ? $configured : $name;
} );
