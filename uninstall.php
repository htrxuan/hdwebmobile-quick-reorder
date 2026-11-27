<?php

/**
 * Removes the plugin's settings and every customer's saved purchase lists.
 */
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

delete_option('hdqr_settings');
delete_option('hdqr_flush_rewrite');
delete_metadata('user', 0, '_hdqr_purchase_lists', '', true);
