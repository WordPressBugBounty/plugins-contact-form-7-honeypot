import { useEffect, useMemo, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { Button } from '@wordpress/components';
import { CalendarMonthOutlined } from '@mui/icons-material';
import { toast } from 'react-toastify';
import CF7AppsSkeletonLoader from '../../components/CF7AppsSkeletonLoader';
import CF7AppsPopup from '../../components/CF7AppsPopup';
import CF7AppsSelectField from '../../components/CF7AppsSelectField';
import CF7AppsTextField from '../../components/CF7AppsTextField';
import CF7AppsCalendar from '../../components/CF7AppsCalendar';
import {
    deleteCF7Entries,
    exportCF7Entries,
    getAllCF7Forms,
    getCF7Entries,
} from '../../api/api';
import { getTemplate } from '../../templates/CF7AppsTemplates';
import { highlightCf7EntriesSubmenu } from '../../utils/highlightCf7EntriesSubmenu';

/**
 * CF7Entries Component
 *
 * @since 3.1.0
 */



const Cf7EntriesCore = ( { view = 'combined' } ) => {
    const [ cf7entries, setCf7entries ] = useState( false );
    const [ loading, setLoading ] = useState( false );
    const [ showDetails, setShowDetails ] = useState( false );
    const [ entryData, setEntryData ] = useState( false );
    const [ totalEntries, setTotalEntries ] = useState( 0 );
    const [ currentPage, setCurrentPage ] = useState( 1 );
    const [ searchParam, setSearchParam ] = useState( { form_id: 0, search: '' } );
    const [ bulkAction, setBulkAction ] = useState( 'null' );
    const [ forms, setForms ] = useState( {} );
    const [ selectedDate, setSelectedDate ] = useState( '' );
    const [ isExporting, setIsExporting ] = useState( false );
    const [ dateRange, setDateRange ] = useState( {
        startDate: new Date(),
        endDate: new Date(),
        key: 'selection',
    } );

    const availableForms = useMemo(
        () => Object.entries( forms ).filter( ( [ key ] ) => key !== '0' ),
        [ forms ]
    );

    const formSelectOptions = useMemo( () => {
        const options = { all: __( 'All Forms', 'contact-form-7-honeypot' ) };
        availableForms.forEach( ( [ value, label ] ) => {
            options[ value ] = label;
        } );
        return options;
    }, [ availableForms ] );

    const fetchEntries = async ( isInitial = false, params = {} ) => {
        if ( isInitial ) {
            setLoading( true );
        }

        const entries = await getCF7Entries( {
            page: params.page || currentPage,
            perPage: 10,
            search: params.search ?? searchParam.search,
            form_id: params.form_id ?? searchParam.form_id,
            start_date: params.start_date ?? searchParam.start_date,
            end_date: params.end_date ?? searchParam.end_date,
        } );

        if ( entries ) {
            setCf7entries( entries.entries );
            setTotalEntries( entries.total );
        }

        if ( isInitial ) {
            setLoading( false );
        }
    };

    const fetchFormsList = async () => {
        const cf7forms = await getAllCF7Forms();

        if ( cf7forms ) {
            setForms( cf7forms );
        }
    };

    useEffect( () => {
        if ( view !== 'settings' ) {
            fetchEntries( true );
        }

        fetchFormsList();

        highlightCf7EntriesSubmenu();
    }, [ view ] );

    const handleExportCsv = async ( entryIds = [] ) => {
        const ids = Array.isArray( entryIds )
            ? entryIds
            : [];
        setIsExporting( true );
        const exported = await exportCF7Entries( {
            entryIds: ids,
            form_id: searchParam.form_id || 0,
            search: searchParam.search || '',
            start_date: searchParam.start_date || '',
            end_date: searchParam.end_date || '',
        } );
        setIsExporting( false );

        if ( exported ) {
            toast.success( __( 'Export ready.', 'contact-form-7-honeypot' ) );
        } else {
            toast.error( __( 'Export failed.', 'contact-form-7-honeypot' ) );
        }
    };

    let handleViewButton = ( e, data ) => {
        e.preventDefault();
        setShowDetails( true );
        setEntryData( data );
    };
    let handleDeleteButton = ( e, id ) => {
        e.preventDefault();

        if ( ! confirm( __( 'Are you sure you want to delete this entry?', 'contact-form-7-honeypot' ) ) ) {
            return;
        }

        deleteCF7Entries( [ id ] )
            .then( ( response ) => {
                if ( response ) {
                    toast.success( __( 'Entry deleted successfully', 'contact-form-7-honeypot' ) );

                    const newEntries = cf7entries.filter( entry => entry.id !== id );
                    if ( ! newEntries.length ) {
                        fetchEntries();
                    } else {
                        setCf7entries( newEntries );
                    }
                } else {
                    toast.error( __( 'Failed to delete entry', 'contact-form-7-honeypot' ) );
                }
            } )
            .catch( ( error ) => {
                toast.error( __( 'An error occurred while deleting the entry', 'contact-form-7-honeypot' ) );
            } );
    }

    let checkAllEntries = ( e ) => {
        const checkboxes = document.querySelectorAll( '.cf7apps-entry-checkbox' );
        checkboxes.forEach( checkbox => {
            checkbox.checked = e.target.checked;
        } );
    }

    let handleBulkAction = ( action, entries ) => {
        if ( 'null' === action ) {
            toast.error( __( 'Please select an action', 'contact-form-7-honeypot' ) );
            return;
        }

        if ( 'export_csv' === action ) {
            handleExportCsv(
                entries.map( ( id ) => parseInt( id, 10 ) ).filter( ( id ) => id > 0 )
            );
            return;
        }

        if ( 'delete' === action ) {
            if ( ! confirm( __( 'Are you sure you want to delete the selected entries?', 'contact-form-7-honeypot' ) ) ) {
                return;
            }

            deleteCF7Entries( entries )
                .then( ( response ) => {
                    if ( response ) {
                        toast.success( __( 'Entries deleted successfully', 'contact-form-7-honeypot' ) );

                        const newEntries = cf7entries.filter( entry => ! entries.includes( entry.id ) );
                        if ( ! newEntries.length ) {
                            fetchEntries();
                        } else {
                            setCf7entries( newEntries );
                        }

                    } else {
                        toast.error( __( 'Failed to delete entries', 'contact-form-7-honeypot' ) );
                    }
                } )
                .catch( ( error ) => {
                    toast.error( __( 'An error occurred while deleting entries', 'contact-form-7-honeypot' ) );
                } );
        }


    }

    let handleSearchFrom = ( type, value ) => {
        const nextSearchParam = { ...searchParam };

        if ( 'form' === type ) {
            nextSearchParam.form_id = value;
        }

        if ( 'text' === type ) {
            nextSearchParam.search = value;
        }

        if ( 'daterange' === type ) {
            setDateRange( value );
            nextSearchParam.start_date = value.startDate.toISOString().split('T')[0];
            nextSearchParam.end_date   = value.endDate.toISOString().split('T')[0];
        }

        setSearchParam( nextSearchParam );

        const entryParams = {
            page: currentPage,
            perPage: 10,
            search: nextSearchParam.search,
            form_id: nextSearchParam.form_id,
            start_date: nextSearchParam.start_date,
            end_date: nextSearchParam.end_date,
        };

        getCF7Entries( entryParams ).then( ( entries ) => {
            setCf7entries( entries.entries );
            setTotalEntries( entries.total );
        } );
    };

    let handleDateRangeSelect = ( e ) => {
        handleSearchFrom( 'daterange', e.selection );
        var start_date = new Date( e.selection.startDate );
        var end_date   = new Date( e.selection.endDate );
        start_date = start_date.toLocaleString( 'en-US', { month: 'short', day: 'numeric', year: 'numeric' } );
        end_date   = end_date.toLocaleString( 'en-US', { month: 'short', day: 'numeric', year: 'numeric' } );
        setSelectedDate( start_date + ' - ' + end_date );
    }

    const CF7AppsPagination = ( { totalEntries } ) => {
        let pages = Math.ceil( totalEntries / 10 );
        // if pages = NaN or 0 or 1 then return null
        if ( ! pages || pages === 1 ) {
            pages = 1;
        }

        const handlePageClick = ( page ) => {
            getCF7Entries( {
                page: page,
                perPage: 10,
                search: searchParam.search,
                form_id: searchParam.form_id,
                start_date: searchParam.start_date,
                end_date: searchParam.end_date
            } ).then( ( entries ) => {
                setCurrentPage(page);
                setCf7entries( entries.entries );
            } );
        }

        const paginationItems = [];

        if ( totalEntries ) {
            if ( pages <= 5 ) {
                for ( let i = 1; i <= pages; i++ ) {
                    paginationItems.push(
                        <Button
                            key={ i }
                            className={ currentPage === i ? 'cf7apps-btn tertiary-secondary' : '' }
                            onClick={ () => handlePageClick( i ) }
                        >{ i }</Button>
                    );
                }
            } else {
                paginationItems.push(
                    <Button
                        key={ 1 }
                        className={ currentPage === 1 ? 'cf7apps-btn tertiary-secondary' : '' }
                        onClick={ () => handlePageClick( 1 ) }
                    >1</Button>
                );

                if ( currentPage > 3 ) {
                    paginationItems.push(
                        <Button key={ 'start-ellipsis' }>...</Button>
                    );
                }

                for ( let i = Math.max(2, currentPage - 1 ); i <= Math.min( pages -1, currentPage + 1 ); i++ ) {
                    paginationItems.push(
                        <Button
                            key={ i }
                            className={ currentPage === i ? 'cf7apps-btn tertiary-secondary' : '' }
                            onClick={ () => handlePageClick( i ) }
                        >{ i }</Button>
                    );
                }

                if ( currentPage < pages - 2 ) {
                    paginationItems.push(
                        <Button key={ 'end-ellipsis' } disabled>...</Button>
                    );
                }

                paginationItems.push(
                    <Button
                        key={ pages }
                        className={ currentPage === pages ? 'cf7apps-btn tertiary-secondary' : '' }
                        onClick={ () => handlePageClick( pages ) }
                    >{ pages }</Button>
                );
            }
        }

        return (
            <div className={ 'cf7apps-entries-pagination' }>
                <Button
                    className={ 'cf7apps-btn tertiary-secondary' }
                    disabled={ currentPage === 1 }
                    onClick={ () => handlePageClick( currentPage - 1 ) }
                >&lt;</Button>

                { paginationItems }

                <Button
                    className={ 'cf7apps-btn tertiary-secondary' }
                    disabled={ currentPage === pages }
                    onClick={ () => handlePageClick( currentPage + 1 ) }
                >&gt;</Button>
            </div>
        );
    };

    return (
        ! loading ?
                <div className={ 'cf7apps-template-cf7-entries' }>
                    { view !== 'table' && ( () => {
                        const EntriesProPanel = getTemplate( 'cf7EntriesProPanel' );
                        if ( ! EntriesProPanel ) {
                            return null;
                        }
                        const formSelectOptions = { all: __( 'All Forms', 'contact-form-7-honeypot' ) };
                        Object.entries( forms ).filter( ( [ key ] ) => key !== '0' ).forEach( ( [ value, label ] ) => {
                            formSelectOptions[ value ] = label;
                        } );
                        return (
                            <EntriesProPanel
                                formSelectOptions={ formSelectOptions }
                                searchParam={ searchParam }
                            />
                        );
                    } )() }


                    {
                        view !== 'settings' &&
                        showDetails && entryData && (
                            <CF7AppsPopup title={ __( 'Email Details', 'contact-form-7-honeypot' ) } onClose={ () => setShowDetails( false ) }>
                                <p className={ 'cf7apps-entry-date' }>
                                    <CalendarMonthOutlined style={ { marginBottom: '-2px', marinRight: '5px', } } fontSize={ '14px' } />
                                    { entryData.date_time }
                                </p>

                                <div className="cf7apps-template-cf7-entries">
                                    <table width={ '100%' }>
                                        <thead>
                                        <tr>
                                            <th style={ { textAlign: 'left' } }>{ __( 'Fields', 'contact-form-7-honeypot' ) }</th>
                                            <th style={ { textAlign: 'left' } }>{ __( 'Values', 'contact-form-7-honeypot' ) }</th>
                                        </tr>
                                        </thead>

                                        <tbody>
                                        {
                                            entryData.data && Object.keys( entryData.data ).length > 0 ? (
                                                Object.keys( entryData.data ).map( ( key ) => {
                                                    return (
                                                        <tr key={ key }>
                                                            <td style={ { textAlign: 'left' } }>{ key }</td>
                                                            <td style={ { textAlign: 'left' } }>{ entryData.data[ key ] }</td>
                                                        </tr>
                                                    );
                                                } )
                                            ) : (
                                                <tr>
                                                    <td colSpan={ '2' }>{ __( 'No data found.', 'contact-form-7-honeypot' ) }</td>
                                                </tr>
                                            )
                                        }
                                        </tbody>
                                    </table>
                                </div>
                            </CF7AppsPopup>
                        )
                    }

                    { view !== 'settings' && (
                    <>
                    <div className={ 'cf7apps-entries-toolbar cf7apps-table-nav cf7apps-nav-header' }>

                        <div className={ 'cf7apps-entries-toolbar__left cf7apps-bulk-action cf7apps-left' }>

                            <div className="cf7apps-entries-toolbar__field">
                            <CF7AppsSelectField
                                className={ 'cf7apps-bulk-action-select-field inline-select' }
                                variant="app"
                                selected={ bulkAction }
                                onChange={ ( e ) => setBulkAction( e.target.value ) }
                                options={ {
                                    'null'   : __( 'Bulk Actions' ),
                                    'export_csv' : __( 'Export CSV', 'contact-form-7-honeypot' ),
                                    'delete' : __( 'Delete', 'contact-form-7-honeypot' ),
                                } }
                            />
                            </div>

                            <Button
                                className={ 'cf7apps-btn tertiary-primary cf7apps-bulk-action-field cf7apps-entries-toolbar__apply' }
                                onClick={ () => {
                                    const selectedEntries = document.querySelectorAll( '.cf7apps-entry-checkbox:checked' );
                                    if ( selectedEntries.length === 0 ) {
                                        toast.error( __( 'Please select at least one entry', 'contact-form-7-honeypot' ) );
                                        return;
                                    }

                                    let entries = [];
                                    selectedEntries.forEach( entry => {
                                        entries.push( entry.value );
                                    } );

                                    const action = bulkAction;
                                    handleBulkAction( action, entries );
                                    setBulkAction( 'null' );
                                } }
                            >{ __( 'Apply', 'contact-form-7-honeypot' ) }</Button>

                        </div>

                        <div className={ 'cf7apps-entries-toolbar__right cf7apps-right cf7apps-filter' }>
                            <div className="cf7apps-entries-toolbar__field">
                            <CF7AppsSelectField
                                className={ 'cf7apps-filter-select-field inline-select' }
                                variant="app"
                                selected={ searchParam.form_id }
                                options={ forms }
                                onChange={ e => handleSearchFrom( 'form', e.target.value ) }
                            />
                            </div>

                            <div className="cf7apps-entries-toolbar__field">
                            <CF7AppsTextField
                                className={ 'cf7apps-filter-text-field' }
                                placeholder={ __( 'Search', 'contact-form-7-honeypot' ) }
                                variant="app"
                                onChange={ ( e ) => handleSearchFrom( 'text', e.target.value ) }
                            />
                            </div>

                            <div className="cf7apps-entries-toolbar__field cf7apps-entries-toolbar__field--calendar">
                            <CF7AppsCalendar
                                selectedDate={ selectedDate }
                                selection={ [ dateRange ] }
                                onSelect={ handleDateRangeSelect }
                                placeHolder={ __( 'Select Date Range', 'contact-form-7-honeypot' ) }
                            />
                            </div>

                            <Button
                                className={ 'cf7apps-btn tertiary-primary cf7apps-entries-toolbar__export' }
                                onClick={ () => handleExportCsv() }
                                disabled={ isExporting }
                            >
                                { isExporting
                                    ? __( 'Exporting...', 'contact-form-7-honeypot' )
                                    : __( 'Export CSV', 'contact-form-7-honeypot' ) }
                            </Button>

                            <Button
                                onClick={ () => {
                                    setSearchParam( { form_id: 0, search: '' } );
                                    setBulkAction( 'null' );
                                    setSelectedDate( '' );
                                    document.querySelector( '.cf7apps-filter-text-field' ).value = '';
                                    setDateRange( {
                                        startDate: new Date(),
                                        endDate: new Date(),
                                        key: 'selection',
                                    } );
                                    getCF7Entries( { page: currentPage, perPage: 10 } )
                                        .then( ( entries ) => {
                                            setCf7entries( entries.entries );
                                            setTotalEntries( entries.total );
                                        } );
                                } }
                                className={ 'cf7apps-btn tertiary-secondary cf7apps-entries-toolbar__clear' }
                            >{ __( 'Clear Filter', 'contact-form-7-honeypot' ) }</Button>


                        </div>

                    </div>

                    <table className="cf7apps-entries-table" width="100%">
                        <thead>
                        <tr>
                            <th>
                                <input
                                    type={ 'checkbox' }
                                    onChange={ checkAllEntries }
                                />
                            </th>
                            <th>{ __( 'Form Name', 'contact-form-7-honeypot' ) }</th>
                            <th>{ __( 'Email', 'contact-form-7-honeypot' ) }</th>
                            <th>{ __( 'Date & Time', 'contact-form-7-honeypot' ) }</th>
                            <th>{ __( 'Action', 'contact-form-7-honeypot' ) }</th>
                        </tr>
                        </thead>

                        <tbody>
                        {
                            cf7entries && cf7entries.length > 0 ? (
                                <>
                                    { cf7entries.map( ( entry ) => {
                                        return (
                                            <tr key={ entry.id }>
                                                <td>
                                                    <input className={ 'cf7apps-entry-checkbox' } value={ entry.id } type={ 'checkbox' } />
                                                </td>
                                                <td>{ entry.form_name }</td>
                                                <td>{ entry.email }</td>
                                                <td>{ entry.date_time }</td>
                                                <td>
                                                    <div className="cf7apps-entries-row-actions">
                                                        <button
                                                            type="button"
                                                            className="cf7apps-entries-row-action cf7apps-entries-row-action--view"
                                                            onClick={ e => handleViewButton( e, entry ) }
                                                        >
                                                            { __( 'View', 'contact-form-7-honeypot' ) }
                                                        </button>
                                                        <button
                                                            type="button"
                                                            className="cf7apps-entries-row-action cf7apps-entries-row-action--delete"
                                                            onClick={ e => handleDeleteButton( e, entry.id ) }
                                                        >
                                                            { __( 'Delete', 'contact-form-7-honeypot' ) }
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                        );
                                    } ) }
                                </>
                            ) : (
                                <tr>
                                    <td colSpan={ 5 }>{ __( 'No records found.', 'contact-form-7-honeypot' ) }</td>
                                </tr>
                            )
                        }
                        </tbody>
                    </table>

                    <div className={ 'cf7apps-table-nav cf7apps-nav-footer' }>

                        <div className="cf7apps-left">
                            <p className="cf7apps-datatable-count">
                                { __( 'Showing', 'contact-form-7-honeypot' ) } <b>{ cf7entries ? cf7entries.length : 0 }</b> { __( 'of', 'contact-form-7-honeypot' ) } <b>{ totalEntries }</b> { __( 'entries', 'contact-form-7-honeypot' ) }
                            </p>
                        </div>
                        <div className="cf7apps-right">
                            <CF7AppsPagination
                                totalEntries={ totalEntries }
                            />
                        </div>

                    </div>
                    </>
                    ) }
                </div>
            :
            <>
                <CF7AppsSkeletonLoader count={ 1 } height={ 38 } />
                <CF7AppsSkeletonLoader count={ 2 } height={ 57 } />
            </>
    );
}

const Cf7Entries = ( props ) => {
    if ( props?.tabKey === 'payment_logs' ) {
        const PaymentLogs = getTemplate( 'cf7PaymentLogs' );
        return PaymentLogs ? <PaymentLogs { ...props } /> : null;
    }

    return <Cf7EntriesCore { ...props } />;
};

export default Cf7Entries;