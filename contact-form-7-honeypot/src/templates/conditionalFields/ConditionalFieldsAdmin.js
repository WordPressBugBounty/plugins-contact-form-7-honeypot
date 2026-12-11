import { useEffect, useMemo, useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import { Button } from '@wordpress/components';
import { toast } from 'react-toastify';
import CF7AppsFormToggle from '../../components/CF7AppsFormToggle';
import CF7AppsTextField from '../../components/CF7AppsTextField';
import CF7AppsSelectField from '../../components/CF7AppsSelectField';
import { getApps, saveSettings } from '../../../includes/apps/cf7-internal-settings/src/api';

const DEFAULTS = {
	is_enabled: false,
	rules: [],
};

const VALUELESS_OPERATORS = [ 'is_empty', 'is_not_empty' ];

const slugifyRuleName = ( value ) => {
	return String( value || '' )
		.trim()
		.toLowerCase()
		.replace( /[^a-z0-9]+/g, '-' )
		.replace( /^-+|-+$/g, '' );
};

const createRuleId = () => `rule_${ Math.random().toString( 36 ).slice( 2, 10 ) }`;

const getOperatorsForFieldType = ( fieldType ) => {
	const textOperators = [ 'equals', 'not_equals', 'contains', 'not_contains', 'is_empty', 'is_not_empty' ];
	const choiceOperators = [ 'equals', 'not_equals', 'is_empty', 'is_not_empty' ];

	if ( [ 'text', 'email', 'url', 'tel', 'textarea' ].includes( fieldType ) ) {
		return textOperators;
	}

	if ( [ 'select', 'radio', 'checkbox', 'number', 'date' ].includes( fieldType ) ) {
		return choiceOperators;
	}

	return textOperators;
};

const PlusIcon = () => (
	<svg width="15" height="15" viewBox="0 0 15 15" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
		<path d="M7.5 1.5V13.5" stroke="currentColor" strokeWidth="1.5" strokeLinecap="round" />
		<path d="M1.5 7.5H13.5" stroke="currentColor" strokeWidth="1.5" strokeLinecap="round" />
	</svg>
);

const LogicRadioGroup = ( { name, value, onChange } ) => (
	<div className="cf7apps-cf-admin__logic-options">
		<label className="cf7apps-cf-admin__logic-option">
			<input
				type="radio"
				className="cf7apps-cf-admin__logic-radio"
				name={ name }
				value="all"
				checked={ value === 'all' }
				onChange={ () => onChange( 'all' ) }
			/>
			<span className="cf7apps-cf-admin__logic-radio-ui" aria-hidden="true" />
			<span className="cf7apps-cf-admin__logic-label">
				{ __( 'All conditions must match', 'contact-form-7-honeypot' ) }
			</span>
		</label>
		<label className="cf7apps-cf-admin__logic-option">
			<input
				type="radio"
				className="cf7apps-cf-admin__logic-radio"
				name={ name }
				value="any"
				checked={ value === 'any' }
				onChange={ () => onChange( 'any' ) }
			/>
			<span className="cf7apps-cf-admin__logic-radio-ui" aria-hidden="true" />
			<span className="cf7apps-cf-admin__logic-label">
				{ __( 'Any condition can match', 'contact-form-7-honeypot' ) }
			</span>
		</label>
	</div>
);

const ConditionalFieldsAdmin = ( { appSettings } ) => {
	const formId = window.CF7AppsInternalSettings?.formID;
	const formEditorAssets =
		window.CF7AppsInternalSettings?.formEditorAssetsURL ||
		`${ window.CF7AppsInternalSettings?.pluginURL || '' }includes/apps/cf7-internal-settings/assets/images/form-editor/`;
	const savedSettings = appSettings?.conditional_fields_settings || {};
	const formFields = appSettings?.form_fields || [];
	const ruleTagUsage = appSettings?.rule_tag_usage || {};
	const operatorLabels = appSettings?.operators || {};

	const [ settings, setSettings ] = useState( { ...DEFAULTS, ...savedSettings } );
	const [ isSaving, setIsSaving ] = useState( false );
	const [ originalRuleNames, setOriginalRuleNames ] = useState( {} );
	const [ saveNotice, setSaveNotice ] = useState( { type: '', message: '' } );

	const showNotice = ( type, message ) => {
		const text = message || __( 'Error! Something Went Wrong', 'contact-form-7-honeypot' );
		setSaveNotice( { type, message: text } );
		if ( type === 'success' ) {
			toast.success( text );
			return;
		}
		toast.error( text );
	};

	const showError = ( message ) => {
		showNotice( 'error', message );
	};

	useEffect( () => {
		const nextSettings = { ...DEFAULTS, ...( appSettings?.conditional_fields_settings || {} ) };
		setSettings( nextSettings );

		const names = {};
		( nextSettings.rules || [] ).forEach( ( rule ) => {
			if ( rule?.id && rule?.name ) {
				names[ rule.id ] = rule.name;
			}
		} );
		setOriginalRuleNames( names );
	}, [ appSettings?.conditional_fields_settings ] );

	const fieldOptions = useMemo( () => {
		const options = {};
		formFields.forEach( ( field ) => {
			options[ field.name ] = field.label ? `${ field.label } (${ field.name })` : field.name;
		} );
		return options;
	}, [ formFields ] );

	const fieldMap = useMemo( () => {
		const map = {};
		formFields.forEach( ( field ) => {
			map[ field.name ] = field;
		} );
		return map;
	}, [ formFields ] );

	const conditionFieldOptions = useMemo(
		() => ( {
			'': __( 'Select a field', 'contact-form-7-honeypot' ),
			...fieldOptions,
		} ),
		[ fieldOptions ]
	);

	const createDefaultCondition = () => {
		const fieldName = formFields[ 0 ]?.name || '';
		const fieldType = formFields[ 0 ]?.type || 'text';
		const operators = getOperatorsForFieldType( fieldType );

		return {
			field: fieldName,
			operator: operators[ 0 ] || 'equals',
			value: '',
		};
	};

	const createDefaultRule = () => ( {
		id: createRuleId(),
		name: '',
		logic: 'all',
		action: 'show',
		conditions: [ createDefaultCondition() ],
	} );

	const updateSetting = ( key, value ) => {
		setSettings( ( prev ) => ( {
			...prev,
			[ key ]: value,
		} ) );
	};

	const updateRule = ( ruleId, patch ) => {
		setSettings( ( prev ) => ( {
			...prev,
			rules: prev.rules.map( ( rule ) => ( rule.id === ruleId ? { ...rule, ...patch } : rule ) ),
		} ) );
	};

	const updateCondition = ( ruleId, conditionIndex, patch ) => {
		setSettings( ( prev ) => ( {
			...prev,
			rules: prev.rules.map( ( rule ) => {
				if ( rule.id !== ruleId ) {
					return rule;
				}

				const conditions = rule.conditions.map( ( condition, index ) => (
					index === conditionIndex ? { ...condition, ...patch } : condition
				) );

				return { ...rule, conditions };
			} ),
		} ) );
	};

	const addRule = () => {
		if ( ! formFields.length ) {
			toast.error(
				__(
					'Add Contact Form 7 fields to the form template before creating conditional rules.',
					'contact-form-7-honeypot'
				)
			);
			return;
		}

		setSettings( ( prev ) => ( {
			...prev,
			rules: [ ...( prev.rules || [] ), createDefaultRule() ],
		} ) );
	};

	const removeRule = ( ruleId ) => {
		const rule = settings.rules.find( ( item ) => item.id === ruleId );
		const slug = slugifyRuleName( rule?.name );
		const usageCount = slug ? ( ruleTagUsage[ slug ] || 0 ) : 0;

		if ( usageCount > 0 ) {
			toast.error(
				__(
					'This rule is used by conditional tags in the form editor. Remove those tags before deleting the rule.',
					'contact-form-7-honeypot'
				)
			);
			return;
		}

		setSettings( ( prev ) => ( {
			...prev,
			rules: prev.rules.filter( ( item ) => item.id !== ruleId ),
		} ) );
	};

	const addCondition = ( ruleId ) => {
		setSettings( ( prev ) => ( {
			...prev,
			rules: prev.rules.map( ( rule ) => (
				rule.id === ruleId
					? { ...rule, conditions: [ ...( rule.conditions || [] ), createDefaultCondition() ] }
					: rule
			) ),
		} ) );
	};

	const removeCondition = ( ruleId, conditionIndex ) => {
		setSettings( ( prev ) => ( {
			...prev,
			rules: prev.rules.map( ( rule ) => {
				if ( rule.id !== ruleId ) {
					return rule;
				}

				const conditions = rule.conditions.filter( ( _, index ) => index !== conditionIndex );
				return {
					...rule,
					conditions: conditions.length ? conditions : [ createDefaultCondition() ],
				};
			} ),
		} ) );
	};

	const validateSettings = () => {
		if ( ! settings.is_enabled ) {
			return true;
		}

		if ( ( settings.rules || [] ).length && ! formFields.length ) {
			showError(
				__(
					'Add Contact Form 7 fields to the form template before saving conditional rules.',
					'contact-form-7-honeypot'
				)
			);
			return false;
		}

		const seenNames = new Set();

		for ( const rule of settings.rules || [] ) {
			const name = slugifyRuleName( rule.name );

			if ( ! name ) {
				showError( __( 'A rule name cannot be empty.', 'contact-form-7-honeypot' ) );
				return false;
			}

			if ( seenNames.has( name ) ) {
				showError(
					__( 'Each conditional field rule must have a unique name.', 'contact-form-7-honeypot' )
				);
				return false;
			}

			seenNames.add( name );

			if ( ! rule.conditions || ! rule.conditions.length ) {
				showError( __( 'Each rule must contain at least one condition.', 'contact-form-7-honeypot' ) );
				return false;
			}

			for ( const condition of rule.conditions ) {
				if ( ! condition.field || ! fieldMap[ condition.field ] ) {
					showError( __( 'Select a Contact Form 7 field for each condition.', 'contact-form-7-honeypot' ) );
					return false;
				}

				if (
					! VALUELESS_OPERATORS.includes( condition.operator ) &&
					String( condition.value || '' ).trim() === ''
				) {
					showError( __( 'A required condition value must be provided.', 'contact-form-7-honeypot' ) );
					return false;
				}
			}
		}

		return true;
	};

	const handleSave = async () => {
		setSaveNotice( { type: '', message: '' } );

		if ( ! formId ) {
			showError(
				__(
					'Save the Contact Form 7 form before configuring conditional fields settings.',
					'contact-form-7-honeypot'
				)
			);
			return;
		}

		if ( ! validateSettings() ) {
			return;
		}

		const ruleRenames = {};
		const normalizedRules = ( settings.rules || [] ).map( ( rule ) => {
			const name = slugifyRuleName( rule.name );
			const oldName = originalRuleNames[ rule.id ];

			if ( oldName && oldName !== name ) {
				ruleRenames[ oldName ] = name;
			}

			return {
				...rule,
				name,
			};
		} );

		const payload = {
			is_enabled: !! settings.is_enabled,
			rules: normalizedRules,
			rule_renames: ruleRenames,
		};

		setIsSaving( true );
		const saved = await saveSettings( 'conditional-fields', payload, formId );
		setIsSaving( false );

		if ( saved?.success ) {
			const fresh = await getApps( 'conditional-fields', formId );
			const nextSettings = fresh?.conditional_fields_settings
				? { ...DEFAULTS, ...fresh.conditional_fields_settings }
				: { ...settings, rules: normalizedRules };

			setSettings( nextSettings );

			const names = {};
			( nextSettings.rules || [] ).forEach( ( rule ) => {
				if ( rule?.id && rule?.name ) {
					names[ rule.id ] = rule.name;
				}
			} );
			setOriginalRuleNames( names );
			showNotice( 'success', __( 'Settings saved successfully.', 'contact-form-7-honeypot' ) );
			return;
		}

		showError( saved?.message || __( 'Error! Something Went Wrong', 'contact-form-7-honeypot' ) );
	};

	const saveIcon = `${ formEditorAssets }save-icon.svg`;
	const trashIcon = `${ formEditorAssets }trash-icon.svg`;
	const trashIconSmall = `${ formEditorAssets }trash-icon-small.svg`;

	const actionOptions = {
		show: __( 'Show', 'contact-form-7-honeypot' ),
		hide: __( 'Hide', 'contact-form-7-honeypot' ),
	};

	return (
		<div className="cf7apps-cf-admin">
			<div className="cf7apps-cf-admin__toggle-row">
				<CF7AppsFormToggle
					label={ __( 'Enable Conditional Fields', 'contact-form-7-honeypot' ) }
					isSelected={ !! settings.is_enabled }
					onChange={ ( value ) => updateSetting( 'is_enabled', value ) }
				/>
			</div>

			{ !! settings.is_enabled && ! settings.rules?.length && (
				<p className="cf7apps-cf-admin__empty">
					{ __( 'No rules yet. Add a rule to control which fields are shown or hidden.', 'contact-form-7-honeypot' ) }
				</p>
			) }

			{ !! settings.is_enabled && settings.rules?.map( ( rule, ruleIndex ) => {
				const slug = slugifyRuleName( rule.name );
				const usageCount = slug ? ( ruleTagUsage[ slug ] || 0 ) : 0;

				return (
					<div key={ rule.id } className="cf7apps-cf-admin__rule-card">
						<div className="cf7apps-cf-admin__rule-card-top">
							<h3 className="cf7apps-cf-admin__rule-title">
								{ sprintf( __( 'Rule - %d', 'contact-form-7-honeypot' ), ruleIndex + 1 ) }
							</h3>
							<button
								type="button"
								className="cf7apps-cf-admin__icon-btn cf7apps-cf-admin__icon-btn--rule"
								onClick={ () => removeRule( rule.id ) }
								aria-label={ __( 'Delete rule', 'contact-form-7-honeypot' ) }
							>
								<img src={ trashIcon } alt="" width={ 21 } height={ 21 } />
							</button>
						</div>

						{ usageCount > 0 && (
							<p className="cf7apps-cf-admin__usage">
								{ __( 'Used in conditional tags:', 'contact-form-7-honeypot' ) } { usageCount }
							</p>
						) }

						<div className="cf7apps-cf-admin__rule-fields">
							<CF7AppsTextField
								label={ __( 'Rule Name', 'contact-form-7-honeypot' ) }
								value={ rule.name }
								onChange={ ( event ) => updateRule( rule.id, { name: event.target.value } ) }
								name={ `rule_name_${ rule.id }` }
								variant="app"
							/>
							<CF7AppsSelectField
								label={ __( 'Action', 'contact-form-7-honeypot' ) }
								selected={ rule.action }
								options={ actionOptions }
								onChange={ ( event ) => updateRule( rule.id, { action: event.target.value } ) }
								name={ `action_${ rule.id }` }
								variant="app"
							/>
						</div>

						<div className="cf7apps-cf-admin__logic">
							<p className="cf7apps-cf-admin__logic-title">
								{ __( 'Conditions — match', 'contact-form-7-honeypot' ) }
							</p>
							<LogicRadioGroup
								name={ `logic_${ rule.id }` }
								value={ rule.logic }
								onChange={ ( nextLogic ) => updateRule( rule.id, { logic: nextLogic } ) }
							/>
						</div>

						<div className="cf7apps-cf-admin__conditions">
							{ rule.conditions?.map( ( condition, conditionIndex ) => {
								const field = fieldMap[ condition.field ];
								const operators = getOperatorsForFieldType( field?.type || 'text' );
								const operatorOptions = operators.reduce( ( acc, operator ) => {
									acc[ operator ] = operatorLabels[ operator ] || operator;
									return acc;
								}, {} );
								const showValue = ! VALUELESS_OPERATORS.includes( condition.operator );
								const valueOptions = field?.options || null;
								const canRemoveCondition = ( rule.conditions?.length || 0 ) > 1;

								return (
									<div
										key={ `${ rule.id }-${ conditionIndex }` }
										className={
											`cf7apps-cf-admin__condition-row${
												showValue ? '' : ' cf7apps-cf-admin__condition-row--no-value'
											}`
										}
									>
										<CF7AppsSelectField
											selected={ condition.field }
											options={ conditionFieldOptions }
											onChange={ ( event ) => {
												const nextField = event.target.value;
												const nextFieldType = fieldMap[ nextField ]?.type || 'text';
												const nextOperators = getOperatorsForFieldType( nextFieldType );
												updateCondition( rule.id, conditionIndex, {
													field: nextField,
													operator: nextOperators[ 0 ],
													value: '',
												} );
											} }
											name={ `field_${ rule.id }_${ conditionIndex }` }
											variant="app"
											className="cf7apps-cf-admin__condition-field"
										/>

										<CF7AppsSelectField
											selected={ condition.operator }
											options={ operatorOptions }
											onChange={ ( event ) => updateCondition( rule.id, conditionIndex, {
												operator: event.target.value,
												value: VALUELESS_OPERATORS.includes( event.target.value ) ? '' : condition.value,
											} ) }
											name={ `operator_${ rule.id }_${ conditionIndex }` }
											variant="app"
											className="cf7apps-cf-admin__condition-operator"
										/>

										{ showValue && (
											valueOptions
												? (
													<CF7AppsSelectField
														selected={ condition.value }
														options={ valueOptions }
														onChange={ ( event ) => updateCondition( rule.id, conditionIndex, {
															value: event.target.value,
														} ) }
														name={ `value_${ rule.id }_${ conditionIndex }` }
														variant="app"
														className="cf7apps-cf-admin__condition-value"
													/>
												)
												: (
													<CF7AppsTextField
														value={ condition.value }
														onChange={ ( event ) => updateCondition( rule.id, conditionIndex, {
															value: event.target.value,
														} ) }
														name={ `value_${ rule.id }_${ conditionIndex }` }
														variant="app"
														className="cf7apps-cf-admin__condition-value"
													/>
												)
										) }

										<button
											type="button"
											className={ `cf7apps-cf-admin__icon-btn cf7apps-cf-admin__icon-btn--condition${ canRemoveCondition ? '' : ' is-muted' }` }
											onClick={ () => removeCondition( rule.id, conditionIndex ) }
											aria-label={ __( 'Remove condition', 'contact-form-7-honeypot' ) }
											disabled={ ! canRemoveCondition }
										>
											<img src={ trashIconSmall } alt="" width={ 16 } height={ 16 } />
										</button>
									</div>
								);
							} ) }
						</div>

						<button
							type="button"
							className="cf7apps-cf-admin__add-condition"
							onClick={ () => addCondition( rule.id ) }
						>
							<PlusIcon />
							<span>{ __( 'Add Condition', 'contact-form-7-honeypot' ) }</span>
						</button>
					</div>
				);
			} ) }

			{ !! settings.is_enabled && (
				<button type="button" className="cf7apps-cf-admin__add-rule" onClick={ addRule }>
					<PlusIcon />
					<span>{ __( 'Add Rule', 'contact-form-7-honeypot' ) }</span>
				</button>
			) }

			{ saveNotice.message ? (
				<div
					className={ `cf7apps-cf-admin__save-notice cf7apps-cf-admin__save-notice--${ saveNotice.type || 'error' }` }
					role="alert"
				>
					{ saveNotice.message }
				</div>
			) : null }

			<div className="cf7apps-form-group cf7apps-form-settings-save cf7apps-cf-admin__save">
				<Button
					type="button"
					className="cf7apps-btn tertiary-primary cf7apps-form-settings-save-btn"
					onClick={ handleSave }
					isBusy={ isSaving }
					disabled={ isSaving }
				>
					{ saveIcon && (
						<img
							src={ saveIcon }
							alt=""
							width={ 18 }
							height={ 18 }
							className="cf7apps-form-settings-save-btn__icon"
							aria-hidden="true"
						/>
					) }
					{ __( 'Save Settings', 'contact-form-7-honeypot' ) }
				</Button>
			</div>
		</div>
	);
};

export default ConditionalFieldsAdmin;
