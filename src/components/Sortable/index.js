import React, { forwardRef, useRef, useState } from 'react';
import { __ } from '@wordpress/i18n';

// Lists sorted with a drag handle on each row. The handle is the only drag
// source, so text in the row's inputs can still be selected, and it doubles
// as a keyboard control: focus it and press the up or down arrow.

const DRAG_TYPE = 'application/x-specifico-sort';
const ACCENT = '#6B66F7';

/**
 * Return a copy of the list with one item moved.
 *
 * @param {Array}  list Items.
 * @param {number} from Index to take the item from.
 * @param {number} to   Index the item ends up at.
 * @return {Array} The new list, or the same list when nothing moves.
 */
export const moveItem = ( list, from, to ) => {
    if ( from === to || from < 0 || to < 0 || from >= list.length || to >= list.length ) {
        return list;
    }
    const next = [ ...list ];
    const [ item ] = next.splice( from, 1 );
    next.splice( to, 0, item );
    return next;
};

/**
 * React keys for list items that have no ID of their own.
 *
 * A row keyed by its index loses its input focus and its select's open menu
 * when rows move, so each item object gets a key on first sight. Editors
 * update rows in place, so the object, and with it the key, stays the same.
 *
 * @return {Function} item => key.
 */
export const useStableKeys = () => {
    const keys = useRef( new WeakMap() );
    const last = useRef( 0 );

    return ( item ) => {
        if ( ! item || 'object' !== typeof item ) {
            return String( item );
        }
        if ( ! keys.current.has( item ) ) {
            last.current += 1;
            keys.current.set( item, `sort-${ last.current }` );
        }
        return keys.current.get( item );
    };
};

/**
 * Drag and keyboard reordering for one or more lists on a screen.
 *
 * Lists are told apart by `scope`, so a group list and the row lists inside
 * each group can share one instance and a drag never crosses lists.
 *
 * @param {Function} onMove ( from, to, scope ) => void.
 * @return {{ rowProps: Function, handleProps: Function }} Props for each row and its handle.
 */
export const useSortable = ( onMove ) => {
    const [ drag, setDrag ] = useState( null );
    const focusAfterMove = useRef( null );

    const rowProps = ( index, scope = '' ) => {
        const active = drag && drag.scope === scope;
        let style;
        if ( active && drag.from === index ) {
            style = { opacity: 0.45 };
        } else if ( active && drag.over === index ) {
            // A line on the edge the item will land against.
            style = { boxShadow: `inset 0 ${ drag.from < index ? -2 : 2 }px 0 ${ ACCENT }` };
        }

        return {
            'data-sort-row': '',
            style,
            onDragOver: ( e ) => {
                if ( ! active ) {
                    return;
                }
                e.preventDefault();
                e.stopPropagation();
                e.dataTransfer.dropEffect = 'move';
                if ( drag.over !== index ) {
                    setDrag( { ...drag, over: index } );
                }
            },
            onDrop: ( e ) => {
                if ( ! active ) {
                    return;
                }
                e.preventDefault();
                e.stopPropagation();
                if ( drag.from !== index ) {
                    onMove( drag.from, index, scope );
                }
                setDrag( null );
            },
        };
    };

    const handleProps = ( index, count, scope = '' ) => ( {
        ref: ( el ) => {
            const target = focusAfterMove.current;
            if ( el && target && target.scope === scope && target.index === index ) {
                focusAfterMove.current = null;
                el.focus();
            }
        },
        onDragStart: ( e ) => {
            e.stopPropagation();
            e.dataTransfer.effectAllowed = 'move';
            try {
                e.dataTransfer.setData( DRAG_TYPE, String( index ) );
            } catch {
                // Some browsers refuse custom types; the drag still works.
            }
            const row = e.currentTarget.closest( '[data-sort-row]' );
            if ( row && e.dataTransfer.setDragImage ) {
                const box = row.getBoundingClientRect();
                e.dataTransfer.setDragImage( row, e.clientX - box.left, e.clientY - box.top );
            }
            // Wait a tick: changing the dragged row's style during dragstart
            // can cancel the drag in Chrome.
            setTimeout( () => setDrag( { scope, from: index, over: index } ), 0 );
        },
        onDragEnd: () => setDrag( null ),
        onClick: ( e ) => {
            e.preventDefault();
            e.stopPropagation();
        },
        onKeyDown: ( e ) => {
            let to = null;
            if ( 'ArrowUp' === e.key ) {
                to = index - 1;
            } else if ( 'ArrowDown' === e.key ) {
                to = index + 1;
            }
            if ( null === to ) {
                return;
            }
            e.preventDefault();
            e.stopPropagation();
            if ( to < 0 || to >= count ) {
                return;
            }
            focusAfterMove.current = { scope, index: to };
            onMove( index, to, scope );
        },
    } );

    return { rowProps, handleProps };
};

const Grip = () => (
    <svg width="10" height="16" viewBox="0 0 10 16" fill="currentColor" aria-hidden="true">
        <circle cx="2.5" cy="3" r="1.5" /><circle cx="7.5" cy="3" r="1.5" />
        <circle cx="2.5" cy="8" r="1.5" /><circle cx="7.5" cy="8" r="1.5" />
        <circle cx="2.5" cy="13" r="1.5" /><circle cx="7.5" cy="13" r="1.5" />
    </svg>
);

/**
 * The drag handle. Spread `handleProps()` onto it.
 */
export const SortHandle = forwardRef( ( { label, className = '', ...rest }, ref ) => (
    <button
        ref={ ref }
        type="button"
        draggable
        aria-label={ label || __( 'Move', 'specifico' ) }
        title={ __( 'Drag to reorder, or press the up and down arrow keys', 'specifico' ) }
        className={ `inline-flex items-center justify-center w-6 h-8 p-0 border-none bg-transparent rounded-md text-[#B4B4C2] cursor-grab active:cursor-grabbing hover:text-[#6B66F7] hover:bg-[#F6F5FF] focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#6B66F7] transition-colors ${ className }` }
        { ...rest }
    >
        <Grip />
    </button>
) );
