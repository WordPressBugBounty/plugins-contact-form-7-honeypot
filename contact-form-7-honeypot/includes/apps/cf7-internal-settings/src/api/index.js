import { isValidAppSlug, sanitizeFormId } from '../utils/appSlug';

const CF7APPS_REST_NAMESPACE = '/cf7apps/v1';

/**
 * Normalize a relative REST path (no query string).
 *
 * @param {string} endpointPath Path under cf7apps/v1.
 * @return {string}
 */
function normalizeEndpointPath( endpointPath ) {
	const path = String( endpointPath || '' )
		.replace( /^\/+/, '' )
		.split( '?' )[ 0 ]
		.split( '#' )[ 0 ];

	if (
		'' === path ||
		path.includes( '..' ) ||
		path.includes( '&' ) ||
		path.includes( '=' )
	) {
		throw new Error( 'Invalid CF7 Apps REST endpoint.' );
	}

	if ( ! /^[a-zA-Z0-9_\-\/]+$/.test( path ) ) {
		throw new Error( 'Invalid CF7 Apps REST endpoint.' );
	}

	return path;
}

/**
 * Ensure the resolved URL only targets the CF7 Apps REST namespace.
 *
 * @param {string} requestUrl Full request URL.
 */
function assertCf7AppsRequestUrl( requestUrl ) {
	const url = new URL( requestUrl, window.location.origin );
	const restRoute = url.searchParams.get( 'rest_route' );

	if ( null !== restRoute ) {
		if (
			! restRoute.startsWith( CF7APPS_REST_NAMESPACE + '/' ) &&
			restRoute !== CF7APPS_REST_NAMESPACE
		) {
			throw new Error( 'Blocked non-CF7 Apps REST request.' );
		}
		return;
	}

	if ( ! url.pathname.includes( '/cf7apps/v1/' ) ) {
		throw new Error( 'Blocked non-CF7 Apps REST request.' );
	}
}

/**
 * Build a request URL for the CF7 Apps REST API.
 *
 * @param {string} endpointPath Path relative to cf7apps/v1 (e.g. get-apps/honeypot).
 * @param {Object<string, string|number|boolean>} [queryParams] Query parameters.
 * @return {string}
 */
function buildCf7AppsRequestUrl( endpointPath, queryParams = {} ) {
	const path = normalizeEndpointPath( endpointPath );
	const restRoute = `${ CF7APPS_REST_NAMESPACE }/${ path }`.replace( /\/+/g, '/' );

	let base = CF7AppsInternalSettings.restURL || '';
	const isPlain = base.indexOf( 'rest_route=' ) !== -1;

	const params = new URLSearchParams();

	Object.keys( queryParams ).forEach( ( key ) => {
		if ( ! /^[a-z0-9_-]+$/i.test( key ) ) {
			return;
		}
		const value = queryParams[ key ];
		if ( value === undefined || value === null ) {
			return;
		}
		params.set( key, String( value ) );
	} );

	let requestUrl;

	if ( isPlain ) {
		const prefix = base.split( 'rest_route=' )[ 0 ];
		params.set( 'rest_route', restRoute );
		requestUrl = `${ prefix }${ params.toString() }`;
	} else {
		if ( ! base.endsWith( '/' ) ) {
			base += '/';
		}
		const url = new URL( `${ base }cf7apps/v1/${ path }`, window.location.origin );
		params.forEach( ( value, key ) => {
			url.searchParams.set( key, value );
		} );
		requestUrl = url.toString();
	}

	assertCf7AppsRequestUrl( requestUrl );

	return requestUrl;
}

function cf7appsFetch( endpointPath, options, queryParams ) {
	options = options || {};
	options.headers = options.headers || {};
	options.headers[ 'X-WP-Nonce' ] = CF7AppsInternalSettings.nonce;

	if ( options.body && ! options.headers[ 'Content-Type' ] ) {
		options.headers[ 'Content-Type' ] = 'application/json';
	}

	const requestUrl = buildCf7AppsRequestUrl( endpointPath, queryParams || {} );

	return fetch( requestUrl, options );
}

export async function getMenu() {
	const response = await cf7appsFetch(
		'get-menu-items',
		{
			method: 'GET',
		},
		{
			'menu-for': 'internal-settings',
		}
	);

	if ( ! response.ok ) {
		return false;
	}

	const json = await response.json();

	return json.data;
}

export async function getApps( app, formId ) {
	if ( ! isValidAppSlug( app ) ) {
		return false;
	}

	const safeFormId = sanitizeFormId( formId );

	const response = await cf7appsFetch(
		`get-apps/${ app }`,
		{
			method: 'GET',
		},
		{
			'settings-for': 'internal-settings',
			'form-id': String( safeFormId ),
		}
	);

	if ( ! response.ok ) {
		return false;
	}

	const json = await response.json();

	return json?.data || false;
}

export async function saveSettings( app, formData, formId ) {
	if ( ! isValidAppSlug( app ) ) {
		return {
			success: false,
			message: 'Invalid app.',
		};
	}

	const safeFormId = sanitizeFormId( formId );

	const response = await cf7appsFetch( 'save-app-settings', {
		method: 'POST',
		body: JSON.stringify( {
			id: app,
			form_id: safeFormId,
			app_settings: formData,
			'settings-for': 'internal-settings',
		} ),
	} );

	let json = null;
	try {
		json = await response.json();
	} catch ( e ) {
		json = null;
	}

	if ( ! response.ok || ! json || json.success === false ) {
		const message =
			( typeof json?.data === 'string' && json.data ) ||
			( typeof json?.message === 'string' && json.message ) ||
			'';

		return {
			success: false,
			message: message || 'Error Saving Settings',
		};
	}

	return {
		success: true,
		data: json.data,
	};
}

export async function getRecommendedPlugins() {
	const response = await cf7appsFetch( 'recommended-plugins', {
		method: 'GET',
	} );

	if ( ! response.ok ) {
		return false;
	}

	const json = await response.json();

	return json.success ? json.data : false;
}

export async function installActivateRecommendedPlugin( slug ) {
	if ( typeof slug !== 'string' || ! /^[a-z0-9-]+$/.test( slug ) ) {
		return { error: 'Invalid plugin slug.' };
	}

	try {
		const response = await cf7appsFetch(
			'recommended-plugins/install-activate',
			{
				method: 'POST',
				body: JSON.stringify( { slug } ),
			}
		);
		const json = await response.json();

		if ( ! response.ok || ! json.success ) {
			return {
				error: json?.data?.message || 'Request failed.',
			};
		}

		return { data: json.data };
	} catch ( error ) {
		return { error: 'Request failed.' };
	}
}