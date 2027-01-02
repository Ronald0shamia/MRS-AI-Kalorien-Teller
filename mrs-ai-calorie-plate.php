<?php
/**
 * Plugin Name: MRS AI Kalorien Teller
 * Description: KI-gestützte Kalorien- und Mahlzeitenanalyse – modulare technische Basis.
 * Version: 0.11.0
 * Author: MRS Digital
 * Text Domain: mrs-ai-calorie-plate
 * Domain Path: /languages
 * Requires at least: 6.2
 * Requires PHP: 8.1
 */

defined( 'ABSPATH' ) || exit;

define( 'MRS_AICP_VERSION', '0.11.0' );
define( 'MRS_AICP_FILE', __FILE__ );
define( 'MRS_AICP_PATH', plugin_dir_path( __FILE__ ) );
define( 'MRS_AICP_URL', plugin_dir_url( __FILE__ ) );

require_once MRS_AICP_PATH . 'includes/class-activator.php';
require_once MRS_AICP_PATH . 'includes/class-crypto.php';
require_once MRS_AICP_PATH . 'includes/class-settings.php';
require_once MRS_AICP_PATH . 'includes/class-prompts.php';
require_once MRS_AICP_PATH . 'includes/class-providers.php';
require_once MRS_AICP_PATH . 'includes/class-usage.php';
require_once MRS_AICP_PATH . 'includes/class-analyzer.php';
require_once MRS_AICP_PATH . 'includes/class-products.php';
require_once MRS_AICP_PATH . 'includes/class-frontend.php';
require_once MRS_AICP_PATH . 'includes/class-admin.php';
require_once MRS_AICP_PATH . 'includes/class-rest-api.php';
require_once MRS_AICP_PATH . 'includes/class-plugin.php';

register_activation_hook( __FILE__, array( 'MRS_AICP_Activator', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'MRS_AICP_Activator', 'deactivate' ) );

add_action(
    'plugins_loaded',
    static function () {
        load_plugin_textdomain( 'mrs-ai-calorie-plate', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
        MRS_AICP_Plugin::instance()->init();
    }
);
