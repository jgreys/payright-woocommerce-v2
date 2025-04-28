import {useEffect, useState, useCallback, useMemo} from '@wordpress/element';
import {registerPaymentMethod} from '@woocommerce/blocks-registry';
import './style.scss';
import { __ } from '@wordpress/i18n';
import { getSetting } from '@woocommerce/settings';
import { decodeEntities } from '@wordpress/html-entities';


const settings = getSetting( 'payright_gateway_data');
console.log('payright',settings)

const isAvailable = ({total, currency, country}) => {
    let available = false;
    const minium = settings?.minamount;
 
    available = (currency == 'AUD')
            && (total > +minium);
   
    return available;
}

const label = decodeEntities("Buy now pay later");

/**
 * Todo: get repayment value;
 */
const Content = () => {
	return 	<div dangerouslySetInnerHTML={{__html: settings.description}} />;
};

/**
 * Label component
 *
 * @param {*} props Props from payment API.
 */

const Icon = () => {
	return 	<div className='payright' style={{display:'inline-block', height:'26px'}} dangerouslySetInnerHTML={{__html: settings.icon}} />

}
const Label = ( props ) => {
	const { PaymentMethodLabel } = props.components;
	
	return  <PaymentMethodLabel className='payright-label'  icon={<Icon />} />
};

const PayrightOptions = {
	name: "payright_gateway",
	label: <Label />,
	content: <Content />,
	edit: <Content />,
	placeOrderButtonLabel: 'Pay by Payright installment',
	canMakePayment: ({settings, cartTotals, billingData}) => {
		const {currency_code: currency, currency_minor_unit, total_price} = cartTotals;
		const {country} = billingData;
		const total = parseInt(total_price) / (10 ** currency_minor_unit);
		const available = isAvailable({total, currency, country});
		return available;
	},
	ariaLabel: label,
	supports: {
		features: ['products']
	},
};

registerPaymentMethod(PayrightOptions);
