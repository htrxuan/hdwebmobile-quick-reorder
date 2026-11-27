<?php

namespace htrxuan\hdqr;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Three on/off switches, stored in one option.
 */
class HDQR_Settings
{

    const OPTION = 'hdqr_settings';

    public static function get()
    {
        $s = get_option(self::OPTION, array());
        $s = is_array($s) ? $s : array();
        return array(
            'reorder' => array_key_exists('reorder', $s) ? (bool) $s['reorder'] : true,
            'lists'   => array_key_exists('lists', $s) ? (bool) $s['lists'] : true,
            'sku'     => array_key_exists('sku', $s) ? (bool) $s['sku'] : true,
        );
    }

    public static function save($input)
    {
        update_option(self::OPTION, array(
            'reorder' => !empty($input['reorder']),
            'lists'   => !empty($input['lists']),
            'sku'     => !empty($input['sku']),
        ), true);
    }
}
