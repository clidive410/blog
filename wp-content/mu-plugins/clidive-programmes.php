<?php
/**
 * Plugin Name: Clidive Programmes
 * Description: Reads the dive and training programmes from the membership portal (/api/programmes) for the theme's programme pages. The portal decides when a programme is released; this plugin only asks for the view the visitor may see (public, or members with the shared token) and never lets a portal problem break the page: every failure means "no programme from the portal". Settings from the container environment: PROGRAMME_API_URL, PROGRAMME_API_TOKEN_FILE. Managed in the clidive410/blog repo.
 * Version: 1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Seconds a portal answer is reused, "nothing released" included, so that a page view normally
 * costs no request to the portal. A release or an edit shows on the site within this time;
 * ?programme=YYYY always asks the portal and shows it at once.
 */
const CLIDIVE_PROGRAMME_CACHE_SECONDS = 60;

/** Seconds the last good answer is kept, to keep showing the programme while the portal is unreachable. */
const CLIDIVE_PROGRAMME_STALE_SECONDS = DAY_IN_SECONDS;

/** Seconds the portal is left alone after it failed to answer, so a broken portal does not slow every page view. */
const CLIDIVE_PROGRAMME_DOWN_SECONDS = 30;

/** Seconds to wait for the portal before giving up. */
const CLIDIVE_PROGRAMME_TIMEOUT = 3;

/** An environment setting, or the contents of the file named by NAME_FILE (a Swarm secret). */
function clidive_programme_env( string $name ): string {
	$file = getenv( $name . '_FILE' );
	if ( $file && is_readable( $file ) ) {
		return trim( (string) file_get_contents( $file ) );
	}
	$value = getenv( $name );
	return false === $value ? '' : trim( (string) $value );
}

/** Base URL of the portal for server-side requests: the internal address when configured, else the public one. */
function clidive_programme_api_base(): string {
	$base = rtrim( clidive_programme_env( 'PROGRAMME_API_URL' ), '/' );
	if ( '' !== $base ) {
		return $base;
	}
	return function_exists( 'clidive_portal_url' ) ? clidive_portal_url() : 'https://members.clidive.org';
}

/**
 * The year asked for with ?programme=2027, or 0. The parameter is not "year": WordPress reserves
 * that for date archives and it breaks page URLs.
 */
function clidive_programme_requested_year(): int {
	$raw = isset( $_GET['programme'] ) && is_string( $_GET['programme'] ) ? $_GET['programme'] : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	return preg_match( '/^(19|20)[0-9]{2}$/', $raw ) ? (int) $raw : 0;
}

/**
 * Who may look at a programme of $kind before its release: the people who manage it in the
 * portal (portal admins, and the Diving Officer for the dive programme; roles from the last
 * sign-in through the portal) and WordPress editors and administrators.
 */
function clidive_programme_can_preview( string $kind ): bool {
	if ( ! is_user_logged_in() ) {
		return false;
	}
	if ( current_user_can( 'edit_posts' ) ) {
		return true;
	}
	$roles = json_decode( (string) get_user_meta( get_current_user_id(), 'clidive_roles', true ), true );
	return is_array( $roles ) && ( in_array( 'admin', $roles, true ) || ( 'dive' === $kind && in_array( 'diving_officer', $roles, true ) ) );
}

/** A plain string from untrusted JSON, without control characters other than new lines (a tab becomes a space). */
function clidive_programme_text( $value ): string {
	if ( ! is_scalar( $value ) ) {
		return '';
	}
	$text = str_replace( array( "\r", "\t" ), array( '', ' ' ), (string) $value );
	return trim( (string) preg_replace( '/[^\P{Cc}\n]+/u', '', $text ) );
}

/**
 * Formatted text from the portal (its Markdown rendered to HTML: intro_html, members_notes_html,
 * details_html), cut down to the few tags the programme needs. The portal already leaves out
 * typed HTML, scripts and images; this does not rely on it.
 */
function clidive_programme_rich( $value ): string {
	if ( ! is_string( $value ) || '' === trim( $value ) ) {
		return '';
	}
	$plain = array();
	$tags  = array_fill_keys( array( 'p', 'br', 'strong', 'em', 'del', 'ul', 'ol', 'li', 'blockquote', 'code', 'pre', 'hr' ), $plain );
	$tags['a'] = array( 'href' => true );
	return trim( wp_kses( $value, $tags, array( 'http', 'https', 'mailto', 'tel' ) ) );
}

/** A YYYY-MM-DD date from untrusted JSON, or ''. */
function clidive_programme_date( $value ): string {
	$value = is_string( $value ) ? $value : '';
	return preg_match( '/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/', $value ) && false !== strtotime( $value ) ? $value : '';
}

/**
 * Turns the portal's JSON into the fixed shape the templates use, or null when it is not a
 * programme. Everything is a string, int or bool afterwards; templates still escape on output.
 */
function clidive_programme_normalise( $json ): ?array {
	if ( ! is_array( $json ) || ! isset( $json['events'], $json['kind'], $json['year'] ) || ! is_array( $json['events'] ) || ! is_array( $json['kind'] ) ) {
		return null;
	}
	$year = (int) $json['year'];
	if ( $year < 1900 || $year > 2200 ) {
		return null;
	}
	$kind = $json['kind'];
	$out  = array(
		'year'          => $year,
		'title'         => clidive_programme_text( $json['title'] ?? '' ),
		'members'       => 'members' === ( $json['view'] ?? '' ),
		'released'      => ! empty( $json['released'] ),
		'intro'         => clidive_programme_text( $json['intro'] ?? '' ),
		'members_notes' => clidive_programme_text( $json['members_notes'] ?? '' ),
		// The same two texts with their formatting; '' from a portal that does not send them yet.
		'intro_html'         => clidive_programme_rich( $json['intro_html'] ?? '' ),
		'members_notes_html' => clidive_programme_rich( $json['members_notes_html'] ?? '' ),
		'kind'          => array(
			'event_label'     => clidive_programme_text( $kind['event_label'] ?? '' ) ?: 'Trip',
			'organiser_label' => clidive_programme_text( $kind['organiser_label'] ?? '' ) ?: 'Dive Manager',
			'uses_grade'      => ! empty( $kind['uses_grade'] ),
			'uses_bookings'   => ! empty( $kind['uses_bookings'] ),
			'uses_deposit'    => ! empty( $kind['uses_deposit'] ),
		),
		'events'        => array(),
	);
	foreach ( $json['events'] as $e ) {
		if ( ! is_array( $e ) || ! empty( $e['cancelled'] ) ) {
			continue; // a cancelled trip is not shown (the portal leaves it out as well)
		}
		$from = clidive_programme_date( $e['starts_on'] ?? '' );
		if ( '' === $from ) {
			continue;
		}
		$organiser       = is_array( $e['organiser'] ?? null ) ? $e['organiser'] : array();
		$email           = clidive_programme_text( $organiser['email'] ?? '' );
		$out['events'][] = array(
			'from'            => $from,
			'to'              => clidive_programme_date( $e['ends_on'] ?? '' ),
			'title'           => clidive_programme_text( $e['title'] ?? '' ),
			'location'        => clidive_programme_text( $e['location'] ?? '' ),
			'grade'           => clidive_programme_text( $e['grade'] ?? '' ),
			'details'         => clidive_programme_text( $e['details'] ?? '' ),
			'details_html'    => clidive_programme_rich( $e['details_html'] ?? '' ),
			'status_note'     => clidive_programme_text( $e['status_note'] ?? '' ),
			'full'            => ! empty( $e['full'] ),
			'organiser'       => clidive_programme_text( $organiser['name'] ?? '' ),
			'organiser_email' => is_email( $email ) ? $email : '',
			'has_spaces'      => isset( $e['spaces'] ) && is_numeric( $e['spaces'] ),
			'spaces'          => isset( $e['spaces'] ) && is_numeric( $e['spaces'] ) ? max( 0, (int) $e['spaces'] ) : 0,
			'spaces_left'     => isset( $e['spaces_left'] ) && is_numeric( $e['spaces_left'] ) ? max( 0, (int) $e['spaces_left'] ) : 0,
			'cost'            => clidive_programme_text( $e['cost'] ?? '' ),
			'deposit'         => clidive_programme_text( $e['deposit'] ?? '' ),
			'cost_note'       => clidive_programme_text( $e['cost_note'] ?? '' ),
			'deposit_code'    => clidive_programme_text( $e['deposit_code'] ?? '' ),
		);
	}
	return $out;
}

/** Cache key of one programme in one view; $which is a year or 'current'. */
function clidive_programme_cache_key( string $kind, string $which, bool $members ): string {
	return 'clidive_prog_' . md5( $kind . '|' . $which . '|' . ( $members ? 'm' : 'p' ) );
}

/**
 * One programme from the portal: $which is a year or 'current' (the latest released year).
 * $members asks for the members view, which needs the shared token; without a token the public
 * view is returned instead.
 *
 * Answers are cached for CLIDIVE_PROGRAMME_CACHE_SECONDS, also the answer "nothing released".
 * $fresh skips the cache and asks the portal now (the answer still refreshes the cache).
 * $preview also returns a programme that is not released yet (members view only, never cached).
 *
 * Returns null when the portal has no such released programme. When the portal cannot be asked,
 * the last good answer for 'current' (up to a day old) is returned if there is one, else null.
 * A single year has no such copy: it is only ever looked at on purpose, and a copy of a year
 * that was withdrawn since would have no reader to notice and clear it.
 *
 * If the portal refuses the token, the public view is returned: a member then sees the page a
 * visitor sees, not an error and not last year's programme.
 */
function clidive_programme_get( string $kind, $which, bool $members, bool $preview = false, bool $fresh = false ): ?array {
	if ( ! preg_match( '/^[a-z][a-z0-9-]*$/', $kind ) ) {
		return null;
	}
	$which = 'current' === $which ? 'current' : (string) (int) $which;
	if ( 'current' !== $which && ! preg_match( '/^[0-9]{4}$/', $which ) ) {
		return null;
	}
	$token = clidive_programme_env( 'PROGRAMME_API_TOKEN' );
	if ( '' === $token ) {
		$members = false;
		$preview = false;
	}
	if ( $members && get_transient( 'clidive_prog_token_refused' ) ) {
		// The portal refused the token a moment ago: do not ask with it again on every view.
		return $preview ? null : clidive_programme_get( $kind, $which, false, false, $fresh );
	}
	$preview   = $preview && $members;
	$cache_key = clidive_programme_cache_key( $kind, $which, $members );
	$stale_key = $cache_key . '_last';
	$use_stale = ! $preview && 'current' === $which;
	// The last good answer, for when the portal cannot be asked. Only for the plain page.
	$last_good = static function () use ( $use_stale, $stale_key ): ?array {
		$stale = $use_stale ? get_transient( $stale_key ) : false;
		return is_array( $stale ) ? $stale : null;
	};
	// Both views' last good answers go together: what one view learns is true for the other.
	$forget_last_good = static function () use ( $kind, $which ): void {
		delete_transient( clidive_programme_cache_key( $kind, $which, true ) . '_last' );
		delete_transient( clidive_programme_cache_key( $kind, $which, false ) . '_last' );
	};
	// The portal answered, but not with what was asked: fall back to the public view.
	$public_instead = static function ( string $why ) use ( $kind, $which, $members, $fresh ): ?array {
		error_log( 'clidive-programmes: ' . $kind . '/' . $which . ': ' . $why . '; showing the public view to members' ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		return $members ? clidive_programme_get( $kind, $which, false, false, $fresh ) : null;
	};
	if ( ! $preview && ! $fresh ) {
		$cached = get_transient( $cache_key );
		if ( is_array( $cached ) ) {
			return isset( $cached['none'] ) ? null : $cached;
		}
	}
	if ( get_transient( 'clidive_prog_down' ) ) {
		return $last_good();
	}
	$url  = clidive_programme_api_base() . '/api/programmes/' . $kind . '/' . $which . ( $preview ? '?preview=1' : '' );
	$args = array(
		'timeout'     => CLIDIVE_PROGRAMME_TIMEOUT,
		'redirection' => 0,
		'headers'     => array( 'Accept' => 'application/json' ),
	);
	if ( $members ) {
		$args['headers']['Authorization'] = 'Bearer ' . $token;
	}
	$response = wp_remote_get( $url, $args );
	$status   = is_wp_error( $response ) ? 0 : (int) wp_remote_retrieve_response_code( $response );
	if ( 404 === $status ) {
		// Nothing released (or withdrawn): remember that too, and forget the last good answers.
		if ( ! $preview ) {
			set_transient( $cache_key, array( 'none' => true ), CLIDIVE_PROGRAMME_CACHE_SECONDS );
			$forget_last_good();
		}
		return null;
	}
	if ( $members && ( 401 === $status || 403 === $status ) ) {
		// The token is wrong (rotated on one side only). The portal itself is fine.
		set_transient( 'clidive_prog_token_refused', 1, CLIDIVE_PROGRAMME_DOWN_SECONDS );
		return $preview ? null : $public_instead( 'the portal refused the token (HTTP ' . $status . ')' );
	}
	$programme = 200 === $status ? clidive_programme_normalise( json_decode( (string) wp_remote_retrieve_body( $response ), true ) ) : null;
	if ( $programme && 'current' !== $which && (string) $programme['year'] !== $which ) {
		$programme = null; // not the year that was asked for
	}
	if ( null === $programme ) {
		// The portal is unreachable, unhappy or not making sense: leave it alone for a moment.
		set_transient( 'clidive_prog_down', 1, CLIDIVE_PROGRAMME_DOWN_SECONDS );
		error_log( 'clidive-programmes: ' . $kind . '/' . $which . ': ' . ( is_wp_error( $response ) ? $response->get_error_message() : ( 200 === $status ? 'not a programme' : 'HTTP ' . $status ) ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		return $last_good();
	}
	if ( $members && ! $programme['members'] ) {
		return $public_instead( 'asked for the members view and got the public one' );
	}
	if ( ! $members ) {
		$programme['members'] = false; // never trust the answer to widen the view
	}
	if ( ! $preview ) {
		set_transient( $cache_key, $programme, CLIDIVE_PROGRAMME_CACHE_SECONDS );
		if ( $use_stale ) {
			// A last good answer for another year (the other view's, from before a release or a
			// withdrawal) is out of date now.
			$other = get_transient( clidive_programme_cache_key( $kind, $which, ! $members ) . '_last' );
			if ( is_array( $other ) && ( $other['year'] ?? 0 ) !== $programme['year'] ) {
				$forget_last_good();
			}
			set_transient( $stale_key, $programme, CLIDIVE_PROGRAMME_STALE_SECONDS );
		}
		if ( $fresh && 'current' !== $which ) {
			// Someone looked at this year directly: let the plain page catch up on its next view
			// (a release then shows there at once, not a minute later).
			delete_transient( clidive_programme_cache_key( $kind, 'current', true ) );
			delete_transient( clidive_programme_cache_key( $kind, 'current', false ) );
		}
	}
	return $programme;
}

/**
 * The portal programme a programme page shows, or null when there is none to show (nothing
 * released, or the portal cannot be reached and there is no recent copy): the page then says so.
 * The programmes once typed into the pages' ACF fields are no longer read.
 *
 * No parameter: the latest released year from the portal, from the cache (see
 * clidive_programme_get), so the page is fast. ?programme=YYYY: that year, asked from the portal
 * now, when it is released or for the people who may preview it; anyone else gets the page they
 * would get without the parameter, with no hint that the year exists.
 */
function clidive_programme_for_page( string $kind ): ?array {
	try {
		$members   = function_exists( 'clidive_can_view_members_content' ) && clidive_can_view_members_content();
		$requested = clidive_programme_requested_year();
		if ( $requested ) {
			$programme = clidive_programme_get( $kind, $requested, $members, false, true );
			if ( ! $programme && clidive_programme_can_preview( $kind ) ) {
				$programme = clidive_programme_get( $kind, $requested, true, true );
			}
			if ( $programme ) {
				return $programme;
			}
		}
		return clidive_programme_get( $kind, 'current', $members );
	} catch ( \Throwable $e ) {
		error_log( 'clidive-programmes: ' . $e->getMessage() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		return null;
	}
}

/** "£350" or "£45.50" from the portal's "350.00"; '' when there is no amount. */
function clidive_programme_pounds( string $amount ): string {
	if ( ! is_numeric( $amount ) ) {
		return '';
	}
	$formatted = number_format( (float) $amount, 2, '.', ',' );
	return '£' . ( str_ends_with( $formatted, '.00' ) ? substr( $formatted, 0, -3 ) : $formatted );
}

/** The "Cost (Deposit)" cell: "£350 (£200) plus flights", or just the note ("Free"). */
function clidive_programme_cost( array $event, bool $uses_deposit ): string {
	$cost    = clidive_programme_pounds( $event['cost'] );
	$deposit = $uses_deposit ? clidive_programme_pounds( $event['deposit'] ) : '';
	$parts   = array_filter( array( $cost, '' !== $deposit ? '(' . $deposit . ')' : '', $event['cost_note'] ), 'strlen' );
	return implode( ' ', $parts );
}

/** The "Spaces" cell: "Full", "3 of 10", or '' when the trip has no limit. */
function clidive_programme_spaces( array $event ): string {
	if ( ! $event['has_spaces'] ) {
		return '';
	}
	if ( 0 === $event['spaces_left'] ) {
		return 'Full';
	}
	return $event['spaces_left'] === $event['spaces'] ? (string) $event['spaces'] : $event['spaces_left'] . ' of ' . $event['spaces'];
}

/** Plain text from the portal as HTML: escaped, line breaks kept, web addresses made into links. */
function clidive_programme_html( string $text ): string {
	return make_clickable( nl2br( esc_html( $text ) ) );
}

/**
 * One of the programme's texts as HTML: $item[ $key . '_html' ] (formatted by the portal, already
 * filtered by clidive_programme_rich) when there is one, else the plain text $item[ $key ].
 * $inline returns a text that is a single paragraph without its <p>, to sit on a line with
 * other things.
 */
function clidive_programme_show( array $item, string $key, bool $inline = false ): string {
	$html = (string) ( $item[ $key . '_html' ] ?? '' );
	if ( '' === $html ) {
		$plain = clidive_programme_html( (string) ( $item[ $key ] ?? '' ) );
		return $inline || '' === $plain ? $plain : '<p>' . $plain . '</p>';
	}
	if ( $inline && 1 === substr_count( $html, '<p>' ) && preg_match( '#^<p>(.*)</p>$#s', $html, $m ) ) {
		return $m[1];
	}
	return $html;
}

/** The organisers of a programme with an email address, once each, in order of appearance. */
function clidive_programme_contacts( array $programme ): array {
	$contacts = array();
	foreach ( $programme['events'] as $event ) {
		if ( '' !== $event['organiser'] && '' !== $event['organiser_email'] ) {
			$contacts[ strtolower( $event['organiser_email'] ) ] = array(
				'name'  => $event['organiser'],
				'email' => $event['organiser_email'],
			);
		}
	}
	uasort( $contacts, static fn( $a, $b ) => strcasecmp( $a['name'], $b['name'] ) );
	return array_values( $contacts );
}

/**
 * The year of the portal programme the page is showing, or 0. programme-portal.php sets it
 * before the header is printed.
 */
function clidive_programme_shown_year( int $set = 0 ): int {
	static $year = 0;
	if ( $set ) {
		$year = $set;
	}
	return $year;
}

/**
 * The page's titles are typed in WordPress with a year ("Clidive's 2026 Dive Programme") and
 * nobody updates them when the portal releases the next programme. While a portal programme is
 * shown, a year in a title becomes that programme's year; a title without a year stays as it is.
 */
function clidive_programme_title_year( $title ) {
	$year = clidive_programme_shown_year();
	if ( ! $year || ! is_string( $title ) ) {
		return $title;
	}
	return (string) preg_replace( '/\b(?:19|20)[0-9]{2}\b/', (string) $year, $title );
}
add_filter( 'wp_title', 'clidive_programme_title_year', 99 );
add_filter( 'pre_get_document_title', 'clidive_programme_title_year', 99 );
add_filter( 'aioseo_title', 'clidive_programme_title_year', 99 ); // All in One SEO: <title>

/** All in One SEO's social titles (og:title, twitter:title), which carry a year of their own. */
function clidive_programme_social_title_year( $tags ) {
	if ( is_array( $tags ) ) {
		foreach ( array( 'og:title', 'twitter:title' ) as $key ) {
			if ( isset( $tags[ $key ] ) ) {
				$tags[ $key ] = clidive_programme_title_year( $tags[ $key ] );
			}
		}
	}
	return $tags;
}
add_filter( 'aioseo_facebook_tags', 'clidive_programme_social_title_year', 99 );
add_filter( 'aioseo_twitter_tags', 'clidive_programme_social_title_year', 99 );
