<?php
/**
 * Plugin Name:       Takumi Advisor
 * Plugin URI:        https://github.com/moriyama-dev/takumi-advisor
 * Description:       Looks at your site and tells you, in plain words, what would make it better and what you would gain. Every suggestion can be done for free, and many take one click that you can undo.
 * Version:           0.1.0
 * Requires at least: 6.7
 * Requires PHP:      7.4
 * Author:            Yoshiro Moriyama (Takumi Web Services)
 * Author URI:        https://takumi.ca
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       takumi-advisor
 * Domain Path:       /languages
 *
 * @package TakumiAdvisor
 */

defined( 'ABSPATH' ) || exit;

define( 'TKADVISOR_VERSION', '0.1.0' );
define( 'TKADVISOR_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'TKADVISOR_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'TKADVISOR_BASENAME', plugin_basename( __FILE__ ) );

require_once TKADVISOR_PLUGIN_DIR . 'includes/class-tkadvisor-page.php';
require_once TKADVISOR_PLUGIN_DIR . 'includes/class-tkadvisor-options.php';
require_once TKADVISOR_PLUGIN_DIR . 'includes/class-tkadvisor-checks.php';
require_once TKADVISOR_PLUGIN_DIR . 'includes/class-tkadvisor-advice.php';
require_once TKADVISOR_PLUGIN_DIR . 'includes/class-tkadvisor-fixes.php';
require_once TKADVISOR_PLUGIN_DIR . 'includes/class-tkadvisor-report.php';
require_once TKADVISOR_PLUGIN_DIR . 'includes/class-tkadvisor-admin.php';

register_activation_hook( __FILE__, 'tkadvisor_activate' );

/**
 * Version 0.x supports single sites only: on a network, plugins, updates and
 * users belong to the network, and most of the advice would be wrong.
 */
function tkadvisor_activate() {
	if ( is_multisite() ) {
		deactivate_plugins( TKADVISOR_BASENAME );
		wp_die(
			esc_html__( 'Takumi Advisor does not support multisite networks yet.', 'takumi-advisor' ),
			esc_html__( 'Plugin activation failed', 'takumi-advisor' ),
			array( 'back_link' => true )
		);
	}
}

// The plugin has nothing to do outside the dashboard.
if ( is_admin() ) {
	add_action( 'plugins_loaded', array( 'TKAdvisor_Admin', 'init' ) );
}
