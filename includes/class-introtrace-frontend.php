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
			array_merge( array( 'id' => 'introtrace-bootstrap' ), self::optimizer_opt_outs() )
		);
	}

	/**
	 * Attributes that tell caching and optimization plugins to leave the script alone.
	 *
	 * The script has to run at the start of the page. Plugins that delay, defer,
	 * combine or move scripts (Easy Optimizer, WP Rocket, LiteSpeed, Autoptimize,
	 * Cloudflare Rocket Loader and others) would otherwise hold it back until the
	 * visitor interacts, and it would miss what it exists to catch.
	 *
	 * @return array<string, string|bool>
	 */
	private static function optimizer_opt_outs() {
		return array(
			'data-cfasync'             => 'false',
			'data-no-optimize'         => '1',
			'data-no-defer'            => '1',
			'data-noptimize'           => '1',
			'nowprocket'               => true,
			'data-wpfc-render'         => 'false',
			'data-jetpack-boost'       => 'ignore',
			'nitro-exclude'            => true,
			'data-pagespeed-no-defer'  => true,
			'data-wpmeteor-nooptimize' => 'true',
			'data-dont-merge'          => true,
			'data-no-delay-js'         => true,
			'data-loading-method'      => 'skip',
		);
	}
}
