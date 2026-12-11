import { createPortal } from '@wordpress/element';
import { CheckCircleOutlined, ErrorOutlineOutlined, InfoOutlined, WarningAmberOutlined } from '@mui/icons-material';
import { ToastContainer } from 'react-toastify';
import 'react-toastify/dist/ReactToastify.css';

const CF7AppsToastNotification = ( {
	position = 'top-right',
	autoClose = 5000,
	hideProgressBar = true,
	closeOnClick = true,
	pauseOnHover = true,
	draggable = true,
} ) => {
	if ( typeof document === 'undefined' || ! document.body ) {
		return null;
	}

	return createPortal(
		<ToastContainer
			position={ position }
			autoClose={ autoClose }
			className="cf7apps-toast-notification"
			style={ { zIndex: 1000100 } }
			hideProgressBar={ hideProgressBar }
			closeOnClick={ closeOnClick }
			pauseOnHover={ pauseOnHover }
			draggable={ draggable }
			newestOnTop
			icon={ ( { type } ) => {
				switch ( type ) {
					case 'info':
						return <InfoOutlined className="cf7apps-notification-icon-info" />;
					case 'error':
						return <ErrorOutlineOutlined className="cf7apps-notification-icon-error" />;
					case 'success':
						return <CheckCircleOutlined className="cf7apps-notification-icon-success" />;
					case 'warning':
						return <WarningAmberOutlined className="cf7apps-notification-icon-warning" />;
					default:
						return null;
				}
			} }
		/>,
		document.body
	);
};

export default CF7AppsToastNotification;
