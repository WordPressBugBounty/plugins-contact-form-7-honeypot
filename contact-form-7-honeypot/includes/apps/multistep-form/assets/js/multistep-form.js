( function () {
	'use strict';

	function getFormsConfig() {
		return window.cf7appsMultistepForms && window.cf7appsMultistepForms.forms
			? window.cf7appsMultistepForms.forms
			: {};
	}

	function getI18n() {
		return window.cf7appsMultistepForms && window.cf7appsMultistepForms.i18n
			? window.cf7appsMultistepForms.i18n
			: {};
	}

	function dispatchEvent( form, name, detail ) {
		form.dispatchEvent(
			new CustomEvent( name, {
				bubbles: true,
				detail: detail,
			} )
		);
	}

	function getFormId( form ) {
		var input = form.querySelector( 'input[name="_wpcf7"]' );
		return input ? String( input.value ) : '';
	}

	function getWrappers( form ) {
		return Array.prototype.slice.call(
			form.querySelectorAll( '.cf7apps-msf-step' )
		);
	}

	function getFieldsInStep( step ) {
		return Array.prototype.slice.call(
			step.querySelectorAll( 'input, select, textarea' )
		).filter( function ( field ) {
			return field.type !== 'hidden' && ! field.disabled;
		} );
	}

	function getStepForField( form, field ) {
		var step = field.closest( '.cf7apps-msf-step' );
		if ( ! step ) {
			return -1;
		}
		return parseInt( step.getAttribute( 'data-step-index' ) || '0', 10 );
	}

	function setCssVars( form, settings ) {
		var vertical = settings.button_padding_vertical || 10;
		var horizontal = settings.button_padding_horizontal || 20;

		form.style.setProperty( '--cf7apps-msf-step-active', settings.active_step_color || '#0D2149' );
		form.style.setProperty( '--cf7apps-msf-step-inactive', settings.inactive_step_color || '#FFFFFF' );
		form.style.setProperty( '--cf7apps-msf-line-active', settings.activated_line_color || '#0D2149' );
		form.style.setProperty( '--cf7apps-msf-line-inactive', settings.unactivated_line_color || '#FFFFFF' );
		form.style.setProperty( '--cf7apps-msf-btn-padding-y', vertical + 'px' );
		form.style.setProperty( '--cf7apps-msf-btn-padding-x', horizontal + 'px' );
	}

	function buildTitlesProgress( list, steps ) {
		list.className = 'cf7apps-msf-progress__list cf7apps-msf-progress__list--titles';
		list.style.setProperty( '--cf7apps-msf-step-count', String( steps.length ) );

		steps.forEach( function ( step, index ) {
			var label = step.label || ( 'Step - ' + ( index + 1 ) );

			var item = document.createElement( 'li' );
			item.className = 'cf7apps-msf-progress__item';
			item.setAttribute( 'data-step-index', String( index ) );

			var pill = document.createElement( 'span' );
			pill.className = 'cf7apps-msf-progress__pill';
			pill.textContent = label;
			pill.setAttribute( 'title', label );
			item.appendChild( pill );

			list.appendChild( item );

			if ( index < steps.length - 1 ) {
				var connectorItem = document.createElement( 'li' );
				connectorItem.className = 'cf7apps-msf-progress__item cf7apps-msf-progress__item--connector';
				connectorItem.setAttribute( 'data-connector-index', String( index ) );
				connectorItem.setAttribute( 'aria-hidden', 'true' );

				var connector = document.createElement( 'span' );
				connector.className = 'cf7apps-msf-progress__connector';
				connectorItem.appendChild( connector );

				list.appendChild( connectorItem );
			}
		} );
	}

	function buildNumbersProgress( list, steps ) {
		list.className = 'cf7apps-msf-progress__list cf7apps-msf-progress__list--numbers';

		steps.forEach( function ( step, index ) {
			var item = document.createElement( 'li' );
			item.className = 'cf7apps-msf-progress__item';
			item.setAttribute( 'data-step-index', String( index ) );

			var circle = document.createElement( 'span' );
			circle.className = 'cf7apps-msf-progress__circle';
			circle.textContent = String( index + 1 );
			item.appendChild( circle );

			list.appendChild( item );
		} );
	}

	function buildProgressBar( form, config ) {
		var settings = config.settings || {};
		var steps = config.steps || [];
		var template = settings.progress_bar_template || 'numbers';
		var progress = document.createElement( 'div' );
		progress.className = 'cf7apps-msf-progress cf7apps-msf-progress--' + template;
		progress.setAttribute( 'aria-hidden', 'true' );

		var list = document.createElement( 'ol' );

		if ( template === 'numbers' ) {
			buildNumbersProgress( list, steps );
		} else {
			buildTitlesProgress( list, steps );
		}

		progress.appendChild( list );
		form.insertBefore( progress, form.firstChild );
	}

	function updateProgress( form, currentIndex ) {
		var template = form.getAttribute( 'data-cf7apps-msf-template' ) || 'numbers';
		var stepItems = form.querySelectorAll(
			'.cf7apps-msf-progress__item:not(.cf7apps-msf-progress__item--connector)'
		);

		Array.prototype.forEach.call( stepItems, function ( item, index ) {
			item.classList.remove( 'is-active', 'is-complete', 'is-line-active' );

			if ( index < currentIndex ) {
				item.classList.add( 'is-complete' );
			} else if ( index === currentIndex ) {
				item.classList.add( 'is-active' );
			}

			if ( template === 'numbers' && index > 0 && index <= currentIndex ) {
				item.classList.add( 'is-line-active' );
			}
		} );

		if ( template === 'titles' ) {
			var connectors = form.querySelectorAll( '.cf7apps-msf-progress__item--connector .cf7apps-msf-progress__connector' );

			Array.prototype.forEach.call( connectors, function ( connector, index ) {
				connector.classList.toggle( 'is-line-active', index < currentIndex );
			} );
		}
	}

	function buildNavigation( form, settings, i18n ) {
		var nav = document.createElement( 'div' );
		nav.className = 'cf7apps-msf-nav';

		var backButton = document.createElement( 'button' );
		backButton.type = 'button';
		backButton.className = 'cf7apps-msf-back';
		backButton.textContent = settings.back_button_text || i18n.back || 'Back';

		var nextButton = document.createElement( 'button' );
		nextButton.type = 'button';
		nextButton.className = 'cf7apps-msf-next';
		nextButton.textContent = settings.next_button_text || i18n.next || 'Next';

		nav.appendChild( backButton );
		nav.appendChild( nextButton );

		var submit = form.querySelector( 'input[type="submit"], button[type="submit"]' );
		if ( submit ) {
			submit.classList.add( 'cf7apps-msf-original-submit' );
			nav.appendChild( submit );
		}

		form.appendChild( nav );

		return {
			nav: nav,
			backButton: backButton,
			nextButton: nextButton,
		};
	}

	function showStep( form, wrappers, index ) {
		wrappers.forEach( function ( step, stepIndex ) {
			step.classList.toggle( 'cf7apps-msf-step-active', stepIndex === index );
		} );

		form.classList.toggle( 'is-last-step', index === wrappers.length - 1 );
		form.classList.toggle( 'is-first-step', index === 0 );
		updateProgress( form, index );
		form.setAttribute( 'data-cf7apps-msf-current-step', String( index ) );

		var isFirst = index === 0;
		var isLast = index === wrappers.length - 1;

		var backButton = form.querySelector( '.cf7apps-msf-back' );
		if ( backButton ) {
			backButton.disabled = isFirst;
			backButton.setAttribute( 'aria-hidden', isFirst ? 'true' : 'false' );
			backButton.tabIndex = isFirst ? -1 : 0;
		}

		var submit = form.querySelector( '.cf7apps-msf-original-submit' );
		if ( submit ) {
			submit.disabled = ! isLast;
			submit.setAttribute( 'aria-hidden', isLast ? 'false' : 'true' );
			submit.tabIndex = isLast ? 0 : -1;
		}
	}

	function shouldIgnoreEnterTarget( target ) {
		if ( ! target || ! target.tagName ) {
			return true;
		}

		var tag = target.tagName.toLowerCase();
		if ( tag === 'textarea' || tag === 'button' || target.isContentEditable ) {
			return true;
		}

		if ( tag === 'input' ) {
			var type = ( target.type || '' ).toLowerCase();
			if (
				type === 'submit' ||
				type === 'button' ||
				type === 'reset' ||
				type === 'checkbox' ||
				type === 'radio' ||
				type === 'file'
			) {
				return true;
			}
		}

		return false;
	}

	function focusFirstInvalidField( step ) {
		var invalid = step.querySelector( '.wpcf7-not-valid, :invalid' );
		if ( invalid ) {
			invalid.focus();
		}
	}

	function validateStepNative( step ) {
		var fields = getFieldsInStep( step );
		var valid = true;
		var firstInvalid = null;
		var checkedGroups = {};

		fields.forEach( function ( field ) {
			if ( field.type === 'checkbox' || field.type === 'radio' ) {
				if ( checkedGroups[ field.name ] ) {
					return;
				}
				checkedGroups[ field.name ] = true;

				var group = Array.prototype.filter.call(
					step.querySelectorAll( 'input[type="' + field.type + '"]' ),
					function ( input ) {
						return input.name === field.name;
					}
				);
				var isRequired = false;
				var hasChecked = false;

				group.forEach( function ( input ) {
					if ( input.getAttribute( 'aria-required' ) === 'true' || input.required ) {
						isRequired = true;
					}
					if ( input.checked ) {
						hasChecked = true;
					}
				} );

				if ( isRequired && ! hasChecked ) {
					valid = false;
					if ( ! firstInvalid ) {
						firstInvalid = field;
					}
				}
				return;
			}

			var isRequired = field.getAttribute( 'aria-required' ) === 'true' || field.required;
			if ( isRequired && ! String( field.value || '' ).trim() ) {
				valid = false;
				if ( ! firstInvalid ) {
					firstInvalid = field;
				}
			}

			if ( ! field.checkValidity() ) {
				valid = false;
				if ( ! firstInvalid ) {
					firstInvalid = field;
				}
			}
		} );

		if ( firstInvalid ) {
			firstInvalid.focus();
			if ( typeof firstInvalid.reportValidity === 'function' ) {
				firstInvalid.reportValidity();
			}
		}

		return valid;
	}

	function validateStep( form, step ) {
		if (
			typeof window.wpcf7 !== 'undefined' &&
			typeof window.wpcf7.validate === 'function' &&
			form.wpcf7 &&
			form.wpcf7.schema
		) {
			return new Promise( function ( resolve ) {
				var resolved = false;

				function finish( isValid ) {
					if ( resolved ) {
						return;
					}
					resolved = true;
					form.removeEventListener( 'wpcf7statuschanged', onStatusChange );
					if ( ! isValid ) {
						focusFirstInvalidField( step );
					}
					resolve( isValid );
				}

				function onStatusChange( event ) {
					if ( event.detail && event.detail.prevStatus === 'validating' ) {
						finish( ! step.querySelector( '.wpcf7-not-valid' ) );
					}
				}

				form.addEventListener( 'wpcf7statuschanged', onStatusChange );
				window.wpcf7.validate( form, { scope: step } );

				Promise.resolve().then( function () {
					if ( ! resolved && form.getAttribute( 'data-status' ) !== 'validating' ) {
						finish( validateStepNative( step ) );
					}
				} );
			} );
		}

		return Promise.resolve( validateStepNative( step ) );
	}

	function jumpToInvalidStep( form, wrappers ) {
		var invalid = form.querySelector( '.wpcf7-not-valid, :invalid' );
		if ( ! invalid ) {
			return;
		}

		var stepIndex = getStepForField( form, invalid );
		if ( stepIndex >= 0 ) {
			showStep( form, wrappers, stepIndex );
		}
	}

	function buildFallbackSteps( wrappers ) {
		return wrappers.map( function ( wrapper, index ) {
			return {
				label: wrapper.getAttribute( 'data-step-label' ) || ( 'Step ' + ( index + 1 ) ),
				type: wrapper.getAttribute( 'data-step-type' ) || 'add-step',
			};
		} );
	}

	function initForm( form ) {
		if ( form.dataset.cf7appsMsfInitialized === '1' ) {
			return;
		}

		var wrappers = getWrappers( form );
		if ( ! wrappers.length ) {
			return;
		}

		var formsConfig = getFormsConfig();
		var i18n = getI18n();
		var formId = getFormId( form );
		var config = formsConfig[ formId ] || null;

		if ( ! config || ! config.steps || ! config.steps.length ) {
			config = {
				steps: buildFallbackSteps( wrappers ),
				settings: {},
			};
		}

		form.dataset.cf7appsMsfInitialized = '1';

		var settings = config.settings || {};
		var template = settings.progress_bar_template || 'numbers';

		form.classList.add( 'cf7apps-msf-enabled' );
		form.setAttribute( 'data-cf7apps-msf-template', template );
		setCssVars( form, settings );
		buildProgressBar( form, config );

		var navigation = buildNavigation( form, settings, i18n );
		var currentStep = 0;
		showStep( form, wrappers, currentStep );

		dispatchEvent( form, 'cf7apps:multistep:init', {
			formId: formId,
			stepCount: wrappers.length,
		} );

		navigation.backButton.addEventListener( 'click', function () {
			if ( currentStep <= 0 ) {
				return;
			}

			var previous = currentStep;
			currentStep -= 1;
			showStep( form, wrappers, currentStep );
			dispatchEvent( form, 'cf7apps:multistep:stepchange', {
				formId: formId,
				fromStep: previous,
				toStep: currentStep,
			} );
		} );

		function goToNextStep() {
			if ( currentStep >= wrappers.length - 1 ) {
				return;
			}

			var proceed = function () {
				var previous = currentStep;
				currentStep += 1;
				showStep( form, wrappers, currentStep );
				dispatchEvent( form, 'cf7apps:multistep:stepchange', {
					formId: formId,
					fromStep: previous,
					toStep: currentStep,
				} );
			};

			if ( settings.remove_validation ) {
				proceed();
				return;
			}

			Promise.resolve( validateStep( form, wrappers[ currentStep ] ) ).then( function ( isValid ) {
				if ( isValid ) {
					proceed();
				}
			} );
		}

		navigation.nextButton.addEventListener( 'click', goToNextStep );

		form.addEventListener( 'keydown', function ( event ) {
			if ( event.key !== 'Enter' && event.keyCode !== 13 ) {
				return;
			}

			if ( shouldIgnoreEnterTarget( event.target ) ) {
				return;
			}

			if ( currentStep >= wrappers.length - 1 ) {
				return;
			}

			event.preventDefault();
			goToNextStep();
		} );

		form.addEventListener( 'submit', function ( event ) {
			if ( currentStep >= wrappers.length - 1 ) {
				return;
			}

			event.preventDefault();
			event.stopPropagation();
			goToNextStep();
		}, true );

		form.addEventListener( 'wpcf7invalid', function () {
			jumpToInvalidStep( form, wrappers );
		} );

		form.addEventListener( 'wpcf7submit', function ( event ) {
			if ( event.detail && event.detail.status === 'validation_failed' ) {
				jumpToInvalidStep( form, wrappers );
			}
		} );

		form.cf7appsMultistepGetCurrentStep = function () {
			return currentStep;
		};
	}

	function boot() {
		document.querySelectorAll( 'form.wpcf7-form' ).forEach( function ( form ) {
			initForm( form );
		} );
	}

	function scheduleBoot() {
		if ( document.readyState === 'loading' ) {
			document.addEventListener( 'DOMContentLoaded', boot );
		} else {
			boot();
		}
	}

	scheduleBoot();
	document.addEventListener( 'wpcf7mailsent', boot );
	document.addEventListener( 'wpcf7invalid', boot );
	document.addEventListener( 'wpcf7submit', boot );
} )();
