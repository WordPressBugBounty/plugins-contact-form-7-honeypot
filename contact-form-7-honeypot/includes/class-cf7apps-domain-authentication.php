<?php
/**
 * Domain authentication checks for the CF7 Apps dashboard sidebar.
 *
 * @package CF7Apps
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class CF7Apps_Domain_Authentication
 */
class CF7Apps_Domain_Authentication {

	const CACHE_KEY = 'cf7apps_domain_authentication_v3';

	const CACHE_TTL = 3600;

	/**
	 * Post SMTP Mail Tester API (same integration as Post SMTP plugin).
	 *
	 * @see https://smtper.postmansmtp.com/wp-json/mail-tester/v1
	 */
	const MAIL_TESTER_BASE_URL = 'https://smtper.postmansmtp.com/wp-json/mail-tester/v1';

	const MAIL_TESTER_WP_TOKEN = 'wp_9f3a7c2e8b1d4a6f5c8e9b2d1a3f7c6e';

	/**
	 * REST payload for the dashboard sidebar.
	 *
	 * @param bool $force_refresh Skip cached results.
	 * @return array
	 */
	public static function get_payload( $force_refresh = false ) {
		try {
			if ( ! $force_refresh ) {
				$cached = get_transient( self::CACHE_KEY );
				if ( is_array( $cached ) ) {
					return self::normalize_payload( $cached );
				}
			}

			$domain  = self::get_site_domain();
			$checks  = self::run_checks( $domain );
			$score   = self::calculate_score( $checks );
			$payload = array(
				'domain'               => $domain,
				'deliverability_score' => $score,
				'checks'               => $checks,
			);

			set_transient( self::CACHE_KEY, $payload, self::CACHE_TTL );

			return self::normalize_payload( $payload );
		} catch ( Throwable $e ) {
			// Never break the dashboard REST route — return a safe empty payload.
			return self::normalize_payload(
				array(
					'domain'               => self::get_site_domain(),
					'deliverability_score' => 0,
					'checks'               => self::get_failed_checks_fallback(),
				)
			);
		}
	}

	/**
	 * Fallback checks used when DNS/Mail Tester lookups fatally fail.
	 *
	 * @return array<int, array<string, string>>
	 */
	private static function get_failed_checks_fallback() {
		$smtp_status = 'fail';
		try {
			$smtp_status = self::check_smtp_connection() ? 'pass' : 'fail';
		} catch ( Throwable $e ) {
			$smtp_status = 'fail';
		}

		return array(
			array(
				'id'     => 'smtp',
				'label'  => __( 'SMTP Connection', 'contact-form-7-honeypot' ),
				'status' => $smtp_status,
			),
			array(
				'id'     => 'spf',
				'label'  => __( 'SPF', 'contact-form-7-honeypot' ),
				'status' => 'fail',
			),
			array(
				'id'     => 'dkim',
				'label'  => __( 'DKIM', 'contact-form-7-honeypot' ),
				'status' => 'fail',
			),
			array(
				'id'     => 'dmarc',
				'label'  => __( 'DMARC', 'contact-form-7-honeypot' ),
				'status' => 'fail',
			),
		);
	}

	/**
	 * Strip deprecated checks and recalculate score when reading cached data.
	 *
	 * @param array $payload Cached or fresh payload.
	 * @return array
	 */
	private static function normalize_payload( $payload ) {
		if ( empty( $payload['checks'] ) || ! is_array( $payload['checks'] ) ) {
			if ( empty( $payload['domain'] ) ) {
				$payload['domain'] = self::get_site_domain();
			}
			return $payload;
		}

		$checks = array_values(
			array_filter(
				$payload['checks'],
				static function ( $check ) {
					return empty( $check['id'] ) || 'bimi' !== $check['id'];
				}
			)
		);

		$payload['checks']               = $checks;
		$payload['deliverability_score'] = self::calculate_score( $checks );

		if ( empty( $payload['domain'] ) || 'yourdomain.com' === $payload['domain'] ) {
			$payload['domain'] = self::get_site_domain();
		}

		return $payload;
	}

	/**
	 * Clear cached authentication results.
	 *
	 * @return void
	 */
	public static function clear_cache() {
		delete_transient( self::CACHE_KEY );
		delete_transient( 'cf7apps_domain_authentication_v2' );
		delete_transient( 'cf7apps_domain_authentication' );
	}

	/**
	 * Dashboard overview stats.
	 *
	 * @return array
	 */
	public static function get_overview_stats() {
		$total_entries = 0;

		if ( class_exists( 'CF7Apps_Form_Entries' ) ) {
			$total_entries = (int) CF7Apps_Form_Entries::get_total_entries();
		}

		$cf7apps_settings = get_option( 'cf7apps_settings', array() );
		$spam_count       = 0;

		if ( isset( $cf7apps_settings['honeypot']['honeypot_count'] ) ) {
			$spam_count = (int) $cf7apps_settings['honeypot']['honeypot_count'];
		}

		return array(
			'total_entries'    => $total_entries,
			'spam_detections'  => $spam_count,
		);
	}

	/**
	 * Extract the site domain from the home URL.
	 *
	 * @return string
	 */
	private static function get_site_domain() {
		$host = wp_parse_url( home_url(), PHP_URL_HOST );

		if ( ! is_string( $host ) || '' === $host ) {
			$host = wp_parse_url( site_url(), PHP_URL_HOST );
		}

		if ( ! is_string( $host ) || '' === $host ) {
			return 'yourdomain.com';
		}

		if ( 0 === strpos( $host, 'www.' ) ) {
			$host = substr( $host, 4 );
		}

		return $host;
	}

	/**
	 * Run all authentication checks.
	 *
	 * @param string $domain Site domain.
	 * @return array<int, array<string, string>>
	 */
	private static function run_checks( $domain ) {
		// Temporary/staging hosts rarely have real SPF/DKIM/DMARC — skip slow DNS/API.
		if ( self::is_ephemeral_domain( $domain ) ) {
			return array(
				array(
					'id'     => 'smtp',
					'label'  => __( 'SMTP Connection', 'contact-form-7-honeypot' ),
					'status' => self::safe_bool_status( array( __CLASS__, 'check_smtp_connection' ) ),
				),
				array(
					'id'     => 'spf',
					'label'  => __( 'SPF', 'contact-form-7-honeypot' ),
					'status' => 'fail',
				),
				array(
					'id'     => 'dkim',
					'label'  => __( 'DKIM', 'contact-form-7-honeypot' ),
					'status' => 'fail',
				),
				array(
					'id'     => 'dmarc',
					'label'  => __( 'DMARC', 'contact-form-7-honeypot' ),
					'status' => 'fail',
				),
			);
		}

		// Only hit Mail Tester when Post SMTP is active — otherwise DNS-only (fast, no hangs).
		$mail_tester = array();
		if ( self::is_post_smtp_active() ) {
			try {
				$mail_tester = self::fetch_mail_tester_auth_results();
			} catch ( Throwable $e ) {
				$mail_tester = array();
			}
		}

		return array(
			array(
				'id'     => 'smtp',
				'label'  => __( 'SMTP Connection', 'contact-form-7-honeypot' ),
				'status' => self::safe_bool_status( array( __CLASS__, 'check_smtp_connection' ) ),
			),
			array(
				'id'     => 'spf',
				'label'  => __( 'SPF', 'contact-form-7-honeypot' ),
				'status' => self::safe_resolve_status( 'spf', $mail_tester, $domain ),
			),
			array(
				'id'     => 'dkim',
				'label'  => __( 'DKIM', 'contact-form-7-honeypot' ),
				'status' => self::safe_resolve_status( 'dkim', $mail_tester, $domain ),
			),
			array(
				'id'     => 'dmarc',
				'label'  => __( 'DMARC', 'contact-form-7-honeypot' ),
				'status' => self::safe_resolve_status( 'dmarc', $mail_tester, $domain ),
			),
		);
	}

	/**
	 * Whether the site domain looks like temporary/staging hosting.
	 *
	 * @param string $domain Domain host.
	 * @return bool
	 */
	private static function is_ephemeral_domain( $domain ) {
		$domain = strtolower( (string) $domain );
		$suffixes = array(
			'tastewp.com',
			'instawp.xyz',
			'instawp.co',
			'wpengine.com',
			'localsite',
			'local',
			'localhost',
			'test',
		);

		foreach ( $suffixes as $suffix ) {
			if ( $domain === $suffix || substr( $domain, -1 - strlen( $suffix ) ) === '.' . $suffix ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Resolve a check status without letting DNS/API errors escape.
	 *
	 * @param string               $check_id    Check id.
	 * @param array<string, mixed> $mail_tester Mail Tester data.
	 * @param string               $domain      Domain.
	 * @return string
	 */
	private static function safe_resolve_status( $check_id, $mail_tester, $domain ) {
		try {
			return self::resolve_auth_check_status( $check_id, $mail_tester, $domain );
		} catch ( Throwable $e ) {
			return 'fail';
		}
	}

	/**
	 * Run a boolean checker and map to pass/fail without throwing.
	 *
	 * @param callable $callback Checker.
	 * @return string
	 */
	private static function safe_bool_status( $callback ) {
		try {
			return call_user_func( $callback ) ? 'pass' : 'fail';
		} catch ( Throwable $e ) {
			return 'fail';
		}
	}

	/**
	 * Resolve SPF/DKIM/DMARC status via Mail Tester API, with DNS fallback.
	 *
	 * @param string               $check_id    spf|dkim|dmarc.
	 * @param array<string, mixed> $mail_tester Mail Tester response data.
	 * @param string               $domain      Site domain.
	 * @return string pass|fail
	 */
	private static function resolve_auth_check_status( $check_id, $mail_tester, $domain ) {
		if ( isset( $mail_tester[ $check_id ] ) && is_string( $mail_tester[ $check_id ] ) ) {
			return self::mail_tester_status_is_pass( $mail_tester[ $check_id ] ) ? 'pass' : 'fail';
		}

		switch ( $check_id ) {
			case 'spf':
				return self::check_spf( $domain ) ? 'pass' : 'fail';
			case 'dkim':
				return self::check_dkim( $domain ) ? 'pass' : 'fail';
			case 'dmarc':
				return self::check_dmarc( $domain ) ? 'pass' : 'fail';
			default:
				return 'fail';
		}
	}

	/**
	 * Whether a Mail Tester status value counts as passing.
	 *
	 * @param string $status Raw Mail Tester status.
	 * @return bool
	 */
	private static function mail_tester_status_is_pass( $status ) {
		return 'pass' === strtolower( trim( (string) $status ) );
	}

	/**
	 * Fetch SPF, DKIM, and DMARC results from the Post SMTP Mail Tester API.
	 *
	 * @return array<string, mixed>
	 */
	private static function fetch_mail_tester_auth_results() {
		$context = self::get_mail_tester_context();

		if ( empty( $context['test_email'] ) || empty( $context['selector'] ) ) {
			return array();
		}

		$url = add_query_arg(
			array(
				'test_email' => $context['test_email'],
				'selector'   => $context['selector'],
			),
			self::MAIL_TESTER_BASE_URL . '/email-auth-check'
		);

		$headers = array(
			'X-MT-Token-WP' => self::MAIL_TESTER_WP_TOKEN,
			'Site-URL'      => get_site_url(),
		);

		if ( ! empty( $context['api_key'] ) ) {
			$headers['API-KEY'] = $context['api_key'];
		}

		if ( ! empty( $_SERVER['REMOTE_ADDR'] ) ) {
			$headers['IP'] = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) );
		}

		$response = wp_remote_post(
			$url,
			array(
				'timeout'   => 5,
				'sslverify' => true,
				'headers'   => $headers,
			)
		);

		if ( is_wp_error( $response ) ) {
			return array();
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( 200 !== $code ) {
			return array();
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $body ) ) {
			return array();
		}

		if ( isset( $body['data'] ) && is_array( $body['data'] ) ) {
			return $body['data'];
		}

		return $body;
	}

	/**
	 * Build Mail Tester request context from Post SMTP settings when available.
	 *
	 * @return array{test_email: string, selector: string, api_key: string}
	 */
	private static function get_mail_tester_context() {
		$postman_options = get_option( 'postman_options', array() );
		$selector        = ! empty( $postman_options['transport_type'] )
			? sanitize_key( $postman_options['transport_type'] )
			: 'smtp';

		$test_email = '';
		if ( ! empty( $postman_options['sender_email'] ) ) {
			$test_email = sanitize_email( $postman_options['sender_email'] );
		}

		if ( ! is_email( $test_email ) ) {
			$test_email = sanitize_email( get_option( 'admin_email' ) );
		}

		if ( ! is_email( $test_email ) ) {
			$domain = self::get_site_domain();
			if ( 'yourdomain.com' !== $domain ) {
				$test_email = sanitize_email( 'admin@' . $domain );
			}
		}

		return array(
			'test_email' => is_email( $test_email ) ? $test_email : '',
			'selector'   => $selector,
			'api_key'    => self::get_postman_api_key( $postman_options, $selector ),
		);
	}

	/**
	 * Resolve provider API key from Post SMTP options (when required by Mail Tester).
	 *
	 * @param array  $options  Post SMTP options.
	 * @param string $selector Transport selector.
	 * @return string
	 */
	private static function get_postman_api_key( $options, $selector ) {
		$key_map = array(
			'sendgrid_api'   => 'sendgrid_api_key',
			'sendinblue_api' => 'sendinblue_api_key',
			'mandrill_api'   => 'mandrill_api_key',
			'sparkpost_api'  => 'sparkpost_api_key',
			'smtp2go_api'    => 'smtp2go_api_key',
			'sendpulse_api'  => 'sendpulse_api_key',
			'mailgun_api'    => 'mailgun_api_key',
			'postmark_api'   => 'postmark_api_key',
			'mailjet_api'    => 'mailjet_api_key',
			'elasticemail_api' => 'elasticemail_api_key',
			'mailersend_api' => 'mailersend_api_key',
			'mailtrap_api'   => 'mailtrap_api_key',
			'resend_api'     => 'resend_api_key',
			'emailit_api'    => 'emailit_api_key',
			'maileroo_api'   => 'maileroo_api_key',
			'sweego_api'     => 'sweego_api_key',
		);

		if ( empty( $key_map[ $selector ] ) || empty( $options[ $key_map[ $selector ] ] ) ) {
			return '';
		}

		return sanitize_text_field( (string) $options[ $key_map[ $selector ] ] );
	}

	/**
	 * Whether Post SMTP is active.
	 *
	 * @return bool
	 */
	private static function is_post_smtp_active() {
		if ( ! function_exists( 'is_plugin_active' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		return is_plugin_active( 'post-smtp/postman-smtp.php' )
			|| is_plugin_active( 'post-smtp/post-smtp.php' );
	}

	/**
	 * Calculate deliverability score from check results.
	 *
	 * @param array<int, array<string, string>> $checks Check results.
	 * @return int
	 */
	private static function calculate_score( $checks ) {
		if ( empty( $checks ) ) {
			return 0;
		}

		$passed = 0;

		foreach ( $checks as $check ) {
			if ( isset( $check['status'] ) && 'pass' === $check['status'] ) {
				++$passed;
			}
		}

		return (int) round( ( $passed / count( $checks ) ) * 100 );
	}

	/**
	 * Whether an SMTP plugin appears configured.
	 *
	 * @return bool
	 */
	private static function check_smtp_connection() {
		if ( self::is_post_smtp_active() ) {
			return true;
		}

		if ( ! function_exists( 'is_plugin_active' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$smtp_plugins = array(
			'wp-mail-smtp/wp_mail_smtp.php',
			'easy-wp-smtp/easy-wp-smtp.php',
			'fluent-smtp/fluent-smtp.php',
		);

		foreach ( $smtp_plugins as $plugin_file ) {
			if ( is_plugin_active( $plugin_file ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Check SPF TXT record.
	 *
	 * @param string $domain Site domain.
	 * @return bool
	 */
	private static function check_spf( $domain ) {
		return self::txt_record_contains( $domain, 'v=spf1' );
	}

	/**
	 * Check DKIM record using common selectors.
	 *
	 * @param string $domain Site domain.
	 * @return bool
	 */
	private static function check_dkim( $domain ) {
		// Keep the list short — each selector can trigger multiple DNS lookups.
		$selectors = array( 'default', 'google', 'selector1', 'selector2' );

		foreach ( $selectors as $selector ) {
			if ( self::txt_record_contains( $selector . '._domainkey.' . $domain, 'v=DKIM1' )
				|| self::has_dns_records( $selector . '._domainkey.' . $domain ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Check DMARC TXT record.
	 *
	 * @param string $domain Site domain.
	 * @return bool
	 */
	private static function check_dmarc( $domain ) {
		return self::txt_record_contains( '_dmarc.' . $domain, 'v=DMARC1' );
	}

	/**
	 * Whether a host has any DNS records.
	 *
	 * @param string $host DNS host.
	 * @return bool
	 */
	private static function has_dns_records( $host ) {
		$host = self::sanitize_dns_host( $host );
		if ( '' === $host || ! function_exists( 'dns_get_record' ) ) {
			return false;
		}

		// Prefer TXT only for DKIM hosts — cheapest and most relevant.
		$type = defined( 'DNS_TXT' ) ? DNS_TXT : ( defined( 'DNS_A' ) ? DNS_A : null );
		if ( null === $type ) {
			return false;
		}

		try {
			$records = @dns_get_record( $host, $type ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			return is_array( $records ) && ! empty( $records );
		} catch ( Throwable $e ) {
			return false;
		}
	}

	/**
	 * Whether TXT records contain a needle string.
	 *
	 * @param string $host   DNS host.
	 * @param string $needle Value to search for.
	 * @return bool
	 */
	private static function txt_record_contains( $host, $needle ) {
		$host = self::sanitize_dns_host( $host );
		if ( '' === $host || ! function_exists( 'dns_get_record' ) || ! defined( 'DNS_TXT' ) ) {
			return false;
		}

		try {
			$records = @dns_get_record( $host, DNS_TXT ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		} catch ( Throwable $e ) {
			return false;
		}

		if ( ! is_array( $records ) ) {
			return false;
		}

		foreach ( $records as $record ) {
			if ( empty( $record['txt'] ) ) {
				continue;
			}

			if ( false !== stripos( (string) $record['txt'], $needle ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Normalize a hostname for dns_get_record (rejects empty/invalid hosts).
	 *
	 * @param string $host Raw host.
	 * @return string
	 */
	private static function sanitize_dns_host( $host ) {
		$host = strtolower( trim( (string) $host ) );
		$host = preg_replace( '/\.$/', '', $host );

		if ( '' === $host || false !== strpos( $host, '..' ) ) {
			return '';
		}

		// Basic hostname validation — prevents ValueError from dns_get_record on PHP 8+.
		if ( ! preg_match( '/^[a-z0-9]([a-z0-9\-]*[a-z0-9])?(\.[a-z0-9]([a-z0-9\-]*[a-z0-9])?)*$/i', $host ) ) {
			return '';
		}

		return $host;
	}
}
