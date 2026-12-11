import { useEffect, useCallback, useState, useMemo } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import { getCF7AppsAssetsURL } from '../../utils/appCardTheme';

const DEFAULT_UPGRADE_URL =
	'https://cf7apps.com/pricing/?utm_source=plugin&utm_medium=in-plugin&utm_campaign=upgrade-to-pro';

/**
 * Normalize promo preview entries to { thumb, full }.
 *
 * @param {unknown} entry Preview entry from REST (string or object).
 * @return {{thumb:string,full:string}|null}
 */
const normalizePreview = ( entry ) => {
	if ( typeof entry === 'string' && entry ) {
		return { thumb: entry, full: entry };
	}

	if ( entry && typeof entry === 'object' ) {
		const thumb = entry.thumb || entry.src || entry.full || '';
		const full = entry.full || entry.thumb || entry.src || '';

		if ( thumb || full ) {
			return {
				thumb: thumb || full,
				full: full || thumb,
			};
		}
	}

	return null;
};

/**
 * Free-plugin promo screen for Stripe / PayPal / Square (Figma FREE screens).
 *
 * @param {Object} props
 * @param {Object} props.appSettings App settings payload from REST.
 */
const PaymentGatewayProTeaser = ( { appSettings } ) => {
	const assetsBase = getCF7AppsAssetsURL();
	const promo = appSettings?.promo || {};
	const features = Array.isArray( promo.features ) ? promo.features : [];
	const previews = useMemo(
		() =>
			( Array.isArray( promo.previews ) ? promo.previews : [] )
				.map( normalizePreview )
				.filter( Boolean ),
		[ promo.previews ]
	);
	const [ activePreviewIndex, setActivePreviewIndex ] = useState( null );
	const heading =
		promo.heading ||
		__( 'Accept payments in your forms', 'cf7apps' );
	const intro =
		promo.intro ||
		__(
			'Upgrade to CF7 Apps Pro to connect a payment gateway and accept payments from Contact Form 7.',
			'cf7apps'
		);
	const upgradeUrl = appSettings?.upgrade_url || DEFAULT_UPGRADE_URL;
	const checkIcon = assetsBase
		? `${ assetsBase.replace( /\/$/, '' ) }/images/dashboard/promo-check.svg`
		: '';
	const crownIcon = assetsBase
		? `${ assetsBase.replace( /\/$/, '' ) }/images/dashboard/pro-crown-white.svg`
		: '';
	const gatewayLabel = promo.gateway || '';
	const previewAlt = gatewayLabel
		? sprintf(
				/* translators: %s: payment gateway name */
				__( '%s settings preview', 'cf7apps' ),
				gatewayLabel
		  )
		: __( 'Payment settings preview', 'cf7apps' );
	const isLightboxOpen =
		activePreviewIndex !== null &&
		activePreviewIndex >= 0 &&
		activePreviewIndex < previews.length;
	const activePreview = isLightboxOpen
		? previews[ activePreviewIndex ]
		: null;
	const activePreviewSrc = activePreview?.full || '';

	const closeLightbox = useCallback( () => {
		setActivePreviewIndex( null );
	}, [] );

	const showPrevious = useCallback( () => {
		setActivePreviewIndex( ( current ) => {
			if ( current === null || previews.length === 0 ) {
				return current;
			}
			return ( current - 1 + previews.length ) % previews.length;
		} );
	}, [ previews.length ] );

	const showNext = useCallback( () => {
		setActivePreviewIndex( ( current ) => {
			if ( current === null || previews.length === 0 ) {
				return current;
			}
			return ( current + 1 ) % previews.length;
		} );
	}, [ previews.length ] );

	useEffect( () => {
		if ( ! isLightboxOpen ) {
			return undefined;
		}

		const onKeyDown = ( event ) => {
			if ( event.key === 'Escape' ) {
				closeLightbox();
			} else if ( event.key === 'ArrowLeft' ) {
				showPrevious();
			} else if ( event.key === 'ArrowRight' ) {
				showNext();
			}
		};

		const previousOverflow = document.body.style.overflow;
		document.body.style.overflow = 'hidden';
		window.addEventListener( 'keydown', onKeyDown );

		return () => {
			document.body.style.overflow = previousOverflow;
			window.removeEventListener( 'keydown', onKeyDown );
		};
	}, [ closeLightbox, isLightboxOpen, showNext, showPrevious ] );

	return (
		<div className="cf7apps-payment-pro-teaser">
			<div className="cf7apps-payment-pro-teaser__intro">
				<h3 className="cf7apps-payment-pro-teaser__heading">
					{ heading }
				</h3>
				<p className="cf7apps-payment-pro-teaser__copy">{ intro }</p>

				{ features.length > 0 && (
					<ul className="cf7apps-payment-pro-teaser__features">
						{ features.map( ( feature ) => (
							<li
								key={ feature }
								className="cf7apps-payment-pro-teaser__feature"
							>
								{ checkIcon ? (
									<img
										className="cf7apps-payment-pro-teaser__check"
										src={ checkIcon }
										alt=""
										width={ 14 }
										height={ 14 }
										aria-hidden="true"
									/>
								) : (
									<span
										className="cf7apps-payment-pro-teaser__check-fallback"
										aria-hidden="true"
									/>
								) }
								<span>{ feature }</span>
							</li>
						) ) }
					</ul>
				) }
			</div>

			<div className="cf7apps-payment-pro-teaser__previews">
				{ previews.length > 0
					? previews.map( ( preview, index ) => (
							<button
								key={ `${ preview.thumb }-${ index }` }
								type="button"
								className="cf7apps-payment-pro-teaser__preview"
								onClick={ () =>
									setActivePreviewIndex( index )
								}
								aria-label={ sprintf(
									/* translators: 1: preview label, 2: preview number */
									__( 'Open %1$s %2$d', 'cf7apps' ),
									previewAlt,
									index + 1
								) }
							>
								<img
									className="cf7apps-payment-pro-teaser__preview-img"
									src={ preview.thumb }
									alt={ `${ previewAlt } ${ index + 1 }` }
									loading="lazy"
									decoding="async"
								/>
							</button>
					  ) )
					: [ 0, 1, 2 ].map( ( index ) => (
							<div
								key={ `placeholder-${ index }` }
								className="cf7apps-payment-pro-teaser__preview"
								aria-hidden="true"
							/>
					  ) ) }
			</div>

			<div className="cf7apps-payment-pro-teaser__actions">
				<a
					className="cf7apps-payment-pro-teaser__upgrade"
					href={ upgradeUrl }
					target="_blank"
					rel="noopener noreferrer"
				>
					{ crownIcon && (
						<img
							className="cf7apps-payment-pro-teaser__upgrade-icon"
							src={ crownIcon }
							alt=""
							width={ 18 }
							height={ 18 }
							aria-hidden="true"
						/>
					) }
					<span>{ __( 'Upgrade to Pro', 'cf7apps' ) }</span>
				</a>
			</div>

			{ isLightboxOpen && activePreviewSrc && (
				<div
					className="cf7apps-payment-pro-teaser__lightbox"
					role="dialog"
					aria-modal="true"
					aria-label={ previewAlt }
					onClick={ closeLightbox }
				>
					<button
						type="button"
						className="cf7apps-payment-pro-teaser__lightbox-close"
						onClick={ closeLightbox }
						aria-label={ __( 'Close preview', 'cf7apps' ) }
					>
						×
					</button>

					{ previews.length > 1 && (
						<button
							type="button"
							className="cf7apps-payment-pro-teaser__lightbox-nav is-prev"
							onClick={ ( event ) => {
								event.stopPropagation();
								showPrevious();
							} }
							aria-label={ __( 'Previous preview', 'cf7apps' ) }
						>
							‹
						</button>
					) }

					<div
						className="cf7apps-payment-pro-teaser__lightbox-stage"
						onClick={ ( event ) => event.stopPropagation() }
					>
						<img
							className="cf7apps-payment-pro-teaser__lightbox-img"
							src={ activePreviewSrc }
							alt={ `${ previewAlt } ${
								activePreviewIndex + 1
							}` }
						/>
					</div>

					{ previews.length > 1 && (
						<button
							type="button"
							className="cf7apps-payment-pro-teaser__lightbox-nav is-next"
							onClick={ ( event ) => {
								event.stopPropagation();
								showNext();
							} }
							aria-label={ __( 'Next preview', 'cf7apps' ) }
						>
							›
						</button>
					) }
				</div>
			) }
		</div>
	);
};

export default PaymentGatewayProTeaser;
