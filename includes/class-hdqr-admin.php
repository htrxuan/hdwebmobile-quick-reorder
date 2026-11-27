<?php

namespace htrxuan\hdqr;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * The "Quick Reorder" hub tab: three switches. handle_save() checks manage_woocommerce and
 * a nonce before reading input.
 */
class HDQR_Admin
{

    const NONCE = 'hdqr_save_settings';
    const TAB   = 'quick-reorder';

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
        require_once HDQR_PLUGIN_DIR . 'includes/class-hdqr-hub.php';
        add_filter('hdwebmobile_hub_tabs', array($this, 'register_hub_tabs'));
        add_action('admin_post_hdqr_save_settings', array($this, 'handle_save'));
    }

    public function register_hub_tabs($tabs)
    {
        $tabs[self::TAB] = array(
            'label'  => __('Quick Reorder', 'hdwebmobile-quick-reorder'),
            'order'  => 173,
            'render' => array($this, 'render_page'),
        );
        return $tabs;
    }

    public function handle_save()
    {
        if (!current_user_can('manage_woocommerce')) {
            wp_die(esc_html__('You do not have permission to do this.', 'hdwebmobile-quick-reorder'));
        }
        if (!isset($_POST['hdqr_admin_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['hdqr_admin_nonce'])), self::NONCE)) {
            wp_die(esc_html__('Security check failed. Please try again.', 'hdwebmobile-quick-reorder'));
        }
        HDQR_Settings::save(array(
            'reorder' => !empty($_POST['reorder']),
            'lists'   => !empty($_POST['lists']),
            'sku'     => !empty($_POST['sku']),
        ));
        // The "Purchase lists" My Account page may have been switched on or off.
        update_option('hdqr_flush_rewrite', 1, false);
        wp_safe_redirect(admin_url('admin.php?page=hdwebmobile&tab=' . self::TAB . '&updated=1'));
        exit;
    }

    public function render_page()
    {
        if (!current_user_can('manage_woocommerce')) {
            wp_die(esc_html__('You do not have permission to do this.', 'hdwebmobile-quick-reorder'));
        }
        $s = HDQR_Settings::get();
        ?>
        <p><?php esc_html_e('Helps repeat and wholesale customers buy again quickly from their My Account area. Items always go into the cart at today\'s prices, and products that can no longer be bought are skipped with a message.', 'hdwebmobile-quick-reorder'); ?></p>
        <?php if (!empty($_GET['updated'])) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only success flag. ?>
            <div class="notice notice-success is-dismissible"><p><?php esc_html_e('Settings saved.', 'hdwebmobile-quick-reorder'); ?></p></div>
        <?php endif; ?>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <input type="hidden" name="action" value="hdqr_save_settings" />
            <?php wp_nonce_field(self::NONCE, 'hdqr_admin_nonce'); ?>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><?php esc_html_e('Reorder', 'hdwebmobile-quick-reorder'); ?></th>
                    <td><label><input type="checkbox" name="reorder" value="1" <?php checked($s['reorder']); ?> /> <?php esc_html_e('Show a "Reorder" button on past orders (My Account > Orders and the order page)', 'hdwebmobile-quick-reorder'); ?></label></td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('Purchase lists', 'hdwebmobile-quick-reorder'); ?></th>
                    <td><label><input type="checkbox" name="lists" value="1" <?php checked($s['lists']); ?> /> <?php esc_html_e('Let customers save named lists from their cart or past orders and add them to the cart in one click', 'hdwebmobile-quick-reorder'); ?></label></td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('Add by SKU', 'hdwebmobile-quick-reorder'); ?></th>
                    <td><label><input type="checkbox" name="sku" value="1" <?php checked($s['sku']); ?> /> <?php esc_html_e('Show a quick-order box where customers paste "SKU, quantity" lines', 'hdwebmobile-quick-reorder'); ?></label></td>
                </tr>
            </table>
            <?php submit_button(__('Save settings', 'hdwebmobile-quick-reorder')); ?>
        </form>
        <?php
    }
}
