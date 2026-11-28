<?php

namespace DSERS_WOO_ALI\Common;

class DSERS_WOO_ALI_COMMON_Plugin
{

	/**
	 * The plugin instance.
	 *
	 * @var Plugin
	 */
	private $plugin;

	private static $object = null;

	/**
	 * Sets up initial instance properties
	 *
	 * @param \DSERS_WOO_ALI\DSERS_WOO_ALI_Plugin $plugin This plugin's instance.
	 * @return void
	 */
	public function __construct(\DSERS_WOO_ALI\DSERS_WOO_ALI_Plugin $plugin)
	{
		self::$object = $this;
		$this->plugin = $plugin;
	}

	public static function ds_woo_getDSersPluginStatus()
	{
		return array(
			'connected' => get_option('dsers_connected', false)
		);
	}

	private static function ds_woo_connectionDomain()
	{
		$parts = wp_parse_url( self::$object->plugin->ds_woo_getHomeDomain() );
		if ( ! is_array( $parts ) || ! in_array( $parts['scheme'] ?? '', array( 'http', 'https' ), true ) || empty( $parts['host'] )
			|| array_intersect( array( 'user', 'pass', 'query', 'fragment' ), array_keys( $parts ) ) ) {
			return '';
		}
		$port = isset( $parts['port'] ) ? ':' . $parts['port'] : '';
		return $parts['scheme'] . '://' . strtolower( $parts['host'] ) . $port . rtrim( $parts['path'] ?? '', '/' ) . '/';
	}

	public static function ds_woo_isReadyConnected( $check_connection = false )
	{
		$unknown = array( 'state' => 'unknown' );
		$url = self::$object->plugin->ds_woo_getApiURL();
		$domain = self::ds_woo_connectionDomain();
		if ( '' === $domain ) {
			return $unknown;
		}
		$option = DSERS_WOO_PLUGIN_TEST_BUILD ? 'dsers_plugin_connection_grant_test' : 'dsers_plugin_connection_grant';
		$consent_option = $option . '_consent';
		if ( $check_connection ) {
			update_option( $consent_option, $domain, false );
		}
		$can_check = $check_connection || $domain === get_option( $consent_option );
		$check_required = array( 'state' => 'check_required' );
		$missing_key = array( 'state' => 'not_connected' );
		$grant = get_option( $option, '' );
		if ( is_string( $grant ) && '' !== $grant ) {
			if ( ! $can_check ) {
				return $check_required;
			}
			$response = self::ds_woo_requestConnectionStatus( $url, array( 'domain' => $domain ), $grant );
			$code = (int) wp_remote_retrieve_response_code( $response );
			if ( 401 === $code ) {
				delete_option( $option );
				$missing_key = $unknown;
			} else {
				$status = self::ds_woo_parseConnectionStatus( $response );
				if ( 'not_connected' !== $status['state'] ) {
					return $status;
				}
			}
		}

		$labels = DSERS_WOO_PLUGIN_TEST_BUILD ? array( 'DSers Test', 'DSers' ) : array( 'DSers' );
		foreach ( $labels as $label ) {
			foreach ( self::ds_woo_getKeyCandidates( $label ) as $secret ) {
				if ( ! $can_check ) {
					return $check_required;
				}
				$missing_key = $unknown;
				$response = self::ds_woo_exchangeConnectionProof( $url, $domain, $secret );
				if ( 401 === (int) wp_remote_retrieve_response_code( $response ) ) {
					continue;
				}
				$status = self::ds_woo_parseConnectionStatus( $response );
				if ( in_array( $status['state'], array( 'connected', 'reauth_required' ), true ) ) {
					$body = json_decode( wp_remote_retrieve_body( $response ), true );
					if ( ! is_string( $body['grant'] ?? null ) || ! preg_match( '/^[A-Za-z0-9_-]+\.[A-Za-z0-9_-]{43}$/D', $body['grant'] ) || strlen( $body['grant'] ) > 2048 ) {
						return $unknown;
					}
					update_option( $option, $body['grant'], false );
				}
				return $status;
			}
		}
		return $missing_key;
	}

	private static function ds_woo_getKeyCandidates( $label )
	{
		global $wpdb;
		if ( 'DSers' === $label ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- WooCommerce has no public API for reading REST key secrets.
			$keys = $wpdb->get_col( $wpdb->prepare(
				"SELECT consumer_secret FROM {$wpdb->prefix}woocommerce_api_keys
				 WHERE description LIKE %s AND description <> %s AND description NOT LIKE %s ORDER BY key_id DESC LIMIT 5",
				'%' . $wpdb->esc_like( 'DSers' ) . '%', 'DSers Test', $wpdb->esc_like( 'DSers Test - API (' ) . '%)'
			) );
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Read the current WooCommerce Test keys without caching secrets.
			$keys = $wpdb->get_col( $wpdb->prepare(
				"SELECT consumer_secret FROM {$wpdb->prefix}woocommerce_api_keys
				 WHERE description = %s OR description LIKE %s ORDER BY key_id DESC LIMIT 5",
				$label, $wpdb->esc_like( $label . ' - API (' ) . '%)'
			) );
		}
		return array_filter( (array) $keys, static function ( $key ) {
			return is_string( $key ) && preg_match( '/^cs_[a-f0-9]{40}$/D', $key );
		} );
	}

	public static function ds_woo_verifyLegacyTestMailKey( $secret )
	{
		if ( ! DSERS_WOO_PLUGIN_TEST_BUILD ) {
			return 401;
		}
		foreach ( self::ds_woo_getKeyCandidates( 'DSers' ) as $existing ) {
			if ( ! hash_equals( $existing, $secret ) ) {
				continue;
			}
			$domain = self::ds_woo_connectionDomain();
			if ( '' === $domain ) {
				return 401;
			}
			$url = self::$object->plugin->ds_woo_getApiURL();
			$response = self::ds_woo_exchangeConnectionProof( $url, $domain, $existing );
			$code = (int) wp_remote_retrieve_response_code( $response );
			if ( 200 === $code ) {
				return 'connected' === self::ds_woo_parseConnectionStatus( $response )['state'] ? 200 : 401;
			}
			return 401 === $code ? 401 : 503;
		}
		return 401;
	}

	private static function ds_woo_exchangeConnectionProof( $url, $domain, $secret )
	{
		$timestamp = (string) time();
		$purpose = DSERS_WOO_PLUGIN_TEST_BUILD ? 'dsers-woo-plugin-status/v2/test' : 'dsers-woo-plugin-status/v1';
		$proof = hash_hmac( 'sha256', $purpose . "\n" . $domain . "\n" . $timestamp, $secret );
		return self::ds_woo_requestConnectionStatus( $url, array( 'domain' => $domain, 'timestamp' => $timestamp, 'proof' => $proof ) );
	}

	private static function ds_woo_requestConnectionStatus( $url, $data, $grant = '' )
	{
		$headers = array( 'Content-Type' => 'application/json', 'Accept' => 'application/json' );
		if ( '' !== $grant ) {
			$headers['Authorization'] = 'Bearer ' . $grant;
		}
		return wp_safe_remote_post( $url, array(
			'timeout' => 4,
			'redirection' => 0,
			'limit_response_size' => 4096,
			'headers' => $headers,
			'body' => wp_json_encode( $data ),
		) );
	}

	private static function ds_woo_parseConnectionStatus( $response )
	{
		if ( 200 === (int) wp_remote_retrieve_response_code( $response ) ) {
			$body = json_decode( wp_remote_retrieve_body( $response ), true );
			$state = $body['state'] ?? '';
			if ( 'connected' === $state && is_string( $body['account'] ?? null ) && is_email( $body['account'] ) ) {
				return array( 'state' => 'connected', 'user_name' => $body['account'] );
			}
			if ( in_array( $state, array( 'not_connected', 'reauth_required' ), true ) ) {
				return array( 'state' => $state );
			}
		}
		return array( 'state' => 'unknown' );
	}

	public function run()
	{
	}
}
