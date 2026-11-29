<?php
/**
 * Builds the Introtrace head script.
 *
 * The bootstrap template in bootstrap.php is generated from the Introtrace
 * frontend by bin/sync-bootstrap.mjs. Do not edit it by hand.
 *
 * @package Introtrace
 */

if ( ! defined( 'ABSPATH' ) && ! defined( 'INTROTRACE_TESTING' ) ) {
	exit;
}

/**
 * Produces the same script the Introtrace dashboard gives to customers.
 */
final class Introtrace_Snippet {

	/**
	 * Script URL for a host and organization ID.
	 *
	 * Both values must already be validated by Introtrace_Validator.
	 *
	 * @param string $host   Hostname.
	 * @param string $org_id Organization ID.
	 * @return string
	 */
	public static function script_url( $host, $org_id ) {
		return 'https://' . $host . '/?cid=' . rawurlencode( $org_id );
	}

	/**
	 * Inline JavaScript (no script tags) for a script URL.
	 *
	 * @param string $script_url Script URL.
	 * @return string
	 */
	public static function build( $script_url ) {
		static $template = null;
		if ( null === $template ) {
			$template = require __DIR__ . '/bootstrap.php';
		}

		// Same escaping as the dashboard: keep the URL from ending the script block.
		// phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- Kept free of WordPress so it can be tested alone.
		$encoded = json_encode( $script_url, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
		// The escape is built from two pieces: a backslash, then "u003c".
		$encoded = str_replace( '<', '\\' . 'u003c', $encoded );

		return str_replace( 'IGX_SCRIPT_URL', $encoded, $template );
	}

	/**
	 * The full script element, for showing in the settings screen.
	 *
	 * @param string $script_url Script URL.
	 * @return string
	 */
	public static function build_tag( $script_url ) {
		return '<script>' . self::build( $script_url ) . '</script>';
	}
}
