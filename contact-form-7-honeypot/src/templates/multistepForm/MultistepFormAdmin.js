import { useEffect, useMemo, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { Button } from '@wordpress/components';
import { toast } from 'react-toastify';
import CF7AppsFormToggle from '../../components/CF7AppsFormToggle';
import CF7AppsTextField from '../../components/CF7AppsTextField';
import CF7AppsNumberField from '../../components/CF7AppsNumberField';
import { saveSettings } from '../../../includes/apps/cf7-internal-settings/src/api';

const TEMPLATE_PREVIEW_COLORS = {
	activeStep: '#0d2149',
	inactiveStep: '#ffffff',
	activeLine: '#0d2149',
	inactiveLine: '#ffffff',
	previewBackground: '#edfbfc',
	label: '#0d2149',
};

const DEFAULTS = {
	is_enabled: false,
	remove_validation: false,
	back_button_text: 'Back',
	next_button_text: 'Next',
	button_padding_vertical: 10,
	button_padding_horizontal: 20,
	progress_bar_template: 'numbers',
	active_step_color: '#0D2149',
	inactive_step_color: '#FFFFFF',
	activated_line_color: '#0D2149',
	unactivated_line_color: '#FFFFFF',
};

const CollapsibleSection = ( { title, defaultOpen = true, children } ) => {
	const [ isOpen, setIsOpen ] = useState( defaultOpen );

	return (
		<div className="cf7apps-msf-admin__collapsible">
			<button
				type="button"
				className="cf7apps-msf-admin__collapsible-trigger"
				onClick={ () => setIsOpen( ( open ) => ! open ) }
				aria-expanded={ isOpen }
			>
				<span className="cf7apps-msf-admin__collapsible-title">{ title }</span>
				<span
					className={ `cf7apps-msf-admin__collapsible-chevron${ isOpen ? ' is-open' : '' }` }
					aria-hidden="true"
				/>
			</button>
			{ isOpen && (
				<div className="cf7apps-msf-admin__collapsible-panel">{ children }</div>
			) }
		</div>
	);
};

const getPreviewStepState = ( variant, index ) => {
	if ( variant === 'titles' ) {
		return {
			stepActive: index === 0,
			lineActive: index === 0,
		};
	}

	return {
		stepActive: index < 2,
		lineActive: index > 0,
	};
};

const ProgressPreview = ( { variant } ) => {
	const steps = [
		{ number: 1, label: __( 'Label One', 'contact-form-7-honeypot' ) },
		{ number: 2, label: __( 'Label Two', 'contact-form-7-honeypot' ) },
		{ number: 3, label: __( 'Label Three', 'contact-form-7-honeypot' ) },
	];

	const isTitles = variant === 'titles';

	return (
		<div
			className={ [
				'cf7apps-msf-admin-preview',
				isTitles ? 'cf7apps-msf-admin-preview--titles' : 'cf7apps-msf-admin-preview--numbers',
			].join( ' ' ) }
			style={ {
				'--preview-step-active': TEMPLATE_PREVIEW_COLORS.activeStep,
				'--preview-step-inactive': TEMPLATE_PREVIEW_COLORS.inactiveStep,
				'--preview-line-active': TEMPLATE_PREVIEW_COLORS.activeLine,
				'--preview-line-inactive': TEMPLATE_PREVIEW_COLORS.inactiveLine,
				'--preview-label-color': TEMPLATE_PREVIEW_COLORS.label,
				background: TEMPLATE_PREVIEW_COLORS.previewBackground,
			} }
		>
			<ol
				className={ [
					'cf7apps-msf-admin-preview__list',
					isTitles
						? 'cf7apps-msf-admin-preview__list--titles'
						: 'cf7apps-msf-admin-preview__list--numbers',
				].join( ' ' ) }
			>
				{ steps.map( ( step, index ) => {
					const { stepActive, lineActive } = getPreviewStepState( variant, index );
					const nodes = [];

					nodes.push(
						<li
							key={ `step-${ step.number }` }
							className={ [
								'cf7apps-msf-admin-preview__item',
								stepActive ? 'is-step-active' : '',
								! isTitles && lineActive ? 'is-line-active' : '',
							]
								.filter( Boolean )
								.join( ' ' ) }
						>
							{ isTitles ? (
								<span className="cf7apps-msf-admin-preview__pill">{ step.label }</span>
							) : (
								<span className="cf7apps-msf-admin-preview__circle">{ step.number }</span>
							) }
						</li>
					);

					if ( isTitles && index < steps.length - 1 ) {
						nodes.push(
							<li
								key={ `connector-${ step.number }` }
								className="cf7apps-msf-admin-preview__item cf7apps-msf-admin-preview__item--connector"
								aria-hidden="true"
							>
								<span
									className={ [
										'cf7apps-msf-admin-preview__connector',
										lineActive ? 'is-line-active' : '',
									]
										.filter( Boolean )
										.join( ' ' ) }
								/>
							</li>
						);
					}

					return nodes;
				} ) }
			</ol>
		</div>
	);
};

const TemplateOption = ( {
	name,
	value,
	checked,
	label,
	description,
	onChange,
	children,
} ) => (
	<div className="cf7apps-msf-admin__template">
		<label className="cf7apps-msf-admin__template-option">
			<input
				type="radio"
				className="cf7apps-msf-admin__template-radio"
				name={ name }
				value={ value }
				checked={ checked }
				onChange={ onChange }
			/>
			<span className="cf7apps-msf-admin__template-radio-ui" aria-hidden="true" />
			<span className="cf7apps-msf-admin__template-copy">
				<span className="cf7apps-msf-admin__template-label">{ label }</span>
				{ description ? (
					<span className="cf7apps-msf-admin__template-description">{ description }</span>
				) : null }
			</span>
		</label>
		{ children }
	</div>
);

const MultistepFormAdmin = ( { appSettings } ) => {
	const formId = window.CF7AppsInternalSettings?.formID;
	const savedSettings = appSettings?.multistep_form_settings || {};

	const [ settings, setSettings ] = useState( { ...DEFAULTS, ...savedSettings } );
	const [ isSaving, setIsSaving ] = useState( false );
	const [ saveNotice, setSaveNotice ] = useState( { type: '', message: '' } );

	useEffect( () => {
		setSettings( { ...DEFAULTS, ...( appSettings?.multistep_form_settings || {} ) } );
	}, [ appSettings?.multistep_form_settings ] );

	const showNotice = ( type, message ) => {
		const text = message || __( 'Error! Something Went Wrong', 'contact-form-7-honeypot' );
		setSaveNotice( { type, message: text } );
		if ( type === 'success' ) {
			toast.success( text );
			return;
		}
		toast.error( text );
	};

	const updateSetting = ( key, value ) => {
		setSaveNotice( { type: '', message: '' } );
		setSettings( ( prev ) => ( {
			...prev,
			[ key ]: value,
		} ) );
	};

	const handleSave = async () => {
		setSaveNotice( { type: '', message: '' } );

		if ( ! formId ) {
			showNotice(
				'error',
				__(
					'Save the Contact Form 7 form before configuring multistep settings.',
					'contact-form-7-honeypot'
				)
			);
			return;
		}

		setIsSaving( true );
		const saved = await saveSettings( 'multistep-form', settings, formId );
		setIsSaving( false );

		if ( saved?.success ) {
			showNotice( 'success', __( 'Settings saved successfully.', 'contact-form-7-honeypot' ) );
			return;
		}

		showNotice(
			'error',
			saved?.message || __( 'Error! Something Went Wrong', 'contact-form-7-honeypot' )
		);
	};

	const saveIcon = window.CF7Apps?.assetsURL
		? `${ window.CF7Apps.assetsURL }/images/dashboard/save-icon.svg`
		: '';

	const showLineColors = settings.progress_bar_template === 'titles';

	const colorFields = useMemo(
		() => [
			{
				key: 'active_step_color',
				label: __( 'Active Step Color', 'contact-form-7-honeypot' ),
			},
			{
				key: 'inactive_step_color',
				label: __( 'Inactive Step Color', 'contact-form-7-honeypot' ),
			},
			...( showLineColors
				? [
					{
						key: 'activated_line_color',
						label: __( 'Activated Line Color', 'contact-form-7-honeypot' ),
					},
					{
						key: 'unactivated_line_color',
						label: __( 'Unactivated Line Color', 'contact-form-7-honeypot' ),
					},
				]
				: [] ),
		],
		[ showLineColors ]
	);

	return (
		<div className="cf7apps-msf-admin">
			<CF7AppsFormToggle
				label={ __( 'Enable Multistep Form', 'contact-form-7-honeypot' ) }
				isSelected={ !! settings.is_enabled }
				onChange={ ( value ) => updateSetting( 'is_enabled', value ) }
			/>

			{ !! settings.is_enabled && (
			<>
			<CollapsibleSection title={ __( 'Validation Settings', 'contact-form-7-honeypot' ) }>
				<CF7AppsFormToggle
					label={ __( 'Remove Validation', 'contact-form-7-honeypot' ) }
					isSelected={ !! settings.remove_validation }
					onChange={ ( value ) => updateSetting( 'remove_validation', value ) }
					help={ __(
						'When enabled, clicking Next will advance to the next step without validating the current step. When disabled, Contact Form 7 validates the current step before continuing.',
						'contact-form-7-honeypot'
					) }
				/>
			</CollapsibleSection>

			<CollapsibleSection title={ __( 'Button Settings', 'contact-form-7-honeypot' ) }>
				<div className="cf7apps-msf-admin__grid">
					<CF7AppsTextField
						label={ __( 'Back Button Text', 'contact-form-7-honeypot' ) }
						value={ settings.back_button_text }
						onChange={ ( event ) => updateSetting( 'back_button_text', event.target.value ) }
						name="back_button_text"
						variant="app"
					/>
					<CF7AppsTextField
						label={ __( 'Next Button Text', 'contact-form-7-honeypot' ) }
						value={ settings.next_button_text }
						onChange={ ( event ) => updateSetting( 'next_button_text', event.target.value ) }
						name="next_button_text"
						variant="app"
					/>
					<CF7AppsNumberField
						label={ __( 'Vertical Padding', 'contact-form-7-honeypot' ) }
						value={ settings.button_padding_vertical }
						onChange={ ( event ) =>
							updateSetting( 'button_padding_vertical', parseInt( event.target.value, 10 ) || 0 )
						}
						name="button_padding_vertical"
						min={ 0 }
						variant="app"
					/>
					<CF7AppsNumberField
						label={ __( 'Horizontal Padding', 'contact-form-7-honeypot' ) }
						value={ settings.button_padding_horizontal }
						onChange={ ( event ) =>
							updateSetting( 'button_padding_horizontal', parseInt( event.target.value, 10 ) || 0 )
						}
						name="button_padding_horizontal"
						min={ 0 }
						variant="app"
					/>
				</div>
				<p className="cf7apps-msf-admin__help">
					{ __(
						'The Back and Next buttons use the same styling as the Contact Form 7 submit button.',
						'contact-form-7-honeypot'
					) }
				</p>
			</CollapsibleSection>

			<CollapsibleSection title={ __( 'Progress Bar', 'contact-form-7-honeypot' ) }>
				<TemplateOption
					name="progress_bar_template"
					value="numbers"
					checked={ settings.progress_bar_template === 'numbers' }
					onChange={ () => updateSetting( 'progress_bar_template', 'numbers' ) }
					label={ __( 'Template 1', 'contact-form-7-honeypot' ) }
					description={ __( '(with step numbers)', 'contact-form-7-honeypot' ) }
				>
					<ProgressPreview variant="numbers" />
				</TemplateOption>

				<TemplateOption
					name="progress_bar_template"
					value="titles"
					checked={ settings.progress_bar_template === 'titles' }
					onChange={ () => updateSetting( 'progress_bar_template', 'titles' ) }
					label={ __( 'Template 2', 'contact-form-7-honeypot' ) }
					description={ __( '(with step titles)', 'contact-form-7-honeypot' ) }
				>
					<ProgressPreview variant="titles" />
				</TemplateOption>

				<p className="cf7apps-msf-admin__help">
					{ __(
						'Only one template can be selected. The selected template is applied after you click Save Changes.',
						'contact-form-7-honeypot'
					) }
				</p>
			</CollapsibleSection>

			<CollapsibleSection title={ __( 'Progress Bar Customization', 'contact-form-7-honeypot' ) }>
				<div className="cf7apps-msf-admin__grid">
					{ colorFields.map( ( field ) => (
						<div key={ field.key } className="cf7apps-msf-admin__color-field">
							<label className="cf7apps-msf-admin__color-label" htmlFor={ `msf-${ field.key }` }>
								{ field.label }
							</label>
							<div className="cf7apps-msf-admin__color-input-wrap">
								<input
									id={ `msf-${ field.key }` }
									type="color"
									className="cf7apps-msf-admin__color-input"
									value={ settings[ field.key ] }
									onChange={ ( event ) => updateSetting( field.key, event.target.value ) }
								/>
							</div>
						</div>
					) ) }
				</div>
			</CollapsibleSection>
			</>
			) }

			{ saveNotice.message ? (
				<div
					className={ `cf7apps-msf-admin__save-notice cf7apps-msf-admin__save-notice--${ saveNotice.type || 'error' }` }
					role="alert"
				>
					{ saveNotice.message }
				</div>
			) : null }

			<div className="cf7apps-form-group cf7apps-form-settings-save cf7apps-msf-admin__save">
				<Button
					className="cf7apps-btn tertiary-primary"
					onClick={ handleSave }
					isBusy={ isSaving }
				>
					{ saveIcon && (
						<img src={ saveIcon } alt="" width={ 18 } height={ 18 } aria-hidden="true" />
					) }
					{ __( 'Save Settings', 'contact-form-7-honeypot' ) }
				</Button>
			</div>
		</div>
	);
};

export default MultistepFormAdmin;
