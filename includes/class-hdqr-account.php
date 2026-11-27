<?php

namespace htrxuan\hdqr;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * My Account: the "Reorder" and "Save as list" buttons on orders, and the
 * "Purchase lists" page with add-by-SKU.
 *
 * Every action needs a logged-in customer and a nonce tied to that action. The customer is
 * always the logged-in user; order ids from the request are only accepted for that
 * customer's own orders.
 */
final class HDQR_Account
{

    const ENDPOINT = 'purchase-lists';
    const NONCE    = 'hdqr_action';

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
        $s = HDQR_Settings::get();
        if ($s['lists'] || $s['sku']) {
            add_action('init', array(__CLASS__, 'add_endpoint'));
            add_filter('woocommerce_get_query_vars', array($this, 'query_vars'));
            add_filter('woocommerce_account_menu_items', array($this, 'menu_item'));
            add_action('woocommerce_account_' . self::ENDPOINT . '_endpoint', array($this, 'render_page'));
            add_filter('woocommerce_endpoint_' . self::ENDPOINT . '_title', array($this, 'page_title'));
        }
        add_filter('woocommerce_my_account_my_orders_actions', array($this, 'order_actions'), 20, 2);
        add_action('woocommerce_order_details_after_order_table', array($this, 'order_view_buttons'));
        add_action('wp_loaded', array($this, 'handle'), 20);
    }

    public static function add_endpoint()
    {
        add_rewrite_endpoint(self::ENDPOINT, EP_ROOT | EP_PAGES);
    }

    public function query_vars($vars)
    {
        $vars[self::ENDPOINT] = self::ENDPOINT;
        return $vars;
    }

    public function menu_item($items)
    {
        $out = array();
        foreach ($items as $key => $label) {
            $out[$key] = $label;
            if ('orders' === $key) {
                $out[self::ENDPOINT] = __('Purchase lists', 'hdwebmobile-quick-reorder');
            }
        }
        if (!isset($out[self::ENDPOINT])) {
            $out[self::ENDPOINT] = __('Purchase lists', 'hdwebmobile-quick-reorder');
        }
        return $out;
    }

    public function page_title()
    {
        return __('Purchase lists', 'hdwebmobile-quick-reorder');
    }

    private static function page_url($args = array())
    {
        return add_query_arg($args, wc_get_account_endpoint_url(self::ENDPOINT));
    }

    private static function action_url($action, $args = array())
    {
        return wp_nonce_url(add_query_arg(array_merge(array('hdqr' => $action), $args), wc_get_account_endpoint_url('orders')), self::NONCE . '_' . $action, 'hdqr_nonce');
    }

    /* ---------- order buttons ---------- */

    private static function can_reorder($order)
    {
        return HDQR_Settings::get()['reorder'] && $order instanceof \WC_Order && !$order->has_status(array('failed', 'cancelled', 'pending', 'checkout-draft'));
    }

    public function order_actions($actions, $order)
    {
        if (self::can_reorder($order)) {
            $actions['hdqr_reorder'] = array(
                'url'  => self::action_url('reorder', array('order' => $order->get_id())),
                'name' => __('Reorder', 'hdwebmobile-quick-reorder'),
            );
        }
        return $actions;
    }

    public function order_view_buttons($order)
    {
        if (!is_user_logged_in() || !$order instanceof \WC_Order || (int) $order->get_customer_id() !== get_current_user_id()) {
            return;
        }
        $s = HDQR_Settings::get();
        echo '<p class="hdqr-order-buttons">';
        if (self::can_reorder($order)) {
            printf('<a class="button wp-element-button" href="%1$s">%2$s</a> ', esc_url(self::action_url('reorder', array('order' => $order->get_id()))), esc_html__('Reorder', 'hdwebmobile-quick-reorder'));
        }
        if ($s['lists']) {
            printf('<a class="button wp-element-button" href="%1$s">%2$s</a>', esc_url(self::action_url('order_to_list', array('order' => $order->get_id()))), esc_html__('Save as purchase list', 'hdwebmobile-quick-reorder'));
        }
        echo '</p>';
    }

    /* ---------- request handling ---------- */

    private static function report($result)
    {
        if ($result['added']) {
            wc_add_notice(sprintf(
                /* translators: %d: number of products */
                _n('%d product was added to your cart at today\'s price.', '%d products were added to your cart at today\'s prices.', $result['added'], 'hdwebmobile-quick-reorder'),
                $result['added']
            ));
        }
        if ($result['skipped']) {
            wc_add_notice(
                /* translators: %s: comma-separated product names */
                sprintf(__('Not available any more, so not added: %s', 'hdwebmobile-quick-reorder'), implode(', ', $result['skipped'])),
                'notice'
            );
        }
    }

    public function handle()
    {
        // phpcs:disable WordPress.Security.NonceVerification -- the nonce for the requested action is verified right below before anything is done.
        $action = isset($_REQUEST['hdqr']) ? sanitize_key(wp_unslash($_REQUEST['hdqr'])) : '';
        if ('' === $action) {
            return;
        }
        $nonce = isset($_REQUEST['hdqr_nonce']) ? sanitize_text_field(wp_unslash($_REQUEST['hdqr_nonce'])) : '';
        // phpcs:enable
        if (!is_user_logged_in() || !wp_verify_nonce($nonce, self::NONCE . '_' . $action) || !function_exists('WC') || !WC()->cart) {
            return;
        }
        $user = get_current_user_id();
        $s    = HDQR_Settings::get();
        $back = self::page_url();

        // phpcs:disable WordPress.Security.NonceVerification -- verified above.
        $order_id = isset($_REQUEST['order']) ? absint($_REQUEST['order']) : 0;
        $list_id  = isset($_REQUEST['list']) ? sanitize_key(wp_unslash($_REQUEST['list'])) : '';

        switch ($action) {
            case 'reorder':
                if ($s['reorder']) {
                    $items = HDQR_Lists::items_from_order($user, $order_id);
                    if ($items) {
                        self::report(HDQR_Lists::add_to_cart($items));
                        $back = wc_get_cart_url();
                    } else {
                        wc_add_notice(__('That order could not be found.', 'hdwebmobile-quick-reorder'), 'error');
                        $back = wc_get_account_endpoint_url('orders');
                    }
                }
                break;

            case 'order_to_list':
                if ($s['lists']) {
                    $items = HDQR_Lists::items_from_order($user, $order_id);
                    $order = wc_get_order($order_id);
                    if ($items && $order) {
                        /* translators: %s: order number */
                        $id = HDQR_Lists::create($user, sprintf(__('Order #%s', 'hdwebmobile-quick-reorder'), $order->get_order_number()), $items);
                        self::notice_created($id);
                        $back = is_wp_error($id) ? $back : self::page_url(array('list' => $id));
                    }
                }
                break;

            case 'cart_to_list':
                if ($s['lists']) {
                    $items = HDQR_Lists::items_from_cart();
                    if (!$items) {
                        wc_add_notice(__('Your cart is empty.', 'hdwebmobile-quick-reorder'), 'error');
                    } else {
                        $name = isset($_POST['name']) ? sanitize_text_field(wp_unslash($_POST['name'])) : '';
                        $id   = HDQR_Lists::create($user, $name, $items);
                        self::notice_created($id);
                        $back = is_wp_error($id) ? $back : self::page_url(array('list' => $id));
                    }
                }
                break;

            case 'new_list':
                if ($s['lists']) {
                    $name = isset($_POST['name']) ? sanitize_text_field(wp_unslash($_POST['name'])) : '';
                    $id   = HDQR_Lists::create($user, $name);
                    self::notice_created($id);
                    $back = is_wp_error($id) ? $back : self::page_url(array('list' => $id));
                }
                break;

            case 'list_update':
                if ($s['lists'] && HDQR_Lists::get_list($user, $list_id)) {
                    $qtys = isset($_POST['qty']) && is_array($_POST['qty']) ? array_map('absint', wp_unslash($_POST['qty'])) : array();
                    $name = isset($_POST['name']) ? sanitize_text_field(wp_unslash($_POST['name'])) : '';
                    HDQR_Lists::update_quantities($user, $list_id, $qtys);
                    HDQR_Lists::rename($user, $list_id, $name);
                    if (!empty($_POST['to_cart'])) {
                        $list  = HDQR_Lists::get_list($user, $list_id);
                        $pick  = isset($_POST['pick']) && is_array($_POST['pick']) ? array_map('sanitize_text_field', wp_unslash($_POST['pick'])) : array();
                        $items = $pick ? array_intersect_key($list['items'], array_flip($pick)) : $list['items'];
                        self::report(HDQR_Lists::add_to_cart($items));
                        $back = wc_get_cart_url();
                    } else {
                        wc_add_notice(__('Purchase list saved.', 'hdwebmobile-quick-reorder'));
                        $back = self::page_url(array('list' => $list_id));
                    }
                }
                break;

            case 'list_delete':
                if ($s['lists'] && HDQR_Lists::get_list($user, $list_id)) {
                    HDQR_Lists::delete($user, $list_id);
                    wc_add_notice(__('Purchase list deleted.', 'hdwebmobile-quick-reorder'));
                }
                break;

            case 'sku':
                if ($s['sku']) {
                    $text   = isset($_POST['skus']) ? sanitize_textarea_field(wp_unslash($_POST['skus'])) : '';
                    $parsed = HDQR_Lists::items_from_sku_text($text);
                    if ($parsed['unknown']) {
                        /* translators: %s: comma-separated SKUs */
                        wc_add_notice(sprintf(__('These SKUs were not found: %s', 'hdwebmobile-quick-reorder'), implode(', ', array_slice($parsed['unknown'], 0, 20))), 'error');
                    }
                    if ($list_id && $s['lists'] && HDQR_Lists::get_list($user, $list_id)) {
                        $n = HDQR_Lists::add_items($user, $list_id, $parsed['items']);
                        /* translators: %d: number of products */
                        wc_add_notice(sprintf(_n('%d product added to the list.', '%d products added to the list.', $n, 'hdwebmobile-quick-reorder'), $n));
                        $back = self::page_url(array('list' => $list_id));
                    } elseif ($parsed['items']) {
                        self::report(HDQR_Lists::add_to_cart($parsed['items']));
                        $back = wc_get_cart_url();
                    }
                }
                break;
        }
        // phpcs:enable
        wp_safe_redirect($back);
        exit;
    }

    private static function notice_created($id)
    {
        if (is_wp_error($id)) {
            wc_add_notice($id->get_error_message(), 'error');
        } else {
            wc_add_notice(__('Purchase list created.', 'hdwebmobile-quick-reorder'));
        }
    }

    /* ---------- page ---------- */

    private static function form_open($action, $extra = array())
    {
        printf('<form method="post" action="%s">', esc_url(self::page_url()));
        printf('<input type="hidden" name="hdqr" value="%s" />', esc_attr($action));
        foreach ($extra as $k => $v) {
            printf('<input type="hidden" name="%1$s" value="%2$s" />', esc_attr($k), esc_attr($v));
        }
        wp_nonce_field(self::NONCE . '_' . $action, 'hdqr_nonce');
    }

    private function sku_form($list_id = '')
    {
        self::form_open('sku', $list_id ? array('list' => $list_id) : array());
        echo '<p><label for="hdqr-skus">' . esc_html__('Add by SKU: one product per line, "SKU, quantity"', 'hdwebmobile-quick-reorder') . '</label>';
        echo '<textarea id="hdqr-skus" name="skus" rows="4" style="width:100%;" placeholder="ABC-123, 4&#10;XYZ-9, 10"></textarea></p>';
        printf('<p><button type="submit" class="button wp-element-button">%s</button></p>', $list_id ? esc_html__('Add to this list', 'hdwebmobile-quick-reorder') : esc_html__('Add to cart', 'hdwebmobile-quick-reorder'));
        echo '</form>';
    }

    public function render_page()
    {
        $user = get_current_user_id();
        if (!$user) {
            return;
        }
        $s = HDQR_Settings::get();
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only: which of the customer's own lists to show.
        $list_id = isset($_GET['list']) ? sanitize_key(wp_unslash($_GET['list'])) : '';
        $list    = $list_id ? HDQR_Lists::get_list($user, $list_id) : null;

        if ($list && $s['lists']) {
            $this->render_list($list_id, $list);
            return;
        }

        if ($s['lists']) {
            $lists = HDQR_Lists::get_lists($user);
            echo '<h3>' . esc_html__('Your purchase lists', 'hdwebmobile-quick-reorder') . '</h3>';
            if ($lists) {
                echo '<table class="shop_table shop_table_responsive"><tbody>';
                foreach ($lists as $id => $l) {
                    echo '<tr><td><a href="' . esc_url(self::page_url(array('list' => $id))) . '">' . esc_html($l['name']) . '</a></td>';
                    /* translators: %d: number of products */
                    echo '<td>' . esc_html(sprintf(_n('%d product', '%d products', count($l['items']), 'hdwebmobile-quick-reorder'), count($l['items']))) . '</td></tr>';
                }
                echo '</tbody></table>';
            } else {
                echo '<p>' . esc_html__('No lists yet. Save your current cart or a past order as a list, or start an empty one.', 'hdwebmobile-quick-reorder') . '</p>';
            }

            self::form_open('cart_to_list');
            echo '<p><input type="text" name="name" maxlength="60" style="max-width:260px;" placeholder="' . esc_attr__('List name', 'hdwebmobile-quick-reorder') . '" aria-label="' . esc_attr__('List name', 'hdwebmobile-quick-reorder') . '" /> ';
            echo '<button type="submit" class="button wp-element-button">' . esc_html__('Save current cart as a list', 'hdwebmobile-quick-reorder') . '</button></p></form>';

            self::form_open('new_list');
            echo '<p><input type="text" name="name" maxlength="60" style="max-width:260px;" placeholder="' . esc_attr__('List name', 'hdwebmobile-quick-reorder') . '" aria-label="' . esc_attr__('List name', 'hdwebmobile-quick-reorder') . '" /> ';
            echo '<button type="submit" class="button wp-element-button">' . esc_html__('Create an empty list', 'hdwebmobile-quick-reorder') . '</button></p></form>';
        }

        if ($s['sku']) {
            echo '<h3>' . esc_html__('Quick order', 'hdwebmobile-quick-reorder') . '</h3>';
            $this->sku_form();
        }
    }

    private function render_list($list_id, $list)
    {
        echo '<p><a href="' . esc_url(self::page_url()) . '">&larr; ' . esc_html__('All purchase lists', 'hdwebmobile-quick-reorder') . '</a></p>';
        self::form_open('list_update', array('list' => $list_id));
        echo '<p><input type="text" name="name" maxlength="60" value="' . esc_attr($list['name']) . '" style="font-weight:600;width:100%;max-width:420px;" aria-label="' . esc_attr__('List name', 'hdwebmobile-quick-reorder') . '" /></p>';
        if ($list['items']) {
            echo '<table class="shop_table shop_table_responsive hdqr-list"><thead><tr><th></th><th>' . esc_html__('Product', 'hdwebmobile-quick-reorder') . '</th><th>' . esc_html__('Price now', 'hdwebmobile-quick-reorder') . '</th><th>' . esc_html__('Quantity', 'hdwebmobile-quick-reorder') . '</th></tr></thead><tbody>';
            foreach ($list['items'] as $key => $item) {
                $product = wc_get_product($item['product_id']);
                $name    = $product ? $product->get_name() : __('Product no longer available', 'hdwebmobile-quick-reorder');
                $avail   = $product && $product->is_purchasable() && $product->is_in_stock();
                echo '<tr>';
                printf('<td><input type="checkbox" name="pick[]" value="%1$s" %2$s aria-label="%3$s" /></td>', esc_attr($key), disabled(!$avail, true, false), esc_attr__('Select', 'hdwebmobile-quick-reorder'));
                echo '<td>' . ($product ? '<a href="' . esc_url($product->get_permalink()) . '">' . esc_html($name) . '</a>' : esc_html($name));
                if ($product && $product->get_sku()) {
                    echo ' <small>(' . esc_html($product->get_sku()) . ')</small>';
                }
                if ($product && !$avail) {
                    echo ' <small>&mdash; ' . esc_html__('not available right now', 'hdwebmobile-quick-reorder') . '</small>';
                }
                echo '</td>';
                echo '<td>' . ($product ? wp_kses_post($product->get_price_html()) : '&ndash;') . '</td>';
                printf('<td><input type="number" name="qty[%1$s]" value="%2$d" min="0" max="%3$d" style="width:5em;" /></td>', esc_attr($key), (int) $item['qty'], (int) HDQR_Lists::MAX_QTY);
                echo '</tr>';
            }
            echo '</tbody></table>';
            echo '<p class="description">' . esc_html__('Set a quantity to 0 to remove a product. Tick products to add only those; with nothing ticked, the whole list is added.', 'hdwebmobile-quick-reorder') . '</p>';
            echo '<p><button type="submit" name="to_cart" value="1" class="button alt wp-element-button">' . esc_html__('Add to cart', 'hdwebmobile-quick-reorder') . '</button> ';
        } else {
            echo '<p>' . esc_html__('This list is empty. Add products by SKU below.', 'hdwebmobile-quick-reorder') . '</p><p>';
        }
        echo '<button type="submit" class="button wp-element-button">' . esc_html__('Save list', 'hdwebmobile-quick-reorder') . '</button></p></form>';

        if (HDQR_Settings::get()['sku']) {
            $this->sku_form($list_id);
        }

        self::form_open('list_delete', array('list' => $list_id));
        echo '<p><button type="submit" class="button wp-element-button" onclick="return confirm(' . esc_attr(wp_json_encode(__('Delete this list?', 'hdwebmobile-quick-reorder'))) . ');">' . esc_html__('Delete list', 'hdwebmobile-quick-reorder') . '</button></p></form>';
    }
}
