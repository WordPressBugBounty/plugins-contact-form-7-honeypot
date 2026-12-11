<?php
/**
 * Per-client daily honeypot session blob.
 *
 * @package Contact_Form_7_Honeypot
 * @since 3.11.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Maximum client sessions stored per honeypot tag per day.
 */
define( 'HONEYPOT4CF7_MAX_CLIENT_SESSIONS', 500 );

/**
 * Drop client sessions older than this many seconds when pruning.
 */
define( 'HONEYPOT4CF7_CLIENT_SESSION_MAX_AGE', 2 * HOUR_IN_SECONDS );

/**
 * Whether per-client blob sessions are in use (same as dynamic honeypot).
 *
 * @return bool
 */
function honeypot4cf7_uses_per_client_blob() {
	/**
	 * Filter per-client honeypot blob mode (defaults to dynamic honeypot on/off).
	 *
	 * @param bool $enabled Whether dynamic honeypot is active.
	 */
	return (bool) apply_filters( 'honeypot4cf7_use_per_client_blob', honeypot4cf7_uses_dynamic_mode() );
}

/**
 * Validate client id format from POST.
 *
 * @param string $client_id Client id.
 * @return bool
 */
function honeypot4cf7_is_valid_client_id( $client_id ) {
	$client_id = sanitize_key( (string) $client_id );

	return (bool) preg_match( '/^[a-z0-9]{12,32}$/i', $client_id );
}

/**
 * Generate a new random client id.
 *
 * @return string
 */
function honeypot4cf7_generate_client_id() {
	return sanitize_key( wp_generate_password( 16, false, false ) );
}

/**
 * Load the daily blob for a honeypot tag.
 *
 * Legacy single-row transients are not migrated; a fresh blob is returned.
 *
 * @param string $field_name Honeypot tag name.
 * @return array{day_key:string,clients:array}
 */
function honeypot4cf7_load_daily_blob( $field_name ) {
	$day_key        = honeypot4cf7_get_day_key();
	$transient_name = honeypot4cf7_get_daily_transient_name( $field_name );
	$stored         = get_transient( $transient_name );

	$empty_blob = array(
		'day_key' => $day_key,
		'clients' => array(),
	);

	if ( ! is_array( $stored ) ) {
		return $empty_blob;
	}

	if ( isset( $stored['clients'] ) && is_array( $stored['clients'] ) ) {
		if ( ! isset( $stored['day_key'] ) || $stored['day_key'] !== $day_key ) {
			return $empty_blob;
		}

		return array(
			'day_key' => $day_key,
			'clients' => $stored['clients'],
		);
	}

	return $empty_blob;
}

/**
 * Prune client sessions by age and count caps.
 *
 * @param array $clients Clients map.
 * @return array
 */
function honeypot4cf7_prune_client_sessions( array $clients ) {
	$now = time();

	foreach ( $clients as $client_id => $session ) {
		if ( ! is_array( $session ) ) {
			unset( $clients[ $client_id ] );
			continue;
		}

		$created_at = isset( $session['created_at'] ) ? (int) $session['created_at'] : 0;

		if ( $created_at > 0 && ( $now - $created_at ) > HONEYPOT4CF7_CLIENT_SESSION_MAX_AGE ) {
			unset( $clients[ $client_id ] );
		}
	}

	if ( count( $clients ) <= HONEYPOT4CF7_MAX_CLIENT_SESSIONS ) {
		return $clients;
	}

	uasort(
		$clients,
		function ( $a, $b ) {
			$a_time = isset( $a['created_at'] ) ? (int) $a['created_at'] : 0;
			$b_time = isset( $b['created_at'] ) ? (int) $b['created_at'] : 0;

			return $a_time <=> $b_time;
		}
	);

	$overflow = count( $clients ) - HONEYPOT4CF7_MAX_CLIENT_SESSIONS;

	if ( $overflow > 0 ) {
		$clients = array_slice( $clients, $overflow, null, true );
	}

	return $clients;
}

/**
 * Persist the daily client blob.
 *
 * @param string $field_name Honeypot tag name.
 * @param array  $blob       Blob data.
 * @return bool
 */
function honeypot4cf7_save_daily_blob( $field_name, array $blob ) {
	$transient_name = honeypot4cf7_get_daily_transient_name( $field_name );

	if ( empty( $blob['clients'] ) || ! is_array( $blob['clients'] ) ) {
		delete_transient( $transient_name );
		return true;
	}

	$blob['clients'] = honeypot4cf7_prune_client_sessions( $blob['clients'] );

	if ( empty( $blob['clients'] ) ) {
		delete_transient( $transient_name );
		return true;
	}

	if ( ! isset( $blob['day_key'] ) ) {
		$blob['day_key'] = honeypot4cf7_get_day_key();
	}

	return (bool) set_transient( $transient_name, $blob, honeypot4cf7_get_seconds_until_day_end() );
}

/**
 * Read an existing client session (does not create).
 *
 * @param string $field_name Honeypot tag name.
 * @param string $client_id  Client id.
 * @return array|null
 */
function honeypot4cf7_get_client_session( $field_name, $client_id ) {
	$client_id = sanitize_key( (string) $client_id );

	if ( ! honeypot4cf7_is_valid_client_id( $client_id ) ) {
		return null;
	}

	$blob = honeypot4cf7_load_daily_blob( $field_name );

	if ( empty( $blob['clients'][ $client_id ] ) || ! is_array( $blob['clients'][ $client_id ] ) ) {
		return null;
	}

	return $blob['clients'][ $client_id ];
}

/**
 * Get or create a client session inside the daily blob.
 *
 * @param string      $field_name        Honeypot tag name.
 * @param string      $client_id         Client id.
 * @param mixed       $timecheck_enabled Time-check enabled.
 * @param mixed       $timecheck_value   Time-check seconds.
 * @return array{random_hash:string,field_name:string,transient_name:string,day_key:string,client_id:string,time_check:int}
 */
function honeypot4cf7_get_or_create_client_session( $field_name, $client_id, $timecheck_enabled = null, $timecheck_value = null ) {
	$honeypot4cf7_config = honeypot4cf7_get_config();

	if ( null === $timecheck_enabled ) {
		$timecheck_enabled = $honeypot4cf7_config['timecheck_enabled'];
	}

	if ( null === $timecheck_value ) {
		$timecheck_value = $honeypot4cf7_config['timecheck_value'];
	}

	$client_id = sanitize_key( (string) $client_id );

	if ( ! honeypot4cf7_is_valid_client_id( $client_id ) ) {
		$client_id = honeypot4cf7_generate_client_id();
	}

	$day_key        = honeypot4cf7_get_day_key();
	$transient_name = honeypot4cf7_get_daily_transient_name( $field_name );
	$blob           = honeypot4cf7_load_daily_blob( $field_name );

	$time_check_stored = 0;

	if ( honeypot4cf7_timecheck_is_enabled( $timecheck_enabled ) ) {
		$time_check_stored = is_array( $timecheck_value )
			? (int) reset( $timecheck_value )
			: (int) $timecheck_value;
	}

	if (
		isset( $blob['clients'][ $client_id ] )
		&& is_array( $blob['clients'][ $client_id ] )
		&& ! empty( $blob['clients'][ $client_id ]['expected_hp_name'] )
	) {
		$session = $blob['clients'][ $client_id ];

		return array(
			'random_hash'    => $day_key,
			'field_name'     => sanitize_key( $session['expected_hp_name'] ),
			'transient_name' => $transient_name,
			'day_key'        => $day_key,
			'client_id'      => $client_id,
			'time_check'     => isset( $session['time_check'] ) ? (int) $session['time_check'] : $time_check_stored,
		);
	}

	$dynamic_honeypot_name = sanitize_key( wp_generate_password( 12, false, false ) );

	$blob['clients'][ $client_id ] = array(
		'expected_hp_name' => $dynamic_honeypot_name,
		'time_check'       => $time_check_stored,
		'created_at'       => time(),
	);

	honeypot4cf7_save_daily_blob( $field_name, $blob );

	return array(
		'random_hash'    => $day_key,
		'field_name'     => $dynamic_honeypot_name,
		'transient_name' => $transient_name,
		'day_key'        => $day_key,
		'client_id'      => $client_id,
		'time_check'     => $time_check_stored,
	);
}

/**
 * Remove one client session from the daily blob.
 *
 * @param string $field_name Honeypot tag name.
 * @param string $client_id  Client id.
 * @return void
 */
function honeypot4cf7_remove_client_session( $field_name, $client_id ) {
	$client_id = sanitize_key( (string) $client_id );

	if ( ! honeypot4cf7_is_valid_client_id( $client_id ) ) {
		return;
	}

	$blob = honeypot4cf7_load_daily_blob( $field_name );

	if ( empty( $blob['clients'][ $client_id ] ) ) {
		return;
	}

	unset( $blob['clients'][ $client_id ] );

	honeypot4cf7_save_daily_blob( $field_name, $blob );
}
