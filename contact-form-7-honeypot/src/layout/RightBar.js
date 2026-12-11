import { __ } from '@wordpress/i18n';
import CF7AppsOverview from '../components/CF7AppsOverview';
import CF7AppsDomainAuthentication from '../components/CF7AppsDomainAuthentication';
import CF7AppsRecommendedPlugins from '../components/CF7AppsRecommendedPlugins';
import CF7AppsQuickAccess from '../components/CF7AppsQuickAccess';

const RightBar = () => {
	return (
		<aside className="cf7apps-right-bar" aria-label={ __( 'Dashboard sidebar', 'contact-form-7-honeypot' ) }>
			<div className="cf7apps-dashboard-sidebar">
				<CF7AppsOverview />
				<CF7AppsDomainAuthentication />
				<CF7AppsRecommendedPlugins />
				<div className="cf7apps-sidebar-block">
					<CF7AppsQuickAccess />
				</div>
			</div>
		</aside>
	);
};

export default RightBar;