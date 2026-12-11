/**
 * Mutable template registry for CF7 Apps admin UI.
 *
 * Free registers free-only templates. CF7 Apps Pro registers Pro templates
 * at runtime via window.CF7AppsRegisterTemplate (or registerTemplate export).
 */

let CF7AppsTemplates = {};

CF7AppsTemplates['HoneypotForms'] = require('./honeypot/HoneypotForms.js').default;
CF7AppsTemplates['cf7Entries']    = require( './cf7Entries/cf7Entries.js' ).default;
CF7AppsTemplates['StripeAdmin']   = require( './stripe/StripeAdmin.js' ).default;
CF7AppsTemplates['PayPalAdmin']   = require( './paypal/PayPalAdmin.js' ).default;
CF7AppsTemplates['SquareAdmin']  = require( './square/SquareAdmin.js' ).default;
CF7AppsTemplates['weeklySummaryAdmin'] = require( './weeklySummary/WeeklySummaryAdmin.js' ).default;
CF7AppsTemplates['MultistepFormAdmin'] = require( './multistepForm/MultistepFormAdmin.js' ).default;
CF7AppsTemplates['ConditionalFieldsAdmin'] = require( './conditionalFields/ConditionalFieldsAdmin.js' ).default;

if ( typeof window !== 'undefined' ) {
	window.CF7AppsTemplateRegistry = CF7AppsTemplates;
}

export function registerTemplate( key, component ) {
	if ( ! key || ! component ) {
		return;
	}
	CF7AppsTemplates[ key ] = component;
	if ( typeof window !== 'undefined' ) {
		window.CF7AppsTemplateRegistry = CF7AppsTemplates;
		window.dispatchEvent(
			new CustomEvent( 'cf7apps-template-registered', {
				detail: { key },
			} )
		);
	}
}

export function getTemplate( key ) {
	if ( ! key ) {
		return undefined;
	}
	const registry =
		( typeof window !== 'undefined' && window.CF7AppsTemplateRegistry ) ||
		CF7AppsTemplates;
	return registry[ key ];
}

export function hasTemplate( key ) {
	return typeof getTemplate( key ) !== 'undefined';
}

if ( typeof window !== 'undefined' ) {
	window.CF7AppsRegisterTemplate = registerTemplate;
}

// Free-only templates.
registerTemplate( 'HoneypotForms', require( './honeypot/HoneypotForms.js' ).default );
registerTemplate( 'cf7Entries', require( './cf7Entries/cf7Entries.js' ).default );
registerTemplate( 'cf7EntriesSettings', require( './cf7Entries/cf7EntriesSettings.js' ).default );
registerTemplate( 'cf7EntriesTable', require( './cf7Entries/cf7EntriesTable.js' ).default );
registerTemplate( 'weeklySummaryAdmin', require( './weeklySummary/WeeklySummaryAdmin.js' ).default );
registerTemplate( 'MultistepFormAdmin', require( './multistepForm/MultistepFormAdmin.js' ).default );
registerTemplate( 'ConditionalFieldsAdmin', require( './conditionalFields/ConditionalFieldsAdmin.js' ).default );
registerTemplate(
	'PaymentGatewayProTeaser',
	require( './payment/PaymentGatewayProTeaser.js' ).default
);

export default CF7AppsTemplates;
