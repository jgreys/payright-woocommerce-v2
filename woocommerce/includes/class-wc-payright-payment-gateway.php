<?php 
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}
require_once plugin_dir_path( __FILE__ ) . 'helper/class-payright-call.php';

class WC_Gateway_Payright extends WC_Payment_Gateway
    {
        public $region;
        public $title;
        public $enabled;
        public $accesstoken;
        public $sandbox;
        public $instructions;
        public $installments;
        public $minamount;
        public $displayterm;
        public $listinstallments;
        public $frontinstallments;
        public $moduleOverride;
        public $relatedinstallments;
        public $customCss;
        public $method_description;
        public $method_title;
        public $has_fields;
        public $icon;
        public $id;

        /**
         * Constructor for the gateway.
         */
        public function __construct()
        {
            $this->id = 'payright_gateway';
            $this->icon = apply_filters('woocommerce_payright_icon', '');
            $this->has_fields = false;
            $this->title = __('Payright - Interest Free Payments', 'wc-gateway-payright');
            $this->method_title = __('Payright - Interest Free Payments', 'wc-gateway-payright');
            $this->method_description = __('Payright redirects customers to Payright to enter their payment information',
                'wc-gateway-payright');

            // Load the settings.
            $this->init_form_fields();
            $this->init_settings();

            // Define user set variables
            $this->enabled = $this->get_option('enabled');
            $this->title = 'Payright - Buy now pay later';
            $this->accesstoken = $this->get_option('accesstoken');
            $this->sandbox = $this->get_option('sandbox');
            $this->instructions = $this->get_option('instructions');
            $this->installments = $this->get_option('installments');
            $this->region = $this->get_option('region');
            $this->minamount = $this->get_option('minamount');
            $this->displayterm = $this->get_option('displayterm');
            $this->listinstallments = $this->get_option('listinstallments');
            $this->frontinstallments = $this->get_option('frontinstallments');
            $this->relatedinstallments = $this->get_option('relatedinstallments');
            $this->moduleOverride = $this->get_option('moduleOverride');
            $this->customCss = $this->get_option('customCss');
            // Actions
            add_action('woocommerce_update_options_payment_gateways_'.$this->id, array($this, 'process_admin_options'));
        }

        /**
         * Initialize Gateway Settings Form Fields
         */
        public function init_form_fields()
        {
            $this->form_fields = apply_filters('wc_payright_form_fields', array(

                'enabled' => array(
                    'title' => __('Enable/Disable', 'wc-gateway-payright'),
                    'type' => 'checkbox',
                    'label' => __('Enable Payright', 'wc-gateway-payright'),
                    'default' => 'No',
                    'description' => __('plugin may be automatically disabled if cart or product price is less than minimum amount.',
                        'wc-gateway-payright'),
                    'desc_tip' => true,
                ),

                'sandbox' => array(
                    'title' => __('Sandbox', 'wc-gateway-payright'),
                    'type' => 'checkbox',
                    'default' => 'no',
                    'desc_tip' => true,
                ),

                'title' => array(
                    'title' => __('Title', 'wc-gateway-payright'),
                    'type' => 'text',
                    'disabled' => true,
                    'value' => 'Payright - Buy now pay later',
                    'default' => __('Payright', 'wc-gateway-payright'),
                    'desc_tip' => true,
                ),

                'region' => array(
                    'title' => __('Region', 'wc-gateway-payright'),
                    'type' => 'select',
                    'options' => array(
                        'optionOne' => __('Australia'),
                        'optionTwo' => __('New Zealand')
                    ),
                    'default' => 'optionOne',
                ),

                'accesstoken' => array(
                    'title' => __('Access Token', 'wc-gateway-payright'),
                    'type' => 'text',
                    'default' => __('', 'wc-gateway-payright'),
                    'placeholder' => __('', 'wc-gateway-payright'),
                    'desc_tip' => true,
                ),

                'minamount' => array(
                    'title' => __('Minimum Amount', 'wc-gateway-payright'),
                    'type' => 'text',
                    'description' => __('This amount determines if payright is enabled or not on Checkout and Product page',
                        'wc-gateway-payright'),
                    'default' => __('5', 'wc-gateway-payright'),
                    'desc_tip' => true,
                ),

                'displayterm' => array(
                    'title' => __('Display Term', 'wc-gateway-payright'),
                    'type' => 'select',
                    'options' => $this->limit_display_term_options_by_region()->terms,
                    'default' => $this->limit_display_term_options_by_region()->default,
                    'description' => __('For Australian stores, we currently do NOT offer to display \'Weekly\' Payright term.'),
                    'desc_tip' => true,
                ),

                'installments' => array(
                    'title' => __('Show Payright instalments information on Product Page', 'wc-gateway-payright'),
                    'type' => 'select',
                    'options' => array(
                        'optionOne' => __('Yes'),
                        'optionTwo' => __('No')
                    ),
                    'default' => 'optionOne',
                ),

                'listinstallments' => array(
                    'title' => __('Show Payright instalments information on Shop Page', 'wc-gateway-payright'),
                    'type' => 'select',
                    'options' => array(
                        'optionOne' => __('Yes'),
                        'optionTwo' => __('No')
                    ),
                    'default' => 'optionOne',
                ),

                'frontinstallments' => array(
                    'title' => __('Show Payright instalments information on Front Page', 'wc-gateway-payright'),
                    'type' => 'select',
                    'options' => array(
                        'optionOne' => __('Yes'),
                        'optionTwo' => __('No')
                    ),
                    'default' => 'optionOne',
                ),

                'relatedinstallments' => array(
                    'title' => __('Show Payright instalments information on Related Products', 'wc-gateway-payright'),
                    'type' => 'select',
                    'options' => array(
                        'optionOne' => __('Yes'),
                        'optionTwo' => __('No')
                    ),
                    'default' => 'optionOne',
                ),

                'moduleOverride' => array(
                    'title' => __('Module override CSS', 'wc-gateway-payright'),
                    'type' => 'textarea',
                    'description' => __('Enter your class or id of the element for your sticky header or element that overrides payright pop up'),
                    'default' => __('', 'wc-gateway-payright'),
                    'placeholder' => __('Enter your class or id of the element for your sticky header or element that overrides payright pop up for example: .classOne #elementId',
                        'wc-gateway-payright'),
                    'desc_tip' => true,
                ),

                'customCss' => array(
                    'title' => __('Custom CSS', 'wc-gateway-payright'),
                    'type' => 'textarea',
                    'description' => __('Enter your custom css'),
                    'default' => __('', 'wc-gateway-payright'),
                    'placeholder' => __('Enter your CSS here', 'wc-gateway-payright'),
                    'desc_tip' => true,
                ),

            ));
        }

        /**
         * Limit display term options, by region. For example, AU only has 'Fortnightly' & 'Monthly'.
         *
         */
        private function limit_display_term_options_by_region() {
            // Init object
            $options = new stdClass();

            // Default display terms list
            $options->terms = array(
                'optionOne' => __('Weekly'),
                'optionTwo' => __('Fortnightly'),
                'optionThree' => __('Monthly')
            );

            // If region = Australia, then show default
            switch ($this->get_option('region')) {
                case 'optionOne':
                    unset($options->terms["optionOne"]); // AU does not support 'weekly'
                    $options->default = "optionTwo";
                    return $options;
                case 'optionTwo':
                default:
                    $options->default = "optionTwo";
                    return $options;
            }
        }

        /**
         * Get the Payright request URL for an order.
         *
         * @param  WC_Order  $order  Order object.
         * @return mixed
         */
        public function get_request_url($order)
        {
            // $this->endpoint = constant("PAYRIGHT_ENDPOINT");
            $cart_total = WC()->cart->total;

            if ($cart_total === 0) {
                if ($order) {
                    $cart_total = $order->get_total();
                }
            }

            $payright_api_call = new Payright_Call();
            $payrightPayment = $payright_api_call->payright_initialize_transaction($cart_total, $order->get_id());

            if ($payrightPayment == 'error') {
                return array(
                    'result' => 'failure',
                    'messages' => 'Payright error',
                );
            } else {
                return $payrightPayment;
            }
        }

        /**
         * Process the payment and return the result.
         *
         * @param  int  $order_id  Order ID.
         * @return array
         */
        public function process_payment($order_id)
        {
            $order = wc_get_order($order_id);

            // Reduce stock levels
            $order->reduce_order_stock();

            return array(
                'result' => 'success',
                'redirect' => $this->get_request_url($order),
            );
        }

        public function get_icon()
        {
            $icon_html = " ";
            $image_url = plugin_dir_url(__FILE__).'images/payrightlogo_rgb.png';

            $icon_html .= '<img style="min-height: 36.5px" src="' . $image_url . '" id="payrightIcon" />';
            return apply_filters('woocommerce_gateway_icon', $icon_html, $this->id);
        }

        public function get_description()
        {
            $cart_total = WC()->cart->total;

            if ($cart_total === 0) {
                $orderId = get_query_var('order-pay');
                $order = wc_get_order($orderId);
                if ($order) {
                    $cart_total = $order->get_total();
                }
            }

            $result = Payright_Call::payright_calculate_single_product_installment($cart_total);


            if ($result != null) {
                $description = '<div class="bodybox">
                <div class="payright_container">
                <article>
                    <div class="payright_columns">

                        <div class="insideColumns payright_is-5" id="payright-is-5">
                            <h2 class="payrightH2 paymentstitle" id="payrightmargin">$' . $result[2] . ' today then ' . $result[0] . ' ' . $result[3] .' instalments of $' . $result[1] . '</h2>
                            <p class="payrightPayment" id="payrightdeposit">Excluding deposit</p>
                        </div>

                    </div>
                </article>

                <article>
                    <div class="payright_columns">

                        <div class="insideColumns payright_is-8" id="payrightis8">
                            <p class="payrightPayment" id="payrightdeposit">You will be directed to the Payright website to complete the application process.<br/>Once approved you will return to our page<br/>See Payright<a href="https://www.payright.com.au/terms-of-use/"  target=" "> Terms & Conditions</a> for further information.</p>
                        </div>
                    </div>
                </article>

                </div>

            </div> ';
            } else {
                $description = "";
            }

            return apply_filters('woocommerce_gateway_description', $description, $this->id);
        }
    } // end \WC_Gateway_Payright class