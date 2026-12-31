import React, { useCallback, useEffect, useRef, useState } from 'react';
import { __ } from '@wordpress/i18n';

// A short confirmation in the corner of the screen after a save. The live
// region is always mounted, so screen readers announce each new message.

const DURATION = { success: 3500, error: 7000 };

const Icon = ( { type } ) => ( 'error' === type
    ? (
        <svg width="18" height="18" viewBox="0 0 20 20" fill="none" aria-hidden="true">
            <circle cx="10" cy="10" r="9" fill="#FEECEC" />
            <path d="M10 5.5v5.5M10 14v.5" stroke="#DC2626" strokeWidth="1.9" strokeLinecap="round" />
        </svg>
    )
    : (
        <svg width="18" height="18" viewBox="0 0 20 20" fill="none" aria-hidden="true">
            <circle cx="10" cy="10" r="9" fill="#E7F7EE" />
            <path d="M6 10.2l2.6 2.6L14 7.4" stroke="#16A34A" strokeWidth="1.9" strokeLinecap="round" strokeLinejoin="round" />
        </svg>
    ) );

const Toast = ( { toast, onClose } ) => (
    <div role="status" aria-live="polite" className="fixed right-6 bottom-6 z-[100000] font-['Nunito']">
        { toast && (
            <div key={ toast.id } className="flex items-center gap-3 min-w-[260px] max-w-[420px] pl-4 pr-2.5 py-3 bg-white border border-[#ECECF3] rounded-xl shadow-[0_12px_32px_-10px_rgba(30,28,80,0.32)]">
                <Icon type={ toast.type } />
                <span className="flex-1 font-bold text-[13.5px] text-[#23232E]">{ toast.message }</span>
                <button type="button" onClick={ onClose } aria-label={ __( 'Dismiss', 'specifico' ) } className="inline-flex items-center justify-center w-7 h-7 border-none bg-transparent rounded-lg text-[#A2A2B4] hover:bg-[#F5F5F9] hover:text-[#54546A] transition-colors">
                    <svg width="12" height="12" viewBox="0 0 12 12" fill="none" aria-hidden="true"><path d="M3 3l6 6M9 3l-6 6" stroke="currentColor" strokeWidth="1.6" strokeLinecap="round" /></svg>
                </button>
            </div>
        ) }
    </div>
);

/**
 * @return {Array} [ toast, show ]: the element to render, and show( message, type = 'success' ).
 */
export const useToast = () => {
    const [ toast, setToast ] = useState( null );
    const timer = useRef();

    const show = useCallback( ( message, type = 'success' ) => {
        clearTimeout( timer.current );
        setToast( { id: Date.now(), message, type } );
        timer.current = setTimeout( () => setToast( null ), DURATION[ type ] || DURATION.success );
    }, [] );

    useEffect( () => () => clearTimeout( timer.current ), [] );

    const close = () => {
        clearTimeout( timer.current );
        setToast( null );
    };

    return [ <Toast key="specifico-toast" toast={ toast } onClose={ close } />, show ];
};
