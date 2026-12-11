import { useEffect, useRef, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { Link, useNavigate } from 'react-router';
import { saveSettings } from '../api/api';
import { toast } from 'react-toastify';
import { getAppCardTheme } from '../utils/appCardTheme';
import CF7AppsProBadge from './CF7AppsProBadge';

/** Match default ToastContainer autoClose (CF7AppsToastNotification). */
const TOGGLE_NOTICE_MS = 4000;

const CF7AppsApp = ( { settings, onShowAcfNotice } ) => {
	const [ isEnabled, setIsEnabled ] = useState( false );
	const [ isToggleLocked, setIsToggleLocked ] = useState( false );
	const unlockTimerRef = useRef( null );
	const navigate = useNavigate();

	const assetsBase = CF7Apps?.assetsURL || '';
	const theme = getAppCardTheme( settings, assetsBase );
	const isProTeaser = !!(
		settings?.is_pro_teaser ||
		( settings?.is_pro && ! CF7Apps?.hasPro )
	);
	const settingsIconUrl = assetsBase
		? `${ assetsBase }/images/dashboard/card-settings.svg`
		: '';
	const settingsIconStyle = settingsIconUrl
		? {
				maskImage: `url(${ settingsIconUrl })`,
				WebkitMaskImage: `url(${ settingsIconUrl })`,
		  }
		: undefined;

	const SettingsIcon = () =>
		settingsIconUrl ? (
			<span
				className="cf7apps-app-card__settings-icon"
				style={ settingsIconStyle }
				aria-hidden="true"
			/>
		) : null;

	useEffect( () => {
		setIsEnabled( settings.is_enabled );
	}, [ settings.is_enabled ] );

	useEffect( () => {
		return () => {
			if ( unlockTimerRef.current ) {
				clearTimeout( unlockTimerRef.current );
			}
		};
	}, [] );

	const titleImage = settings.title_image || '';
	const badgeIconMaskStyle = theme.badgeIconUrl
		? {
				maskImage: `url(${ theme.badgeIconUrl })`,
				WebkitMaskImage: `url(${ theme.badgeIconUrl })`,
		  }
		: undefined;

	const cardStyle = {
		'--cf7apps-card-border': theme.border,
		'--cf7apps-card-badge-bg': theme.badgeBg,
		'--cf7apps-card-badge-icon': theme.badgeIconColor,
		'--cf7apps-card-enabled-bg': theme.enabledBg,
	};

	const lockToggleUntilNoticeEnds = () => {
		setIsToggleLocked( true );

		if ( unlockTimerRef.current ) {
			clearTimeout( unlockTimerRef.current );
		}

		unlockTimerRef.current = setTimeout( () => {
			setIsToggleLocked( false );
			unlockTimerRef.current = null;
		}, TOGGLE_NOTICE_MS );
	};

	const switchApp = async () => {
	if ( isToggleLocked ) {
			return;
		}

		if ( settings.requires_acf && ! settings.acf_available && ! isEnabled ) {
			if ( onShowAcfNotice ) {
				onShowAcfNotice();
			}
			return;
		}

		const enabling = ! isEnabled;

		setIsToggleLocked( true );

		const saved = await saveSettings( settings.id, {
			is_enabled: enabling,
		} );

		if ( ! saved ) {
			setIsToggleLocked( false );
			toast.error( __( 'Error! Something Went Wrong', 'contact-form-7-honeypot' ) );
			return;
		}

		setIsEnabled( enabling );

		toast.success(
			enabling
				? __( 'App enabled successfully.', 'contact-form-7-honeypot' )
				: __( 'App disabled successfully.', 'contact-form-7-honeypot' ),
			{ autoClose: TOGGLE_NOTICE_MS }
		);

		lockToggleUntilNoticeEnds();
	};

	const showSettings = settings.has_admin_settings;
	const titleStyle = theme.titleColor ? { color: theme.titleColor } : undefined;
	const settingsPath = `/settings/${ settings.id }`;

	const openTeaserSettings = ( event ) => {
		if ( ! isProTeaser ) {
			return;
		}

		// Ignore clicks on the settings gear link (it already navigates).
		if ( event?.target?.closest?.( 'a' ) ) {
			return;
		}

		navigate( settingsPath );
	};

	const settingsControl = showSettings ? (
		<Link
			to={ settingsPath }
			className="cf7apps-app-card__settings"
			aria-label={ __( 'Settings', 'contact-form-7-honeypot' ) }
			onClick={ ( event ) => event.stopPropagation() }
		>
			<SettingsIcon />
		</Link>
	) : null;

	return (
		<article
			className={ `cf7apps-app cf7apps-app-${ settings.id }${
				isEnabled ? ' is-enabled' : ''
			}${ isProTeaser ? ' is-pro-teaser' : '' }` }
		>
			<div
				className="cf7apps-app-card"
				style={ cardStyle }
				role={ isProTeaser ? 'button' : undefined }
				tabIndex={ isProTeaser ? 0 : undefined }
				onClick={ isProTeaser ? openTeaserSettings : undefined }
				onKeyDown={
					isProTeaser
						? ( event ) => {
								if (
									event.key === 'Enter' ||
									event.key === ' '
								) {
									event.preventDefault();
									openTeaserSettings( event );
								}
						  }
						: undefined
				}
			>
				{ theme.decorationLayers?.length > 0 && (
					<div
						className="cf7apps-app-card__decor"
						aria-hidden="true"
					>
						{ theme.decorationLayers.map( ( src, index ) => (
							<img
								key={ src }
								className={
									isEnabled || isProTeaser
										? 'cf7apps-app-card__decor-img is-active'
										: 'cf7apps-app-card__decor-img'
								}
								src={ src }
								alt=""
								style={ theme.decorLayerStyles?.[ index ] }
							/>
						) ) }
					</div>
				) }

				<div className="cf7apps-app-card__inner">
					<div className="cf7apps-app-card__header">
						<div className="cf7apps-app-card__badges">
							<span className="cf7apps-app-card__badge">
								{ theme.badgeIconUrl && (
									<span
										className="cf7apps-app-card__badge-icon"
										style={ {
											...badgeIconMaskStyle,
											width: `${
												theme.badgeIconStyle?.width ??
												theme.badgeIconStyle?.maxWidth ??
												10
											}px`,
											height: `${
												theme.badgeIconStyle?.height ??
												10
											}px`,
										} }
										aria-hidden="true"
									/>
								) }
								<span className="cf7apps-app-card__badge-label">
									{ theme.label }
								</span>
							</span>
							{ isProTeaser && <CF7AppsProBadge /> }
							{ theme.isNew && (
								<span className="cf7apps-app-card__new-tag">
									<span className="cf7apps-app-card__new-tag-label">
										{ __( 'NEW', 'contact-form-7-honeypot' ) }
									</span>
								</span>
							) }
							{ theme.isBeta && (
								<span className="cf7apps-app-card__beta-tag">
									{ theme.betaIconUrl && (
										<img
											className="cf7apps-app-card__beta-tag-icon"
											src={ theme.betaIconUrl }
											alt=""
											width={ 10 }
											height={ 10 }
											decoding="async"
										/>
									) }
									<span className="cf7apps-app-card__beta-tag-label">
										{ __( 'Beta', 'contact-form-7-honeypot' ) }
									</span>
								</span>
							) }
						</div>
						{ settingsControl }
					</div>

					<div className="cf7apps-app-card__content">
						{ titleImage ? (
							<img
								className="cf7apps-app-card__title-image"
								src={ titleImage }
								alt={ settings.title }
								height={ 18 }
								decoding="async"
							/>
						) : (
							<h3
								className="cf7apps-app-card__title"
								style={ titleStyle }
							>
								{ settings.title }
							</h3>
						) }
						<p className="cf7apps-app-card__desc">
							{ settings.description }
						</p>
					</div>

					<div className="cf7apps-app-card__footer">
						<button
							type="button"
							className={
								[
									'cf7apps-app-toggle',
									! isProTeaser && isEnabled ? 'is-on' : '',
									! isProTeaser && isToggleLocked
										? 'is-loading'
										: '',
								]
									.filter( Boolean )
									.join( ' ' )
							}
							role="switch"
							aria-checked={ isProTeaser ? false : isEnabled }
							aria-busy={ ! isProTeaser && isToggleLocked }
							aria-disabled={ ! isProTeaser && isToggleLocked }
							disabled={ ! isProTeaser && isToggleLocked }
							aria-label={
								isProTeaser
									? __(
											'View Pro payment gateway details',
											'contact-form-7-honeypot'
									  )
									: isToggleLocked
										? __( 'Updating app…', 'contact-form-7-honeypot' )
										: isEnabled
											? __( 'Disable app', 'contact-form-7-honeypot' )
											: __( 'Enable app', 'contact-form-7-honeypot' )
							}
							onClick={ ( event ) => {
								event.stopPropagation();
								if ( isProTeaser ) {
									navigate( settingsPath );
									return;
								}
								switchApp();
							} }
						>
							<span className="cf7apps-app-toggle__thumb">
								{ ! isProTeaser && isToggleLocked && (
									<span
										className="cf7apps-app-toggle__spinner"
										aria-hidden="true"
									/>
								) }
							</span>
						</button>
						<span className="cf7apps-app-card__status-label">
							{ ! isProTeaser && isEnabled
								? __( 'Enabled', 'contact-form-7-honeypot' )
								: __( 'Disabled', 'contact-form-7-honeypot' ) }
						</span>
					</div>
				</div>
			</div>
		</article>
	);
};

export default CF7AppsApp;
