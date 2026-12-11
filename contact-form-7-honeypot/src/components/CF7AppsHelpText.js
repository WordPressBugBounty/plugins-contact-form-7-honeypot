import { useState } from "@wordpress/element";
import { __ } from "@wordpress/i18n";

const CF7AppsHelpText = (props) => {
    const [showMore, setShowMore] = useState(false);
    const { description } = props;

    return (
        <>
            {
                (description !== undefined && description != 'undefined') && (
                    <p>
                        {typeof description === 'string' && description.length > 90 ? (
                            <>
                                {showMore ? description : `${description.substring(0, 90)} ...`}
                                <a
                                    href="#"
                                    className="cf7apps-show-more-text"
                                    onClick={(event) => {
                                        event.preventDefault();
                                        setShowMore(!showMore);
                                    }}
                                >
                                    {showMore ? ` ${__('Show Less', 'contact-form-7-honeypot')}` : ` ${__('Show More', 'contact-form-7-honeypot')}`}
                                </a>
                            </>
                        ) : (
                            description
                        )}
                    </p>
                )
            }
        </>
    );
}

export default CF7AppsHelpText;