<?php

namespace htrxuan\hdqr;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Purchase lists and the shared "put these items in the cart" logic.
 *
 * Lists belong to one customer and live in that customer's own user meta: every read and
 * write takes the user id from the logged-in session (never from the request), so one
 * customer can never see or change another customer's lists. Items are stored as product
 * ids, quantities and variation attributes only; prices are never stored and always come
 * from the current product when items go into the cart.
 */
class HDQR_Lists
{

    const META      = '_hdqr_purchase_lists';
    const MAX_LISTS = 20;
    const MAX_ITEMS = 200;
    const MAX_QTY   = 9999;

    /** @return array<string, array{name: string, items: array}> list id => list */
    public static function get_lists($user_id)
    {
        $lists = get_user_meta((int) $user_id, self::META, true);
        return is_array($lists) ? $lists : array();
    }

    public static function get_list($user_id, $list_id)
    {
        $lists = self::get_lists($user_id);
        return isset($lists[$list_id]) ? $lists[$list_id] : null;
    }

    private static function store($user_id, $lists)
    {
        update_user_meta((int) $user_id, self::META, $lists);
    }

    /**
     * Normalises one item: a real, non-trashed product id (variation ids allowed), a
     * quantity of 1..MAX_QTY, and variation attributes as attribute_* => value strings.
     *
     * @return array|null
     */
    public static function clean_item($product_id, $qty, $attrs = array())
    {
        $product = wc_get_product(absint($product_id));
        if (!$product || 'trash' === $product->get_status() || $product->is_type(array('variable', 'grouped', 'external'))) {
            return null;
        }
        $clean_attrs = array();
        foreach ((array) $attrs as $key => $value) {
            $key = sanitize_title((string) $key);
            if (0 === strpos($key, 'attribute_') && is_scalar($value)) {
                $clean_attrs[$key] = sanitize_text_field((string) $value);
            }
        }
        return array(
            'product_id' => $product->get_id(),
            'qty'        => max(1, min(self::MAX_QTY, absint($qty))),
            'attrs'      => $clean_attrs,
        );
    }

    /**
     * @param array[] $items Raw items (product_id, qty, attrs).
     * @return string|\WP_Error New list id.
     */
    public static function create($user_id, $name, $items = array())
    {
        $lists = self::get_lists($user_id);
        if (count($lists) >= self::MAX_LISTS) {
            return new \WP_Error('hdqr_limit', __('You have reached the maximum number of purchase lists.', 'hdwebmobile-quick-reorder'));
        }
        $name = mb_substr(sanitize_text_field($name), 0, 60);
        if ('' === $name) {
            $name = __('My purchase list', 'hdwebmobile-quick-reorder');
        }
        $id         = 'pl' . strtolower(wp_generate_password(8, false, false));
        $lists[$id] = array('name' => $name, 'items' => array());
        self::store($user_id, $lists);
        if ($items) {
            self::add_items($user_id, $id, $items);
        }
        return $id;
    }

    public static function rename($user_id, $list_id, $name)
    {
        $lists = self::get_lists($user_id);
        $name  = mb_substr(sanitize_text_field($name), 0, 60);
        if (isset($lists[$list_id]) && '' !== $name) {
            $lists[$list_id]['name'] = $name;
            self::store($user_id, $lists);
        }
    }

    public static function delete($user_id, $list_id)
    {
        $lists = self::get_lists($user_id);
        unset($lists[$list_id]);
        self::store($user_id, $lists);
    }

    /**
     * Adds items; the same product + attributes already in the list gets its quantity raised.
     *
     * @return int Number of items added or updated.
     */
    public static function add_items($user_id, $list_id, $items)
    {
        $lists = self::get_lists($user_id);
        if (!isset($lists[$list_id])) {
            return 0;
        }
        $count = 0;
        foreach ((array) $items as $raw) {
            $item = self::clean_item($raw['product_id'] ?? 0, $raw['qty'] ?? 1, $raw['attrs'] ?? array());
            if (!$item) {
                continue;
            }
            $key = $item['product_id'] . '|' . md5(wp_json_encode($item['attrs']));
            if (isset($lists[$list_id]['items'][$key])) {
                $lists[$list_id]['items'][$key]['qty'] = min(self::MAX_QTY, $lists[$list_id]['items'][$key]['qty'] + $item['qty']);
            } elseif (count($lists[$list_id]['items']) < self::MAX_ITEMS) {
                $lists[$list_id]['items'][$key] = $item;
            } else {
                continue;
            }
            $count++;
        }
        self::store($user_id, $lists);
        return $count;
    }

    /** Sets quantities (0 removes the item). $qtys: item key => qty. */
    public static function update_quantities($user_id, $list_id, $qtys)
    {
        $lists = self::get_lists($user_id);
        if (!isset($lists[$list_id])) {
            return;
        }
        foreach ((array) $qtys as $key => $qty) {
            $key = (string) $key;
            if (!isset($lists[$list_id]['items'][$key])) {
                continue;
            }
            $qty = absint($qty);
            if (0 === $qty) {
                unset($lists[$list_id]['items'][$key]);
            } else {
                $lists[$list_id]['items'][$key]['qty'] = min(self::MAX_QTY, $qty);
            }
        }
        self::store($user_id, $lists);
    }

    /* ---------- sources ---------- */

    /**
     * Items of an order that belongs to $user_id; empty when the order is someone else's.
     *
     * @return array[]
     */
    public static function items_from_order($user_id, $order_id)
    {
        $order = wc_get_order(absint($order_id));
        if (!$order || (int) $order->get_customer_id() !== (int) $user_id || !$user_id) {
            return array();
        }
        $items = array();
        foreach ($order->get_items() as $item) {
            /** @var \WC_Order_Item_Product $item */
            $pid   = $item->get_variation_id() ? $item->get_variation_id() : $item->get_product_id();
            $attrs = array();
            if ($item->get_variation_id()) {
                $variation = wc_get_product($item->get_variation_id());
                $attrs     = $variation ? $variation->get_variation_attributes() : array();
                foreach ($attrs as $key => $value) {
                    if ('' === $value) {
                        // "Any" attribute: take the value the customer actually bought.
                        $attrs[$key] = (string) $item->get_meta(str_replace('attribute_', '', $key), true);
                    }
                }
            }
            $items[] = array('product_id' => $pid, 'qty' => $item->get_quantity(), 'attrs' => $attrs);
        }
        return $items;
    }

    /** Items currently in the cart. */
    public static function items_from_cart()
    {
        $items = array();
        if (!WC()->cart) {
            return $items;
        }
        foreach (WC()->cart->get_cart() as $line) {
            $pid     = !empty($line['variation_id']) ? $line['variation_id'] : $line['product_id'];
            $items[] = array('product_id' => $pid, 'qty' => $line['quantity'], 'attrs' => isset($line['variation']) ? $line['variation'] : array());
        }
        return $items;
    }

    /**
     * Parses "SKU, qty" lines (comma, semicolon, tab or space separated; qty optional).
     *
     * @return array{items: array[], unknown: string[]}
     */
    public static function items_from_sku_text($text)
    {
        $items   = array();
        $unknown = array();
        $lines   = preg_split('/\r\n|\r|\n/', (string) $text);
        foreach (array_slice($lines, 0, 200) as $line) {
            $line = trim($line);
            if ('' === $line) {
                continue;
            }
            $parts = preg_split('/[\s,;]+/', $line);
            $sku   = sanitize_text_field($parts[0]);
            $qty   = isset($parts[1]) ? absint($parts[1]) : 1;
            $pid   = $sku ? wc_get_product_id_by_sku($sku) : 0;
            if (!$pid) {
                $unknown[] = $sku;
                continue;
            }
            $product = wc_get_product($pid);
            $attrs   = ($product && $product->is_type('variation')) ? $product->get_variation_attributes() : array();
            $items[] = array('product_id' => $pid, 'qty' => max(1, $qty), 'attrs' => $attrs);
        }
        return array('items' => $items, 'unknown' => $unknown);
    }

    /* ---------- into the cart ---------- */

    /**
     * Adds items to the cart at today's prices, skipping what can no longer be bought.
     *
     * @return array{added: int, skipped: string[]}
     */
    public static function add_to_cart($items)
    {
        $added   = 0;
        $skipped = array();
        foreach ((array) $items as $raw) {
            $item    = self::clean_item($raw['product_id'] ?? 0, $raw['qty'] ?? 1, $raw['attrs'] ?? array());
            $product = $item ? wc_get_product($item['product_id']) : null;
            if (!$product) {
                $skipped[] = __('a product that no longer exists', 'hdwebmobile-quick-reorder');
                continue;
            }
            $name = wp_strip_all_tags($product->get_name());
            if ('publish' !== get_post_status($product->get_parent_id() ? $product->get_parent_id() : $product->get_id()) || !$product->is_purchasable() || !$product->is_in_stock()) {
                $skipped[] = $name;
                continue;
            }
            $parent_id    = $product->get_parent_id() ? $product->get_parent_id() : $product->get_id();
            $variation_id = $product->is_type('variation') ? $product->get_id() : 0;
            $result       = WC()->cart->add_to_cart($parent_id, $item['qty'], $variation_id, $item['attrs']);
            if ($result) {
                $added++;
            } else {
                $skipped[] = $name;
            }
        }
        return array('added' => $added, 'skipped' => $skipped);
    }
}
