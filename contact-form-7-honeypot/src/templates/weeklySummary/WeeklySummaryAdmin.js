import { useEffect, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { Button } from '@wordpress/components';
import { toast } from 'react-toastify';
import CF7AppsFormToggle from '../../components/CF7AppsFormToggle';
import CF7AppsTextField from '../../components/CF7AppsTextField';
import { saveSettings } from '../../api/api';

const HELP_TEXT = __(
	'Enable automated generation of weekly summary reports for Contact Form 7 entries, delivered directly to users.',
	'contact-form-7-honeypot'
);

const RECIPIENTS_HELP = __(
	'Optional. Comma-separated email addresses that will also receive the weekly summary report. The admin email is always included.',
	'contact-form-7-honeypot'
);

const WeeklySummaryAdmin = ( { formData } ) => {
	const [ isEnabled, setIsEnabled ] = useState( false );
	const [ additionalRecipients, setAdditionalRecipients ] = useState( '' );
	const [ isSaving, setIsSaving ] = useState( false );

	useEffect( () => {
		if ( formData?.is_enabled !== undefined ) {
			setIsEnabled( !! formData.is_enabled );
		}
	}, [ formData?.is_enabled ] );

	useEffect( () => {
		if ( formData?.additional_recipients !== undefined ) {
			setAdditionalRecipients( formData.additional_recipients || '' );
		}
	}, [ formData?.additional_recipients ] );

	const handleSave = async () => {
		setIsSaving( true );

		const saved = await saveSettings( 'weekly-summary', {
			is_enabled: isEnabled,
			additional_recipients: additionalRecipients.trim(),
		} );

		setIsSaving( false );

		if ( saved ) {
			toast.success( __( 'Settings saved successfully.', 'contact-form-7-honeypot' ) );
			return;
		}

		toast.error( __( 'Error! Something Went Wrong', 'contact-form-7-honeypot' ) );
	};

	const saveIcon = window.CF7Apps?.assetsURL
		? `${ window.CF7Apps.assetsURL }/images/dashboard/save-icon.svg`
		: '';

	return (
		<div className="cf7apps-weekly-summary-settings-stack">
			<CF7AppsFormToggle
				label={ __( 'Enable Email Summary Report', 'contact-form-7-honeypot' ) }
				isSelected={ isEnabled }
				onChange={ setIsEnabled }
				help={ HELP_TEXT }
			/>
			<CF7AppsTextField
				label={ __( 'Additional Recipients', 'contact-form-7-honeypot' ) }
				value={ additionalRecipients }
				onChange={ ( event ) => setAdditionalRecipients( event.target.value ) }
				name="additional_recipients"
				placeholder={ __( 'email1@example.com, email2@example.com', 'contact-form-7-honeypot' ) }
				description={ RECIPIENTS_HELP }
				variant="app"
			/>
			<div className="cf7apps-form-group cf7apps-form-settings-save">
				<Button
					className="cf7apps-btn tertiary-primary"
					onClick={ handleSave }
					isBusy={ isSaving }
				>
					{ saveIcon && (
						<img
							src={ saveIcon }
							alt=""
							width={ 18 }
							height={ 18 }
							aria-hidden="true"
						/>
					) }
					{ __( 'Save Settings', 'contact-form-7-honeypot' ) }
				</Button>
			</div>
		</div>
	);
};

export default WeeklySummaryAdmin;

