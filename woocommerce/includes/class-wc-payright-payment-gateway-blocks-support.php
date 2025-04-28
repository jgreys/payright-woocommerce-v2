<?php
use Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType;


require_once plugin_dir_path( __FILE__ ) . 'class-wc-payright-payment-gateway.php';

final class WC_Payright_Payment_Gateway_Blocks_Support extends AbstractPaymentMethodType {
	/**
	 * Name of the payment method.
	 *
	 * @var string
	 */
	protected $name = 'payright_gateway';

	/**
	 * Initializes the payment method type.
	 */
	public function initialize() {
		$this->settings = get_option( 'woocommerce_payright_settings', array() );

	}

	private $WC_Payright_Payment_Gateway;

	public function __construct() {
		 require_once plugin_dir_path( __FILE__ ) . '/class-wc-payright-payment-gateway.php';
		$this->WC_Payright_Payment_Gateway = new WC_Gateway_Payright();
	}




	/**
	 * Returns an array of scripts/handles to be registered for this payment method.
	 *
	 * @return array
	 */
	public function get_payment_method_script_handles() {
		$asset_path   = WOOCOMMERCE_GATEWAY_PAYRIGHT_PATH . '/blocks/build/index.asset.php';
		$dependencies = array();
		$version = WOOCOMMERCE_GATEWAY_PAYRIGHT_VERSION;
		if ( file_exists( $asset_path ) ) {
			$asset        = require $asset_path;
			$version      = is_array( $asset ) && isset( $asset['version'] )
				? $asset['version']
				: $version;
			$dependencies = is_array( $asset ) && isset( $asset['dependencies'] )
				? $asset['dependencies']
				: $dependencies;
		}
		wp_register_script(
			'wc-payment-method-payright',
			WOOCOMMERCE_GATEWAY_PAYRIGHT_URL . '/blocks/build/index.js',
			array(
				'wc-blocks-registry',
				'wc-settings',
				'wp-element',
			),
			$version,
			true
		);
		wp_set_script_translations(
			'wc-payment-method-payright',
			'payright_gateway'
		);

		return array( 'wc-payment-method-payright' );
	}

	// /**
	//  * Returns an array of supported features.
	//  *
	//  * @return string[]
	//  */
	// public function get_supported_features() {
	// 	$payment_gateways = WC()->payment_gateways->payment_gateways();
	// 	return $payment_gateways['payright_gateway']->supports;
	// }
	/**
	 * Returns if this payment method should be active. If false, the scripts will not be enqueued.
	 *
	 * @return boolean
	 */
	public function is_active() {
		$payment_gateways_class = WC()->payment_gateways();
		$payment_gateways       = $payment_gateways_class->payment_gateways();

		return $payment_gateways['payright_gateway']->is_available();
	}



	public function get_payment_method_data() {
		
		return  wp_parse_args(array(
			'name'                  => $this->get_name(),
			'title'                 => $this->WC_Payright_Payment_Gateway->title,
			'access'        		=> $this->WC_Payright_Payment_Gateway->accesstoken,
			'instructions'			=> $this->WC_Payright_Payment_Gateway->instructions,
			'minamount'				=> $this->WC_Payright_Payment_Gateway->minamount,
			'description'           => $this->WC_Payright_Payment_Gateway->get_description(),
			'supports'    => $this->get_supported_features(),
			'icon'        => $this->WC_Payright_Payment_Gateway->get_icon()
		),parent::get_payment_method_data() );
	}

}