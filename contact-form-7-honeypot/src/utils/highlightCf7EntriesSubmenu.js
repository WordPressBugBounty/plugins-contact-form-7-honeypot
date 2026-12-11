/**
 * Mark the CF7 "Entries" admin submenu current when viewing the Entries app on the CF7 Apps screen.
 *
 * @since 3.10.0
 */
export function highlightCf7EntriesSubmenu() {
	const urlParams = new URLSearchParams( window.location.search );
	const adminPageSlug =
		typeof CF7Apps !== 'undefined' && CF7Apps.adminPageSlug
			? CF7Apps.adminPageSlug
			: 'cf7apps';
	const tab = urlParams.get( 'tab' ) || '';

	if ( urlParams.get( 'page' ) !== adminPageSlug || ! tab.startsWith( 'entries' ) ) {
		return;
	}

	const menuRoots = [ '#toplevel_page_wpcf7', '#toplevel_page_wpcf7-dashboard' ];

	for ( const root of menuRoots ) {
		const submenu = document.querySelector( `${ root } .wp-submenu` );
		if ( ! submenu ) {
			continue;
		}

		submenu.querySelectorAll( 'li' ).forEach( ( li ) => {
			li.classList.remove( 'current' );
		} );
		submenu.querySelectorAll( 'a' ).forEach( ( a ) => {
			a.classList.remove( 'current' );
		} );

		const entriesLink = Array.from( submenu.querySelectorAll( 'a' ) ).find( ( link ) => {
			const href = link.getAttribute( 'href' ) || '';
			return href.includes( 'page=cf7apps-entries' ) || link.textContent.trim() === 'Entries';
		} );

		if ( entriesLink ) {
			entriesLink.classList.add( 'current' );
			if ( entriesLink.parentElement ) {
				entriesLink.parentElement.classList.add( 'current' );
			}
		}
		break;
	}
}