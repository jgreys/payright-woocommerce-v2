<?php

/**
 * Plugin Name: Payright
 * Description: A Payment gateway for Payright checkout
 * Author: Payright
 * Author URI: https://www.payright.com.au/
 * Text Domain: wc-gateway-payright
 * Version: 2.1.8
 *
 * Copyright: (c) 2019 Payright
 *
 * Payright is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * any later version.
 *
 * Payright is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with Payright. If not, see <http://www.gnu.org/licenses/>.
 */

// defined('ABSPATH') or exit;

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

include "woocommerce/includes/helper/class-payright-call.php";

/**
 * check if multisite for activation
 */

if (!class_exists('Payright_WC_Dependencies')) {
    require_once 'woocommerce/includes/class-payright-wc-dependencies.php';
}

/**
 * Woocommerce Detection
 */
if (!function_exists('is_woocommerce_active')) {
    /**
     * Checking the WooCommerce Enable Status
     *
     * @return bool
     */
    function is_woocommerce_active()
    {
        return Payright_WC_Dependencies::woocommerce_active_check();
    }
}

define( 'WOOCOMMERCE_GATEWAY_PAYRIGHT_VERSION', '0.1.0' );
define( 'WOOCOMMERCE_GATEWAY_PAYRIGHT_URL', untrailingslashit( plugins_url( basename( plugin_dir_path( __FILE__ ) ), basename( __FILE__ ) ) ) );
define( 'WOOCOMMERCE_GATEWAY_PAYRIGHT_PATH', untrailingslashit( plugin_dir_path( __FILE__ ) ) );

add_action( 'before_woocommerce_init', function() {
    if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', "payright-checkout-gateway/payright-checkout-gateway.php", true );
    }
} );

add_action('woocommerce_init', 'payright_start_session', 0);

function payright_start_session()
{
    if (session_id() == '') {
        session_start();
    }
    Payright_Call::payright_get_session_value();
    // Make sure we close the session after writing.
    // Ref: https://www.tutorialspoint.com/php/php_function_session_write_close.htm
    session_write_close();
}

//adds instalments to shop,product, home and checkout pages
function payright_shop_installments($price, $product)
{
    $theme_options = get_option('woocommerce_payright_gateway_settings');
    $enabled = $theme_options['enabled'];

    if ($enabled != 'yes' || is_admin()) {
        return $price;
    }

    $des = '';
    global $woocommerce_loop;

    if (is_object($product)) {
        $product_price = $product->get_price();
    } else {
        $product_price = $product;
    }

    $type = $product->get_type();
    $image_url = plugin_dir_url(__FILE__).'woocommerce/includes/images/Payright_Logo.svg';
    $image_url_product = plugin_dir_url(__FILE__).'woocommerce/includes/images/payrightlogo_rgb.png';
    $info_image_url = plugin_dir_url(__FILE__).'woocommerce/includes/images/info.png';

    $minamount = (float) $theme_options['minamount'];
    $product_instalments = $theme_options['installments'];
    $listinstallments = $theme_options['listinstallments'];
    $front_page_instalments = $theme_options['frontinstallments'];
    $related_product_instalments = $theme_options['relatedinstallments'];

    $result = Payright_Call::payright_calculate_single_product_installment($product_price);

    if ($product_price >= $minamount) {

        if ($result) {

            $result[3] = strtolower(substr($result[3], 0, -2)); // strip 'ly' text, and set to lowercase.

            // Default copy text format and array keys used.
            $des = ("<div class='prshop'><p class='payrightshopinstallment'>From $".$result[1]." a ".$result[3]." with<img class='payrightLogoImg' src='".$image_url."'/></p></div>");

            switch ($type) {
                case "simple":
                case "variable":

                    if ((is_shop() || is_product_category()) && $listinstallments == 'optionOne') {
                        // List page
                        // Show default $des
                    } elseif ((is_home() || is_front_page()) && $front_page_instalments == 'optionOne') {
                        // Front page
                        // Show default $des
                    } elseif (is_product() && $woocommerce_loop['name'] != 'related' && $woocommerce_loop['name'] != 'up-sells' && $product_instalments == 'optionOne') {
                        // Product page - product price
                        $des = ("</br> <div class='payrightProductInstalments payright-simple payright-variable has-medium-font-size'>From $".$result[1]." a ".$result[3]." with<img class='productPayrightLogoImg' src='".$image_url_product."' /><a style='text-decoration: underline;' class='payright_opener654' id='payright_opener654'><img class='payrightInfo' src='".$info_image_url."' /></a></div>");
                    } elseif (is_product() && ($woocommerce_loop['name'] == 'related' || $woocommerce_loop['name'] == 'up-sells') && $related_product_instalments == 'optionOne') {
                        // Related products (upsells)
                        // Show default $des
                    }

                    break;

                case "variation":

                    if (is_product() && $woocommerce_loop['name'] != 'related' && $woocommerce_loop['name'] != 'up-sells' && $product_instalments == 'optionOne') {
                        // Variation product page - product price
                        $des = ("</br> <div class='payrightProductInstalments payright-variation'>From $".$result[1]." a ".$result[3]." with<img class='productPayrightLogoImg' src='".$image_url."' ><a style='text-decoration: underline;' class='payright_opener654V' id='payright_opener654V'><img class='payrightInfo' src='".$info_image_url."' /></a></div>");
                    } elseif (is_product() && ($woocommerce_loop['name'] == 'related' || $woocommerce_loop['name'] == 'up-sells') && $related_product_instalments == 'optionOne') {
                        // Related products (upsells)
                        // Show default $des
                    }

                    break;
                default:
                    // Do nothing.
            }
        }
    }

    // Append together product price and additional Payright html (if any, else append no Payright html)
    return $price.$des;
}

add_filter('woocommerce_get_price_html', 'payright_shop_installments', 100, 2);

add_filter('woocommerce_available_payment_gateways', 'payright_filter_gateways', 1);

add_action('wp_footer', 'payright_modal_footer');
function payright_modal_footer()
{

    $payrightImage = plugin_dir_url(__FILE__) . "woocommerce/includes/images/Payright_Logo.svg";
    ob_start();
    include "woocommerce/checkout/modal/popup.php";
    $output = ob_get_contents();
    ob_end_clean();

    echo " <div id='payright_modal654' class='payrightModal' role='dialog' class='modal-popup payright modal-slide _inner-scroll _show pr-model' aria-describedby='modal-content-1' data-role='modal' data-type='popup' tabindex='0' ><!-- Modal content -->" . $output . " </div>";
}

// unsets payright_gateway
function payright_filter_gateways($gateway_list)
{

    $theme_options = get_option('woocommerce_payright_gateway_settings');
    $minamount = (float) $theme_options['minamount'];
    $enabled = $theme_options['enabled'];

    if ($_SESSION['rates'] == null) {
        unset($gateway_list['payright_gateway']);
    } else {
        if ($enabled != 'yes') {
            unset($gateway_list['payright_gateway']);
        }

        if (is_checkout()) {
            $cart_total = WC()->cart->total;

            if ($cart_total === 0) {
                $orderId = get_query_var('order-pay');
                $order = wc_get_order($orderId);
                if ($order) {
                    $cart_total = $order->get_total();
                }
            }

            $result = Payright_Call::payright_calculate_single_product_installment($cart_total);

            if ($cart_total < $minamount || ($result == null || $result == false)) {
                unset($gateway_list['payright_gateway']);
            }

            if (array_key_exists('payright_gateway', $gateway_list)) {
                $gateway_list['payright_gateway']->title = __('Payright - Buy now pay later', 'woocommerce');
            }
        }
    }

    return $gateway_list;
}

/**
 * Add the gateway to WC Available Gateways
 *
 * @param  array  $gateways  all available WC gateways
 * @return array $gateways all WC gateways + payright gateway
 */
function wc_payright_add_to_gateways($gateways)
{
    $gateways[] = 'WC_Gateway_Payright';
    return $gateways;
}

add_filter('woocommerce_payment_gateways', 'wc_payright_add_to_gateways');

/**
 * Adds plugin page links
 *
 * @param  array  $links  all plugin links
 * @return array $links all plugin links + our custom links (i.e., "Settings")
 * @since 1.0.0
 */
function wc_payright_gateway_plugin_links($links)
{
    $plugin_links = array(
        '<a href="'.admin_url('admin.php?page=wc-settings&tab=checkout&section=payright_gateway').'">'.__('Configure',
            'wc-gateway-payright').'</a>',

    );

    return array_merge($plugin_links, $links);
}

add_filter('plugin_action_links_'.plugin_basename(__FILE__), 'wc_payright_gateway_plugin_links');

function payright_scripts()
{
    // Register the script like this for the plugin:
    wp_enqueue_script('payrightpayment', plugins_url('/woocommerce/assets/js/payrightpayment.js', __FILE__), array(),
        '1.0.0', 'true');

    $theme_options = get_option('woocommerce_payright_gateway_settings');
    $cssoverride = $theme_options['moduleOverride'];

    $js_class = array(

        'payrightOverrideClass' => $cssoverride,
    );

    wp_localize_script('payrightpayment', 'payrightModuleOverride', $js_class);
}

add_action('wp_enqueue_scripts', 'payright_scripts', 5);

function payright_styles()
{
    // Register the style like this for a plugin:
    wp_enqueue_style('payright_style_modal', plugins_url('woocommerce/assets/css/payright_style_modal.css', __FILE__),
        array(), '1.0.1', 'all');
    wp_enqueue_style('payright_style_main', plugins_url('woocommerce/assets/css/payright_style_main.css', __FILE__),
        array(), '1.0.1', 'all');
    wp_enqueue_style('prpopup', plugins_url('woocommerce/assets/css/payright-modal.css', __FILE__), array(), '1.0.1',
        'all');

    $theme_options = get_option('woocommerce_payright_gateway_settings');
    $custom_css = '';
    $custom_css = $theme_options['customCss'];

    wp_add_inline_style('payright_style_main', $custom_css, 'after');
}

add_action('wp_enqueue_scripts', 'payright_styles');

function payright_plugin_path()
{

    // gets the absolute path to this plugin directory
    return untrailingslashit(plugin_dir_path(__FILE__));
}

add_filter('woocommerce_locate_template', 'payright_wc_locate_template', 10, 3);

function payright_wc_locate_template($template, $template_name, $template_path)
{
    global $woocommerce;

    $_template = $template;

    if (!$template_path) {
        $template_path = $woocommerce->template_url;
    }

    $plugin_path = payright_plugin_path().'/woocommerce/';

    // Look within passed path within the theme - this is priority
    $template = locate_template(
        array(
            $template_path.$template_name,
            $template_name,
        )
    );

    // Modification: Get the template from this plugin, if it exists
    if (!$template && file_exists($plugin_path.$template_name)) {
        $template = $plugin_path.$template_name;
    }

    // Use default template
    if (!$template) {
        $template = $_template;
    }

    // Return what we found
    return $template;
}

function payright_redirect($request)
{
    $url = "";
    global $order;

    if (!empty($_GET['status'])) {
        $planStatus = ($_GET['status']);

        $token = $_GET['checkoutId'];
        $woo_order_number = $_GET['id'];
        $order = wc_get_order($woo_order_number);

        if ($planStatus === "COMPLETE") {
            $json = Payright_Call::payright_get_plan_data_by_token($token);
            if (isset($json->data->planNumber)) {
                $planNumber = $json->data->planNumber;
            }

            $order->update_status('processing', 'wc-gateway-payright');
            $url = $order->get_checkout_order_received_url();
            add_post_meta($woo_order_number, '_payright_plan_name', $planNumber, true);
            add_post_meta($woo_order_number, '_payright_plan_id', $token);
            add_post_meta($woo_order_number, '_payment_method', 'payright_gateway');

            if (isset(WC()->cart)) {
                WC()->cart->empty_cart();
            }
            wp_redirect($url);
            exit;
        } else {


            $order->update_status('cancelled', 'wc-gateway-payright');
            $url = $order->get_cancel_order_url_raw();
            if (!isset(WC()->session)) {
                WC()->session = new WC_Session_Handler();
                WC()->session->init();
            }
            wp_redirect($url);
            exit;
        }
    }
}

add_action('rest_api_init', function () {
    register_rest_route(
        'api/v1',
        '/payrightresponse',
        array(
            'methods' => WP_REST_Server::READABLE,
            'callback' => 'payright_redirect',
            'permission_callback' => '__return_true',

        )
    );
});

//Add callback if Status changed to Shipping

function pr_order_status_shipped_callback($order_id)
{
    $order = wc_get_order($order_id);

    // add_post_meta($order_id,'_orderdatapr',$order,true);
    $payment_method = get_post_meta($order_id, '_payment_method', true);

    if ($payment_method == "payright_gateway") {
        $planid = get_post_meta($order_id, '_payright_plan_id', true);

        // Check if the custom field has a value.
        if (!empty($planid)) {
            $prResult = Payright_Call::payright_activate_plan($planid);
            if ($prResult != 'error') {
                // The text for the note
                $note = __("Payright plan has been activated");

                // Add the note
                $order->add_order_note($note);
            }
        }
    }
}

add_action('woocommerce_order_status_completed', 'pr_order_status_shipped_callback', 10, 1);



//add plan id field in order page
add_action('woocommerce_admin_order_data_after_order_details', 'payright_order_details_plan_id');
function payright_order_details_plan_id($order)
{
    ?>
    <?php

    $id = $order->get_id();
    $is_payright = get_post_meta($id, '_payment_method', true);
    $plan_name = get_post_meta($id, '_payright_plan_name', true);

    if (($is_payright == 'payright_gateway') && (!empty($plan_name))) :
        ?>
        <br class="clear" />
        <h4>Plan Details</h4>

        <div class="address">

            <p><strong>Payright Plan Name : <strong><?php echo $plan_name ?></p>

        </div>

    <?php
    endif;
}

/**
 * Payright Payment Gateway
 *
 *
 * @class         WC_Gateway_Payright
 * @extends        WC_Payment_Gateway
 * @version        1.0.0
 * @package        WooCommerce/Classes/Payment
 *
 */
add_action('plugins_loaded', 'wc_payright_gateway_init', 11);

function wc_payright_gateway_init()
{
    if ( ! class_exists( 'WC_Payment_Gateway' ) ) {
		// if the woocommerce payment gateway is not defined, then we won't activate the zipmoney payment gateway
		return;
	}
    require_once plugin_dir_path( __FILE__ ) . "woocommerce/includes/class-wc-payright-payment-gateway.php";
     new WC_Gateway_Payright();

}


/**
 * Registers the block using the metadata loaded from the `block.json` file.
 * Behind the scenes, it registers also all assets so they can be enqueued
 * through the block editor in the corresponding context.
 *
 * @see https://developer.wordpress.org/reference/functions/register_block_type/
 */
function create_block_payright_woocommerce_block_block_init() {
	register_block_type( __DIR__ . '/build' );
}
add_action( 'init', 'create_block_payright_woocommerce_block_block_init' );


// Hook in Blocks integration. This action is called in a callback on plugins loaded
add_action( 'woocommerce_blocks_loaded', 'woocommerce_gateway_payright_woocommerce_block_support' );

function woocommerce_gateway_payright_woocommerce_block_support() {
	if ( class_exists( 'Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType' ) ) {
		require_once plugin_dir_path( __FILE__ ) . 'woocommerce/includes/class-wc-payright-payment-gateway-blocks-support.php';
		add_action(
			'woocommerce_blocks_payment_method_type_registration',
			function ( Automattic\WooCommerce\Blocks\Payments\PaymentMethodRegistry $payment_method_registry ) {
				$payment_method_registry->register( new WC_Payright_Payment_Gateway_Blocks_Support() );
			}
		);
	}
}

