<?php
/*
Plugin Name: Nudgify
Description: Install Nudgify on your WordPress website in less then 10 seconds. Integrate unique tracking code of Nudgify into every page of your website in one click.
Author: Nudgify
Version: 1.0.14
Author URI: https://nudgify.com
License: GPLv2
Plugin URI: https://nudgify.com/
*/

defined('ABSPATH') or die('Restricted access!');

define('NUDGIFY_PLUGIN_VERSION', '1.0.15');
define('NUDGIFY_PLUGIN_SLUG', 'nudgify');
define('NUDGIFY_PLUGIN_URL', plugin_dir_url(__FILE__));
define('NUDGIFY_PLUGIN_DIR', str_replace('\\', '/', dirname(__FILE__)));

require_once(NUDGIFY_PLUGIN_DIR . '/includes/settings.php');
require_once(NUDGIFY_PLUGIN_DIR . '/includes/functions.php');
require_once(NUDGIFY_PLUGIN_DIR . '/sentry/autoload.php');

if (!class_exists('Nudgify')) {
    class Nudgify
    {
        private $product;
        private $sentry;

        public function __construct()
        {
            $this->sentry = new NudgifySentryClient(
                new NudgifySentryDirectEventCapture(new NudgifySentryDSN(NUDGIFY_SENTRY_DSN)),
                [
                    new NudgifySentryEnvironmentReporter(),
                    new NudgifySentryRequestReporter(),
                    new NudgifySentryExceptionReporter(),
                    new NudgifySentryClientSniffer(),
                    new NudgifySentryClientIPDetector(),
                ]
            );

            $this->init_base();
            $this->init_woocommerce_orders();
        }

        public function init_base()
        {
            add_action('admin_init', [$this, 'init_settings']);
            add_action('admin_menu', [$this, 'init_menu']);
            add_action('wp_head', [$this, 'print_pixel']);
            add_action('admin_notices', [$this, 'configuration_notice']);

            add_action('update_option_nudgify-api-token', [$this, 'connect'], 998, 0);
            add_action('update_option_nudgify-api-token', [$this, 'refresh_orders'], 999, 0);

            add_action('add_option_nudgify-api-token', [$this, 'connect'], 998, 0);
            add_action('add_option_nudgify-api-token', [$this, 'refresh_orders'], 999, 0);
        }

        public function init_woocommerce_orders()
        {
            if (!nudgify_woocommerce_enabled()) {
                return;
            }

            add_action('woocommerce_checkout_order_processed', [$this, 'post_woocommerce_order']);
        }

        public function init_settings()
        {
            register_setting('nudgify-options', 'nudgify-site-key', [$this, 'sanitise_nudgify_site_key']);
            register_setting('nudgify-options', 'nudgify-api-token', 'strip_tags');
            register_setting('nudgify-options', 'nudgify-connected', 'intval');
        }

        public function init_menu()
        {
            add_menu_page(
                'Nudgify',
                'Nudgify',
                'manage_options',
                NUDGIFY_PLUGIN_SLUG,
                [$this, 'options_form'],
                NUDGIFY_PLUGIN_URL . 'icon.png'
            );
        }

        public function configuration_notice()
        {
            $this->connect();

            if (get_option('nudgify-connected')) {
                return;
            }

            echo implode("\n", [
                '<div class="notice notice-error is-dismissible">',
                '<p>You need to complete your Nudgify set-up <a href="admin.php?page=nudgify">Complete set-up</a></p>',
                '</div>'
            ]);
        }

        public function print_pixel()
        {
            $uuid = get_option('nudgify-site-key', '');

            if (!$this->is_valid_site_key($uuid)) {
                return;
            }

            $uuid = json_encode($uuid);
            $url = json_encode(NUDGIFY_PIXEL_BASE . '/pixel.js');

            $pixelData = [];

            if (nudgify_woocommerce_enabled()) {
                $pixelData['data'] = [
                    'cart' => [
                        'amount' => $this->get_cart_value(),
                        'currency' => get_woocommerce_currency(),
                    ]
                ];

                if (is_product()) {
                    $post = get_post();
                    $this->product = wc_get_product($post->ID);

                    $pixelData['data']['product'] = [
                        'id' => $this->product->get_id(),
                        'stock' => $this->get_product_stock(),
                        'image' => $this->get_product_image($this->product)
                    ];
                }
            }

            $pixelDataString = $this->pixel_data_string($pixelData);

            echo implode("\n", array(
                '<script>',
                "   {$pixelDataString} ",
                '   (function(w){',
                '       var k="nudgify",n=w[k]||(w[k]={});',
                "       n.uuid={$uuid};",
                '       var d=document,s=d.createElement("script");',
                "       s.src={$url};",
                '       s.async=1;',
                '       s.charset="utf-8";',
                '       d.getElementsByTagName("head")[0].appendChild(s)',
                '   })(window)',
                '</script>',
            ));
        }

        public function post_woocommerce_order($orderId)
        {
            if (!$this->is_connected() || !nudgify_woocommerce_enabled()) {
                return;
            }

            $siteKey = get_option('nudgify-site-key', '');
            $apiKey = get_option('nudgify-api-token', '');

            $order = wc_get_order($orderId);
            $data = $this->prepare_order_data($order, $siteKey);

            $response = wp_remote_post(NUDGIFY_ENDPOINT_WEBHOOK, [
                'body' => wp_json_encode($data),
                'timeout' => 60,
                'headers' => [
                    'Authorization' => "Bearer $apiKey",
                    'Content-Type' => 'application/json'
                ],
            ]);

            if (is_wp_error($response)) {
                $this->log('[post_woocommerce_order] Error sending order ', [
                    'data' => $data,
                    'errors' => $response->get_error_messages()
                ]);
                return false;
            }

            return true;
        }

        public function refresh_orders()
        {
            if (!$this->is_connected() || !nudgify_woocommerce_enabled()) {
                return;
            }

            $siteKey = get_option('nudgify-site-key', '');
            $apiKey = get_option('nudgify-api-token', '');

            $data = [
                'site_key' => $siteKey,
                'orders' => []
            ];

            $orders = wc_get_orders([
                'limit' => 10,
                'orderby' => 'date',
                'order' => 'DESC'
            ]);

            foreach ($orders as $order) {
                $orderData = $this->prepare_order_data($order, $siteKey);
                $orderData['ip'] = $order->get_customer_ip_address();
                
                $data['orders'][] = $orderData;
            }

            $response = wp_remote_post(NUDGIFY_ENDPOINT_SETUP, [
                'body' => wp_json_encode($data),
                'timeout' => 60,
                'headers' => [
                    'Authorization' => "Bearer $apiKey",
                    'Content-Type' => 'application/json'
                ],
            ]);

            if (is_wp_error($response)) {
                $this->log('[refresh_orders] Error sending orders ', [
                    'data' => $data,
                    'errors' => $response->get_error_messages()
                ]);
                return false;
            }

            return true;
        }

        public function connect()
        {
            $siteKey = get_option('nudgify-site-key', '');
            $apiKey = get_option('nudgify-api-token', '');

            if (empty($siteKey) || empty($apiKey)) {
                update_option('nudgify-connected', 0);
                return 1;
            }

            $data = [
                'integration_identity' => NUDGIFY_INTEGRATION_NAME,
                'site_key' => $siteKey
            ];

            $response = wp_remote_post(NUDGIFY_ENDPOINT_AUTH, [
                'body' => wp_json_encode($data),
                'timeout' => 60,
                'headers' => [
                    'Authorization' => "Bearer $apiKey",
                    'Content-Type' => 'application/json'
                ],
            ]);

            if (is_wp_error($response)) {
                $this->log('[connect] Error connecting woocommerce ', [
                    'data' => $data,
                    'errors' => $response->get_error_messages()
                ]);

                update_option('nudgify-connected', 0);

                return false;
            }

            update_option('nudgify-connected', 1);

            return true;
        }

        public function sanitise_nudgify_site_key($siteKey)
        {
            $siteKey = trim($siteKey);

            if (!$this->is_valid_site_key($siteKey) || empty($siteKey)) {
                add_settings_error(
                    'nudgify-site-key',
                    esc_attr('settings_updated'),
                    'This field does not a contain valid site key',
                    'error'
                );

                return '';
            }

            return $siteKey;
        }

        public function options_form()
        {
            require_once(NUDGIFY_PLUGIN_DIR . '/includes/options.php');
        }

        private function log($message, $data)
        {
            $data['debug'] = [
                'nudgify_plugin_version' => NUDGIFY_PLUGIN_VERSION,
                'site_url' => get_site_url(),
                'php_version' => PHP_VERSION,
                'wordpress_version' => get_bloginfo('version'),
                'woocommerce_version' => nudgify_woocommerce_version()
            ];

            $this->sentry->captureException(new Exception($message), null, $data);
        }

        private function pixel_data_string($data)
        {
            if (empty($data)) {
                return '';
            }

            $ini_precision = ini_get('precision');
            $ini_serialize_precision = ini_get('serialize_precision');

            if (version_compare(phpversion(), '7.1', '>=')) {
                ini_set('precision', 17);
                ini_set('serialize_precision', -1);
            }

            $pixelDataString = 'window.nudgify = ' . json_encode($data) . ';';

            if (version_compare(phpversion(), '7.1', '>=')) {
                ini_set('precision', $ini_precision);
                ini_set('serialize_precision', $ini_serialize_precision);
            }

            return $pixelDataString;
        }

        private function prepare_order_data($order, $siteKey)
        {
            return [
                'site_key' => $siteKey,
                'order_id' => $order->get_id(),
                'email' => $order->get_billing_email(),
                'name' => implode(' ', [$order->get_billing_first_name(), $order->get_billing_last_name()]),
                'ip' => $this->get_order_ip($order),
                'date' => $this->get_order_date($order),
                'line_items' => $this->get_order_items($order)
            ];
        }

        private function is_connected()
        {
            return get_option('nudgify-connected');
        }

        private function get_order_items($order)
        {
            $products = [];

            $items = $order->get_items();

            foreach ($items as $item) {
                $product = $item->get_product();

                $products[] = [
                    'item_id' => $item->get_product_id(),
                    'item_variation_id' => $product->get_id(),
                    'item_name' => $product->get_title(),
                    'item_link' => get_permalink($product->get_id()),
                    'image_url' => $this->get_product_image($product),
                ];
            }

            return $products;
        }

        private function get_order_date($order)
        {
            if (method_exists($order, 'get_date_created')) {
                $date = $order->get_date_created();
                if (!empty($date)) {
                    return gmdate('Y-m-d H:i:s', $date->getTimestamp());
                }
            }

            return gmdate('Y-m-d H:i:s', time());
        }

        private function get_order_ip($order)
        {
            $ips = [];
            $ipKeys = [
                'HTTP_CLIENT_IP',
                'HTTP_X_FORWARDED_FOR',
                'HTTP_X_FORWARDED',
                'REMOTE_ADDR'
            ];

            foreach ($ipKeys as $key) {
                if (isset($_SERVER[$key])) {
                    $ips[] = $_SERVER[$key];
                }
            }

            $ips[] = $order->get_customer_ip_address();

            $ips = array_unique($ips);

            return reset($ips);
        }

        private function is_valid_site_key($siteKey)
        {
            $UUIDv4 = '/^[0-9A-F]{8}-[0-9A-F]{4}-4[0-9A-F]{3}-[89AB][0-9A-F]{3}-[0-9A-F]{12}$/Di';
            return preg_match($UUIDv4, $siteKey);
        }

        private function get_product_stock()
        {
            if (!$this->product) {
                return null;
            }

            return $this->product->get_stock_quantity();
        }

        private function get_product_image($product)
        {
            if (!$product) {
                return null;
            }

            $image_id = $product->get_image_id();

            return wp_get_attachment_image_url($image_id, 'thumbnail');
        }

        private function get_cart_value()
        {
            return floatval(WC()->cart->get_subtotal());
        }
    }

    $nudgify = new Nudgify();
}
