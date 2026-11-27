<?php

namespace htrxuan\hdqr;

if (!defined('ABSPATH')) {
    exit;
}

final class HDQR_Core
{

    private static $instance = null;

    public static function get_instance()
    {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct()
    {
        $this->includes();
        $this->init_hooks();
    }

    private function __clone()
    {
    }

    private function includes()
    {
        require_once HDQR_PLUGIN_DIR . 'includes/class-hdqr-settings.php';
        require_once HDQR_PLUGIN_DIR . 'includes/class-hdqr-lists.php';
        require_once HDQR_PLUGIN_DIR . 'includes/class-hdqr-account.php';
        require_once HDQR_PLUGIN_DIR . 'includes/class-hdqr-admin.php';
    }

    private function init_hooks()
    {
        add_action('admin_notices', array($this, 'render_missing_woocommerce_notice'));

        if (!class_exists('WooCommerce')) {
            return;
        }

        // HDQR_Admin owns the hdwebmobile_hub_tabs registration used by the shared hub
        // page, so it must load unconditionally (not only when is_admin()).
        HDQR_Admin::get_instance();
        HDQR_Account::get_instance();
        add_action('init', array($this, 'maybe_flush_rewrite'), 99);
    }

    /** Flushes once after activation or a settings change, after the endpoint is registered. */
    public function maybe_flush_rewrite()
    {
        if (get_option('hdqr_flush_rewrite')) {
            delete_option('hdqr_flush_rewrite');
            flush_rewrite_rules(false);
        }
    }

    public function render_missing_woocommerce_notice()
    {
        $screen = get_current_screen();
        if (!$screen || 'plugins' !== $screen->id) {
            return;
        }

        if (!get_transient('hdqr_wc_missing_notice')) {
            return;
        }
        delete_transient('hdqr_wc_missing_notice');
        ?>
        <div class="notice notice-error is-dismissible">
            <p>
                <?php esc_html_e('HDWebmobile Quick Reorder requires WooCommerce to be installed and active. The plugin has been deactivated.', 'hdwebmobile-quick-reorder'); ?>
            </p>
        </div>
        <?php
    }
}
