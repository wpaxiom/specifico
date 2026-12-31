/* global specificoAdminSettings */
import React, { useState, useEffect, useRef } from 'react';
import { __, _n, sprintf } from '@wordpress/i18n';
import Api from "./../Utilites/Api";
import Switch from "../components/Switch";
import IndeterminateCheckbox from "../components/IndeterminateCheckbox";

import {
    useReactTable,
    getCoreRowModel,
    flexRender,
} from '@tanstack/react-table'
import TableSearch from "../components/TableSearch";
import DropdownButton from "../components/DropdownButton";
import MultiSelect from "../components/MultiSelect";
import Logo from "../components/Icons/Logo";
import TableFooter from "../components/TableFooter";
import TableHeader from "../components/TableHeader";
import Rotate from "../components/Icons/Rotate";
import DeleteProgress from "../components/DeleteProgress";
import { SortHandle, moveItem, useSortable } from "../components/Sortable";
import { useToast } from "../components/Toast";
import { useConfirm, useLeaveWarning, discardChanges } from "../components/Confirm";

// Shared design tokens for the redesigned admin.
const CARD = "bg-white border border-[#ECECF3] rounded-2xl shadow-[0_1px_2px_rgba(20,20,45,0.04),0_18px_40px_-24px_rgba(30,28,80,0.18)]";
const SPEC_GRID = "46px 104px minmax(150px,1fr) 120px 250px 50px";
const FIELD = "w-full !h-[38px] !min-h-[38px] box-border !border !border-[#E7E7EF] !rounded-[10px] !bg-white !px-[14px] !py-0 !m-0 font-medium !text-[14px] !text-[#23232E] !shadow-none !outline-none focus:!border-[#6B66F7] focus:!shadow-[0_0_0_3px_rgba(107,102,247,0.16)] focus:!ring-0";

// Keep group pills on a single line: collapse names longer than two words to
// "first … last" so a long title can't wrap the row onto two lines.
const formatGroupName = ( name ) => {
    const words = String( name ).trim().split( /\s+/ );
    if ( words.length <= 2 ) {
        return name;
    }
    return `${ words[0] } … ${ words[ words.length - 1 ] }`;
};

const columns = [
    {
        id: 'checkbox',
        header: ({ table }) => (
            <IndeterminateCheckbox
                {...{
                    checked: table.getIsAllPageRowsSelected(),
                    indeterminate: table.getIsSomePageRowsSelected(),
                    onChange: table.getToggleAllPageRowsSelectedHandler(),
                }}
            />
        ),
        cell: ({ row }) => (
            <IndeterminateCheckbox
                {...{
                    checked: row.getIsSelected(),
                    disabled: !row.getCanSelect(),
                    indeterminate: row.getIsSomeSelected(),
                    onChange: row.getToggleSelectedHandler(),
                }}
            />
        ),
    },
    {
        accessorKey: 'id',
        header: () => __( 'ID', 'specifico' ),
        cell: info => <span className="font-mono font-semibold text-[13px] text-[#A2A2B4]">{info.getValue()}</span>,
        footer: props => props.column.id,
    },
    {
        accessorKey: 'name',
        header: () => __( 'Name', 'specifico' ),
        cell: info => <span className="text-[#23232E] font-bold">{info.getValue()}</span>,
        footer: props => props.column.id,
    },
    {
        accessorKey: 'status',
        header: () => __( 'Status', 'specifico' ),
        footer: props => props.column.id,
        cell: ( info ) => (
            info.getValue() ? (
                <span className="inline-flex items-center gap-[7px] text-[#12A789] font-bold text-[13px]">
                    <span className="w-[7px] h-[7px] rounded-full bg-[#16B391]" />{ __( 'Active', 'specifico' ) }
                </span>
            ) : (
                <span className="inline-flex items-center gap-[7px] text-[#D9483B] font-bold text-[13px]">
                    <span className="w-[7px] h-[7px] rounded-full bg-[#E74C3C]" />{ __( 'Inactive', 'specifico' ) }
                </span>
            )
        )
    },
    {
        id: 'groups',
        header: () => __( 'Groups', 'specifico' ),
        accessorKey: 'groups',
        footer: props => props.column.id,
        cell: (info) => {
            const groups = info.getValue();
            const initGroups = groups.slice(0, 2);
            const remainGroups = groups.length - 2;

            return (
                <div className="flex gap-1.5 flex-wrap">
                    {initGroups.map((item, index) => (
                        <span key={index} title={item} className="px-[11px] py-1 rounded-lg bg-[#F2F2F7] text-[#54546A] text-[12.5px] font-semibold whitespace-nowrap">
                            {formatGroupName(item)}
                        </span>
                    ))}
                    {remainGroups > 0 && (
                        <span className="px-[11px] py-1 rounded-lg bg-[#EDEBFF] text-[#6B66F7] text-[12.5px] font-bold">
                            +{remainGroups}
                        </span>
                    )}
                </div>
            );
        },
    }
]

// The table's groups in display order. Products keep the values they saved for
// a group when it moves: the server matches groups on save.
const GroupOrder = ( { groups, onChange } ) => {
    const { rowProps, handleProps } = useSortable( ( from, to ) => onChange( moveItem( groups, from, to ) ) );

    if ( ! groups.length ) {
        return null;
    }

    return (
        <div className="flex flex-col gap-1.5">
            { groups.map( ( group, index ) => (
                <div key={ group.value } { ...rowProps( index ) } className="flex items-center gap-2 pl-1.5 pr-2 py-1 bg-white border border-[#EFEFF4] rounded-[10px]">
                    <SortHandle { ...handleProps( index, groups.length ) } label={
                        /* translators: %s: group name. */
                        sprintf( __( 'Move %s', 'specifico' ), group.label )
                    } />
                    <span className="w-5 font-mono font-semibold text-[12px] text-[#A2A2B4]">{ index + 1 }</span>
                    <span className="flex-1 font-bold text-[13.5px] text-[#23232E]">{ group.label }</span>
                    <button type="button" onClick={ () => onChange( groups.filter( ( _, i ) => i !== index ) ) } aria-label={
                        /* translators: %s: group name. */
                        sprintf( __( 'Remove %s', 'specifico' ), group.label )
                    } className="inline-flex items-center justify-center w-7 h-7 bg-[#F5F5F9] rounded-lg hover:bg-[#EFE9E9] transition-colors">
                        <svg width="12" height="12" viewBox="0 0 12 12" fill="none"><path d="M3 3l6 6M9 3l-6 6" stroke="#B4B4C2" strokeWidth="1.6" strokeLinecap="round"/></svg>
                    </button>
                </div>
            ) ) }
        </div>
    );
};

const SpecTable = () => {
    const [data, setData] = useState([]);

    const [ title, setTitle ] = useState('');
    const [ status, setStatus ] = useState( true );
    const [ options, setOptions ] = useState([]);
    const [ selectedGroup, setSelectedGroup ] = useState([]);
    const [ editingId, setEditingId ] = useState(null);
    const [ showForm, setShowForm ] = useState(false);

    const [ isLoading, setIsLoading ] = useState( false );
    const [ deleteProgress, setDeleteProgress ] = useState( null );
    const [ isSaving, setIsSaving ] = useState( false );
    // The table opened for editing, and the group picker's options, load on
    // their own flags, so neither blanks the list or the editor for the other.
    const [ isLoadingTable, setIsLoadingTable ] = useState( false );
    const [ isLoadingOptions, setIsLoadingOptions ] = useState( true );
    // Set by a save, so closing the editor refreshes the list behind it.
    const savedRef = useRef( false );
    const [ toast, showToast ] = useToast();
    const [ dialog, confirm ] = useConfirm();

    // The editor's content as last loaded or saved; anything else is unsaved.
    const editorState = ( t, st, groups ) => JSON.stringify( { t, st: !! st, groups } );
    const [ baseline, setBaseline ] = useState( '' );

    const [ tableCounts, setTableCounts ] = useState( parseInt( specificoAdminSettings.tables ) );
    const [ total, setTotal ] = useState( 0 );

    const [ search, setSearch ] = useState( '' );
    const [ debouncedSearch, setDebouncedSearch ] = useState( '' );

    const PAGE_SIZE_KEY = 'specifico_spec_page_size';
    const getInitialPageSize = () => {
        const stored = parseInt( localStorage.getItem( PAGE_SIZE_KEY ), 10 );
        return [ 10, 25, 50, 100, 200, 500 ].includes( stored ) ? stored : 10;
    };
    const [ pagination, setPagination ] = useState( { pageIndex: 0, pageSize: getInitialPageSize() } );

    useEffect(() => {
        localStorage.setItem( PAGE_SIZE_KEY, String( pagination.pageSize ) );
    }, [ pagination.pageSize ]);

    const table = useReactTable({
        data,
        columns,
        state: { pagination },
        onPaginationChange: setPagination,
        manualPagination: true,
        rowCount: total,
        getCoreRowModel: getCoreRowModel(),
        getRowId: row => row.id
    });

    // Debounce the search box before hitting the server, and snap back to the
    // first page whenever the term changes.
    useEffect(() => {
        const timer = setTimeout(() => {
            setDebouncedSearch( search );
            setPagination( prev => prev.pageIndex === 0 ? prev : { ...prev, pageIndex: 0 } );
        }, 400);
        return () => clearTimeout( timer );
    }, [ search ]);

    // Server-side pagination: refetch whenever the page, page size, or the
    // (debounced) search term changes.
    useEffect(() => {
        fetchData();
    }, [ pagination.pageIndex, pagination.pageSize, debouncedSearch ]);

    useEffect(() => {
        fetchGroupsSelect();
    }, []);

    const isDirty = showForm && editorState( title, status, selectedGroup ) !== baseline;
    useLeaveWarning( isDirty );

    const resetForm = () => {
        setTitle('');
        setStatus(true);
        setSelectedGroup([]);
        setEditingId(null);
        setBaseline( editorState( '', true, [] ) );
    };

    const handleOpenAddPanel = () => {
        resetForm();
        setShowForm(true);
    };

    const handleEditClick = async (postId) => {
        setEditingId(postId);
        setShowForm(true);
        setIsLoadingTable(true);
        try {
            const response = await Api.get(`/specifico/v1/specification/${postId}`);
            const groups = Array.isArray(response.data.groups) ? response.data.groups : [];
            setTitle(response.data.name);
            setStatus(response.data.status);
            setSelectedGroup(groups);
            setBaseline( editorState( response.data.name, response.data.status, groups ) );
        } catch (error) {
            // An empty editor saved over the table would drop its groups, so leave it.
            console.error('Error fetching specification:', error);
            showToast( __( 'The table could not be loaded. Please try again.', 'specifico' ), 'error' );
            resetForm();
            setShowForm(false);
        } finally {
            setIsLoadingTable(false);
        }
    };

    // The editor stays open after a save, like a post editor, and a toast
    // confirms it. Close goes back to the list.
    const handleSave = async () => {
        if ( ! title.trim() || isSaving ) return;
        setIsSaving( true );
        try {
            const id = await savePost();
            setEditingId( id );
            setBaseline( editorState( title, status, selectedGroup ) );
            savedRef.current = true;
            showToast( editingId ? __( 'Table updated.', 'specifico' ) : __( 'Table saved.', 'specifico' ) );
        } catch ( error ) {
            console.error( 'Error saving specification:', error );
            showToast( __( 'The table could not be saved. Please try again.', 'specifico' ), 'error' );
        } finally {
            setIsSaving( false );
        }
    };

    const handleClose = async () => {
        if ( isDirty && ! await confirm( discardChanges( __( 'Your changes to this table have not been saved.', 'specifico' ) ) ) ) {
            return;
        }
        resetForm();
        setShowForm(false);
        if ( savedRef.current ) {
            savedRef.current = false;
            fetchData();
        }
    };

    const fetchData = async () => {
        try {
            setIsLoading( true );
            const response = await Api.get('/specifico/v1/specification', {
                params: {
                    page: pagination.pageIndex + 1,
                    per_page: pagination.pageSize,
                    search: debouncedSearch || undefined,
                }
            });
            const rows = Array.isArray( response.data.rows ) ? response.data.rows : [];
            const totalRows = parseInt( response.data.total, 10 ) || 0;
            setData( rows );
            setTotal( totalRows );
            // Without an active search the server total is the authoritative
            // overall count, so keep the empty-state gate in sync with it.
            if ( ! debouncedSearch ) {
                setTableCounts( totalRows );
            }
            // If a deletion emptied the current page, step back to the last
            // page that still has rows.
            const lastPage = Math.max( Math.ceil( totalRows / pagination.pageSize ) - 1, 0 );
            if ( totalRows > 0 && rows.length === 0 && pagination.pageIndex > lastPage ) {
                setPagination( prev => ({ ...prev, pageIndex: lastPage }) );
            }
        } catch (error) {
            console.error('Error fetching specifications:', error);
            showToast( __( 'The tables could not be loaded. Please reload the page.', 'specifico' ), 'error' );
        } finally {
            setIsLoading( false );
        }
    };

    // Create or update the table; resolves to its ID, throws when the save fails.
    const savePost = async () => {
        const body = {
            title,
            meta: {
                _specifico_status: status,
                _specifico_groups: selectedGroup,
            },
        };
        if ( editingId ) {
            await Api.put( `/specifico/v1/specification/${ editingId }`, body );
            return editingId;
        }
        const response = await Api.post( '/specifico/v1/specification', { ...body, status: 'publish' } );
        const id = parseInt( response.data, 10 );
        if ( ! id ) {
            throw new Error( 'No table ID in the response' );
        }
        return id;
    };

    const deletePost = async (postId) => {
        const name = data.find( ( row ) => String( row.id ) === String( postId ) )?.name || '';
        const ok = await confirm( {
            /* translators: %s: table name. */
            title: sprintf( __( 'Delete "%s"?', 'specifico' ), name ),
            message: __( 'This permanently deletes the table and cannot be undone.', 'specifico' ),
            confirmLabel: __( 'Delete table', 'specifico' ),
            danger: true,
        } );
        if ( ! ok ) return;
        try {
            setIsLoading( true );
            await Api.delete(`/specifico/v1/specification/${postId}`);
            /* translators: %s: table name. */
            showToast( sprintf( __( '"%s" deleted.', 'specifico' ), name ) );
            await fetchData();
        } catch (error) {
            console.error('Error deleting specification:', error);
            showToast( __( 'The table could not be deleted. Please try again.', 'specifico' ), 'error' );
        } finally {
            setIsLoading( false );
        }
    };

    const deletePosts = async (posts) => {
        if ( ! posts || ! posts.length ) return;

        const total = posts.length;
        const ok = await confirm( {
            /* translators: %d: number of tables. */
            title: sprintf( _n( 'Delete %d table?', 'Delete %d tables?', total, 'specifico' ), total ),
            message: __( 'This permanently deletes the selected tables and cannot be undone.', 'specifico' ),
            confirmLabel: __( 'Delete', 'specifico' ),
            danger: true,
        } );
        if ( ! ok ) return;

        let done = 0;
        let failed = 0;
        setDeleteProgress( { total, done } );

        // Bring the progress card into view at the top of the page.
        window.scrollTo( { top: 0, behavior: 'smooth' } );

        // Bounded concurrency: process a few deletes at a time instead of firing
        // all of them at once, so large bulk deletes don't overwhelm the server
        // and we can report progress as each one finishes.
        const queue = [ ...posts ];
        const concurrency = Math.min( 5, total );
        const worker = async () => {
            while ( queue.length ) {
                const postId = queue.shift();
                try {
                    await Api.delete(`/specifico/v1/specification/${postId}`);
                } catch (error) {
                    console.error('Error deleting specification:', postId, error);
                    failed++;
                }
                done++;
                setDeleteProgress( { total, done } );
            }
        };

        try {
            await Promise.all( Array.from( { length: concurrency }, worker ) );
            table.resetRowSelection();
            await fetchData();
        } catch (error) {
            console.error('Error deleting specifications:', error);
        } finally {
            setDeleteProgress( null );
        }

        const deleted = total - failed;
        if ( failed ) {
            /* translators: 1: number of tables deleted, 2: number selected. */
            showToast( sprintf( __( '%1$d of %2$d tables deleted. The others could not be deleted; please try again.', 'specifico' ), deleted, total ), 'error' );
        } else {
            /* translators: %d: number of tables. */
            showToast( sprintf( _n( '%d table deleted.', '%d tables deleted.', deleted, 'specifico' ), deleted ) );
        }
    };

    const fetchGroupsSelect = async () => {
        try {
            setIsLoadingOptions( true );
            const response = await Api.get('/specifico/v1/groups/select');
            setOptions( response.data );
        } catch (error) {
            console.error('Error fetching groups select:', error);
            showToast( __( 'The group list could not be loaded. Please reload the page.', 'specifico' ), 'error' );
        } finally {
            setIsLoadingOptions( false );
        }
    };

    let saveLabel = <><span className="text-[18px] leading-none -mt-px">+</span> { __( 'Save Specification', 'specifico' ) }</>;
    if ( isSaving ) {
        saveLabel = editingId ? __( 'Updating…', 'specifico' ) : __( 'Saving…', 'specifico' );
    } else if ( editingId ) {
        saveLabel = <><Rotate /> { __( 'Update Specification', 'specifico' ) }</>;
    }

    const primaryBtn = "whitespace-nowrap inline-flex items-center gap-[7px] h-[38px] px-[18px] bg-[#6B66F7] text-white border-none rounded-[11px] font-bold text-[13.5px] cursor-pointer shadow-[0_5px_14px_-4px_rgba(107,102,247,0.55)] hover:bg-[#5a55e8] disabled:opacity-50 disabled:cursor-not-allowed transition-colors";
    const secondaryBtn = "whitespace-nowrap inline-flex items-center gap-[7px] h-[38px] px-[18px] bg-white border border-[#E7E7EF] rounded-[11px] text-[#54546A] font-bold text-[13.5px] cursor-pointer hover:bg-[#F5F5F9] transition-colors";

    return (
        <div className="font-['Nunito'] text-sm mt-5 mr-5 relative text-[#54546A]">
            {/* page header card */}
            <div className={`${CARD} flex items-center justify-between gap-4 px-6 py-[18px] mb-5`}>
                <div className="flex items-center gap-[15px]">
                    <span className="w-10 [&_svg]:w-10 [&_svg]:h-auto block"><Logo /></span>
                    <div>
                        <div className="font-extrabold text-[19px] text-[#23232E] tracking-[-0.2px]">{ __( 'Specification Tables', 'specifico' ) }</div>
                        <div className="font-medium text-[13px] text-[#9A9AAE] mt-0.5">{ __( 'Here are your specification tables. You can edit or delete them.', 'specifico' ) }</div>
                    </div>
                </div>
                <div className="flex-none flex gap-2.5">
                    { showForm ?
                        <>
                            <button type="button" onClick={handleClose} className={secondaryBtn}>{ __( 'Close', 'specifico' ) }</button>
                            <button type="button" disabled={!title.trim() || isSaving || isLoadingTable} className={primaryBtn} onClick={handleSave}>
                                { saveLabel }
                            </button>
                        </>
                        :
                        <button onClick={handleOpenAddPanel} className={primaryBtn}>
                            <span className="text-[18px] leading-none -mt-px">+</span> { __( 'Add Specification', 'specifico' ) }
                        </button>
                    }
                </div>
            </div>

            { ! showForm && (
                <div>
                    { deleteProgress && <DeleteProgress done={deleteProgress.done} total={deleteProgress.total} /> }

                    { tableCounts > 0 ?
                        <div className={`${CARD} overflow-hidden`}>
                            <TableSearch value={search} onChange={setSearch} placeholder={ __( 'Search specifications…', 'specifico' ) } count={total} noun={ __( 'tables', 'specifico' ) } />
                            <TableHeader table={table} template={SPEC_GRID} />
                            <div>
                                { ! isLoading ?
                                    <>
                                        { table.getRowModel().rows.map(row =>
                                            <div className="grid items-center px-[22px] py-[15px] border-b border-[#F3F3F8] font-medium text-[14px] hover:bg-[#FAFAFB]" style={{ gridTemplateColumns: SPEC_GRID }} key={row.id}>
                                                { row.getVisibleCells().map(cell =>
                                                    <span key={cell.id}>{flexRender(cell.column.columnDef.cell, cell.getContext())}</span>
                                                ) }
                                                <span className="text-right">
                                                    <DropdownButton>
                                                        <button onClick={() => handleEditClick(row.id)} className="block w-full text-left px-3 py-2 rounded-lg font-semibold text-[13.5px] text-[#3A3A45] hover:bg-[#F5F5F9] transition-colors">{ __( 'Edit', 'specifico' ) }</button>
                                                        <button type="button" onClick={() => deletePost(row.id)} className="block w-full text-left px-3 py-2 rounded-lg font-semibold text-[13.5px] text-[#dc2626] hover:bg-[#FEF2F2] transition-colors">{ __( 'Delete', 'specifico' ) }</button>
                                                    </DropdownButton>
                                                </span>
                                            </div>
                                        ) }
                                        { total === 0 &&
                                            <div className="px-[22px] py-12 text-center text-[#9A9AAE]">{ __( 'No specifications match your search.', 'specifico' ) }</div>
                                        }
                                    </>
                                    :
                                    [0,1,2,3,4,5].map(k =>
                                        <div className="grid items-center px-[22px] py-[17px] border-b border-[#F3F3F8] gap-3" style={{ gridTemplateColumns: SPEC_GRID }} key={k}>
                                            <span className="w-4 h-4 rounded bg-[#ECEBFF] animate-pulse" />
                                            <span className="w-16 h-[13px] rounded bg-[#ECEBFF] animate-pulse" />
                                            <span className="w-3/5 h-[13px] rounded bg-[#ECEBFF] animate-pulse" />
                                            <span className="w-16 h-[13px] rounded bg-[#ECEBFF] animate-pulse" />
                                            <span className="flex gap-1.5"><span className="w-[62px] h-[22px] rounded-lg bg-[#ECEBFF] animate-pulse" /><span className="w-[62px] h-[22px] rounded-lg bg-[#ECEBFF] animate-pulse" /></span>
                                            <span className="w-6 h-6 rounded-lg bg-[#ECEBFF] animate-pulse justify-self-end" />
                                        </div>
                                    )
                                }
                            </div>
                            <TableFooter table={table} deletePosts={deletePosts} totalRows={total} />
                        </div>
                        :
                        <div className={`${CARD} px-6 py-16 flex flex-col items-center text-center`}>
                            <div className="w-[62px] h-[62px] rounded-2xl bg-[#F2F1FF] flex items-center justify-center mb-[18px]">
                                <svg width="26" height="26" viewBox="0 0 26 26" fill="none"><rect x="4" y="3" width="18" height="20" rx="3" stroke="#6B66F7" strokeWidth="1.8"/><line x1="8" y1="9" x2="18" y2="9" stroke="#6B66F7" strokeWidth="1.8" strokeLinecap="round"/><line x1="8" y1="13" x2="18" y2="13" stroke="#B7B4FF" strokeWidth="1.8" strokeLinecap="round"/><line x1="8" y1="17" x2="14" y2="17" stroke="#B7B4FF" strokeWidth="1.8" strokeLinecap="round"/></svg>
                            </div>
                            <div className="font-extrabold text-[17px] text-[#23232E]">{ __( 'No specification tables yet', 'specifico' ) }</div>
                            <div className="font-medium text-[13.5px] text-[#9A9AAE] mt-1.5 max-w-[380px]">{ __( 'Create your first table to define the specs that appear on your WooCommerce products.', 'specifico' ) }</div>
                            <button onClick={handleOpenAddPanel} className={`${primaryBtn} mt-5`}>
                                <span className="text-[18px] leading-none -mt-px">+</span> { __( 'Add Specification', 'specifico' ) }
                            </button>
                        </div>
                    }
                </div>
            )}

            { showForm && (
                <div className={`${CARD} overflow-hidden`}>
                    <div className="px-6 py-4 border-b border-[#EFEFF4] font-extrabold text-[15px] text-[#23232E]">{ __( 'Specification Table', 'specifico' ) }</div>
                    { isLoadingTable ? (
                        <div aria-busy="true">
                            { [ 'w-full', 'w-[52px]', 'w-full' ].map( ( width, k ) => (
                                <div key={ k } className="grid grid-cols-[200px_1fr] items-center gap-5 px-6 py-5 border-b border-[#F3F3F8] last:border-b-0">
                                    <span className="h-[13px] w-[110px] rounded bg-[#ECEBFF] animate-pulse" />
                                    <span className={ `h-[38px] ${ width } rounded-[10px] bg-[#ECEBFF] animate-pulse` } />
                                </div>
                            ) ) }
                        </div>
                    ) : (
                    <>
                    <div className="grid grid-cols-[200px_1fr] items-center gap-5 px-6 py-5 border-b border-[#F3F3F8]">
                        <label htmlFor="spec-title" className="font-bold text-[13px] text-[#3A3A45]">{ __( 'Table Name', 'specifico' ) }</label>
                        <input id="spec-title" type="text" required value={title} onChange={(e) => setTitle(e.target.value)} placeholder={ __( 'Table Name', 'specifico' ) } className={FIELD} />
                    </div>
                    <div className="grid grid-cols-[200px_1fr] items-center gap-5 px-6 py-5 border-b border-[#F3F3F8]">
                        <div>
                            <div className="font-bold text-[13px] text-[#3A3A45]">{ __( 'Status', 'specifico' ) }</div>
                            <div className="font-medium text-[12px] text-[#9A9AAE] mt-0.5">{ __( 'Active tables render on matching products.', 'specifico' ) }</div>
                        </div>
                        <div><Switch bare id="spec-status" checked={status} onChange={() => setStatus((prev) => !prev)} /></div>
                    </div>
                    <div className="grid grid-cols-[200px_1fr] items-start gap-5 px-6 py-5">
                        <label className="font-bold text-[13px] text-[#3A3A45] pt-2.5">{ __( 'Groups', 'specifico' ) }</label>
                        <div className="flex flex-col gap-2.5">
                            {/* The picker only adds; the list below shows the order and removes. */}
                            <MultiSelect bare id="group-selector" isMulti controlShouldRenderValue={false} backspaceRemovesValue={false} isLoading={isLoadingOptions} placeholder={ isLoadingOptions ? __( 'Loading groups…', 'specifico' ) : __( 'Add group…', 'specifico' ) } value={selectedGroup} onChange={(Groups) => setSelectedGroup(Groups ? [ ...Groups ] : [])} options={options} />
                            <GroupOrder groups={selectedGroup} onChange={setSelectedGroup} />
                        </div>
                    </div>
                    </>
                    ) }
                </div>
            )}
            { toast }
            { dialog }
        </div>
    );
};

export default SpecTable;
