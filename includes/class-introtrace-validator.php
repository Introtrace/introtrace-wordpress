<?php
/**
 * Input validation. Plain PHP, no WordPress calls, so it can be tested alone.
 *
 * @package Introtrace
 */

if ( ! defined( 'ABSPATH' ) ) {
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
	 * Reads the organization ID and host out of pasted dashboard text.
	 *
	 * Works on the whole script, the script tag, or just the script URL.
	 *
	 * @param mixed $value Pasted text.
	 * @return array{org_id: string, host: string}|null
	 */
	public static function extract_from_script( $value ) {
		if ( ! is_string( $value ) ) {
			return null;
		}

		// The dashboard script is inline code that ends with the script URL, so look for the URL anywhere in the text.
		if ( 1 !== preg_match( '#https?://([A-Za-z0-9.-]+)/\?cid=([A-Za-z0-9_-]{8,64})(?![A-Za-z0-9_%-])#', $value, $match ) ) {
			return null;
		}

		$org_id = self::normalize_org_id( $match[2] );
		$host   = self::normalize_host( $match[1] );
		if ( null === $org_id || null === $host ) {
			return null;
		}

		return array(
			'org_id' => $org_id,
			'host'   => $host,
		);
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
