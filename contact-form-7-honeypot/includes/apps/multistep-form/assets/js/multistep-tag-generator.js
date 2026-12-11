( function () {
	'use strict';

	var PANEL_SELECTOR = 'form.tag-generator-panel[data-id="multistep"]';
	var INSERT_SELECTOR = PANEL_SELECTOR + ' .cf7apps-msf-insert';
	var DIALOG_SELECTOR = '#tag-generator-panel-multistep';
	var FIRST_STEP_PATTERN = /\[multistep\s+first-step\b/i;
	var MULTISTEP_TAG_PATTERN = /\[multistep\s+(?:first-step|add-step)\s+"((?:\\.|[^"\\])*)"\s*\]/gi;

	function getPanel( element ) {
		if ( element && element.closest ) {
			var panel = element.closest( PANEL_SELECTOR );
			if ( panel ) {
				return panel;
			}
		}

		return document.querySelector( PANEL_SELECTOR );
	}

	function getFormEditor() {
		return document.querySelector( '#wpcf7-form' );
	}

	function formHasFirstStep() {
		var editor = getFormEditor();
		return editor ? FIRST_STEP_PATTERN.test( editor.value || '' ) : false;
	}

	function unescapeTagLabel( label ) {
		return String( label || '' ).replace( /\\"/g, '"' ).trim();
	}

	function getExistingMultistepLabels() {
		var editor = getFormEditor();
		if ( ! editor ) {
			return [];
		}

		var labels = [];
		var text = editor.value || '';
		var match;

		MULTISTEP_TAG_PATTERN.lastIndex = 0;
		// eslint-disable-next-line no-cond-assign
		while ( ( match = MULTISTEP_TAG_PATTERN.exec( text ) ) ) {
			labels.push( unescapeTagLabel( match[ 1 ] ) );
		}

		return labels;
	}

	function getNextAutoStepNumber() {
		var labels = getExistingMultistepLabels();
		var count = labels.length;
		var maxNumber = 0;

		labels.forEach( function ( label ) {
			var numbered = /^Step\s+(\d+)$/i.exec( label );
			if ( numbered ) {
				maxNumber = Math.max( maxNumber, parseInt( numbered[ 1 ], 10 ) || 0 );
			}
		} );

		return Math.max( count, maxNumber ) + 1;
	}

	function formatAutoStepLabel( stepNumber ) {
		var format =
			typeof cf7appsMsfTagGenerator !== 'undefined' && cf7appsMsfTagGenerator.stepLabelFormat
				? cf7appsMsfTagGenerator.stepLabelFormat
				: 'Step %d';

		return format.replace( '%d', String( stepNumber ) );
	}

	function getEnteredLabel( panel ) {
		var labelInput = panel.querySelector( '.cf7apps-msf-tag-label' );
		return labelInput && labelInput.value ? labelInput.value.trim() : '';
	}

	function getEffectiveLabel( panel ) {
		var entered = getEnteredLabel( panel );
		if ( entered ) {
			return entered;
		}

		return formatAutoStepLabel( getNextAutoStepNumber() );
	}

	function getStepType( panel ) {
		var selected = panel.querySelector( '.cf7apps-msf-tag-step-type:checked:not(:disabled)' );
		if ( selected ) {
			return selected.value;
		}
		return formHasFirstStep() ? 'add-step' : 'first-step';
	}

	function buildTag( type, label ) {
		var safeLabel = String( label || formatAutoStepLabel( getNextAutoStepNumber() ) ).replace( /"/g, '\\"' );
		return '[multistep ' + type + ' "' + safeLabel + '"]';
	}

	function setPreviewValue( panel, tag ) {
		var preview = panel.querySelector( '.cf7apps-msf-tag-preview' );
		if ( ! preview ) {
			return;
		}
		preview.value = tag;
		preview.setAttribute( 'value', tag );
		preview.defaultValue = tag;
	}

	function enableInsertButton( panel ) {
		panel.querySelectorAll( '[data-taggen="insert-tag"], .cf7apps-msf-insert' ).forEach( function ( button ) {
			button.disabled = false;
			button.removeAttribute( 'disabled' );
		} );
	}

	/**
	 * CF7 v2 tag generator clears [data-tag-part="tag"] and disables Insert
	 * when it cannot compose from basetype/name. Multistep uses a custom tag
	 * format, so we re-apply our shortcode and re-enable Insert after CF7 runs.
	 */
	function syncCustomTagState( panel ) {
		panel = getPanel( panel );
		if ( ! panel ) {
			return '';
		}

		var tag = buildTag( getStepType( panel ), getEffectiveLabel( panel ) );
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

	window.cf7appsUpdateMultistepTag = function ( element ) {
		syncCustomTagStateSoon( getPanel( element ) );
	};

	function bindControlBoxGuards( panel ) {
		var controlBox = panel.querySelector( '.control-box' );
		if ( ! controlBox || controlBox.dataset.cf7appsMsfGuarded === '1' ) {
			return;
		}

		controlBox.dataset.cf7appsMsfGuarded = '1';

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

		var hasFirstStep = formHasFirstStep();
		var firstStepRadio = panel.querySelector( '.cf7apps-msf-tag-step-type[value="first-step"]' );
		var addStepRadio = panel.querySelector( '.cf7apps-msf-tag-step-type[value="add-step"]' );
		var firstOption = firstStepRadio ? firstStepRadio.closest( '.cf7apps-msf-tag-generator__option' ) : null;

		if ( firstStepRadio ) {
			firstStepRadio.disabled = hasFirstStep;
			if ( firstOption ) {
				firstOption.classList.toggle( 'is-disabled', hasFirstStep );
			}

			if ( hasFirstStep ) {
				firstStepRadio.checked = false;
				if ( addStepRadio ) {
					addStepRadio.checked = true;
				}
			} else if ( ! panel.querySelector( '.cf7apps-msf-tag-step-type:checked:not(:disabled)' ) ) {
				firstStepRadio.checked = true;
				if ( addStepRadio ) {
					addStepRadio.checked = false;
				}
			}
		}

		panel.querySelectorAll( '.cf7apps-msf-tag-step-type' ).forEach( function ( radio ) {
			radio.onchange = function () {
				syncCustomTagStateSoon( panel );
			};
		} );

		var labelInput = panel.querySelector( '.cf7apps-msf-tag-label' );
		if ( labelInput ) {
			labelInput.oninput = function () {
				syncCustomTagStateSoon( panel );
			};
			labelInput.onkeyup = function () {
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
		if ( ! dialog || dialog.dataset.cf7appsMsfToggleBound === '1' ) {
			return;
		}

		dialog.dataset.cf7appsMsfToggleBound = '1';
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

		var type = getStepType( panel );
		var hasFirstStep = formHasFirstStep();

		if ( type === 'first-step' && hasFirstStep ) {
			event.preventDefault();
			event.stopPropagation();
			event.stopImmediatePropagation();
			window.alert( 'This form already has a First Step tag. Choose Add Step instead.' );
			return;
		}

		if ( type === 'add-step' && ! hasFirstStep ) {
			event.preventDefault();
			event.stopPropagation();
			event.stopImmediatePropagation();
			window.alert( 'Insert a First Step tag before adding additional steps.' );
			return;
		}

		setPreviewValue( panel, buildTag( type, getEffectiveLabel( panel ) ) );
		enableInsertButton( panel );
	}

	document.addEventListener(
		'change',
		function ( event ) {
			if ( ! event.target || ! event.target.classList || ! event.target.classList.contains( 'cf7apps-msf-tag-step-type' ) ) {
				return;
			}
			syncCustomTagStateSoon( getPanel( event.target ) );
		},
		true
	);

	document.addEventListener( 'pointerdown', syncInsertPreview, true );
	document.addEventListener( 'click', syncInsertPreview, true );

	document.addEventListener( 'click', function ( event ) {
		if ( event.target.closest( '[data-taggen="open-dialog"][data-target="tag-generator-panel-multistep"]' ) ) {
			ensureDialogListener();
			schedulePanelRefresh();
		}
	} );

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