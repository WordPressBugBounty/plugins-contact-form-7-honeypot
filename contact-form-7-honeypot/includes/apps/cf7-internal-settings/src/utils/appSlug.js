/**
 * Validate CF7 Apps slug used in form-editor routes and REST paths.
 *
 * @param {string|undefined|null} app App slug from the router.
 * @return {boolean}
 */
export function isValidAppSlug( app ) {
	if ( typeof app !== 'string' || '' === app ) {
		return false;
	}

	return /^[a-z0-9-]+$/.test( app );
}

/**
 * Return whether a slug exists in the internal-settings menu payload.
 *
 * @param {string} app App slug.
 * @param {object} menuItems Menu tree from get-menu-items.
 * @return {boolean}
 */
export function isAppInMenu( app, menuItems ) {
	if ( ! isValidAppSlug( app ) || ! menuItems || typeof menuItems !== 'object' ) {
		return false;
	}

	return Object.values( menuItems ).some( ( group ) => {
		if ( ! group || typeof group !== 'object' ) {
			return false;
		}

		return Object.prototype.hasOwnProperty.call( group, app );
	} );
}

/**
 * @param {string|number|undefined|null} formId Form ID from localized settings.
 * @return {number}
 */
export function sanitizeFormId( formId ) {
	const id = parseInt( formId, 10 );

	if ( ! Number.isFinite( id ) || id < 0 ) {
		return 0;
	}

	return id;
}