import { useCallback, useEffect, useState } from "@wordpress/element";
import { __ } from "@wordpress/i18n";
import { Button } from "@wordpress/components";
import CF7AppsFormToggle from "../../components/CF7AppsFormToggle";
import CF7AppsSelectField from "../../components/CF7AppsSelectField";
import PaymentGatewayConnectionStatus from "../../components/PaymentGatewayConnectionStatus";
import PaymentGatewayEnvironmentNotices from "../../components/PaymentGatewayEnvironmentNotices";
import { getApps, saveSettings } from "../../api/api";
import { getOAuthReturnStatus, clearOAuthReturnStatus } from "../../utils/oauthReturnParams";
import {
	canUsePaymentGatewayConnect,
	hasUnsavedPaymentGatewayEnableChange,
	shouldShowPaymentGatewayConnectButton,
	usePaymentGatewayEnvironmentNotice,
} from "../../utils/paymentGatewayAdminUtils";
import { toast } from "react-toastify";

const ExternalLinkIcon = () => (
	<svg
		className="cf7apps-stripe-admin__external-icon"
		width="9"
		height="9"
		viewBox="0 0 9 9"
		fill="none"
		xmlns="http://www.w3.org/2000/svg"
		aria-hidden="true"
	>
		<path
			d="M7.5 5.25V7.5H1.5V1.5H3.75M7.5 1.5L4.125 4.875M7.5 1.5H5.25M7.5 1.5V3.75"
			stroke="currentColor"
			strokeWidth="0.75"
			strokeLinecap="round"
			strokeLinejoin="round"
		/>
	</svg>
);

const StripeAdmin = ( { appSettings } ) => {
	const proBase = typeof CF7Apps !== "undefined" && CF7Apps.proRestBase ? CF7Apps.proRestBase : "";
	const proAssetsBase = typeof CF7Apps !== "undefined" && CF7Apps.proAssetsURL ? CF7Apps.proAssetsURL : "";
	const pluginAssetsBase = typeof CF7Apps !== "undefined" && CF7Apps.assetsURL
		? `${ CF7Apps.assetsURL.replace( /\/?$/, "" ) }/`
		: "";
	const stripeWordmarkSrc = proAssetsBase
		? `${ proAssetsBase }stripe-wordmark.svg`
		: ( pluginAssetsBase ? `${ pluginAssetsBase }images/dashboard/stripe-wordmark.svg` : "" );

	const [ isEnabled, setIsEnabled ] = useState( false );
	const [ environmentMode, setEnvironmentMode ] = useState( "live" );
	const [ defaultCurrency, setDefaultCurrency ] = useState( "USD" );
	const [ isSaving, setIsSaving ] = useState( false );
	const [ connection, setConnection ] = useState( null );
	const [ savedSettings, setSavedSettings ] = useState( {
		is_enabled: false,
		environment_mode: "live",
		default_currency: "USD",
	} );

	const hydrateFromApi = useCallback( async () => {
		const data = await getApps( "stripe" );
		if ( ! data ) {
			return null;
		}

		let nextEnvironmentMode = "live";
		if ( data.stripe_settings ) {
			const nextSettings = {
				is_enabled: !! data.stripe_settings.is_enabled,
				environment_mode: data.stripe_settings.environment_mode === "test" ? "test" : "live",
				default_currency: data.stripe_settings.default_currency || "USD",
			};
			nextEnvironmentMode = nextSettings.environment_mode;
			setIsEnabled( nextSettings.is_enabled );
			setEnvironmentMode( nextSettings.environment_mode );
			setDefaultCurrency( nextSettings.default_currency );
			setSavedSettings( nextSettings );
		}

		const nextConnection = data.stripe_connection || null;
		if ( nextConnection ) {
			setConnection( nextConnection );
		}

		return {
			environmentMode: nextEnvironmentMode,
			connection: nextConnection,
		};
	}, [] );

	useEffect( () => {
		hydrateFromApi();
	}, [ hydrateFromApi ] );

	const currencyOptions = ( appSettings && appSettings.stripe_settings && appSettings.stripe_settings.currency_options )
		? appSettings.stripe_settings.currency_options
		: { USD: "USD - US Dollar" };

	const onSave = async () => {
		setIsSaving( true );
		const ok = await saveSettings( "stripe", {
			is_enabled: isEnabled,
			environment_mode: environmentMode,
			default_currency: defaultCurrency,
		} );
		setIsSaving( false );
		if ( ok ) {
			setSavedSettings( {
				is_enabled: isEnabled,
				environment_mode: environmentMode,
				default_currency: defaultCurrency,
			} );
			toast.success( __( "Great! Settings Saved Successfully", "contact-form-7-honeypot" ) );
			hydrateFromApi();
		} else {
			toast.error( __( "Error! Something Went Wrong", "contact-form-7-honeypot" ) );
		}
	};

	const connectStripe = async () => {
		if ( ! canConnect ) {
			return;
		}
		if ( ! proBase ) {
			toast.error( __( "CF7 Apps Pro is not active.", "contact-form-7-honeypot" ) );
			return;
		}
		const url = `${ proBase }stripe/connect-url?mode=${ encodeURIComponent( environmentMode ) }`;
		const res = await fetch( url, { headers: { "X-WP-Nonce": CF7Apps.nonce } } );
		const json = await res.json().catch( () => ( {} ) );
		if ( ! res.ok || ! json.url ) {
			toast.error( json.message || __( "Could not start Stripe connection.", "contact-form-7-honeypot" ) );
			return;
		}
		window.location.href = json.url;
	};

	const disconnectStripe = async ( mode = environmentMode ) => {
		if ( ! proBase ) {
			return;
		}
		setIsSaving( true );
		const res = await fetch( `${ proBase }stripe/disconnect`, {
			method: "POST",
			headers: {
				"Content-Type": "application/json",
				"X-WP-Nonce": CF7Apps.nonce,
			},
			body: JSON.stringify( { mode } ),
		} );
		setIsSaving( false );
		if ( res.ok ) {
			const successMessage = mode === "test"
				? __( "Test Mode disconnected from Stripe.", "contact-form-7-honeypot" )
				: __( "Disconnected from Stripe.", "contact-form-7-honeypot" );
			toast.success( successMessage );
			hydrateFromApi();
		} else {
			toast.error( __( "Could not disconnect.", "contact-form-7-honeypot" ) );
		}
	};

	const connectedNow = connection && (
		( environmentMode === "test" && connection.connected_test ) ||
		( environmentMode === "live" && connection.connected_live )
	);
	const showConnectButton = shouldShowPaymentGatewayConnectButton( {
		connectedNow,
		isEnabled,
		savedIsEnabled: savedSettings.is_enabled,
	} );
	const hasUnsavedEnableChange = hasUnsavedPaymentGatewayEnableChange(
		isEnabled,
		savedSettings.is_enabled
	);
	const canConnect = canUsePaymentGatewayConnect( {
		savedIsEnabled: savedSettings.is_enabled,
		hasUnsavedEnableChange,
		isSaving,
	} );

	const showTestConnectionSuccess = environmentMode === "test" && connectedNow;
	const {
		showTestNotice,
		showLiveNotice,
		applyModeSelection,
		showNoticeAfterAuth,
	} = usePaymentGatewayEnvironmentNotice( connection, savedSettings.environment_mode );

	useEffect( () => {
		const st = getOAuthReturnStatus( "cf7apps_stripe" );
		if ( st === "connected" ) {
			toast.success( __( "Stripe account connected.", "contact-form-7-honeypot" ) );
			clearOAuthReturnStatus( "cf7apps_stripe" );
			hydrateFromApi().then( ( snapshot ) => {
				if ( snapshot ) {
					showNoticeAfterAuth( snapshot.environmentMode, snapshot.connection );
				}
			} );
		} else if ( st === "error" ) {
			toast.error( __( "Connection failed. Please try again.", "contact-form-7-honeypot" ) );
			clearOAuthReturnStatus( "cf7apps_stripe" );
		}
	}, [ hydrateFromApi, showNoticeAfterAuth ] );

	return (
		<div className="cf7apps-stripe-admin">
			<div className="cf7apps-stripe-admin__card">
				<PaymentGatewayEnvironmentNotices
					showTestNotice={ showTestNotice }
					showLiveNotice={ showLiveNotice }
					gatewayLabel={ __( "Stripe", "contact-form-7-honeypot" ) }
					onSwitchToLiveMode={ () => applyModeSelection( "live", setEnvironmentMode ) }
					onSwitchToTestMode={ () => applyModeSelection( "test", setEnvironmentMode ) }
				/>

				<div className="cf7apps-stripe-admin__fields">
					<div className="cf7apps-stripe-admin__field">
						<CF7AppsFormToggle
							label={ __( "Enable Stripe Integration", "contact-form-7-honeypot" ) }
							help={ __( "Accept payments in Contact Form 7 using Stripe", "contact-form-7-honeypot" ) }
							isSelected={ isEnabled }
							onChange={ setIsEnabled }
						/>
					</div>

					<div className="cf7apps-stripe-admin__field">
						<div className="cf7apps-stripe-admin__label">{ __( "Environment Mode", "contact-form-7-honeypot" ) }</div>
						<div className="cf7apps-stripe-admin__radios">
							<label className="cf7apps-stripe-admin__radio-row">
								<input
									type="radio"
									name="cf7apps_stripe_env"
									checked={ environmentMode === "live" }
									onChange={ () => applyModeSelection( "live", setEnvironmentMode ) }
								/>
								<span className="cf7apps-stripe-admin__radio-label">
									<strong>{ __( "Live Mode", "contact-form-7-honeypot" ) }</strong>
									{ " " }
									<span className="cf7apps-stripe-admin__radio-label-note">
										{ __( "(Process real transactions against your Stripe account)", "contact-form-7-honeypot" ) }
									</span>
								</span>
							</label>
							<label className="cf7apps-stripe-admin__radio-row">
								<input
									type="radio"
									name="cf7apps_stripe_env"
									checked={ environmentMode === "test" }
									onChange={ () => applyModeSelection( "test", setEnvironmentMode ) }
								/>
								<span className="cf7apps-stripe-admin__radio-label">
									<strong>{ __( "Test Mode", "contact-form-7-honeypot" ) }</strong>
									{ " " }
									<span className="cf7apps-stripe-admin__radio-label-note">
										{ __( "(Payments are simulated and won't affect your Stripe account or customers.)", "contact-form-7-honeypot" ) }
									</span>
								</span>
							</label>
						</div>
					</div>

					<div className="cf7apps-stripe-admin__field cf7apps-stripe-admin__field--currency">
						<CF7AppsSelectField
							key={ `stripe-currency-${ defaultCurrency }` }
							label={ __( "Default Currency", "contact-form-7-honeypot" ) }
							name="default_currency"
							options={ currencyOptions }
							selected={ defaultCurrency }
							onChange={ ( e ) => setDefaultCurrency( e.target.value ) }
							className="cf7apps-stripe-admin__select"
							variant="app"
						/>
					</div>

					<div className="cf7apps-stripe-admin__field">
						<div className="cf7apps-stripe-admin__label">{ __( "Stripe Connection", "contact-form-7-honeypot" ) }</div>
						<div className="cf7apps-stripe-admin__connect-row">
							{ showConnectButton && (
								<button
									type="button"
									className="cf7apps-stripe-admin__connect-btn"
									onClick={ connectStripe }
									disabled={ ! canConnect }
								>
									<span className="cf7apps-stripe-admin__connect-inner">
										{ stripeWordmarkSrc ? (
											<img
												src={ stripeWordmarkSrc }
												alt=""
												className="cf7apps-stripe-admin__connect-logo"
												width="38"
												height="16"
												decoding="async"
											/>
										) : null }
										<span className="cf7apps-stripe-admin__connect-text">
											{ __( "Connect to Stripe", "contact-form-7-honeypot" ) }
										</span>
									</span>
								</button>
							) }
							{ connectedNow && (
								<PaymentGatewayConnectionStatus
									onDisconnect={ () => disconnectStripe() }
									isSaving={ isSaving }
									showTestConnectionSuccess={ showTestConnectionSuccess }
								/>
							) }
						</div>
						{ showConnectButton && ! canConnect && (
							<p className="cf7apps-stripe-admin__connect-help">
								{ __( "Save your settings before connecting your payment account.", "contact-form-7-honeypot" ) }
							</p>
						) }
						<p className="cf7apps-stripe-admin__dashboard-link-wrap">
							<ExternalLinkIcon />
							<a
								className="cf7apps-stripe-admin__dashboard-link"
								href="https://dashboard.stripe.com/"
								target="_blank"
								rel="noopener noreferrer"
							>
								{ __( "Visit Stripe Dashboard", "contact-form-7-honeypot" ) }
							</a>
							<span className="cf7apps-stripe-admin__dashboard-link-note">
								{ __( "to manage your account settings", "contact-form-7-honeypot" ) }
							</span>
						</p>
					</div>
				</div>

				<div className="cf7apps-stripe-admin__actions cf7apps-form-settings-save">
					<Button className="cf7apps-btn tertiary-primary" onClick={ onSave } isBusy={ isSaving }>
						{ __( "Save Settings", "contact-form-7-honeypot" ) }
					</Button>
				</div>
			</div>
		</div>
	);
};

export default StripeAdmin;
