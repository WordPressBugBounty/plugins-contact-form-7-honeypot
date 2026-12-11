( function () {
	'use strict';

	var PANEL_SELECTOR = 'form.tag-generator-panel[data-id="conditional"]';
	var INSERT_SELECTOR = PANEL_SELECTOR + ' .cf7apps-cf-insert';
	var DIALOG_SELECTOR = '#tag-generator-panel-conditional';
	var PLACEHOLDER_PREVIEW = '[conditional rule-name] [text company-name] [/conditional]';
	var EXAMPLE_INNER_FIELD = '[text company-name]';

	function getPanel( element ) {
		if ( element && element.closest ) {
			var panel = element.closest( PANEL_SELECTOR );
			if ( panel ) {
				return panel;
			}
		}

		return document.querySelector( PANEL_SELECTOR );
	}

	function slugifyRuleName( value ) {
		return String( value || '' )
			.trim()
			.toLowerCase()
			.replace( /[^a-z0-9]+/g, '-' )
			.replace( /^-+|-+$/g, '' );
	}

	function getRuleNameInput( panel ) {
		return panel ? panel.querySelector( '.cf7apps-cf-tag-rule-name' ) : null;
	}

	function getRuleSlug( panel ) {
		var input = getRuleNameInput( panel );
		return input ? slugifyRuleName( input.value ) : '';
	}

	function buildPreviewTag( ruleSlug ) {
		if ( ! ruleSlug ) {
			return PLACEHOLDER_PREVIEW;
		}

		return '[conditional ' + ruleSlug + '] ' + EXAMPLE_INNER_FIELD + ' [/conditional]';
	}

	function buildInsertTag( ruleSlug ) {
		return '[conditional ' + ruleSlug + '] ' + EXAMPLE_INNER_FIELD + ' [/conditional]';
	}

	function setPreviewValue( panel, tag ) {
		var preview = panel.querySelector( '.cf7apps-cf-tag-preview' );

		if ( ! preview ) {
			return;
		}

		preview.value = tag;
		preview.setAttribute( 'value', tag );
		preview.defaultValue = tag;
	}

	function enableInsertButton( panel ) {
		panel.querySelectorAll( '[data-taggen="insert-tag"], .cf7apps-cf-insert' ).forEach( function ( button ) {
			button.disabled = false;
			button.removeAttribute( 'disabled' );
		} );
	}

	/**
	 * CF7 v2 clears [data-tag-part="tag"] and disables Insert when it cannot
	 * compose from basetype/name. Conditional uses a custom tag format, so we
	 * re-apply our shortcode and re-enable Insert after CF7 runs.
	 */
	function syncCustomTagState( panel ) {
		panel = getPanel( panel );
		if ( ! panel ) {
			return '';
		}

		var tag = buildPreviewTag( getRuleSlug( panel ) );
		setPreviewValue( panel, tag );
		enableInsertButton( panel );
		return tag;
	}

	function syncCustomTagStateSoon( panel ) {
		syncCustomTagState( panel );
		window.setTimeout( function () {
			syncCustomTagState( panel );
		}, 0 );
		window.setTimeout( function () {
			syncCustomTagState( panel );
		}, 50 );
	}

	function bindControlBoxGuards( panel ) {
		var controlBox = panel.querySelector( '.control-box' );
		if ( ! controlBox || controlBox.dataset.cf7appsCfGuarded === '1' ) {
			return;
		}

		controlBox.dataset.cf7appsCfGuarded = '1';

		controlBox.addEventListener( 'change', function () {
			syncCustomTagStateSoon( panel );
		} );

		controlBox.addEventListener( 'keyup', function () {
			syncCustomTagStateSoon( panel );
		} );

		controlBox.addEventListener( 'input', function () {
			syncCustomTagStateSoon( panel );
		} );
	}

	function preparePanel( panel ) {
		panel = getPanel( panel );
		if ( ! panel ) {
			return;
		}

		var ruleInput = getRuleNameInput( panel );
		if ( ruleInput ) {
			ruleInput.oninput = function () {
				syncCustomTagStateSoon( panel );
			};
			ruleInput.onkeyup = function () {
				syncCustomTagStateSoon( panel );
			};
		}

		bindControlBoxGuards( panel );
		syncCustomTagStateSoon( panel );
	}

	function initAllPanels() {
		document.querySelectorAll( PANEL_SELECTOR ).forEach( preparePanel );
	}

	function schedulePanelRefresh() {
		window.setTimeout( initAllPanels, 0 );
		window.setTimeout( initAllPanels, 100 );
		window.setTimeout( initAllPanels, 250 );
	}

	function ensureDialogListener() {
		var dialog = document.querySelector( DIALOG_SELECTOR );
		if ( ! dialog || dialog.dataset.cf7appsCfToggleBound === '1' ) {
			return;
		}

		dialog.dataset.cf7appsCfToggleBound = '1';
		dialog.addEventListener( 'toggle', function () {
			if ( dialog.open ) {
				schedulePanelRefresh();
			}
		} );
	}

	function syncInsertPreview( event ) {
		var button = event.target.closest( INSERT_SELECTOR );
		if ( ! button ) {
			return;
		}

		var panel = getPanel( button );
		if ( ! panel ) {
			return;
		}

		syncCustomTagState( panel );

		var ruleSlug = getRuleSlug( panel );
		if ( ! ruleSlug ) {
			event.preventDefault();
			event.stopPropagation();
			event.stopImmediatePropagation();
			window.alert( 'Please enter a rule name before inserting the conditional tag.' );
			return;
		}

		setPreviewValue( panel, buildInsertTag( ruleSlug ) );
		enableInsertButton( panel );
	}

	document.addEventListener( 'pointerdown', syncInsertPreview, true );
	document.addEventListener( 'click', syncInsertPreview, true );

	document.addEventListener( 'click', function ( event ) {
		if ( event.target.closest( '[data-taggen="open-dialog"][data-target="tag-generator-panel-conditional"]' ) ) {
			ensureDialogListener();
			schedulePanelRefresh();
		}
	} );

	document.addEventListener(
		'input',
		function ( event ) {
			if ( ! event.target || ! event.target.classList || ! event.target.classList.contains( 'cf7apps-cf-tag-rule-name' ) ) {
				return;
			}
			syncCustomTagStateSoon( getPanel( event.target ) );
		},
		true
	);

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', function () {
			ensureDialogListener();
			initAllPanels();
		} );
	} else {
		ensureDialogListener();
		initAllPanels();
	}
} )();
