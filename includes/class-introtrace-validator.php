<?php
/**
 * Input validation. Plain PHP, no WordPress calls, so it can be tested alone.
 *
 * @package Introtrace
 */

if ( ! defined( 'ABSPATH' ) && ! defined( 'INTROTRACE_TESTING' ) ) {
	exit;
}

/**
 * Validates the two values a site owner types in.
 */
final class Introtrace_Validator {

	const DEFAULT_HOST = 'cdn.introtrace.com';

	/**
	 * Returns the organization ID if it looks valid, or null.
	 *
	 * The ID ends up in a script URL, so only URL-safe characters are allowed.
	 *
	 * @param mixed $value Raw input.
	 * @return string|null
	 */
	public static function normalize_org_id( $value ) {
		$value = is_string( $value ) ? trim( $value ) : '';
		return 1 === preg_match( '/^[A-Za-z0-9_-]{8,64}$/', $value ) ? $value : null;
	}

	/**
	 * Returns a bare hostname, the default host for empty input, or null.
	 *
	 * Accepts a pasted URL such as https://t.example.com/ and keeps the host.
	 *
	 * @param mixed $value Raw input.
	 * @return string|null
	 */
	public static function normalize_host( $value ) {
		$value = is_string( $value ) ? strtolower( trim( $value ) ) : '';
		if ( '' === $value ) {
			return self::DEFAULT_HOST;
		}

		if ( 1 === preg_match( '#^https?://#', $value ) ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url -- Kept free of WordPress so it can be tested alone.
			$host  = parse_url( $value, PHP_URL_HOST );
			$value = is_string( $host ) ? $host : '';
		} elseif ( substr( $value, -1 ) === '/' ) {
			$value = rtrim( $value, '/' );
		}

		$pattern = '/^(?=.{1,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+(?:[a-z]{2,63}|xn--[a-z0-9-]{1,59})$/';
		return 1 === preg_match( $pattern, $value ) ? $value : null;
	}
}
