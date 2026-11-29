<?php
/**
 * Removes the plugin's saved settings when it is deleted.
 *
 * @package Introtrace
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'introtrace_settings' );
