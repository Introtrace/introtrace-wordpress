<?php
/**
 * Plugin Name:       Introtrace
 * Plugin URI:        https://github.com/Introtrace/introtrace-wordpress
 * Description:       Adds the Introtrace script to your site so analytics requests blocked by ad blockers can be recovered.
 * Version:           0.1.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Introtrace
 * Author URI:        https://introtrace.net/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       introtrace
 *
 * @package Introtrace
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'INTROTRACE_VERSION', '0.1.0' );
define( 'INTROTRACE_FILE', __FILE__ );

require_once __DIR__ . '/includes/class-introtrace-validator.php';
require_once __DIR__ . '/includes/class-introtrace-snippet.php';
require_once __DIR__ . '/includes/class-introtrace-settings.php';
require_once __DIR__ . '/includes/class-introtrace-frontend.php';

Introtrace_Frontend::init();

if ( is_admin() ) {
	Introtrace_Settings::init();
}
