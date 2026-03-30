<?php
/**
 * Plugin Name: autoTurnstile
 * Plugin URI: https://prolificdigital.com
 * Description: Automatically adds Cloudflare Turnstile fields to Gravity Forms missing spam protection.
 * Version: 1.0.0
 * Author: Prolific Digital
 * Author URI: https://prolificdigital.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: autoturnstile
 * Requires at least: 5.0
 * Requires PHP: 7.4
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Define plugin constants
define( 'AUTOTURNSTILE_VERSION', '1.0.0' );
define( 'AUTOTURNSTILE_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'AUTOTURNSTILE_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

// Require include files
require_once AUTOTURNSTILE_PLUGIN_DIR . 'includes/class-autoturnstile-logger.php';
require_once AUTOTURNSTILE_PLUGIN_DIR . 'includes/class-autoturnstile-field.php';
require_once AUTOTURNSTILE_PLUGIN_DIR . 'includes/class-autoturnstile-form-handler.php';
require_once AUTOTURNSTILE_PLUGIN_DIR . 'includes/class-autoturnstile-admin.php';
require_once AUTOTURNSTILE_PLUGIN_DIR . 'includes/class-autoturnstile-loader.php';

/**
 * Initialize the plugin on plugins_loaded hook
 */
function autoturnstile_init() {
    $loader = new AutoTurnstile_Loader();
    $loader->init();
}
add_action( 'plugins_loaded', 'autoturnstile_init' );
