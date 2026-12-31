import React from 'react';
import { __, sprintf } from '@wordpress/i18n';
import Select from "../Select";
import { SortHandle, useSortable, useStableKeys } from "../Sortable";

const FIELD = "w-full !h-[38px] !min-h-[38px] box-border !border !border-[#E7E7EF] !rounded-[10px] !bg-white !px-[13px] !py-0 !m-0 font-medium !text-[13px] !text-[#23232E] !shadow-none !outline-none focus:!border-[#6B66F7] focus:!shadow-[0_0_0_3px_rgba(107,102,247,0.16)] focus:!ring-0";

const ATTRIBUTE_TYPES = [
    { label: __( 'Text', 'specifico' ), value: "text" },
    { label: __( 'Select', 'specifico' ), value: "select" },
    { label: __( 'Radio', 'specifico' ), value: "radio" },
    { label: __( 'Textarea', 'specifico' ), value: "textarea" },
];

// Custom attributes live on each product, so there is no list to pick from: the
// row holds this open reference plus the typed name, and the server turns the
// name into the key WooCommerce uses.
const CUSTOM_ATTRIBUTE = 'wc_attr:';

const isCustomAttribute = ( source, sourceFields ) => !! source
    && source.startsWith( CUSTOM_ATTRIBUTE )
    && ! source.startsWith( `${ CUSTOM_ATTRIBUTE }pa_` )
    && ! sourceFields.some( ( f ) => f.value === source );

// The name to show for a saved custom attribute; keys in non-Latin scripts are
// percent-encoded.
const customAttributeName = ( field ) => {
    if ( undefined !== field.sourceName ) {
        return field.sourceName;
    }
    const key = field.source.slice( CUSTOM_ATTRIBUTE.length );
    try {
        return decodeURIComponent( key );
    } catch ( e ) {
        return key;
    }
};

// "Value from" choices: the typed value, then every product field the row can
// read. A row linked to a field that no longer exists keeps its link and says
// so, rather than silently dropping it.
const sourceItems = ( sourceFields, current, hasWooCommerce ) => {
    const ofType = ( test ) => sourceFields.filter( test ).map( ( f ) => ( { label: f.label, value: f.value } ) );
    const attributes = ofType( ( f ) => 'wc_attr' === f.type );
    if ( hasWooCommerce ) {
        attributes.push( { label: __( 'Woo · Custom attribute…', 'specifico' ), value: CUSTOM_ATTRIBUTE } );
    }
    const items = [
        { label: __( 'Typed value', 'specifico' ), value: '' },
        { label: __( 'WooCommerce attributes', 'specifico' ), options: attributes },
        { label: __( 'Product data', 'specifico' ), options: ofType( ( f ) => 'wc_field' === f.type ) },
        { label: __( 'ACF fields', 'specifico' ), options: ofType( ( f ) => 'wc_attr' !== f.type && 'wc_field' !== f.type ) },
    ].filter( ( item ) => ! item.options || item.options.length );
    if ( current && ! isCustomAttribute( current, sourceFields ) && ! sourceFields.some( ( f ) => f.value === current ) ) {
        items.push( {
            /* translators: %s: stored source reference, e.g. acf:field_abc123. */
            label: sprintf( __( 'Unavailable field (%s)', 'specifico' ), current ),
            value: current,
        } );
    }
    return items;
};

// Column layout shared by the rows and the header in GroupsTable: the drag
// handle first. With a value source to pick, Type gets a fixed
// width and "Value from" its own, wider column, so every attribute stays on
// one row.
export const showSourceColumn = ( metaFields, sourceFields ) => sourceFields.length > 0 || metaFields.some( ( f ) => f.source );
export const groupGridClass = ( withSource ) => ( withSource ? 'grid-cols-[24px_1fr_1fr_150px_1.4fr_48px]' : 'grid-cols-[24px_1fr_1fr_1fr_48px]' );

const PostMetaRepeater = ({ metaFields, onAddField, onChange, onRemoveField, onMoveField, onAddFromAttributes, sourceFields = [], hasWooCommerce = false }) => {
    const withSource = showSourceColumn( metaFields, sourceFields );
    const keyFor = useStableKeys();
    const { rowProps, handleProps } = useSortable( ( from, to ) => onMoveField( from, to ) );
    const changeSource = ( index, field, source ) => {
        onChange( index, 'source', source );
        onChange( index, 'sourceName', CUSTOM_ATTRIBUTE === source ? field.attributeName : undefined );
    };
    const changeSourceName = ( index, name ) => {
        onChange( index, 'source', CUSTOM_ATTRIBUTE );
        onChange( index, 'sourceName', name );
    };
    return (
        <>
            {metaFields.map((field, index) => (
                <div key={field.id || keyFor(field)} {...rowProps(index)} className={ `grid ${ groupGridClass( withSource ) } gap-3.5 items-center px-6 py-3.5 border-b border-[#F3F3F8]` }>
                    <SortHandle {...handleProps(index, metaFields.length)} label={ field.attributeName
                        ? /* translators: %s: attribute name. */ sprintf( __( 'Move %s', 'specifico' ), field.attributeName )
                        : __( 'Move attribute', 'specifico' ) } />
                    <input type="text" value={field.attributeName} onChange={e => onChange(index, 'attributeName', e.target.value)} placeholder={ __( 'Attribute name', 'specifico' ) } className={FIELD} />
                    <input type="text" value={field.attributeValue} onChange={e => onChange(index, 'attributeValue', e.target.value)} placeholder={ field.source ? __( 'Fallback if empty', 'specifico' ) : __( 'Attribute value', 'specifico' ) } className={FIELD} />
                    <div className="flex flex-col gap-2">
                        <Select bare id={`attribute-type-${index}`} value={field.attributeType} onChange={e => onChange(index, 'attributeType', e.target.value)} items={ATTRIBUTE_TYPES} />
                        {(field.attributeType === 'select' || field.attributeType === 'radio') && (
                            <input type="text" value={field.defaultValue} onChange={e => onChange(index, 'defaultValue', e.target.value)} placeholder={ __( 'Default value', 'specifico' ) } className={FIELD} />
                        )}
                    </div>
                    {withSource && (
                        <div className="flex flex-col gap-2">
                            <Select bare id={`attribute-source-${index}`} aria-label={ __( 'Value from', 'specifico' ) } value={isCustomAttribute(field.source, sourceFields) ? CUSTOM_ATTRIBUTE : (field.source || '')} onChange={e => changeSource(index, field, e.target.value)} items={sourceItems(sourceFields, field.source, hasWooCommerce)} />
                            {isCustomAttribute(field.source, sourceFields) && (
                                <input type="text" value={customAttributeName(field)} onChange={e => changeSourceName(index, e.target.value)} aria-label={ __( 'Custom attribute name', 'specifico' ) } placeholder={ __( 'Name as on the product, e.g. Sleeve Length', 'specifico' ) } className={FIELD} />
                            )}
                        </div>
                    )}
                    <button type="button" onClick={() => onRemoveField(index)} aria-label={ __( 'Remove attribute', 'specifico' ) } className="inline-flex items-center justify-center w-[38px] h-[38px] border border-[#F4DADA] bg-[#FEF6F6] rounded-[10px] hover:bg-[#FCEAEA] transition-colors">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#dc2626" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round"><path d="M10 11v6"/><path d="M14 11v6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/><path d="M3 6h18"/><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                    </button>
                </div>
            ))}
            <div className="px-6 py-[18px] flex flex-wrap gap-2.5">
                <button type="button" onClick={onAddField} className="inline-flex items-center gap-[7px] h-[38px] px-4 bg-[#EDEBFF] text-[#6B66F7] border-none rounded-[10px] font-bold text-[13.5px] cursor-pointer hover:bg-[#E2DFFF] transition-colors">
                    <span className="text-[17px] leading-none -mt-px">+</span> { __( 'Add Attribute', 'specifico' ) }
                </button>
                {onAddFromAttributes && (
                    <button type="button" onClick={onAddFromAttributes} className="inline-flex items-center h-[38px] px-4 bg-white border border-[#E7E7EF] text-[#54546A] rounded-[10px] font-bold text-[13.5px] cursor-pointer hover:bg-[#F5F5F9] transition-colors">
                        { __( 'Add from WooCommerce attributes', 'specifico' ) }
                    </button>
                )}
            </div>
        </>
    );
};

export default PostMetaRepeater;
