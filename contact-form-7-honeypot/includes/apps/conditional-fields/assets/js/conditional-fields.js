( function () {
	'use strict';

	var VALUELESS_OPERATORS = [ 'is_empty', 'is_not_empty' ];

	function getFormsConfig() {
		return window.cf7appsConditionalFields && window.cf7appsConditionalFields.forms
			? window.cf7appsConditionalFields.forms
			: {};
	}

	function normalizeFieldValues( fieldValue ) {
		if ( Array.isArray( fieldValue ) ) {
			return fieldValue
				.map( function ( value ) {
					return String( value || '' ).trim();
				} )
				.filter( function ( value ) {
					return value !== '';
				} );
		}

		var value = String( fieldValue || '' ).trim();
		return value === '' ? [] : [ value ];
	}

	function evaluateCondition( condition, fieldValue ) {
		if ( ! condition ) {
			return false;
		}

		var operator = condition.operator || '';
		var values = normalizeFieldValues( fieldValue );
		var expected = String( condition.value || '' );

		switch ( operator ) {
			case 'is_empty':
				return values.length === 0;
			case 'is_not_empty':
				return values.length > 0;
			case 'equals':
				return values.some( function ( value ) {
					return value.toLowerCase() === expected.toLowerCase();
				} );
			case 'not_equals':
				return ! values.some( function ( value ) {
					return value.toLowerCase() === expected.toLowerCase();
				} );
			case 'contains':
				return values.some( function ( value ) {
					return value.toLowerCase().indexOf( expected.toLowerCase() ) !== -1;
				} );
			case 'not_contains':
				return ! values.some( function ( value ) {
					return value.toLowerCase().indexOf( expected.toLowerCase() ) !== -1;
				} );
			default:
				return false;
		}
	}

	function evaluateRule( rule, values ) {
		if ( ! rule || ! rule.conditions || ! rule.conditions.length ) {
			return false;
		}

		var logic = rule.logic === 'any' ? 'any' : 'all';
		var results = rule.conditions.map( function ( condition ) {
			var fieldName = condition.field || '';
			return evaluateCondition( condition, values[ fieldName ] );
		} );

		if ( logic === 'any' ) {
			return results.indexOf( true ) !== -1;
		}

		return results.indexOf( false ) === -1;
	}

	function isGroupVisible( rule, values ) {
		var matched = evaluateRule( rule, values );
		var action = rule.action === 'hide' ? 'hide' : 'show';

		if ( action === 'hide' ) {
			return ! matched;
		}

		return matched;
	}

	function canonicalFieldName( name ) {
		return String( name || '' ).replace( /\[\]$/, '' );
	}

	function pushValue( values, name, value ) {
		var key = canonicalFieldName( name );
		var normalized = String( value || '' ).trim();

		if ( ! key || normalized === '' ) {
			return;
		}

		if ( ! values[ key ] ) {
			values[ key ] = [];
		}

		if ( values[ key ].indexOf( normalized ) === -1 ) {
			values[ key ].push( normalized );
		}
	}

	function getFieldValues( form ) {
		var values = {};

		Array.prototype.forEach.call(
			form.querySelectorAll( 'input, select, textarea' ),
			function ( field ) {
				if ( ! field.name || field.disabled || field.type === 'hidden' || field.type === 'submit' || field.type === 'button' ) {
					return;
				}

				if ( field.type === 'checkbox' || field.type === 'radio' ) {
					if ( field.checked ) {
						pushValue( values, field.name, field.value );
					}
					return;
				}

				if ( field.tagName === 'SELECT' ) {
					Array.prototype.forEach.call( field.selectedOptions || [], function ( option ) {
						if ( option && ! option.disabled ) {
							pushValue( values, field.name, option.value );
						}
					} );
					return;
				}

				pushValue( values, field.name, field.value );
			}
		);

		return values;
	}

	function setGroupFieldState( group, visible ) {
		var fields = group.querySelectorAll( 'input, select, textarea' );

		if ( visible ) {
			group.removeAttribute( 'hidden' );
			group.classList.remove( 'cf7apps-cf-hidden' );
		} else {
			group.setAttribute( 'hidden', 'hidden' );
			group.classList.add( 'cf7apps-cf-hidden' );
		}

		Array.prototype.forEach.call( fields, function ( field ) {
			if ( visible ) {
				field.disabled = false;
				field.removeAttribute( 'aria-hidden' );
				field.removeAttribute( 'tabindex' );
			} else {
				field.disabled = true;
				field.setAttribute( 'aria-hidden', 'true' );
				field.setAttribute( 'tabindex', '-1' );
			}
		} );
	}

	function applyRules( form, config ) {
		if ( ! config || ! config.rules || ! config.rules.length ) {
			return;
		}

		var values = getFieldValues( form );
		var rulesByName = {};

		config.rules.forEach( function ( rule ) {
			if ( rule && rule.name ) {
				rulesByName[ rule.name ] = rule;
			}
		} );

		Array.prototype.forEach.call(
			form.querySelectorAll( '.cf7apps-cf-group[data-cf7apps-rule]' ),
			function ( group ) {
				var ruleName = group.getAttribute( 'data-cf7apps-rule' );
				var rule = rulesByName[ ruleName ];

				if ( ! rule ) {
					setGroupFieldState( group, false );
					return;
				}

				setGroupFieldState( group, isGroupVisible( rule, values ) );
			}
		);
	}

	function bindForm( form, config ) {
		if ( ! form || form.dataset.cf7appsCfBound === '1' ) {
			return;
		}

		form.dataset.cf7appsCfBound = '1';

		var evaluate = function () {
			applyRules( form, config );
			applyRules( form, config );
		};

		form.addEventListener( 'input', evaluate );
		form.addEventListener( 'change', evaluate );
		form.addEventListener( 'cf7apps:multistep:stepchange', evaluate );
		form.addEventListener( 'wpcf7submit', evaluate );
		form.addEventListener( 'wpcf7invalid', evaluate );

		evaluate();
	}

	function initForm( form ) {
		var formIdInput = form.querySelector( 'input[name="_wpcf7"]' );
		var formId = formIdInput ? String( formIdInput.value ) : '';
		var config = getFormsConfig()[ formId ];

		if ( ! config || ! config.settings || ! config.settings.is_enabled ) {
			return;
		}

		bindForm( form, config );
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
