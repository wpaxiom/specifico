import React, { useEffect, useRef, useState } from 'react';
import { createPortal } from 'react-dom';
import { __, _n, sprintf } from '@wordpress/i18n';
import { dialogHost } from '../Confirm';

// The checklist behind "Add from WooCommerce attributes": every global
// attribute, with the ones this group already reads ticked and locked.

/**
 * @param {Object}   props
 * @param {Object[]} props.attributes Global attributes: { value, name }.
 * @param {string[]} props.linked     Source references the group already has.
 * @param {Function} props.onAdd      Receives the chosen attributes, in list order.
 * @param {Function} props.onClose    Closes the dialog.
 */
const AttributePicker = ( { attributes, linked, onAdd, onClose } ) => {
    const [ chosen, setChosen ] = useState( [] );
    const dialogRef = useRef( null );

    const open = attributes.filter( ( a ) => ! linked.includes( a.value ) );
    const allChosen = open.length > 0 && chosen.length === open.length;

    useEffect( () => {
        const previous = document.activeElement;
        dialogRef.current?.querySelector( 'input:not(:disabled), button' )?.focus();
        const onKey = ( e ) => {
            if ( 'Escape' === e.key ) {
                e.preventDefault();
                onClose();
                return;
            }
            if ( 'Tab' !== e.key || ! dialogRef.current ) {
                return;
            }
            // Keep Tab inside the dialog.
            const stops = [ ...dialogRef.current.querySelectorAll( 'input:not(:disabled), button:not(:disabled)' ) ];
            const edge = e.shiftKey ? stops[ 0 ] : stops[ stops.length - 1 ];
            if ( stops.length && document.activeElement === edge ) {
                e.preventDefault();
                ( e.shiftKey ? stops[ stops.length - 1 ] : stops[ 0 ] ).focus();
            }
        };
        document.addEventListener( 'keydown', onKey );
        return () => {
            document.removeEventListener( 'keydown', onKey );
            previous?.focus?.();
        };
    }, [] ); // eslint-disable-line react-hooks/exhaustive-deps

    const toggle = ( value ) => setChosen( ( prev ) => ( prev.includes( value ) ? prev.filter( ( v ) => v !== value ) : [ ...prev, value ] ) );

    const add = () => onAdd( open.filter( ( a ) => chosen.includes( a.value ) ) );

    return createPortal(
        // eslint-disable-next-line jsx-a11y/click-events-have-key-events, jsx-a11y/no-static-element-interactions -- Escape is handled on the document.
        <div className="fixed inset-0 z-[100001] flex items-center justify-center p-4 bg-[rgba(20,20,45,0.45)] font-['Nunito']" onMouseDown={ ( e ) => e.target === e.currentTarget && onClose() }>
            <div ref={ dialogRef } role="dialog" aria-modal="true" aria-labelledby="specifico-attributes-title" className="w-full max-w-[460px] bg-white rounded-2xl border border-[#ECECF3] shadow-[0_24px_60px_-20px_rgba(30,28,80,0.45)] p-6">
                <div id="specifico-attributes-title" className="font-extrabold text-[17px] text-[#23232E]">{ __( 'Add from WooCommerce attributes', 'specifico' ) }</div>
                <div className="mt-2 font-medium text-[13.5px] leading-[1.55] text-[#6B6B80]">{ __( 'Each one becomes a row that shows the attribute\'s value on every product.', 'specifico' ) }</div>

                { open.length > 1 && (
                    <button type="button" onClick={ () => setChosen( allChosen ? [] : open.map( ( a ) => a.value ) ) } className="mt-4 p-0 bg-transparent border-none font-bold text-[12.5px] text-[#6B66F7] cursor-pointer">
                        { allChosen ? __( 'Clear selection', 'specifico' ) : __( 'Select all', 'specifico' ) }
                    </button>
                ) }

                <div className="mt-2 max-h-[320px] overflow-y-auto border border-[#EFEFF4] rounded-xl">
                    { attributes.map( ( attribute ) => {
                        const isLinked = linked.includes( attribute.value );
                        return (
                            <label key={ attribute.value } className={ `flex items-center gap-3 px-4 py-2.5 border-b border-[#F3F3F8] last:border-b-0 ${ isLinked ? 'text-[#A2A2B4]' : 'text-[#23232E] cursor-pointer hover:bg-[#FAFAFC]' }` }>
                                <input type="checkbox" checked={ isLinked || chosen.includes( attribute.value ) } disabled={ isLinked } onChange={ () => toggle( attribute.value ) } className="!m-0 flex-none accent-[#6B66F7]" />
                                <span className="flex-1 min-w-0 font-semibold text-[13.5px] break-words">{ attribute.name }</span>
                                { isLinked && <span className="flex-none font-semibold text-[11.5px]">{ __( 'In this group', 'specifico' ) }</span> }
                            </label>
                        );
                    } ) }
                </div>

                <div className="flex justify-end gap-2.5 mt-6">
                    <button type="button" onClick={ onClose } className="h-[38px] px-4 bg-white border border-[#E7E7EF] rounded-[11px] font-bold text-[13.5px] text-[#54546A] cursor-pointer hover:bg-[#F5F5F9] transition-colors">
                        { __( 'Cancel', 'specifico' ) }
                    </button>
                    <button type="button" onClick={ add } disabled={ ! chosen.length } className="h-[38px] px-4 bg-[#6B66F7] border-none rounded-[11px] font-bold text-[13.5px] text-white cursor-pointer hover:bg-[#5a55e8] disabled:opacity-50 disabled:cursor-not-allowed transition-colors">
                        { chosen.length
                            ? /* translators: %d: number of attributes. */ sprintf( _n( 'Add %d attribute', 'Add %d attributes', chosen.length, 'specifico' ), chosen.length )
                            : __( 'Add attributes', 'specifico' ) }
                    </button>
                </div>
            </div>
        </div>,
        dialogHost()
    );
};

export default AttributePicker;
