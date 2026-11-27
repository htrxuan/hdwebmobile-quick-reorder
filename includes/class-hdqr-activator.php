<?php

namespace htrxuan\hdqr;

if (!defined('ABSPATH')) {
    exit;
}

class HDQR_Activator
{

    public static function activate()
    {
        if (!self::is_woocommerce_active()) {
            deactivate_plugins(plugin_basename(HDQR_PLUGIN_FILE));
            set_transient('hdqr_wc_missing_notice', true, 30);
            return;
        }

        update_option('hdqr_flush_rewrite', 1, false);
    }

    public static function deactivate()
    {
        flush_rewrite_rules(false);
    }

    public static function is_woocommerce_active()
    {
        if (!function_exists('is_plugin_active')) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }

        return is_plugin_active('woocommerce/woocommerce.php') || class_exists('WooCommerce');
    }
}
