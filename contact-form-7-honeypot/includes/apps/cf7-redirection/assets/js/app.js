( function() {
    var PAYMENT_CHECKOUT_KEYS = [
        'cf7apps_stripe_checkout_url',
        'cf7apps_paypal_checkout_url',
        'cf7apps_square_checkout_url',
    ];

    function getPaymentCheckoutUrl( detail ) {
        if ( ! detail ) {
            return '';
        }

        var sources = [ detail, detail.apiResponse ].filter( Boolean );

        for ( var i = 0; i < sources.length; i++ ) {
            for ( var j = 0; j < PAYMENT_CHECKOUT_KEYS.length; j++ ) {
                if ( sources[ i ][ PAYMENT_CHECKOUT_KEYS[ j ] ] ) {
                    return sources[ i ][ PAYMENT_CHECKOUT_KEYS[ j ] ];
                }
            }
        }

        return '';
    }

    function getRedirectionPayload( detail ) {
        if ( ! detail ) {
            return null;
        }

        var sources = [ detail, detail.apiResponse ].filter( Boolean );

        for ( var i = 0; i < sources.length; i++ ) {
            if ( sources[ i ].cf7apps_redirection ) {
                return sources[ i ].cf7apps_redirection;
            }
        }

        return null;
    }

    function shouldSkipRedirection( detail ) {
        // HFCF7-640: Preview Form is display-only.
        if ( document.body && document.body.classList.contains( 'cf7apps-form-preview-page' ) ) {
            return true;
        }

        if ( getPaymentCheckoutUrl( detail ) ) {
            return true;
        }

        if ( window.cf7appsPaymentRedirectPending ) {
            return true;
        }

        if (
            window.cf7appsRedirection &&
            window.cf7appsRedirection.paymentGatewayForms &&
            detail &&
            detail.contactFormId &&
            window.cf7appsRedirection.paymentGatewayForms[ String( detail.contactFormId ) ]
        ) {
            return true;
        }

        return false;
    }

    function maybeRedirect( detail ) {
        if ( ! detail || ! detail.contactFormId ) {
            return;
        }

        if ( shouldSkipRedirection( detail ) ) {
            return;
        }

        // Defer so payment gateway redirect handlers run first.
        window.setTimeout( function() {
            if ( window.cf7appsPaymentRedirectPending ) {
                return;
            }

            var data = getRedirectionPayload( detail );
            if ( ! data ) {
                return;
            }

            var redirectTo = data.redirectTo;
            var newTab = data.newTab;
            var isEnabled = data.isEnabled;

            if ( ! isEnabled || ! redirectTo ) {
                return;
            }

            if ( newTab ) {
                window.open( redirectTo, '_blank' );
            } else {
                window.location.href = redirectTo;
            }
        }, 350 );
    }

    function onCf7Submit( e ) {
        var detail = e.detail || {};
        var status = detail.status || '';

        if ( status && 'mail_sent' !== status && 'sent' !== status ) {
            return;
        }

        maybeRedirect( detail );
    }

    document.addEventListener( 'wpcf7mailsent', onCf7Submit );
    document.addEventListener( 'wpcf7submit', onCf7Submit );
} )();
