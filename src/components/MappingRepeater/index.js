import React from 'react';
import { __ } from '@wordpress/i18n';
import MultiSelect from "../MultiSelect";
import { SortHandle, useSortable, useStableKeys } from "../Sortable";

// Drag handle first: rules are checked top to bottom, so their order matters.
export const MAP_GRID = "24px 1fr 1fr 1.3fr 48px";

const MappingRepeater = ({ metaFields, onAddField, onChange, onRemoveField, onMoveField, onChangeType, spec, type, optionsByType = {} }) => {
    const keyFor = useStableKeys();
    const { rowProps, handleProps } = useSortable( ( from, to ) => onMoveField( from, to ) );
    return (
        <>
            {metaFields.map((field, index) => {
                const sortRow = rowProps( index );
                return (
                <div key={keyFor(field)} {...sortRow} className="grid gap-3.5 items-center px-6 py-4 border-b border-[#F3F3F8]" style={{ ...sortRow.style, gridTemplateColumns: MAP_GRID }}>
                    <SortHandle {...handleProps(index, metaFields.length)} label={ __( 'Move mapping rule', 'specifico' ) } />
                    <MultiSelect bare placeholder={ __( 'Select specification', 'specifico' ) } value={field.category} onChange={e => onChange(index, 'category', e)} options={spec}/>
                    <MultiSelect bare placeholder={ __( 'Select type', 'specifico' ) } value={field.type} onChange={e => onChangeType(index, 'type', e)} options={type}/>
                    <MultiSelect bare isMulti collapseChips={2} placeholder={ __( 'Select values', 'specifico' ) } value={field.values} onChange={e => onChange(index, 'values', e)} options={ optionsByType[ field.type?.value ] || [] } isLoading={ !! field.type?.value && ! optionsByType[ field.type.value ] } loadingMessage={ () => __( 'Loading…', 'specifico' ) } isDisabled={ ! field.type?.value }/>
                    <button type="button" onClick={() => onRemoveField(index)} aria-label={ __( 'Remove mapping', 'specifico' ) } className="inline-flex items-center justify-center w-[38px] h-[38px] border border-[#F4DADA] bg-[#FEF6F6] rounded-[10px] hover:bg-[#FCEAEA] transition-colors">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#dc2626" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round"><path d="M10 11v6"/><path d="M14 11v6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/><path d="M3 6h18"/><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                    </button>
                </div>
                );
            })}
            <div className="px-6 py-[18px]">
                <button type="button" onClick={onAddField} className="inline-flex items-center gap-[7px] h-[38px] px-4 bg-[#EDEBFF] text-[#6B66F7] border-none rounded-[10px] font-bold text-[13.5px] cursor-pointer hover:bg-[#E2DFFF] transition-colors">
                    <span className="text-[17px] leading-none -mt-px">+</span> { __( 'Add Mapping', 'specifico' ) }
                </button>
            </div>
        </>
    );
};

export default MappingRepeater;
