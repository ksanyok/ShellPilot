<?php
/**
 * Plugin Name: ShellPilot
 * Plugin URI: https://buyreadysite.com/shellpilot
 * Description: SSH-доступ и управление сервером прямо из админки WordPress. Терминал, генерация SSH-ключей и управление подключениями.
 * Version: 1.0.0
 * Author: BuyReadySite.com
 * Author URI: https://buyreadysite.com
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: shellpilot
 * Domain Path: /languages
 * Requires at least: 5.8
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'SHELLPILOT_VERSION', '1.0.0' );
define( 'SHELLPILOT_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'SHELLPILOT_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'SHELLPILOT_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

require_once SHELLPILOT_PLUGIN_DIR . 'includes/class-shellpilot.php';
require_once SHELLPILOT_PLUGIN_DIR . 'includes/class-shellpilot-admin.php';
require_once SHELLPILOT_PLUGIN_DIR . 'includes/class-shellpilot-terminal.php';
require_once SHELLPILOT_PLUGIN_DIR . 'includes/class-shellpilot-keys.php';
require_once SHELLPILOT_PLUGIN_DIR . 'includes/class-shellpilot-ajax.php';

register_activation_hook( __FILE__, array( 'ShellPilot', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'ShellPilot', 'deactivate' ) );

ShellPilot::get_instance();
