<?php
/**
 * Plugin Name: UA Login
 * Plugin URI: https://github.com/portallcomua/ua-login
 * Description: Modern login, registration, password recovery and native Google OAuth for WordPress.
 * Version: 1.3.11
 * Author: UAServer
 * Author URI: https://uaserver.pp.ua/
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: ua-login
 * Domain Path: /languages
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Tested up to: 6.8
 * Update URI: https://github.com/portallcomua/ua-login
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'UA_LOGIN_VERSION', '1.3.11' );
define( 'UA_LOGIN_FILE', __FILE__ );
define( 'UA_LOGIN_BASENAME', plugin_basename( __FILE__ ) );
define( 'UA_LOGIN_PATH', plugin_dir_path( __FILE__ ) );
define( 'UA_LOGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'UA_LOGIN_GITHUB_REPO', 'portallcomua/ua-login' );

require_once UA_LOGIN_PATH . 'includes/class-ua-login.php';

register_activation_hook( __FILE__, array( 'UA_Login', 'activate' ) );

UA_Login::instance();
