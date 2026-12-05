<?php

/**
 * Plugin Name: HDWebmobile Quick Reorder
 * Plugin URI: https://hdwebmobile.com/plugins/hdwebmobile-quick-reorder/
 * Description: One-click reorder, saved purchase lists and add-by-SKU for repeat and wholesale buyers, right in My Account.
 * Version: 1.0.0
 * Author: htrxuan - Han Tran
 * Author URI: https://hdwebmobile.com/
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: hdwebmobile-quick-reorder
 * Domain Path: /languages
 * Requires Plugins: woocommerce
 * Requires PHP: 7.4
 * Requires at least: 6.4
 */

namespace htrxuan\hdqr;

if (!defined('ABSPATH')) {
    exit;
}

define('HDQR_VERSION', '1.0.0');
define('HDQR_PLUGIN_FILE', __FILE__);
define('HDQR_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('HDQR_PLUGIN_URL', plugin_dir_url(__FILE__));

require_once HDQR_PLUGIN_DIR . 'includes/class-hdqr-activator.php';

register_activation_hook(__FILE__, array(HDQR_Activator::class, 'activate'));
register_deactivation_hook(__FILE__, array(HDQR_Activator::class, 'deactivate'));

add_action('before_woocommerce_init', function () {
    if (class_exists('\Automattic\WooCommerce\Utilities\FeaturesUtil')) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', HDQR_PLUGIN_FILE, true);
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('cart_checkout_blocks', HDQR_PLUGIN_FILE, true);
    }
});

add_action('plugins_loaded', function () {
    require_once HDQR_PLUGIN_DIR . 'includes/class-hdqr-core.php';
    HDQR_Core::get_instance();
});

add_filter('plugin_action_links_' . plugin_basename(__FILE__), function ($links) {
    $donate_link = '<a href="https://paypal.me/htrxuan/20" target="_blank" rel="noopener noreferrer">' . esc_html__('Donate', 'hdwebmobile-quick-reorder') . '</a>';
    array_unshift($links, $donate_link);
    return $links;
});
