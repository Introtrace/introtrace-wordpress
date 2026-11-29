<?php
/**
 * Prints the script on the public site.
 *
 * @package Introtrace
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Front-end output.
 */
final class Introtrace_Frontend {

	/**
	 * Hooks the output as early as wp_head allows.
	 *
	 * The script has to run before analytics and consent scripts, so it can see
	 * them fail. Priority 0 runs ahead of the default 10 used by most plugins.
	 */
	public static function init() {
		add_action( 'wp_head', array( __CLASS__, 'print_script' ), 0 );
	}

	/**
	 * Prints the inline script, if the plugin is configured and switched on.
	 */
	public static function print_script() {
		if ( is_admin() || is_feed() || is_customize_preview() ) {
			return;
		}

		$settings = Introtrace_Settings::get();
		if ( empty( $settings['enabled'] ) || '' === $settings['org_id'] ) {
			return;
		}

		$url = Introtrace_Snippet::script_url( $settings['host'], $settings['org_id'] );

		// Adds the site's CSP nonce when one is configured.
		wp_print_inline_script_tag(
			Introtrace_Snippet::build( $url ),
			array( 'id' => 'introtrace-bootstrap' )
		);
	}
}
