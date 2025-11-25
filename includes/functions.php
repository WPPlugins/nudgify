<?php

defined('ABSPATH') or exit('Restricted access!');

if (! function_exists('nudgify_woocommerce_enabled')) {
    function nudgify_woocommerce_enabled()
    {
        // Check if WooCommerce is active using WordPress recommended method
        return class_exists('WooCommerce') || function_exists('WC');
    }
}

if (! function_exists('nudgify_woocommerce_version')) {
    function nudgify_woocommerce_version()
    {
        if (class_exists('WooCommerce')) {
            global $woocommerce;

            return $woocommerce->version;
        }

        return 'NA';
    }
}

if (! function_exists('nudgify_feedback_message')) {
    function nudgify_feedback_message($section)
    {
        $feedbackAvailable = get_transient("nudgify_feedback_message_{$section}");
        $screen = function_exists('get_current_screen') ? get_current_screen() : null;
        $currentPage = '';

        if ($screen && isset($screen->id) && ('toplevel_page_'.NUDGIFY_PLUGIN_SLUG === $screen->id)) {
            $currentPage = 'nudgify';
        } elseif (isset($_GET['page'])) {
            $currentPage = sanitize_key(wp_unslash($_GET['page']));
        }

        if ('nudgify' !== $currentPage || empty($feedbackAvailable)) {
            return '';
        }

        $data = json_decode($feedbackAvailable, true);

        delete_transient("nudgify_feedback_message_{$section}");

        $group = empty($data['group']) ? null : $data['group'];
        $code = empty($data['code']) ? null : $data['code'];

        return nudgify_build_feedback_message($group, $code);
    }
}

if (! function_exists('nudgify_build_feedback_message')) {
    function nudgify_build_feedback_message($group, $code)
    {
        $messages = [
            'connect' => [
                '200' => [
                    'message' => 'Connection is working properly',
                    'type' => 'success',
                ],
                '422' => [
                    'message' => 'Please supply a valid Site Key and API Key',
                    'type' => 'error',
                ],
                '500' => [
                    'message' => 'There was an error submitting the orders',
                    'type' => 'error',
                ],
            ],
            'manualsync' => [
                '419' => [
                    'message' => 'Security verification failed',
                    'type' => 'error',
                ],
                '422' => [
                    'message' => 'Enabled Nudgify needs to sync orders',
                    'type' => 'error',
                ],
                '424' => [
                    'message' => 'Please supply a valid Site Key and API Key',
                    'type' => 'error',
                ],
                '500' => [
                    'message' => 'Error connecting woocommerce',
                    'type' => 'error',
                ],
                '200' => [
                    'message' => 'Orders synced successfully',
                    'type' => 'success',
                ],
            ],
        ];

        if (empty($messages[$group][$code])) {
            return '';
        }

        return '
            <div class="notice is-dismissible notice-'.$messages[$group][$code]['type'].'">
                <p><b>'.$messages[$group][$code]['message'].'</b></p>
            </div>
        ';
    }
}

if (! function_exists('nudgify_write_log')) {
    function nudgify_write_log($log)
    {
        if (! (defined('WP_DEBUG') && WP_DEBUG)) {
            return;
        }

        if (is_array($log) || is_object($log)) {
            $log = wp_json_encode($log);
        }

        error_log($log);
    }
}
