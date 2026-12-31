import React, { useCallback, useEffect, useRef, useState } from 'react';
import { createPortal } from 'react-dom';
import { __ } from '@wordpress/i18n';

// A confirmation dialog in the admin's own style, for deletes and for leaving
// an editor with unsaved changes. Escape or a click outside cancels, and focus
// starts on the safe button.

// The dialog lives at the end of <body>, so its backdrop covers the whole admin
// (menu and toolbar included). The wrapper's class keeps the plugin's scoped
// styles working there.
export const dialogHost = () => {
    let el = document.getElementById( 'specifico-dialog-root' );
    if ( ! el ) {
        el = document.createElement( 'div' );
        el.id = 'specifico-dialog-root';
        el.className = 'specifico-app';
        document.body.appendChild( el );
    }
    return el;
};

const Dialog = ( { title, message, confirmLabel, cancelLabel, danger, onConfirm, onCancel } ) => {
    const cancelRef = useRef( null );

    useEffect( () => {
        const previous = document.activeElement;
        cancelRef.current?.focus();
        const onKey = ( e ) => {
            if ( 'Escape' === e.key ) {
                e.preventDefault();
                onCancel();
            }
        };
        document.addEventListener( 'keydown', onKey );
        return () => {
            document.removeEventListener( 'keydown', onKey );
            if ( previous && previous.focus ) {
                previous.focus();
            }
        };
    }, [] ); // eslint-disable-line react-hooks/exhaustive-deps

    const confirmClass = danger
        ? 'bg-[#DC2626] hover:bg-[#C81E1E] shadow-[0_5px_14px_-4px_rgba(220,38,38,0.5)]'
        : 'bg-[#6B66F7] hover:bg-[#5a55e8] shadow-[0_5px_14px_-4px_rgba(107,102,247,0.55)]';

    return createPortal(
        // eslint-disable-next-line jsx-a11y/click-events-have-key-events, jsx-a11y/no-static-element-interactions -- Escape is handled on the document.
        <div className="fixed inset-0 z-[100001] flex items-center justify-center p-4 bg-[rgba(20,20,45,0.45)] font-['Nunito']" onMouseDown={ ( e ) => e.target === e.currentTarget && onCancel() }>
            <div role="alertdialog" aria-modal="true" aria-labelledby="specifico-confirm-title" aria-describedby="specifico-confirm-message" className="w-full max-w-[440px] bg-white rounded-2xl border border-[#ECECF3] shadow-[0_24px_60px_-20px_rgba(30,28,80,0.45)] p-6">
                <div id="specifico-confirm-title" className="font-extrabold text-[17px] text-[#23232E]">{ title }</div>
                { message && <div id="specifico-confirm-message" className="mt-2 font-medium text-[13.5px] leading-[1.55] text-[#6B6B80]">{ message }</div> }
                <div className="flex justify-end gap-2.5 mt-6">
                    <button ref={ cancelRef } type="button" onClick={ onCancel } className="h-[38px] px-4 bg-white border border-[#E7E7EF] rounded-[11px] font-bold text-[13.5px] text-[#54546A] cursor-pointer hover:bg-[#F5F5F9] transition-colors">
                        { cancelLabel || __( 'Cancel', 'specifico' ) }
                    </button>
                    <button type="button" onClick={ onConfirm } className={ `h-[38px] px-4 border-none rounded-[11px] font-bold text-[13.5px] text-white cursor-pointer transition-colors ${ confirmClass }` }>
                        { confirmLabel }
                    </button>
                </div>
            </div>
        </div>,
        dialogHost()
    );
};

/**
 * @return {Array} [ dialog, confirm ]: the dialog element to render (or null), and
 *         confirm( { title, message, confirmLabel, cancelLabel, danger } ), which resolves to true or false.
 */
export const useConfirm = () => {
    const [ request, setRequest ] = useState( null );

    const confirm = useCallback( ( options ) => new Promise( ( resolve ) => setRequest( { ...options, resolve } ) ), [] );

    const finish = ( answer ) => {
        request?.resolve( answer );
        setRequest( null );
    };

    const dialog = request
        ? <Dialog key="specifico-confirm" { ...request } onConfirm={ () => finish( true ) } onCancel={ () => finish( false ) } />
        : null;

    return [ dialog, confirm ];
};

/**
 * Ask the browser to warn before the page is left while `dirty` is true.
 *
 * @param {boolean} dirty Whether there are unsaved changes.
 */
export const useLeaveWarning = ( dirty ) => {
    useEffect( () => {
        if ( ! dirty ) {
            return undefined;
        }
        const warn = ( e ) => {
            e.preventDefault();
            e.returnValue = '';
        };
        window.addEventListener( 'beforeunload', warn );
        return () => window.removeEventListener( 'beforeunload', warn );
    }, [ dirty ] );
};

/**
 * The confirm() options for leaving an editor with unsaved changes.
 *
 * @param {string} message What would be lost.
 * @return {Object} Options.
 */
export const discardChanges = ( message ) => ( {
    title: __( 'Discard unsaved changes?', 'specifico' ),
    message,
    confirmLabel: __( 'Discard changes', 'specifico' ),
    cancelLabel: __( 'Keep editing', 'specifico' ),
    danger: true,
} );
