/* global specificoAdminSettings */
import React, { useState, useEffect, useRef } from 'react';
import { __, _n, sprintf } from '@wordpress/i18n';
import Api from "./../Utilites/Api";
import IndeterminateCheckbox from "../components/IndeterminateCheckbox";
import PostMetaRepeater, { groupGridClass, showSourceColumn } from "../components/PostMetaRepeater";
import { moveItem } from "../components/Sortable";
import AttributePicker from "../components/AttributePicker";
import { useToast } from "../components/Toast";
import { useConfirm, useLeaveWarning, discardChanges } from "../components/Confirm";
import {
    useReactTable,
    getCoreRowModel,
    flexRender,
} from '@tanstack/react-table'
import TableSearch from "../components/TableSearch";
import DropdownButton from "../components/DropdownButton";
import Logo from "../components/Icons/Logo"
import TableHeader from "../components/TableHeader";
import TableFooter from "../components/TableFooter";
import Rotate from "../components/Icons/Rotate";
import DeleteProgress from "../components/DeleteProgress";

// Product fields a row can read from, printed by Admin\Menu: WooCommerce
// attributes and product data, and ACF fields when ACF is on.
const SOURCE_FIELDS = Array.isArray( specificoAdminSettings?.sources?.fields ) ? specificoAdminSettings.sources.fields : [];
const HAS_WOOCOMMERCE = !! specificoAdminSettings?.sources?.wc;
const WC_ATTRIBUTES = SOURCE_FIELDS.filter( ( f ) => 'wc_attr' === f.type );

const CARD = "bg-white border border-[#ECECF3] rounded-2xl shadow-[0_1px_2px_rgba(20,20,45,0.04),0_18px_40px_-24px_rgba(30,28,80,0.18)]";
const GROUP_GRID = "46px 120px minmax(150px,1fr) minmax(150px,1fr) 50px";
const FIELD = "w-full !h-[38px] !min-h-[38px] box-border !border !border-[#E7E7EF] !rounded-[10px] !bg-white !px-[14px] !py-0 !m-0 font-medium !text-[14px] !text-[#23232E] !shadow-none !outline-none focus:!border-[#6B66F7] focus:!shadow-[0_0_0_3px_rgba(107,102,247,0.16)] focus:!ring-0";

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
        accessorKey: 'slug',
        header: () => __( 'Slug', 'specifico' ),
        cell: info => <span className="font-mono font-semibold text-[13px] text-[#9A9AAE]">{info.getValue()}</span>,
        footer: props => props.column.id,
    },
]

const GroupsTable = () => {
    const [ data, setData] = useState([]);
    const [ title, setTitle ] = useState('');
    const [attributes, setAttributes] = useState([
        { attributeName: '', attributeValue: '', attributeType: 'text', defaultValue: '' }
    ]);
    const [ isEditing, setIsEditing ] = useState( '' );
    const [ showAttributeSection, setShowAttributeSection] = useState(false);

    const [ groupCounts, setGroupCounts ] = useState( parseInt( specificoAdminSettings.groups ) );
    const [ total, setTotal ] = useState( 0 );

    const [ search, setSearch ] = useState( '' );
    const [ debouncedSearch, setDebouncedSearch ] = useState( '' );

    const [ isLoading, setIsLoading ] = useState( false );
    const [ deleteProgress, setDeleteProgress ] = useState( null );
    const [ isSaving, setIsSaving ] = useState( false );
    // True while the group opened for editing is on its way; the editor shows
    // placeholders instead of an empty form that could be saved over it.
    const [ isLoadingGroup, setIsLoadingGroup ] = useState( false );
    // Set by a save, so closing the editor refreshes the list behind it.
    const savedRef = useRef( false );
    const [ toast, showToast ] = useToast();
    const [ dialog, confirm ] = useConfirm();
    const [ isPicking, setIsPicking ] = useState( false );

    // The editor's content as last loaded or saved; anything else is unsaved.
    const editorState = ( t, attrs ) => JSON.stringify( { t, attrs } );
    const [ baseline, setBaseline ] = useState( '' );
    const isDirty = showAttributeSection && editorState( title, attributes ) !== baseline;
    useLeaveWarning( isDirty );

    const resetForm = () => {
        const blank = [{ attributeName: '', attributeValue: '', attributeType: 'text', defaultValue: '' }];
        setTitle('');
        setAttributes(blank);
        setIsEditing('');
        setBaseline( editorState( '', blank ) );
    };

    const handleOpenAddPanel = () => {
        resetForm();
        setShowAttributeSection(true);
    };

    // The editor stays open after a save, like a post editor, and a toast
    // confirms it. Close goes back to the list.
    const handleSave = async () => {
        if ( ! title.trim() || isSaving ) return;
        const updating = !! isEditing;
        let id;
        setIsSaving( true );
        try {
            id = await savePost();
        } catch ( error ) {
            console.error( 'Error saving group:', error );
            showToast( __( 'The group could not be saved. Please try again.', 'specifico' ), 'error' );
            setIsSaving( false );
            return;
        }
        savedRef.current = true;
        try {
            // Read the group back: rows added here get their IDs from the server,
            // and the next save matches rows by ID to keep product values in place.
            await loadGroup( id );
            setIsEditing( id );
        } catch ( error ) {
            // Without the IDs another save could misplace product values, so
            // leave the editor instead.
            console.error( 'Error reloading group:', error );
            closeEditor();
        } finally {
            // The toast and the button change together, once the save is complete.
            setIsSaving( false );
            showToast( updating ? __( 'Group updated.', 'specifico' ) : __( 'Group saved.', 'specifico' ) );
        }
    };

    const closeEditor = () => {
        resetForm();
        setShowAttributeSection(false);
        if ( savedRef.current ) {
            savedRef.current = false;
            fetchData();
        }
    };

    const handleClose = async () => {
        if ( isDirty && ! await confirm( discardChanges( __( 'Your changes to this group have not been saved.', 'specifico' ) ) ) ) {
            return;
        }
        closeEditor();
    };

    const PAGE_SIZE_KEY = 'specifico_groups_page_size';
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

    const fetchData = async () => {
        try {
            setIsLoading( true );
            const response = await Api.get('/specifico/v1/groups', {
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
                setGroupCounts( totalRows );
            }
            // If a deletion emptied the current page, step back to the last
            // page that still has rows.
            const lastPage = Math.max( Math.ceil( totalRows / pagination.pageSize ) - 1, 0 );
            if ( totalRows > 0 && rows.length === 0 && pagination.pageIndex > lastPage ) {
                setPagination( prev => ({ ...prev, pageIndex: lastPage }) );
            }
        } catch (error) {
            console.error('Error fetching groups:', error);
            showToast( __( 'The groups could not be loaded. Please reload the page.', 'specifico' ), 'error' );
        } finally {
            setIsLoading( false );
        }
    };

    const loadGroup = async ( postId ) => {
        const response = await Api.get(`/specifico/v1/groups/${postId}`);
        setTitle( response.data.name );
        setAttributes( response.data.attr );
        setBaseline( editorState( response.data.name, response.data.attr ) );
    };

    const fetchGroup = async ( postId ) => {
        setIsEditing( postId );
        setShowAttributeSection( true );
        setIsLoadingGroup( true );
        try {
            await loadGroup( postId );
        } catch (error) {
            console.error('Error fetching group:', error);
            showToast( __( 'The group could not be loaded. Please try again.', 'specifico' ), 'error' );
            closeEditor();
        } finally {
            setIsLoadingGroup( false );
        }
    };

    // Create or update the group; resolves to its ID, throws when the save fails.
    const savePost = async () => {
        const body = { title, meta: { _specifico_attr: attributes } };
        if ( isEditing ) {
            await Api.put( `/specifico/v1/groups/${ isEditing }`, body );
            return isEditing;
        }
        const response = await Api.post( '/specifico/v1/groups', { ...body, status: 'publish' } );
        const id = parseInt( response.data, 10 );
        if ( ! id ) {
            throw new Error( 'No group ID in the response' );
        }
        return id;
    };

    const deletePost = async (postId) => {
        const name = data.find( ( row ) => String( row.id ) === String( postId ) )?.name || '';
        const ok = await confirm( {
            /* translators: %s: group name. */
            title: sprintf( __( 'Delete "%s"?', 'specifico' ), name ),
            message: __( 'This permanently deletes the group and cannot be undone.', 'specifico' ),
            confirmLabel: __( 'Delete group', 'specifico' ),
            danger: true,
        } );
        if ( ! ok ) return;
        try {
            setIsLoading( true );
            await Api.delete(`/specifico/v1/groups/${postId}`);
            /* translators: %s: group name. */
            showToast( sprintf( __( '"%s" deleted.', 'specifico' ), name ) );
            fetchData(); // Fetch posts again to update the list
        } catch (error) {
            console.error('Error deleting group:', error);
            showToast( __( 'The group could not be deleted. Please try again.', 'specifico' ), 'error' );
        } finally {
            setIsLoading( false );
        }
    };

    const deletePosts = async (posts) => {
        if ( ! posts || ! posts.length ) return;

        const total = posts.length;
        const ok = await confirm( {
            /* translators: %d: number of groups. */
            title: sprintf( _n( 'Delete %d group?', 'Delete %d groups?', total, 'specifico' ), total ),
            message: __( 'This permanently deletes the selected groups and cannot be undone.', 'specifico' ),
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
                    await Api.delete(`/specifico/v1/groups/${postId}`);
                } catch (error) {
                    console.error('Error deleting group:', postId, error);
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
            console.error('Error deleting groups:', error);
        } finally {
            setDeleteProgress( null );
        }

        const deleted = total - failed;
        if ( failed ) {
            /* translators: 1: number of groups deleted, 2: number selected. */
            showToast( sprintf( __( '%1$d of %2$d groups deleted. The others could not be deleted; please try again.', 'specifico' ), deleted, total ), 'error' );
        } else {
            /* translators: %d: number of groups. */
            showToast( sprintf( _n( '%d group deleted.', '%d groups deleted.', deleted, 'specifico' ), deleted ) );
        }
    };

    const handleAddField = () => {
        setAttributes([...attributes, { attributeName: '', attributeValue: '', attributeType: 'text', defaultValue: '' }]);
    };

    // One linked row per chosen attribute. The blank starter row of a new group
    // makes way for them.
    const handleAddFromAttributes = ( chosen ) => {
        setAttributes( ( prev ) => [
            ...prev.filter( ( a ) => a.id || a.attributeName || a.attributeValue || a.source ),
            ...chosen.map( ( a ) => ( { attributeName: a.name, attributeValue: '', attributeType: 'text', defaultValue: '', source: a.value } ) ),
        ] );
        setIsPicking( false );
    };

    const handleChange = (index, field, value) => {
        const updatedFields = [...attributes];
        updatedFields[index][field] = value;
        setAttributes(updatedFields);
    };

    const handleRemoveField = (index) => {
        const updatedFields = [...attributes];
        updatedFields.splice(index, 1);
        setAttributes(updatedFields);
    };

    // Products keep the values they saved for a row when it moves: the server
    // matches rows by ID on save.
    const handleMoveField = (from, to) => {
        setAttributes((prev) => moveItem(prev, from, to));
    };

    let saveLabel = <><span className="text-[18px] leading-none -mt-px">+</span> { __( 'Save Group', 'specifico' ) }</>;
    if ( isSaving ) {
        saveLabel = isEditing ? __( 'Updating…', 'specifico' ) : __( 'Saving…', 'specifico' );
    } else if ( isEditing ) {
        saveLabel = <><Rotate /> { __( 'Update Group', 'specifico' ) }</>;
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
                        <div className="font-extrabold text-[19px] text-[#23232E] tracking-[-0.2px]">{ __( 'Specification Groups', 'specifico' ) }</div>
                        <div className="font-medium text-[13px] text-[#9A9AAE] mt-0.5">{ __( 'Here are your groups tables. You can edit or delete them.', 'specifico' ) }</div>
                    </div>
                </div>
                <div className="flex-none flex gap-2.5">
                    { showAttributeSection ?
                        <>
                            <button type="button" onClick={handleClose} className={secondaryBtn}>{ __( 'Close', 'specifico' ) }</button>
                            <button type="button" disabled={!title.trim() || isSaving || isLoadingGroup} className={primaryBtn} onClick={handleSave}>
                                { saveLabel }
                            </button>
                        </>
                        :
                        <button onClick={handleOpenAddPanel} className={primaryBtn}>
                            <span className="text-[18px] leading-none -mt-px">+</span> { __( 'Add Group', 'specifico' ) }
                        </button>
                    }
                </div>
            </div>

            { ! showAttributeSection && (
                <div>
                    { deleteProgress && <DeleteProgress done={deleteProgress.done} total={deleteProgress.total} /> }

                    { groupCounts > 0 ?
                        <div className={`${CARD} overflow-hidden`}>
                            <TableSearch value={search} onChange={setSearch} placeholder={ __( 'Search groups…', 'specifico' ) } count={total} noun={ __( 'groups', 'specifico' ) } />
                            <TableHeader table={table} template={GROUP_GRID} />
                            <div>
                                { ! isLoading ?
                                    <>
                                        { table.getRowModel().rows.map(row =>
                                            <div className="grid items-center px-[22px] py-[15px] border-b border-[#F3F3F8] font-medium text-[14px] hover:bg-[#FAFAFB]" style={{ gridTemplateColumns: GROUP_GRID }} key={row.id}>
                                                { row.getVisibleCells().map(cell =>
                                                    <span key={cell.id}>{flexRender(cell.column.columnDef.cell, cell.getContext())}</span>
                                                ) }
                                                <span className="text-right">
                                                    <DropdownButton>
                                                        <button onClick={() => fetchGroup(row.id)} className="block w-full text-left px-3 py-2 rounded-lg font-semibold text-[13.5px] text-[#3A3A45] hover:bg-[#F5F5F9] transition-colors">{ __( 'Edit', 'specifico' ) }</button>
                                                        <button type="button" onClick={() => deletePost(row.id)} className="block w-full text-left px-3 py-2 rounded-lg font-semibold text-[13.5px] text-[#dc2626] hover:bg-[#FEF2F2] transition-colors">{ __( 'Delete', 'specifico' ) }</button>
                                                    </DropdownButton>
                                                </span>
                                            </div>
                                        ) }
                                        { total === 0 &&
                                            <div className="px-[22px] py-12 text-center text-[#9A9AAE]">{ __( 'No groups match your search.', 'specifico' ) }</div>
                                        }
                                    </>
                                    :
                                    [0,1,2,3,4,5].map(k =>
                                        <div className="grid items-center px-[22px] py-[17px] border-b border-[#F3F3F8] gap-3" style={{ gridTemplateColumns: GROUP_GRID }} key={k}>
                                            <span className="w-4 h-4 rounded bg-[#ECEBFF] animate-pulse" />
                                            <span className="w-16 h-[13px] rounded bg-[#ECEBFF] animate-pulse" />
                                            <span className="w-3/5 h-[13px] rounded bg-[#ECEBFF] animate-pulse" />
                                            <span className="w-2/5 h-[13px] rounded bg-[#ECEBFF] animate-pulse" />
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
                                <svg width="26" height="26" viewBox="0 0 26 26" fill="none"><rect x="3" y="5" width="9" height="7" rx="2" stroke="#6B66F7" strokeWidth="1.8"/><rect x="14" y="5" width="9" height="7" rx="2" stroke="#B7B4FF" strokeWidth="1.8"/><rect x="3" y="15" width="9" height="7" rx="2" stroke="#B7B4FF" strokeWidth="1.8"/><rect x="14" y="15" width="9" height="7" rx="2" stroke="#6B66F7" strokeWidth="1.8"/></svg>
                            </div>
                            <div className="font-extrabold text-[17px] text-[#23232E]">{ __( 'No groups yet', 'specifico' ) }</div>
                            <div className="font-medium text-[13.5px] text-[#9A9AAE] mt-1.5 max-w-[380px]">{ __( 'Create a group to organise the attributes that make up your specification tables.', 'specifico' ) }</div>
                            <button onClick={handleOpenAddPanel} className={`${primaryBtn} mt-5`}>
                                <span className="text-[18px] leading-none -mt-px">+</span> { __( 'Add Group', 'specifico' ) }
                            </button>
                        </div>
                    }
                </div>
            )}

            { showAttributeSection && isLoadingGroup && (
                <div className="flex flex-col gap-5" aria-busy="true">
                    <div className={`${CARD} overflow-hidden`}>
                        <div className="px-6 py-4 border-b border-[#EFEFF4] font-extrabold text-[15px] text-[#23232E]">{ __( 'Group Name', 'specifico' ) }</div>
                        <div className="grid grid-cols-[200px_1fr] items-center gap-5 px-6 py-5">
                            <span className="h-[13px] w-[120px] rounded bg-[#ECEBFF] animate-pulse" />
                            <span className="h-[38px] rounded-[10px] bg-[#ECEBFF] animate-pulse" />
                        </div>
                    </div>
                    <div className={`${CARD} overflow-hidden`}>
                        <div className="px-6 py-3.5 border-b border-[#EFEFF4] font-bold text-[10.5px] tracking-[0.09em] uppercase text-[#A2A2B4]">{ __( 'Loading attributes…', 'specifico' ) }</div>
                        { [ 0, 1, 2, 3 ].map( ( k ) => (
                            <div key={ k } className={ `grid ${ groupGridClass( false ) } gap-3.5 items-center px-6 py-3.5 border-b border-[#F3F3F8]` }>
                                <span />
                                <span className="h-[38px] rounded-[10px] bg-[#ECEBFF] animate-pulse" />
                                <span className="h-[38px] rounded-[10px] bg-[#ECEBFF] animate-pulse" />
                                <span className="h-[38px] rounded-[10px] bg-[#ECEBFF] animate-pulse" />
                                <span className="h-[38px] w-[38px] rounded-[10px] bg-[#ECEBFF] animate-pulse" />
                            </div>
                        ) ) }
                    </div>
                </div>
            )}

            { showAttributeSection && ! isLoadingGroup && (
                <div className="flex flex-col gap-5">
                    <div className={`${CARD} overflow-hidden`}>
                        <div className="px-6 py-4 border-b border-[#EFEFF4] font-extrabold text-[15px] text-[#23232E]">{ __( 'Group Name', 'specifico' ) }</div>
                        <div className="grid grid-cols-[200px_1fr] items-center gap-5 px-6 py-5">
                            <label htmlFor="post-title" className="font-bold text-[13px] text-[#3A3A45]">{ __( 'Enter Group Name', 'specifico' ) }</label>
                            <input id="post-title" type="text" required value={title} onChange={(e) => setTitle(e.target.value)} placeholder={ __( 'Group name', 'specifico' ) } className={FIELD} />
                        </div>
                    </div>

                    <div className={`${CARD} overflow-hidden`}>
                        <div className={ `grid ${ groupGridClass( showSourceColumn( attributes, SOURCE_FIELDS ) ) } gap-3.5 px-6 py-3.5 border-b border-[#EFEFF4] font-bold text-[10.5px] tracking-[0.09em] uppercase text-[#A2A2B4]` }>
                            <span></span><span>{ __( 'Attribute Name', 'specifico' ) }</span><span>{ __( 'Attribute Value', 'specifico' ) }</span><span>{ __( 'Type', 'specifico' ) }</span>
                            { showSourceColumn( attributes, SOURCE_FIELDS ) && <span>{ __( 'Value from', 'specifico' ) }</span> }
                            <span></span>
                        </div>
                        <PostMetaRepeater
                            metaFields={attributes}
                            onAddField={handleAddField}
                            onChange={handleChange}
                            onRemoveField={handleRemoveField}
                            onMoveField={handleMoveField}
                            onAddFromAttributes={WC_ATTRIBUTES.length ? () => setIsPicking( true ) : undefined}
                            sourceFields={SOURCE_FIELDS}
                            hasWooCommerce={HAS_WOOCOMMERCE}
                        />
                        {SOURCE_FIELDS.length > 0 && (
                            <div className="px-6 pb-[18px] -mt-1 font-medium text-[12px] text-[#9A9AAE]">
                                { __( "A row can read its value from a WooCommerce attribute, product data or an ACF field. The typed value is used when a product has none, and a value entered on the product still wins.", 'specifico' ) }
                            </div>
                        )}
                    </div>
                </div>
            )}
            { toast }
            { dialog }
            { isPicking && (
                <AttributePicker
                    attributes={ WC_ATTRIBUTES }
                    linked={ attributes.map( ( a ) => a.source ).filter( Boolean ) }
                    onAdd={ handleAddFromAttributes }
                    onClose={ () => setIsPicking( false ) }
                />
            ) }
        </div>
    );
};

export default GroupsTable;
