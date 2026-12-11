import CF7AppsNotice from '../../../../../src/components/CF7AppsNotice';
import CF7AppsFormNotice from '../components/CF7AppsFormNotice';
import CF7AppsSkeletonLoader from '../components/CF7AppsSkeletonLoader';
import CF7AppsDisabledOverlay from '../components/CF7AppsDisabledOverlay';
import { useParams } from 'react-router';
import { useState, useEffect } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import { getApps, saveSettings } from '../api'
import CF7AppsTextField from '../../../../../src/components/CF7AppsTextField';
import CF7AppsHelpText from '../../../../../src/components/CF7AppsHelpText';
import CF7AppsNumberField from '../../../../../src/components/CF7AppsNumberField';
import CF7AppsFormToggle from '../components/CF7AppsFormToggle';
import CF7AppsSelectField from '../../../../../src/components/CF7AppsSelectField';
import { Button } from '@wordpress/components';
import CF7AppsRadioField from '../../../../../src/components/CF7AppsRadioField';
import parse from 'html-react-parser';
import { toast } from "react-toastify";
import { useLocation } from 'react-router';
import { getWebhookDataTypeOptions } from '../../../../../src/utils/webhookUiUtils';
import { getFormEditorSettingsPanelStyle, normalizeParentMenu } from '../../../../../src/utils/appCardTheme';
import CF7AppsAppSettingsHeader from '../../../../../src/components/CF7AppsAppSettingsHeader';
import CF7AppsAppSettingsTabs from '../../../../../src/components/CF7AppsAppSettingsTabs';
import CF7AppsTemplates, { getTemplate, hasTemplate } from '../../../../../src/templates/CF7AppsTemplates';
import { validateWebhookUrls } from '../../../../../src/utils/webhookValidation';
import { isValidAppSlug } from '../utils/appSlug';

const PAYMENT_FORM_APPS = [ 'stripe', 'paypal', 'square' ];

/** Pro registers this via CF7AppsTemplateRegistry as PaymentFormSettingsFields. */
const getPaymentFormSettingsFields = () =>
	getTemplate( 'PaymentFormSettingsFields' ) ||
	( typeof window !== 'undefined' ? window.CF7AppsPaymentFormSettingsFields : null );
const REDIRECT_URL_APPS = [ 'stripe', 'paypal' ];

/** Matches PHP cf7apps_is_internal_setting_truthy() for global app toggles. */
const isGlobalAppEnabled = ( value ) => {
	if ( value === true || value === 1 || value === '1' ) {
		return true;
	}

	return typeof value === 'string' && value.toLowerCase() === 'true';
};

const validateRedirectUrls = ( app, formData ) => {
    if (
        ! REDIRECT_URL_APPS.includes( app ) ||
        ! isPaymentFormEnabled( formData.is_enabled )
    ) {
        return null;
    }

    const missing = [];
    const successUrl = formData.success_url
        ? String( formData.success_url ).trim()
        : '';
    const failureUrl = formData.failure_url
        ? String( formData.failure_url ).trim()
        : '';

    if ( successUrl === '' ) {
        missing.push( 'success_url' );
    }
    if ( failureUrl === '' ) {
        missing.push( 'failure_url' );
    }

    if ( missing.length === 0 ) {
        return null;
    }

    let message = __( 'Success URL and Failure URL are required.', 'contact-form-7-honeypot' );
    if ( missing.length === 1 ) {
        message = missing[ 0 ] === 'success_url'
            ? __( 'Success URL is required.', 'contact-form-7-honeypot' )
            : __( 'Failure URL is required.', 'contact-form-7-honeypot' );
    }

    return { missing, message };
};

const resolveGlobalPaymentCurrency = ( appSettings, appId ) => {
    const fromPayload = appSettings?.payment_global?.default_currency;
    if ( fromPayload && String( fromPayload ).trim() !== '' ) {
        return String( fromPayload ).trim();
    }

    const currencyField = appSettings?.admin_settings?.general?.fields?.currency;
    if ( currencyField?.selected && String( currencyField.selected ).trim() !== '' ) {
        return String( currencyField.selected ).trim();
    }
    if ( currencyField?.default && String( currencyField.default ).trim() !== '' ) {
        return String( currencyField.default ).trim();
    }

    const localized = CF7AppsInternalSettings?.paymentGlobalCurrency?.[ appId ];
    return localized && String( localized ).trim() !== ''
        ? String( localized ).trim()
        : '';
};

const isPaymentFormEnabled = ( value ) =>
	value === true ||
	value === 1 ||
	value === '1' ||
	value === 'true';

const collectFormFields = ( appSettings, hasTabs ) => {
	const settings = appSettings?.admin_settings?.general;
	if ( ! settings?.fields ) {
		return {};
	}

	if ( hasTabs ) {
		const merged = {};
		Object.keys( appSettings.setting_tabs || {} ).forEach( ( tabKey ) => {
			Object.assign( merged, settings.fields[ tabKey ] || {} );
		} );
		return merged;
	}

	return settings.fields;
};

const getAccordionOpenUpdates = ( fields, invalidFieldKeys ) => {
	const updates = {};
	const invalidSet = new Set( invalidFieldKeys );

	Object.keys( fields || {} ).forEach( ( fieldKey ) => {
		const field = fields[ fieldKey ];
		if (
			field &&
			field.type === 'collapsible_section' &&
			Array.isArray( field.child_keys ) &&
			field.child_keys.some( ( childKey ) => invalidSet.has( childKey ) )
		) {
			updates[ fieldKey ] = true;
		}
	} );

	return updates;
};

const openAccordionsForFields = ( setOpenMap, fields, invalidFieldKeys ) => {
	const updates = getAccordionOpenUpdates( fields, invalidFieldKeys );
	if ( Object.keys( updates ).length === 0 ) {
		return;
	}

	setOpenMap( ( prev ) => ( {
		...prev,
		...updates,
	} ) );
};

const buildFormStateFromSettings = ( appSettings, app ) => {
    let settings = appSettings['admin_settings']['general'];
    let formState = {};
    const tabsEnabled = Object.keys(appSettings.setting_tabs || {}).length > 0;

    if (tabsEnabled) {
        Object.keys(appSettings.setting_tabs).forEach((tabKey) => {
            const tabFields = settings['fields'][tabKey] || {};

            Object.keys(tabFields).forEach((fieldKey) => {
                hydrateFieldValue(tabFields[fieldKey], fieldKey, formState);
            });
        });
    } else {
        Object.keys(settings['fields']).forEach((fieldKey) => {
            const field = settings['fields'][fieldKey];

            if ('template' !== fieldKey) {
                hydrateFieldValue(field, fieldKey, formState);
            }
        });
    }

    if (app === 'webhook' && String(formState.method || '').toUpperCase() === 'GET' && formState.data_type === 'form') {
        formState.data_type = 'json';
    }

    if (
        ( app === 'stripe' || app === 'paypal' ) &&
        ( ! formState.currency || String( formState.currency ).trim() === '' )
    ) {
        const globalCurrency = resolveGlobalPaymentCurrency( appSettings, app );
        if ( globalCurrency ) {
            formState.currency = globalCurrency;
        }
    }

    if (app === 'webhook' && appSettings.has_pro) {
        const pro = appSettings.webhook_pro_settings || {};
        formState.selected_fields = Array.isArray(pro.selected_fields) ? pro.selected_fields : [];
        formState.selected_fields_mode = pro.selected_fields_mode || 'all';
        formState.webhooks = Array.isArray(pro.webhooks) ? pro.webhooks : [];
        if (formState.failure_notifications === undefined) {
            formState.failure_notifications = !!pro.failure_notifications;
        }
    }

    return formState;
};

const buildOpenMapFromSettings = ( appSettings, app ) => {
    let settings = appSettings['admin_settings']['general'];
    let openMap = {};
    const tabsEnabled = Object.keys(appSettings.setting_tabs || {}).length > 0;

    if (tabsEnabled) {
        Object.keys(appSettings.setting_tabs).forEach((tabKey) => {
            const tabFields = settings['fields'][tabKey] || {};

            Object.keys(tabFields).forEach((fieldKey) => {
                const field = tabFields[fieldKey];
                if (field && field.type === 'textarea') {
                    openMap[fieldKey] = field.collapsible
                        ? (app === 'webhook' ? true : false)
                        : true;
                }
            });
        });
    } else {
        Object.keys(settings['fields']).forEach((fieldKey) => {
            const field = settings['fields'][fieldKey];
            if (field && field.type === 'textarea') {
                openMap[fieldKey] = field.collapsible
                    ? (app === 'webhook' ? true : false)
                    : true;
            }
            if (field && field.type === 'collapsible_section') {
                openMap[fieldKey] = field.default_open !== undefined
                    ? !!field.default_open
                    : !field.collapsible;
            }
        });
    }

    return openMap;
};

const buildPaymentSavePayload = ( app, appSettings, formData ) => {
    const payload = { ...formData };

    payload.is_enabled = isPaymentFormEnabled( payload.is_enabled ) ? 1 : 0;

    if ( app === 'stripe' || app === 'paypal' ) {
        if ( ! payload.currency || String( payload.currency ).trim() === '' ) {
            const globalCurrency = resolveGlobalPaymentCurrency( appSettings, app );
            if ( globalCurrency ) {
                payload.currency = globalCurrency;
            }
        }
    }

    return payload;
};

const getPaymentFormSettingsTitle = ( appId ) => {
	const paymentTitles = {
		stripe: __( 'Stripe Checkout Redirection', 'contact-form-7-honeypot' ),
		paypal: __( 'PayPal Checkout Redirection', 'contact-form-7-honeypot' ),
		square: __( 'Square Checkout Redirection', 'contact-form-7-honeypot' ),
	};

	return paymentTitles[ appId ] || '';
};

const hydrateFieldValue = ( field, fieldKey, formState ) => {
    if ( fieldKey === 'template' || typeof field !== 'object' || ! field?.type ) {
        return;
    }

    if ( field.type === 'text' || field.type === 'number' || field.type === 'radio' ) {
        if ( field.value !== undefined && field.value !== null && field.value !== '' ) {
            formState[ fieldKey ] = field.value;
        } else {
            formState[ fieldKey ] = field.default;
        }
    } else if ( field.type === 'checkbox' ) {
        if ( field.checked !== undefined ) {
            formState[ fieldKey ] = field.checked;
        } else {
            formState[ fieldKey ] = field.default;
        }
    } else if ( field.type === 'textarea' ) {
        formState[ fieldKey ] = field.value !== undefined
            ? field.value
            : ( field.default ? field.default : '' );
    } else if ( field.type === 'select' ) {
        const selected =
            field.selected !== undefined &&
            field.selected !== null &&
            String( field.selected ).trim() !== ''
                ? field.selected
                : undefined;

        if ( selected !== undefined ) {
            formState[ fieldKey ] = selected;
        } else if (
            field.default !== undefined &&
            String( field.default ).trim() !== ''
        ) {
            formState[ fieldKey ] = field.default;
        }
    }

    if ( field.sub_fields ) {
        Object.keys( field.sub_fields ).forEach( ( subFieldKey ) => {
            const subField = field.sub_fields[ subFieldKey ];

            if ( subField.type === 'text' || subField.type === 'number' ) {
                if ( subField.value ) {
                    formState[ subFieldKey ] = subField.value;
                } else {
                    formState[ subFieldKey ] = subField.default;
                }
            } else if ( subField.type === 'checkbox' ) {
                if ( subField.checked !== undefined ) {
                    formState[ subFieldKey ] = subField.checked;
                } else {
                    formState[ subFieldKey ] = subField.default;
                }
            } else if ( subField.type === 'select' ) {
                if ( subField.selected ) {
                    formState[ subFieldKey ] = subField.selected;
                } else {
                    formState[ subFieldKey ] = subField.default;
                }
            }
        } );
    }
};

const FormSettingsHeader = ({ appSettings }) => {
    const parentKey = normalizeParentMenu(appSettings?.parent_menu);
    const isIntegrationLike = [
        'integration',
        'integrations',
        'payment',
        'payments',
        'payment-gate',
    ].includes(parentKey);
    const settingsTitle = isIntegrationLike
        ? sprintf(__('%s Integration Settings', 'contact-form-7-honeypot'), appSettings.title)
        : sprintf(__('%s Settings', 'contact-form-7-honeypot'), appSettings.title);

    return (
        <div className="cf7apps-form-settings-header">
            <div>
                <h2 className="cf7apps-form-settings-title">{settingsTitle}</h2>
            </div>
        </div>
    );
};

const TextareaField = ({ fieldKey, field, className, description, disabled, openMap, setOpenMap, formData, handleInputChange, isWebhookDisabled, isAppShell = false }) => {
    const open = (openMap && openMap[fieldKey] !== undefined) ? openMap[fieldKey] : !field.collapsible;
    const toggleOpen = () => {
        if (isWebhookDisabled) return;
        setOpenMap(prev => ({
            ...prev,
            [fieldKey]: !prev[fieldKey]
        }));
    };
    // Chevron rendered via CSS ::after on the trigger (stroke SVG was hard to see in WP admin).
    const ChevronIcon = ({ isOpen = false }) => (
        <span
            className={`cf7apps-collapsible-chevron${isOpen ? ' is-open' : ''}`}
            aria-hidden="true"
        />
    );

    return (
        <div className={`cf7apps-form-group cf7apps-settings${ isAppShell ? ' cf7apps-app-field-group' : '' }`}>
            {field.collapsible ? (
                <div
                    className="cf7apps-settings-collapsible-trigger cf7apps-form-settings-collapsible"
                    style={isAppShell ? undefined : {
                        display: 'flex',
                        alignItems: 'center',
                        justifyContent: 'space-between',
                        gap: '8px',
                        width: '100%',
                        maxWidth: '500px',
                        padding: '10px 12px',
                        borderRadius: '6px',
                        cursor: isWebhookDisabled ? 'not-allowed' : 'pointer',
                        opacity: isWebhookDisabled ? 0.6 : 1,
                        border: 'none',
                        transition: 'background-color 0.2s ease',
                        ...(field.collapsed_button_color
                            ? {
                                backgroundColor: `${field.collapsed_button_color}20`,
                            }
                            : {}),
                    }}
                    onClick={toggleOpen}
                    onMouseEnter={isAppShell ? undefined : (e) => {
                        if (!isWebhookDisabled && field.collapsed_button_color) {
                            e.currentTarget.style.backgroundColor = `${field.collapsed_button_color}30`;
                        }
                    }}
                    onMouseLeave={isAppShell ? undefined : (e) => {
                        if (field.collapsed_button_color) {
                            e.currentTarget.style.backgroundColor = `${field.collapsed_button_color}20`;
                        }
                    }}
                    role="button"
                    tabIndex={0}
                    onKeyDown={(e) => {
                        if (e.key === 'Enter' || e.key === ' ') {
                            e.preventDefault();
                            toggleOpen();
                        }
                    }}
                    aria-expanded={!!open}
                >
                    <div><label style={isAppShell ? undefined : { margin: 0, cursor: isWebhookDisabled ? 'not-allowed' : 'pointer', fontWeight: '500' }}>{field.title}</label></div>
                    <ChevronIcon isOpen={open} />
                </div>
            ) : (
                <div><label><b>{field.title}</b></label></div>
            )}

            {open && (
                <div className={isAppShell ? 'cf7apps-app-collapsible-panel' : undefined} style={isAppShell ? undefined : { marginTop: '10px' }}>
                    {field.pre_text && (
                        <div className="cf7apps-pre-text" style={isAppShell ? undefined : { marginBottom: '8px', color: '#444' }}>
                            {parse(String(field.pre_text))}
                        </div>
                    )}
                    <textarea
                        className={`cf7apps-form-input ${className}`}
                        name={fieldKey}
                        value={formData[fieldKey] || ''}
                        onChange={handleInputChange}
                        rows={3}
                        disabled={disabled}
                        style={isAppShell ? undefined : { width: '100%', maxWidth: '500px', minHeight: '120px', boxSizing: 'border-box', padding: '12px' }}
                    ></textarea>

                    {field.post_text && (
                        <div className="cf7apps-post-text" style={isAppShell ? undefined : { marginTop: '8px', color: '#444' }}>
                            {parse(String(field.post_text))}
                        </div>
                    )}

                    <CF7AppsHelpText description={description} />
                </div>
            )}
        </div>
    );
};

const CF7AppsSettings = () => {
    const { app: routeApp } = useParams();
    const location = useLocation();

    const app =
        routeApp === undefined
            ? 'cf7-redirection'
            : routeApp;
    const appSlug = isValidAppSlug( app ) ? app : null;

    const [isLoading, setIsLoading] = useState(true);
    const [appSettings, setAppSettings] = useState(false);
    const [formData, setFormData] = useState({});
    const [openMap, setOpenMap] = useState({});
    const [fieldErrors, setFieldErrors] = useState({});
    const [isSaving, setIsSaving] = useState(false);
    const [notice, setNotice] = useState({ show: false, text: '' });
    const [hasTabs, setHasTabs] = useState(false);
    const [tabValue, setTabValue] = useState('1');
    const [, setProTemplateRevision] = useState(0);

    useEffect( () => {
        if ( typeof window === 'undefined' ) {
            return undefined;
        }

        const onTemplateRegistered = () => {
            setProTemplateRevision( ( revision ) => revision + 1 );
        };

        window.addEventListener( 'cf7apps-template-registered', onTemplateRegistered );
        return () => {
            window.removeEventListener( 'cf7apps-template-registered', onTemplateRegistered );
        };
    }, [] );
    useEffect(() => {
        const hash = window.location.hash;
        const explodedHash = hash.split('/');
        if (explodedHash.length > 3) {
            setTabValue(explodedHash[3]);
        }
    }, [ appSlug, location.pathname ] );

    useEffect(() => {
        if ( ! appSlug ) {
            setIsLoading( false );
            setAppSettings( false );
            return;
        }

        setIsLoading(true);
        getApps(appSlug, CF7AppsInternalSettings.formID)
            .then((appSettings) => {
                if (!appSettings || typeof appSettings !== 'object' || Array.isArray(appSettings)) {
                    setIsLoading(false);
                    return;
                }

                const tabsEnabled = Object.keys(appSettings.setting_tabs || {}).length > 0;

                setHasTabs(tabsEnabled);
                setFormData(buildFormStateFromSettings(appSettings, appSlug));
                setOpenMap(buildOpenMapFromSettings(appSettings, appSlug));
                setAppSettings(appSettings);
                setIsLoading(false);
            }).catch((error) => {
                setIsLoading(false);
            });
    }, [ appSlug, location.pathname ]);

    const handleInputChange = (e) => {
        const { name, value } = e.target;
        setFormData((prev) => {
            const next = {
                ...prev,
                [name]: value,
            };
            if (app === 'webhook' && name === 'method' && String(value).toUpperCase() === 'GET' && prev.data_type === 'form') {
                next.data_type = 'json';
            }
            return next;
        });
        if ( fieldErrors[ name ] ) {
            setFieldErrors( ( prev ) => ( {
                ...prev,
                [ name ]: false,
            } ) );
        }
    }

    const saveAppSettings = () => {

        if ( ! CF7AppsInternalSettings?.formID || Number( CF7AppsInternalSettings.formID ) <= 0 ) {
            const unsavedFormMessage = __(
                'Note: Save the Contact Form 7 form before configuring CF7 app settings. Settings can only be saved after the form has been created.',
                'contact-form-7-honeypot'
            );
            toast.error(unsavedFormMessage);
            setIsSaving(false);
            return;
        }

        const appGloballyEnabled = appSettings.is_enabled === true;

        let missingRequired = false;
        let requiredMessage = '';
        let missingFieldKey = null;

        const validateFields = (fields) => {
            const hasMultiWebhooks = app === 'webhook'
                && Array.isArray(formData.webhooks)
                && formData.webhooks.some((item) => item && item.enabled !== false && String(item.webhook_url || '').trim());

            Object.keys(fields).some((fieldKey) => {
                const field = fields[fieldKey];

                if ( ! field || typeof field !== 'object' || ! field.type ) {
                    return false;
                }

                if (hasMultiWebhooks && fieldKey === 'webhook_url') {
                    return false;
                }

                if (field.required && (formData[fieldKey] === '' || formData[fieldKey] === undefined)) {
                    missingRequired = true;
                    missingFieldKey = fieldKey;
                    requiredMessage = field.required_message || __('Please fill all required fields.', 'contact-form-7-honeypot');
                    return true;
                }

                if (field.sub_fields) {
                    if (field.sub_fields[formData[fieldKey]] && field.sub_fields[formData[fieldKey]].required && (formData[formData[fieldKey]] === '' || formData[formData[fieldKey]] === undefined)) {
                        missingRequired = true;
                        missingFieldKey = formData[fieldKey];
                        requiredMessage = field.sub_fields[formData[fieldKey]].required_message || __('Please fill all required fields.', 'contact-form-7-honeypot');
                        return true;
                    }
                }

                return false;
            });
        };

        const failValidation = ( errorMessage, invalidFieldKeys = [] ) => {
            const fields = collectFormFields( appSettings, hasTabs );
            if ( invalidFieldKeys.length > 0 ) {
                openAccordionsForFields( setOpenMap, fields, invalidFieldKeys );
                const fieldErrorMap = {};
                invalidFieldKeys.forEach( ( key ) => {
                    fieldErrorMap[ key ] = true;
                } );
                setFieldErrors( fieldErrorMap );
            }
            setNotice( { show: true, text: errorMessage } );
            toast.error( errorMessage );
            setIsSaving( false );
        };

        if (appGloballyEnabled) {
            if (hasTabs) {
                Object.keys(appSettings.setting_tabs).forEach((tabKey) => {
                    if (missingRequired) {
                        return;
                    }

                    validateFields(appSettings.admin_settings['general']['fields'][tabKey] || {});
                });
            } else {
                validateFields(appSettings.admin_settings['general']['fields']);
            }
        }

        if (missingRequired) {
            failValidation(
                requiredMessage || __( 'Error! Please fill all required fields.', 'contact-form-7-honeypot' ),
                missingFieldKey ? [ missingFieldKey ] : []
            );
            return;
        }

        if (
            appGloballyEnabled &&
            PAYMENT_FORM_APPS.includes(app) &&
            isPaymentFormEnabled(formData['is_enabled'])
        ) {
            const emailMap = formData['customer_email']
                ? String(formData['customer_email']).trim()
                : '';

            if (emailMap === '') {
                failValidation(
                    __( 'Customer email field is required.', 'contact-form-7-honeypot' ),
                    [ 'customer_email' ]
                );
                return;
            }

            const currency = formData['currency']
                ? String(formData['currency']).trim()
                : resolveGlobalPaymentCurrency(appSettings, app);

            if (app !== 'square' && currency === '') {
                failValidation(
                    __( 'Currency is required.', 'contact-form-7-honeypot' ),
                    [ 'currency' ]
                );
                return;
            }

            const amountField = formData['amount_field']
                ? String(formData['amount_field']).trim()
                : '';

            if (amountField === '') {
                failValidation(
                    __(
                        'Amount field is required. Enter a fixed amount (e.g. 25) or a form tag (e.g. [amount]).',
                        'contact-form-7-honeypot'
                    ),
                    [ 'amount_field' ]
                );
                return;
            }

            const productNameField = formData['product_name']
                ? String(formData['product_name']).trim()
                : '';

            if (productNameField === '') {
                failValidation(
                    __( 'Product name field is required.', 'contact-form-7-honeypot' ),
                    [ 'product_name' ]
                );
                return;
            }

            const redirectValidation = validateRedirectUrls( app, formData );
            if ( redirectValidation ) {
                failValidation(
                    redirectValidation.message,
                    redirectValidation.missing
                );
                return;
            }
        }

        if ( appGloballyEnabled && app === 'webhook' && formData.is_enabled ) {
            const webhookValidation = validateWebhookUrls( formData );
            if ( ! webhookValidation.valid ) {
                failValidation( webhookValidation.message );
                return;
            }
        }

        // Clear any previous warning once validation passes
        setNotice({ show: false, text: '' });

        setIsSaving(true);

        const payload = PAYMENT_FORM_APPS.includes(app)
            ? buildPaymentSavePayload(app, appSettings, formData)
            : formData;

        const switchingPaymentGateway =
            PAYMENT_FORM_APPS.includes(app) &&
            isPaymentFormEnabled(payload.is_enabled) &&
            appSettings.enabled_form_payment_gateway &&
            appSettings.enabled_form_payment_gateway !== app;

        saveSettings(app, payload, CF7AppsInternalSettings.formID)
            .then(response => {
                if ( ! response?.success ) {
                    const error = new Error(
                        response?.message || __( 'Error! Something Went Wrong', 'contact-form-7-honeypot' )
                    );
                    error.saveFailed = true;
                    throw error;
                }

                return getApps(app, CF7AppsInternalSettings.formID)
                    .then((freshSettings) => {
                        setAppSettings(freshSettings);
                        setFormData(buildFormStateFromSettings(freshSettings, app));
                        setOpenMap(buildOpenMapFromSettings(freshSettings, app));
                    });
            })
            .then(() => {
                setIsSaving(false);
                setFieldErrors({});
                if (switchingPaymentGateway) {
                    toast.success(
                        __(
                            'Payment gateway updated. The previous gateway was disabled for this form.',
                            'contact-form-7-honeypot'
                        )
                    );
                } else {
                    toast.success(__('Great! Settings Saved Successfully', 'contact-form-7-honeypot'));
                }
            }).catch(error => {
                setIsSaving(false);
                toast.error(
                    error?.message || __( 'Error! Something Went Wrong', 'contact-form-7-honeypot' )
                );
            });
    };


    const Settings = () => {
        const isRedirectionSettings = app === 'cf7-redirection';
        const isEntriesSettings = app === 'cf7-entries';
        const isWebhookSettings = app === 'webhook';
        const isMultistepFormSettings = app === 'multistep-form';
        const isConditionalFieldsSettings = app === 'conditional-fields';
        const isPaymentFormSettings = PAYMENT_FORM_APPS.includes(app);
        const appGloballyEnabled = appSettings.is_enabled === true;
        const isAppSettingsShell =
            isRedirectionSettings ||
            isEntriesSettings ||
            isWebhookSettings ||
            isMultistepFormSettings ||
            isConditionalFieldsSettings;
        const formClassName = [
            'cf7apps-form',
            isAppSettingsShell ? 'cf7apps-app-settings-form' : '',
        ]
            .filter(Boolean)
            .join(' ');

        const renderSaveButton = (fieldKey, field) => {
            const formEditorAssets =
                CF7AppsInternalSettings?.formEditorAssetsURL ||
                `${CF7AppsInternalSettings?.pluginURL || ''}includes/apps/cf7-internal-settings/assets/images/form-editor/`;
            const saveIcon = formEditorAssets
                ? `${formEditorAssets}save-icon.svg`
                : '';

            const saveButton = (
                <div className="cf7apps-form-group cf7apps-form-settings-save">
                    <Button
                        className="cf7apps-btn tertiary-primary cf7apps-form-settings-save-btn"
                        onClick={saveAppSettings}
                        isBusy={isSaving}
                        disabled={field.disabled}
                    >
                        {saveIcon && (
                            <img
                                src={saveIcon}
                                alt=""
                                width={18}
                                height={18}
                                className="cf7apps-form-settings-save-btn__icon"
                                aria-hidden="true"
                            />
                        )}
                        {field.text}
                    </Button>
                </div>
            );

            if (isRedirectionSettings) {
                return (
                    <div key={fieldKey} className="cf7apps-app-settings-save-wrap">
                        {saveButton}
                    </div>
                );
            }

            if (isWebhookSettings) {
                return (
                    <div key={fieldKey} className="cf7apps-app-settings-save-wrap">
                        {saveButton}
                    </div>
                );
            }

            return (
                <div key={fieldKey}>
                    {saveButton}
                </div>
            );
        };

        const renderCheckboxField = (fieldKey, field, className, help) => {
            const toggleDisabled = ! appGloballyEnabled || field.disabled;
            if (isAppSettingsShell) {
                return (
                    <div key={fieldKey} className="cf7apps-form-toggle-field">
                        <CF7AppsFormToggle
                            name={fieldKey}
                            label={field.title}
                            help={help}
                            className={className}
                            isSelected={formData[fieldKey]}
                            disabled={ toggleDisabled }
                            onChange={(nextValue) => {
                                setFormData((prevFormData) => ({
                                    ...prevFormData,
                                    [fieldKey]: nextValue,
                                }));
                            }}
                        />
                    </div>
                );
            }

            return (
                <div key={fieldKey} className="cf7apps-form-group cf7apps-form-toggle-field">
                    <CF7AppsFormToggle
                        label={field.title}
                        help={help}
                        isSelected={formData[fieldKey]}
                        onChange={() => {
                            setFormData((prevFormData) => ({
                                ...prevFormData,
                                [fieldKey]: !prevFormData[fieldKey],
                            }));
                        }}
                        disabled={ toggleDisabled }
                    />
                </div>
            );
        };

        const renderSettingsField = (fieldKey, field, tabSettings = null, tabKey = '') => {
            const className = undefined === field?.class ? '' : field.class;
            const help = field?.help;
            const placeholder = undefined === field?.placeholder ? '' : field.placeholder;
            const fieldDisabled = ! appGloballyEnabled || field.disabled;

            if (app === 'webhook') {
                const webhookEnabled = formData['is_enabled'];
                if (!webhookEnabled && fieldKey !== 'notice' && fieldKey !== 'is_enabled' && field?.type !== 'save_button') {
                    return null;
                }
            }

            if (app === 'cf7-redirection') {
                const redirectionEnabled = formData['enable_redirection'];
                if (redirectionEnabled !== true && fieldKey !== 'notice' && fieldKey !== 'enable_redirection' && field?.type !== 'save_button') {
                    return null;
                }
            }

            if ('title' === fieldKey) {
                if (isAppSettingsShell) {
                    return null;
                }

                return (
                    <h3 key={fieldKey} className="cf7apps-form-settings-section-title">
                        {tabSettings?.title || appSettings.admin_settings['general']['fields'].title}
                    </h3>
                );
            }

            if ('description' === fieldKey) {
                if (isAppSettingsShell) {
                    return null;
                }

                return (
                    <p key={fieldKey} className={'cf7apps-help-text'}>
                        {tabSettings?.description || appSettings.admin_settings['general']['fields'].description}
                    </p>
                );
            }

            if (fieldKey === 'template' || (typeof field === 'string' && hasTemplate(field))) {
                const templateKey = fieldKey === 'template' ? field : field;
                const Template = getTemplate(templateKey);

                if (!Template) {
                    if (
                        templateKey === 'cf7WebhookFormProSettings' ||
                        templateKey === 'PaymentFormSettingsFields'
                    ) {
                        return (
                            <CF7AppsSkeletonLoader
                                key={ fieldKey }
                                height={ 140 }
                            />
                        );
                    }

                    return null;
                }

                return (
                    <Template
                        key={fieldKey}
                        appSettings={appSettings}
                        formData={formData}
                        setFormData={setFormData}
                        tabKey={tabKey}
                    />
                );
            }

            if ('notice' === field?.type) {
                if (isAppSettingsShell) {
                    return null;
                }

                return (
                    <CF7AppsFormNotice
                        key={fieldKey}
                        type={className}
                        text={field.text}
                    />
                );
            }

            if ('text' === field?.type) {
                return (
                    <CF7AppsTextField
                        key={fieldKey}
                        label={field.title}
                        description={parse(String(field.description))}
                        className={className}
                        placeholder={placeholder}
                        value={formData[fieldKey]}
                        name={fieldKey}
                        onChange={handleInputChange}
                        required={ appGloballyEnabled && field.required }
                        disabled={ fieldDisabled }
                        variant={isAppSettingsShell ? 'app' : undefined}
                    />
                );
            }

            if ('number' === field?.type) {
                return (
                    <CF7AppsNumberField
                        key={fieldKey}
                        label={field.title}
                        description={parse(String(field.description))}
                        className={className}
                        name={fieldKey}
                        placeholder={placeholder}
                        value={formData[fieldKey]}
                        onChange={handleInputChange}
                        disabled={ fieldDisabled }
                        min={field.min}
                    />
                );
            }

            if ('checkbox' === field?.type) {
                return renderCheckboxField(fieldKey, field, className, help);
            }

            if ('select' === field?.type) {
                const isWebhookDataType = app === 'webhook' && fieldKey === 'data_type';
                const selectOptions = isWebhookDataType
                    ? getWebhookDataTypeOptions(formData.method, field.options)
                    : field.options;
                const selectedVal = formData[fieldKey] !== undefined && formData[fieldKey] !== null
                    ? formData[fieldKey]
                    : field.selected;
                return (
                    <CF7AppsSelectField
                        key={fieldKey}
                        label={field.title}
                        className={className}
                        name={fieldKey}
                        selected={selectedVal}
                        options={selectOptions}
                        onChange={handleInputChange}
                        description={parse(String(field.description))}
                        disabled={ fieldDisabled }
                        variant={isAppSettingsShell ? 'app' : undefined}
                    />
                );
            }

            if ('textarea' === field?.type) {
                const isWebhookDisabled = app === 'webhook' && ( ! formData['is_enabled'] || ! appGloballyEnabled );
                return (
                    <TextareaField
                        key={fieldKey}
                        fieldKey={fieldKey}
                        field={field}
                        className={className}
                        description={parse(String(field.description))}
                        disabled={ fieldDisabled }
                        openMap={openMap}
                        setOpenMap={setOpenMap}
                        formData={formData}
                        handleInputChange={handleInputChange}
                        isWebhookDisabled={isWebhookDisabled}
                        isAppShell={isAppSettingsShell}
                    />
                );
            }

            if ('save_button' === field?.type) {
                return renderSaveButton(fieldKey, field);
            }

            if ('radio' === field?.type) {
                const subKey = formData[fieldKey];
                let subField = field.sub_fields && field.sub_fields[subKey];
                if (subField) {
                    const currentSubValue = formData[subKey];
                    if (subField.type === 'select') {
                        subField = { ...subField, selected: currentSubValue };
                    } else {
                        subField = { ...subField, value: currentSubValue };
                    }
                    if ( ! appGloballyEnabled && subField.required ) {
                        subField = { ...subField, required: false };
                    }
                }

                return (
                    <CF7AppsRadioField
                        key={fieldKey}
                        label={field.title}
                        className={className}
                        options={field.options}
                        name={fieldKey}
                        onChange={handleInputChange}
                        value={formData[fieldKey]}
                        subFields={subField}
                        disabled={ fieldDisabled }
                        variant={isAppSettingsShell ? 'app' : undefined}
                    />
                );
            }

            return null;
        };

        const renderTabPanel = (tabKey, tabIndex) => {
            if (`${tabIndex + 1}` !== tabValue) {
                return null;
            }

            const tabSettings = appSettings.admin_settings['general']['fields'][tabKey] || {};

            return (
                <div
                    key={tabKey}
                    className={`MuiTabPanel-root${tabKey === 'entries' ? ' cf7apps-app-settings-tabpanel-entries' : ''}`}
                >
                    {Object.keys(tabSettings).map((fieldKey) =>
                        renderSettingsField(fieldKey, tabSettings[fieldKey], tabSettings, tabKey)
                    )}
                </div>
            );
        };

        if (hasTabs) {
            return (
                <div className={formClassName}>
                    {notice.show && !isUnsavedForm && (
                        <CF7AppsNotice
                            type={'warning'}
                            text={notice.text}
                        />
                    )}

                    {hasTabs && (
                        <CF7AppsAppSettingsTabs
                            tabs={appSettings.setting_tabs}
                            activeTab={tabValue}
                            onChange={setTabValue}
                        />
                    )}

                    {Object.keys(appSettings.setting_tabs).map((tabKey, tabIndex) =>
                        renderTabPanel(tabKey, tabIndex)
                    )}
                </div>
            );
        }

        if (isPaymentFormSettings) {
            const PaymentFormSettingsFields = getPaymentFormSettingsFields();
            if ( ! PaymentFormSettingsFields ) {
                return (
                    <CF7AppsSkeletonLoader height={ 420 } width="100%" />
                );
            }
            return (
                <PaymentFormSettingsFields
                    app={app}
                    fields={appSettings.admin_settings['general']['fields']}
                    formData={formData}
                    setFormData={setFormData}
                    openMap={openMap}
                    setOpenMap={setOpenMap}
                    fieldErrors={fieldErrors}
                    handleInputChange={handleInputChange}
                    saveAppSettings={saveAppSettings}
                    isSaving={isSaving}
                    notice={notice}
                    isUnsavedForm={isUnsavedForm}
                    globalDefaultCurrency={
                        resolveGlobalPaymentCurrency( appSettings, app )
                    }
                    enabledFormPaymentGateway={
                        appSettings.enabled_form_payment_gateway || ''
                    }
                    enabledFormPaymentGatewayLabel={
                        appSettings.enabled_form_payment_gateway_label || ''
                    }
                    appGloballyEnabled={ appSettings.is_enabled === true }
                />
            );
        }

        const enabledFormPaymentGateway = appSettings.enabled_form_payment_gateway || '';

        return (
            <div className={formClassName}>
                <div className={'MuiTabPanel-root'}>
                    {
                        notice.show && !isAppSettingsShell && !isUnsavedForm && <CF7AppsNotice
                            type={'warning'}
                            text={notice.text}
                        />
                    }

                    {isRedirectionSettings && enabledFormPaymentGateway ? (
                        <CF7AppsFormNotice
                            type="info"
                            text={
                                __(
                                    'Redirection will not work when a Payment Gateway is enabled for this form, as the Payment Gateway redirect takes priority.',
                                    'contact-form-7-honeypot'
                                )
                            }
                        />
                    ) : null}

                    {
                        Object.keys(appSettings.admin_settings['general']['fields']).map(fieldKey => {
                            const field = appSettings.admin_settings['general']['fields'][fieldKey];

                            if (isWebhookSettings && fieldKey === 'data_type') {
                                return null;
                            }

                            if (isWebhookSettings && fieldKey === 'method') {
                                const fields = appSettings.admin_settings['general']['fields'];
                                return (
                                    <div key="webhook-method-row" className="cf7apps-webhook-method-row">
                                        {renderSettingsField('method', fields.method)}
                                        {renderSettingsField('data_type', fields.data_type)}
                                    </div>
                                );
                            }

                            return renderSettingsField(fieldKey, field);
                        })
                    }
                </div>
            </div>
        );
    }

    const assetsBase = CF7AppsInternalSettings?.assetsURL || '';
    const isRedirectionSettings = app === 'cf7-redirection';
    const isEntriesSettings = app === 'cf7-entries';
    const isWebhookSettings = app === 'webhook';
    const isPaymentFormSettings = PAYMENT_FORM_APPS.includes(app);
    const isMultistepFormSettings = app === 'multistep-form';
    const isConditionalFieldsSettings = app === 'conditional-fields';
    const isAppSettingsShell = isRedirectionSettings || isEntriesSettings || isWebhookSettings || isMultistepFormSettings || isConditionalFieldsSettings;
    const appSettingsPanelClass = isRedirectionSettings
        ? ' cf7apps-redirection-settings'
        : (isEntriesSettings ? ' cf7apps-entries-settings' : (isWebhookSettings ? ' cf7apps-webhook-settings' : (isMultistepFormSettings ? ' cf7apps-multistep-form-settings' : (isConditionalFieldsSettings ? ' cf7apps-conditional-fields-settings' : (isPaymentFormSettings ? ` cf7apps-payment-settings${app === 'square' ? ' cf7apps-square-settings' : ''}` : '')))));
    const panelStyle =
        appSettings && appSettings.id === app && !isAppSettingsShell
            ? getFormEditorSettingsPanelStyle(appSettings, assetsBase)
            : undefined;

    if ( ! appSlug ) {
        return (
            <div className="cf7apps-form-settings-view cf7apps-form-settings-view--invalid">
                <CF7AppsFormNotice
                    type="error"
                    text={ __(
                        'This settings screen could not be loaded.',
                        'contact-form-7-honeypot'
                    ) }
                />
            </div>
        );
    }

    const isUnsavedForm =
        ! CF7AppsInternalSettings?.formID ||
        Number( CF7AppsInternalSettings.formID ) <= 0;

    const globalAppEnabled = isGlobalAppEnabled(
        appSettings.global_is_enabled ?? appSettings.is_enabled
    );
    const canInteractWithSettings = globalAppEnabled;

    return (
        !isLoading && appSettings && appSettings.id === app
            ?
            <div
                className={`cf7apps-form-settings-view cf7apps-app-${appSettings.id}${appSettingsPanelClass}`}
                style={panelStyle}
            >
                {isAppSettingsShell || isPaymentFormSettings ? (
                    <CF7AppsAppSettingsHeader
                        appSettings={appSettings}
                        assetsBase={assetsBase}
                        showBack={false}
                        title={
                            isPaymentFormSettings
                                ? getPaymentFormSettingsTitle( appSettings.id )
                                : undefined
                        }
                        subtitle={
                            isPaymentFormSettings
                                ? __( 'Payment Form', 'contact-form-7-honeypot' )
                                : undefined
                        }
                        showDescription={!isPaymentFormSettings}
                    />
                ) : (
                    <FormSettingsHeader appSettings={appSettings} />
                )}

                <div className="cf7apps-form-settings-body">
                    {isUnsavedForm && (
                        <CF7AppsNotice
                            type="warning"
                            text={__(
                                'Note: Save the Contact Form 7 form before configuring CF7 app settings. Settings can only be saved after the form has been created.',
                                'contact-form-7-honeypot'
                            )}
                        />
                    )}
                    {isPaymentFormSettings &&
                    hasCf7AppsPro() &&
                    ! globalAppEnabled ? (
                        <div className="cf7apps-payment-activation-notice">
                            <CF7AppsNotice
                                type="warning"
                                text={getPaymentGatewayActivationNoticeHtml(
                                    appSettings.id,
                                    appSettings.title
                                )}
                            />
                        </div>
                    ) : null}
                    <div className="cf7apps-settings-content-wrapper">
                        <div className={canInteractWithSettings ? 'cf7apps-enabled-content' : 'cf7apps-disabled-content'}>
                            {Settings()}
                        </div>
                        {! canInteractWithSettings && (
                            <CF7AppsDisabledOverlay
                                appId={appSettings.id}
                                appTitle={appSettings.title}
                                showActivationMessage={ false }
                            />
                        )}
                    </div>
                </div>
            </div>
            :
            <div className="cf7apps-form-settings-view cf7apps-form-settings-view--loading">
                <CF7AppsSkeletonLoader height={420} width="100%" />
            </div>
    );
};

export default CF7AppsSettings;