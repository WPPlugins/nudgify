<?php

defined('ABSPATH') or die('Restricted access!');

if (!function_exists('nudgify_woocommerce_enabled')) {
    function nudgify_woocommerce_enabled()
    {
        return in_array('woocommerce/woocommerce.php', apply_filters('active_plugins', get_option('active_plugins')));
    }
}

if (!function_exists('nudgify_woocommerce_version')) {
    function nudgify_woocommerce_version()
    {
        if (class_exists('WooCommerce')) {
            global $woocommerce;
            return $woocommerce->version;
        }
        return 'NA';
    }
}
