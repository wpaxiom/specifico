/* global specificoAdminSettings */

import React, { useState, useEffect } from 'react';
import { __, _n, sprintf } from '@wordpress/i18n';
import Api from "./../Utilites/Api";
import Switch from "../components/Switch";
import MultiSelect from "../components/MultiSelect";
import { SortHandle, moveItem, useSortable } from "../components/Sortable";

const MATCH_LABEL = {
    'product-id':       __( 'product ID', 'specifico' ),
    'product-name':     __( 'product', 'specifico' ),
    'product-category': __( 'category', 'specifico' ),
    'product-tag':      __( 'tag', 'specifico' ),
};

const META_FIELD = "w-full !h-[38px] !min-h-[38px] box-border !border !border-[#E7E7EF] !rounded-[9px] !bg-white !px-3 !py-0 !m-0 font-medium !text-[13.5px] !text-[#23232E] !shadow-none !outline-none focus:!border-[#6B66F7] focus:!shadow-[0_0_0_3px_rgba(107,102,247,0.16)] focus:!ring-0";

const createRowKey = () => {
    if (window.crypto?.randomUUID) {
        return `row-${window.crypto.randomUUID()}`;
    }
    return `row-${Date.now()}-${Math.random().toString(36).slice(2)}`;
};

const ensureRowKeys = (groups) => (Array.isArray(groups) ? groups : []).map(group => ({
    ...group,
    inputGroups: (group.inputGroups || []).map(row => {
        const cells = Array.isArray(row) ? row.map(cell => ({ ...cell })) : [];
        if (cells[0] && !cells[0].key) {
            cells[0].key = createRowKey();
        }
        return cells;
    }),
}));

// Where a linked row reads its value, as the chip next to it says.
const sourceKind = (source) => (/^wc_(attr|field):/.test(source || '') ? 'woo' : 'acf');

const SourceChip = ({ source, acfTitle, wooTitle, className = '' }) => {
    const isWoo = sourceKind(source) === 'woo';
    return (
        <span className={`flex-none font-bold text-[10px] tracking-[0.06em] text-[#6B66F7] bg-[#EDEBFF] px-1.5 py-px rounded ${className}`} title={isWoo ? wooTitle : acfTitle}>{isWoo ? 'Woo' : 'ACF'}</span>
    );
};

const TrashBtn = ( { onClick, label, size = 38 } ) => (
    <button type="button" onClick={onClick} aria-label={label} className="inline-flex items-center justify-center border border-[#F4DADA] bg-[#FEF6F6] rounded-[8px] hover:bg-[#FCEAEA] transition-colors" style={{ width: size, height: size }}>
        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="#dc2626" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round"><path d="M10 11v6"/><path d="M14 11v6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/><path d="M3 6h18"/><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
    </button>
);

const Options = () => {
    const productId = specificoAdminSettings.post_id;

    const [status, setStatus] = useState(false);
    const [overrideMode, setOverrideMode] = useState('');
    const [accordions, setAccordions] = useState([]);
    const [activeAccordion, setActiveAccordion] = useState(null);
    const [inherited, setInherited] = useState(null);
    const [inheritValues, setInheritValues] = useState({});

    const [specOptions, setSpecOptions] = useState([]);
    const [seedTable, setSeedTable] = useState(null);

    const [variations, setVariations] = useState([]);
    const [varValues, setVarValues] = useState({});
    const [activeVariation, setActiveVariation] = useState(null);

    const [isLoading, setIsLoading] = useState(true);
    // When the product's settings fail to load, the box shows no form at all.
    // Without its nonce field the save handler leaves the product's specs
    // alone, instead of saving the empty defaults over them.
    const [loadError, setLoadError] = useState(false);
    // Only the per-variation values failed: they are not sent, and the server
    // keeps the stored ones.
    const [varLoadError, setVarLoadError] = useState(false);

    const bootstrap = async () => {
        setIsLoading(true);
        setLoadError(false);
        setVarLoadError(false);
        await Promise.all([fetchOption(), fetchSpecOptions(), fetchVariations()]);
        setIsLoading(false);
    };

    useEffect(() => {
        bootstrap();
    }, []);

    const fetchOption = async () => {
        try {
            const response = await Api.get(`/specifico/v1/option/${productId}`);
            const d = response.data || {};
            setStatus(!!d.spec);
            setOverrideMode(d.override === 'custom' ? 'custom' : '');
            setAccordions(ensureRowKeys(d.groups));
            setInherited(d.inherited || null);

            // Pre-populate inherit values: saved overrides take priority, mapping defaults fill the rest
            const savedInheritValues = d.inherit_values || {};
            const mappingGroups = Array.isArray(d.inherited?.groups) ? d.inherited.groups : [];
            const initialInheritValues = {};
            mappingGroups.forEach((group, gi) => {
                initialInheritValues[gi] = {};
                (group.inputGroups || []).forEach((row, ri) => {
                    const saved = savedInheritValues[gi]?.[ri];
                    initialInheritValues[gi][ri] = saved !== undefined ? saved : (row[1]?.value || '');
                });
            });
            setInheritValues(initialInheritValues);
        } catch (e) {
            console.error('Error fetching options:', e);
            setLoadError(true);
        }
    };

    const fetchSpecOptions = async () => {
        try {
            const response = await Api.get('/specifico/v1/specification/select');
            setSpecOptions(response.data || []);
        } catch (e) {
            console.error('Error fetching specifications:', e);
        }
    };

    // Variable products only: which variations exist, and the values already
    // stored for each one. Simple products come back with an empty list.
    const fetchVariations = async () => {
        try {
            const response = await Api.get(`/specifico/v1/option/variations/${productId}`);
            const d = response.data || {};
            const list = Array.isArray(d.variations) ? d.variations : [];
            setVariations(list);
            setVarValues(d.values || {});
            setActiveVariation(list.length ? list.find(v => v.default)?.id ?? list[0].id : null);
        } catch (e) {
            console.error('Error fetching variations:', e);
            setVarLoadError(true);
        }
    };

    const handleVariationValueChange = (rowKey, value) => {
        if (!activeVariation) {
            return;
        }
        setVarValues(prev => ({
            ...prev,
            [activeVariation]: {
                ...(prev[activeVariation] || {}),
                [rowKey]: value,
            },
        }));
    };

    const resetActiveVariation = () => {
        if (!activeVariation) return;
        setVarValues(prev => ({ ...prev, [activeVariation]: {} }));
    };

    const copyActiveVariationToAll = () => {
        if (!activeVariation) return;
        const source = { ...(varValues[activeVariation] || {}) };
        setVarValues(prev => {
            const next = { ...prev };
            variations.forEach(variation => {
                next[variation.id] = { ...source };
            });
            return next;
        });
    };

    const seedFromTable = async (option) => {
        if (!option) return;
        setSeedTable(option);
        try {
            const response = await Api.get(`/specifico/v1/attribute/${option.value}?product=${productId}`);
            // A linked row starts empty, so it keeps reading its source; the
            // table's typed value becomes its fallback.
            const groups = (Array.isArray(response.data) ? response.data : []).map(group => ({
                ...group,
                inputGroups: (group.inputGroups || []).map(row => row.map((cell, ci) => (
                    ci === 1 && cell?.source
                        ? { ...cell, fallback: cell.value || '', value: '' }
                        : cell
                ))),
            }));
            setAccordions(ensureRowKeys(groups));
        } catch (e) {
            console.error('Error seeding from table:', e);
        }
    };

    const startBlank = (e) => {
        e.preventDefault();
        setAccordions([{
            id: Date.now(),
            title: __( 'New group', 'specifico' ),
            inputGroups: [[{ id: 1, key: createRowKey(), value: '' }, { id: 2, value: '' }]],
        }]);
    };

    const startOver = (e) => {
        if (e) e.preventDefault();
        setAccordions([]);
        setSeedTable(null);
        setActiveAccordion(null);
    };

    const chooseInherit = () => {
        setOverrideMode('');
    };

    const chooseCustomize = () => {
        setOverrideMode('custom');
    };

    const handleInheritValueChange = (gi, ri, value) => {
        setInheritValues(prev => ({
            ...prev,
            [gi]: { ...(prev[gi] || {}), [ri]: value },
        }));
    };

    const addAccordion = (e) => {
        e.preventDefault();
        const id = Date.now();
        setAccordions([
            ...accordions,
            {
                id,
                title: __( 'New group', 'specifico' ),
                inputGroups: [[{ id: id + 1, key: createRowKey(), value: '' }, { id: id + 2, value: '' }]],
            },
        ]);
        setActiveAccordion(id);
    };

    const removeAccordion = (accordionId, e) => {
        e.preventDefault();
        setAccordions(accordions.filter(acc => acc.id !== accordionId));
    };

    const addInputGroup = (accordionId, e) => {
        e.preventDefault();
        setAccordions(accordions.map(acc => acc.id === accordionId
            ? { ...acc, inputGroups: [...acc.inputGroups, [{ id: Date.now(), key: createRowKey(), value: '' }, { id: Date.now() + 1, value: '' }]] }
            : acc));
    };

    const removeInputGroup = (accordionId, groupIndex, e) => {
        e.preventDefault();
        setAccordions(accordions.map(acc => acc.id === accordionId
            ? { ...acc, inputGroups: acc.inputGroups.filter((_, i) => i !== groupIndex) }
            : acc));
    };

    // A custom table stores each value with its row, and variation values use
    // the row key, so moving groups or rows needs no other bookkeeping.
    const moveAccordion = (from, to) => {
        setAccordions(prev => moveItem(prev, from, to));
    };

    const moveInputGroup = (accordionId, from, to) => {
        setAccordions(prev => prev.map(acc => acc.id === accordionId
            ? { ...acc, inputGroups: moveItem(acc.inputGroups, from, to) }
            : acc));
    };

    const handleInputChange = (accordionId, groupIndex, inputId, value) => {
        setAccordions(accordions.map(acc => {
            if (acc.id !== accordionId) return acc;
            return {
                ...acc,
                inputGroups: acc.inputGroups.map((row, ri) => {
                    if (ri !== groupIndex) return row;
                    return row.map(inp => inp.id === inputId ? { ...inp, value } : inp);
                }),
            };
        }));
    };

    const handleAccordionTitleChange = (accordionId, value) => {
        setAccordions(accordions.map(acc => acc.id === accordionId ? { ...acc, title: value } : acc));
    };

    const toggleAccordion = (accordionId) => {
        setActiveAccordion(activeAccordion === accordionId ? null : accordionId);
    };

    if (isLoading) {
        return <div className="p-4 text-[#9A9AAE] font-['Nunito']">{ __( 'Loading…', 'specifico' ) }</div>;
    }

    if (loadError) {
        return (
            <div className="flex items-center justify-between gap-3 p-4 font-['Nunito'] bg-[#FEF6F6] border border-[#F4DADA] rounded-xl">
                <span className="font-bold text-[13px] text-[#B91C1C]">{ __( 'The specification settings could not be loaded. Updating the product now leaves them unchanged.', 'specifico' ) }</span>
                <button type="button" onClick={bootstrap} className="flex-none h-8 px-3 bg-white border border-[#F4DADA] rounded-lg font-bold text-[12.5px] text-[#B91C1C] cursor-pointer hover:bg-[#FCEAEA] transition-colors">{ __( 'Try again', 'specifico' ) }</button>
            </div>
        );
    }

    // The rows the variation editor offers: labels and product-level values
    // come from whichever table this product renders. In Inherit mode the
    // product value is the inherit value, not the shared table default, so
    // the placeholders show what an empty variation field falls back to.
    // `typed` marks a value entered on this product, which a variation's own
    // WooCommerce value does not replace.
    const effectiveGroups = overrideMode === 'custom'
        ? accordions.map((g) => ({
            ...g,
            inputGroups: (g.inputGroups || []).map((row) => (row[1]
                ? [row[0], { ...row[1], typed: (row[1].value || '') !== '' }, ...row.slice(2)]
                : row)),
        }))
        : (Array.isArray(inherited?.groups) ? inherited.groups.map((g, gi) => ({
            ...g,
            inputGroups: (g.inputGroups || []).map((row, ri) => {
                const value = inheritValues[gi]?.[ri];
                if (value === undefined || !row[1]) {
                    return row;
                }
                // A cleared linked row follows its source again.
                if (row[1].source && value === '') {
                    return row;
                }
                return [row[0], { ...row[1], value, typed: value !== (row[1].value || '') }, ...row.slice(2)];
            }),
        })) : []);

    return (
        <div className="font-['Nunito'] text-sm text-[#54546A]">
            <input type="hidden" name="nonce" value={specificoAdminSettings.nonce} />

            {/* master toggle */}
            <div className="flex items-center justify-between gap-3.5 px-[15px] py-[13px] bg-[#FAFAFC] border border-[#EFEFF4] rounded-xl">
                <div>
                    <div className="font-bold text-[13.5px] text-[#23232E]">{ __( 'Enable specifications for this product', 'specifico' ) }</div>
                    <div className="font-medium text-[12px] text-[#9A9AAE] mt-0.5">{ __( 'Turn on to attach a spec table to this product.', 'specifico' ) }</div>
                </div>
                <Switch bare id="_specifico_spec" name="_specifico_spec" checked={status} onChange={() => setStatus(prev => !prev)} />
            </div>

            {status ? (
                <>
                    <input type="hidden" name="_specifico_override" value={overrideMode} />

                    <div className="mt-4 flex flex-col gap-3.5">
                        {/* mode selectors */}
                        <div className="grid grid-cols-2 gap-3">
                            <ModeSelector
                                selected={overrideMode === ''}
                                onClick={chooseInherit}
                                title={ __( 'Inherit from mapping', 'specifico' ) }
                                subtitle={ __( 'Use the rule from Specifico → Mapping. Update once, every matching product updates.', 'specifico' ) }
                            />
                            <ModeSelector
                                selected={overrideMode === 'custom'}
                                onClick={chooseCustomize}
                                title={ __( 'Customize for this product', 'specifico' ) }
                                subtitle={ __( 'Override the mapping with a one-off table just for this product.', 'specifico' ) }
                            />
                        </div>

                        {overrideMode === '' && (
                            <InheritPreview
                                inherited={inherited}
                                inheritValues={inheritValues}
                                onInheritValueChange={handleInheritValueChange}
                            />
                        )}

                        {overrideMode === 'custom' && (
                            <CustomEditor
                                accordions={accordions}
                                activeAccordion={activeAccordion}
                                specOptions={specOptions}
                                seedTable={seedTable}
                                onSeed={seedFromTable}
                                onStartBlank={startBlank}
                                onStartOver={startOver}
                                onToggle={toggleAccordion}
                                onAdd={addAccordion}
                                onRemove={removeAccordion}
                                onAddRow={addInputGroup}
                                onRemoveRow={removeInputGroup}
                                onMoveGroup={moveAccordion}
                                onMoveRow={moveInputGroup}
                                onTitleChange={handleAccordionTitleChange}
                                onValueChange={handleInputChange}
                            />
                        )}
                        {variations.length > 0 && (
                            <VariationValues
                                variations={variations}
                                activeVariation={activeVariation}
                                onSelectVariation={setActiveVariation}
                                groups={effectiveGroups}
                                values={varValues[activeVariation] || {}}
                                onChange={handleVariationValueChange}
                                onReset={resetActiveVariation}
                                onCopyToAll={copyActiveVariationToAll}
                            />
                        )}
                    </div>

                    {overrideMode === 'custom' && (
                        <HiddenGroupsPayload accordions={accordions} />
                    )}
                    {overrideMode === '' && inherited && (
                        <HiddenInheritValuesPayload inherited={inherited} inheritValues={inheritValues} />
                    )}
                    {variations.length > 0 && (
                        <HiddenVariationPayload variations={variations} varValues={varValues} />
                    )}
                    {varLoadError && (
                        <div className="mt-3.5 px-[15px] py-[11px] bg-[#FEF6F6] border border-[#F4DADA] rounded-xl font-bold text-[12.5px] text-[#B91C1C]">
                            { __( 'The per-variation values could not be loaded. They stay as they are when you update the product; reload the page to edit them.', 'specifico' ) }
                        </div>
                    )}
                </>
            ) : (
                <div className="mt-3.5 p-[18px] border border-dashed border-[#E2DFEF] rounded-xl text-center font-medium text-[12.5px] text-[#9A9AAE]">
                    { __( 'Specifications are off for this product. Turn the switch on to choose a table.', 'specifico' ) }
                </div>
            )}
        </div>
    );
};

const ModeSelector = ({ selected, onClick, title, subtitle }) => (
    <div
        onClick={onClick}
        className={
            "flex gap-[11px] p-[14px] rounded-xl cursor-pointer border-[1.5px] transition-colors " +
            (selected ? "border-[#6B66F7] bg-[#F6F5FF]" : "border-[#EFEFF4] bg-white hover:border-[#C9C7FB]")
        }
    >
        <span className={ "flex-none w-[18px] h-[18px] rounded-full border-[1.5px] flex items-center justify-center mt-px " + (selected ? "border-[#6B66F7]" : "border-[#CFCFDD]") }>
            {selected && <span className="w-2 h-2 rounded-full bg-[#6B66F7]" />}
        </span>
        <div>
            <div className="font-extrabold text-[13.5px] text-[#23232E]">{title}</div>
            <div className="font-medium text-[11.5px] leading-[1.45] text-[#9A9AAE] mt-[3px]">{subtitle}</div>
        </div>
    </div>
);

const InheritPreview = ({ inherited, inheritValues, onInheritValueChange }) => {
    const [showFields, setShowFields] = useState(true);

    if (!inherited) {
        return (
            <div className="p-[18px] border border-dashed border-[#E2DFEF] rounded-xl font-medium text-[12.5px] text-[#9A9AAE]">
                { __( 'No mapping rule matches this product yet.', 'specifico' ) }{' '}
                <a href="admin.php?page=specifico-mapping" className="text-[#6B66F7] font-bold">{ __( 'Set up a mapping rule', 'specifico' ) }</a>{' '}{ __( 'or switch to Customize.', 'specifico' ) }
            </div>
        );
    }

    const matchLabel = MATCH_LABEL[inherited.match_type] || inherited.match_type;
    const previewGroups = Array.isArray(inherited.groups) ? inherited.groups : [];

    return (
        <div className="border border-[#EFEFF4] rounded-xl overflow-hidden">
            <div className="px-4 py-3.5 bg-[#FAFAFC] border-b border-[#EFEFF4] flex items-center justify-between gap-3">
                <div>
                    <div className="font-semibold text-[12.5px] text-[#54546A]">{ __( 'Will display:', 'specifico' ) } <b className="text-[#23232E]">{inherited.table_name}</b></div>
                    <div className="font-semibold text-[11.5px] text-[#9A9AAE] mt-[3px]">
                        { sprintf( /* translators: %s: match type (category, tag, product, etc.). */ __( 'Matched via %s', 'specifico' ), matchLabel ) }{inherited.match_value ? <>: <span className="text-[#6B66F7]">{inherited.match_value}</span></> : null}
                    </div>
                </div>
                {previewGroups.length > 0 && (
                    <button type="button" onClick={() => setShowFields(prev => !prev)} className="inline-flex items-center gap-1.5 font-bold text-[12px] text-[#6B66F7] flex-none">
                        {showFields ? __( 'Hide fields', 'specifico' ) : __( 'Show fields', 'specifico' )}
                        <svg width="11" height="11" viewBox="0 0 12 12" fill="none" style={{ transform: showFields ? 'none' : 'rotate(-90deg)' }}><path d="M3 4.5 6 7.5 9 4.5" stroke="#6B66F7" strokeWidth="1.5" strokeLinecap="round" strokeLinejoin="round"/></svg>
                    </button>
                )}
            </div>

            {showFields && previewGroups.length > 0 && (
                <div className="px-4 pt-1.5 pb-4">
                    {previewGroups.map((g, gi) => (
                        <div key={gi}>
                            {g.title && (
                                <div className="font-bold text-[10.5px] tracking-[0.08em] uppercase text-[#A2A2B4] mt-3.5 mb-2">{g.title}</div>
                            )}
                            <div className="flex flex-col gap-2">
                                {(g.inputGroups || []).map((row, ri) => (
                                    <div key={ri} className="grid grid-cols-[140px_1fr] gap-2.5 items-center">
                                        <span className="flex items-center gap-1.5 min-w-0 font-semibold text-[13px] text-[#A2A2B4] bg-[#F5F5F9] px-[11px] py-2 rounded-lg" title={row[0]?.value}>
                                            <span className="truncate">{row[0]?.value}</span>
                                            {row[1]?.sourced && (inheritValues[gi]?.[ri] ?? row[1].value) === row[1].value && (
                                                <SourceChip
                                                    source={row[1].source}
                                                    acfTitle={ __( "This value comes from the product's ACF field.", 'specifico' ) }
                                                    wooTitle={ __( "This value comes from the product's WooCommerce data, as last saved. Update the product to see changes.", 'specifico' ) }
                                                />
                                            )}
                                        </span>
                                        <input
                                            type="text"
                                            value={inheritValues[gi]?.[ri] ?? (row[1]?.value || '')}
                                            placeholder={row[1]?.source ? row[1].value : undefined}
                                            onChange={(e) => onInheritValueChange(gi, ri, e.target.value)}
                                            className={META_FIELD + ' placeholder:!text-[#A2A2B4]'}
                                        />
                                    </div>
                                ))}
                            </div>
                        </div>
                    ))}
                    <div className="mt-3 font-medium text-[11.5px] text-[#9A9AAE]">{ __( 'Labels are locked to the mapped table. Edit values here to override them for this product only.', 'specifico' ) }{ previewGroups.some( ( g ) => ( g.inputGroups || [] ).some( ( r ) => r[1]?.sourced ) ) ? ' ' + __( "Rows marked Woo or ACF read the product's WooCommerce data or ACF field. Leave them unchanged to keep following it, or clear a row to go back to it.", 'specifico' ) : '' }</div>
                </div>
            )}
        </div>
    );
};

const CustomEditor = ({
    accordions, activeAccordion, specOptions, seedTable,
    onSeed, onStartBlank, onStartOver, onToggle, onAdd, onRemove, onAddRow, onRemoveRow,
    onMoveGroup, onMoveRow, onTitleChange, onValueChange,
}) => {
    // One sorter for the group list and every group's row list; the scope
    // keeps a drag inside the list it started in.
    const GROUPS = 'groups';
    const { rowProps, handleProps } = useSortable((from, to, scope) => (
        scope === GROUPS ? onMoveGroup(from, to) : onMoveRow(scope, from, to)
    ));

    if (accordions.length === 0) {
        return (
            <div className="flex items-center gap-2.5 flex-wrap px-3.5 py-3 bg-[#FAFAFC] border border-[#EFEFF4] rounded-xl">
                <span className="font-bold text-[12.5px] text-[#54546A]">{ __( 'Start with:', 'specifico' ) }</span>
                <div className="flex-1 min-w-[180px]">
                    <MultiSelect bare id="specifico-seed" placeholder={ __( 'Copy from an existing table…', 'specifico' ) } options={specOptions} value={seedTable} onChange={onSeed} />
                </div>
                <span className="font-semibold text-[12.5px] text-[#A2A2B4]">{ __( 'or', 'specifico' ) }</span>
                <button onClick={onStartBlank} type="button" className="font-bold text-[12.5px] text-[#6B66F7]">{ __( 'start blank', 'specifico' ) }</button>
            </div>
        );
    }

    return (
        <div className="flex flex-col gap-3">
            {accordions.map((accordion, groupIndex) => {
                const open = activeAccordion === accordion.id;
                const groupHandle = (
                    <SortHandle {...handleProps(groupIndex, accordions.length, GROUPS)} className="-ml-1.5 shrink-0" label={ accordion.title
                        ? /* translators: %s: group name. */ sprintf( __( 'Move %s', 'specifico' ), accordion.title )
                        : __( 'Move group', 'specifico' ) } />
                );
                if (!open) {
                    const attrCount = accordion.inputGroups?.length || 0;
                    return (
                        <div key={accordion.id} {...rowProps(groupIndex, GROUPS)} onClick={() => onToggle(accordion.id)} className="flex items-center gap-2.5 px-3.5 py-[11px] border border-[#EFEFF4] rounded-xl bg-white cursor-pointer hover:bg-[#FAFAFB] transition-colors">
                            {groupHandle}
                            <svg width="12" height="12" viewBox="0 0 12 12" fill="none" style={{ transform: 'rotate(-90deg)' }}><path d="M3 4.5 6 7.5 9 4.5" stroke="#9A9AAE" strokeWidth="1.6" strokeLinecap="round" strokeLinejoin="round"/></svg>
                            <span className="flex-1 font-bold text-[13px] text-[#23232E]">{accordion.title || __( 'Untitled group', 'specifico' )}</span>
                            <span className="font-semibold text-[12px] text-[#A2A2B4]">{
                                /* translators: %s: number of attributes. */
                                sprintf( _n( '%s attribute', '%s attributes', attrCount, 'specifico' ), attrCount )
                            }</span>
                        </div>
                    );
                }
                return (
                    <div key={accordion.id} {...rowProps(groupIndex, GROUPS)} className="border border-[#EFEFF4] rounded-xl overflow-hidden">
                        <div className="flex items-center gap-2.5 px-3.5 py-[11px] bg-[#F6F5FF] border-b border-[#EFEFF4]">
                            {groupHandle}
                            <button type="button" onClick={() => onToggle(accordion.id)} aria-label={ __( 'Collapse group', 'specifico' ) }>
                                <svg width="12" height="12" viewBox="0 0 12 12" fill="none"><path d="M3 4.5 6 7.5 9 4.5" stroke="#6B66F7" strokeWidth="1.6" strokeLinecap="round" strokeLinejoin="round"/></svg>
                            </button>
                            <input
                                value={accordion.title}
                                onChange={(e) => onTitleChange(accordion.id, e.target.value)}
                                placeholder={ __( 'Group name', 'specifico' ) }
                                className="flex-1 !h-8 !min-h-0 box-border !border !border-[#E2DFFF] !bg-white !rounded-lg !px-[11px] !py-0 !m-0 font-bold !text-[13px] !text-[#23232E] !shadow-none !outline-none focus:!border-[#6B66F7] focus:!shadow-[0_0_0_3px_rgba(107,102,247,0.16)] focus:!ring-0"
                            />
                            <TrashBtn onClick={(e) => onRemove(accordion.id, e)} label={ __( 'Remove group', 'specifico' ) } size={30} />
                        </div>
                        <div className="px-3.5 py-3 flex flex-col gap-[9px]">
                            {accordion.inputGroups.map((row, rowIndex) => (
                                <div key={row[0]?.key || rowIndex} {...rowProps(rowIndex, accordion.id)} className="grid grid-cols-[24px_1fr_1fr_32px] gap-[9px] items-center rounded-lg">
                                    <SortHandle {...handleProps(rowIndex, accordion.inputGroups.length, accordion.id)} label={ row[0]?.value
                                        ? /* translators: %s: attribute name. */ sprintf( __( 'Move %s', 'specifico' ), row[0].value )
                                        : __( 'Move attribute', 'specifico' ) } />
                                    {row.map((input, ci) => {
                                        const sourced = ci === 1 && !!input.source;
                                        const field = (
                                            <input
                                                key={input.id}
                                                type="text"
                                                value={input.value}
                                                placeholder={sourced ? (input.sourceValue || input.fallback || '') : undefined}
                                                onChange={(e) => onValueChange(accordion.id, rowIndex, input.id, e.target.value)}
                                                className={`w-full !h-9 !min-h-0 box-border !border !border-[#E7E7EF] !bg-white !rounded-lg !px-[11px] !py-0 !m-0 font-medium !text-[13px] !text-[#23232E] placeholder:!text-[#B4B4C2] !shadow-none !outline-none focus:!border-[#6B66F7] focus:!shadow-[0_0_0_3px_rgba(107,102,247,0.16)] focus:!ring-0${sourced ? ' !pr-12' : ''}`}
                                            />
                                        );
                                        if (!sourced) {
                                            return field;
                                        }
                                        return (
                                            <div key={input.id} className="relative">
                                                {field}
                                                {(input.value || '') === '' && (
                                                    <SourceChip
                                                        source={input.source}
                                                        acfTitle={ __( "Left empty, this row shows the product's ACF field.", 'specifico' ) }
                                                        wooTitle={ __( "Left empty, this row shows the product's WooCommerce data, as last saved.", 'specifico' ) }
                                                        className="absolute right-2 top-1/2 -translate-y-1/2 pointer-events-none"
                                                    />
                                                )}
                                            </div>
                                        );
                                    })}
                                    <button type="button" onClick={(e) => onRemoveRow(accordion.id, rowIndex, e)} aria-label={ __( 'Remove row', 'specifico' ) } className="inline-flex items-center justify-center w-8 h-8 bg-[#F5F5F9] rounded-lg hover:bg-[#EFE9E9] transition-colors">
                                        <svg width="12" height="12" viewBox="0 0 12 12" fill="none"><path d="M3 3l6 6M9 3l-6 6" stroke="#B4B4C2" strokeWidth="1.6" strokeLinecap="round"/></svg>
                                    </button>
                                </div>
                            ))}
                            <button type="button" onClick={(e) => onAddRow(accordion.id, e)} className="self-start inline-flex items-center gap-1.5 h-8 px-3 bg-[#EDEBFF] text-[#6B66F7] border-none rounded-lg font-bold text-[12px] cursor-pointer hover:bg-[#E2DFFF] mt-0.5 transition-colors">
                                <span className="text-[15px] leading-none">+</span> { __( 'Add attribute', 'specifico' ) }
                            </button>
                        </div>
                    </div>
                );
            })}
            <div className="flex gap-2.5 mt-0.5">
                <button type="button" onClick={onAdd} className="inline-flex items-center gap-[7px] h-[38px] px-3.5 bg-[#6B66F7] text-white border-none rounded-[9px] font-bold text-[12.5px] cursor-pointer shadow-[0_5px_14px_-4px_rgba(107,102,247,0.55)] hover:bg-[#5a55e8] transition-colors">
                    <span className="text-[16px] leading-none">+</span> { __( 'Add group', 'specifico' ) }
                </button>
                <button type="button" onClick={onStartOver} className="h-[38px] px-3.5 bg-white border border-[#E7E7EF] rounded-[9px] font-bold text-[12.5px] text-[#9A9AAE] cursor-pointer hover:bg-[#F5F5F9] hover:text-[#54546A] transition-colors">{ __( 'Start over', 'specifico' ) }</button>
            </div>
        </div>
    );
};

const HiddenGroupsPayload = ({ accordions }) => (
    <>
        {accordions.map((accordion, ai) => (
            <React.Fragment key={accordion.id}>
                <input type="hidden" name={`_specifico_groups[${ai}][id]`} value={accordion.id} />
                <input type="hidden" name={`_specifico_groups[${ai}][title]`} value={accordion.title || ''} />
                {accordion.inputGroups.map((row, ri) => row.map((field, fi) => (
                    <React.Fragment key={`${ri}-${fi}`}>
                        <input
                            type="hidden"
                            name={`_specifico_groups[${ai}][inputGroups][${ri}][${fi}][id]`}
                            value={field.id || fi + 1}
                        />
                        {fi === 0 && (
                            <input
                                type="hidden"
                                name={`_specifico_groups[${ai}][inputGroups][${ri}][${fi}][key]`}
                                value={field.key || ''}
                            />
                        )}
                        <input
                            type="hidden"
                            name={`_specifico_groups[${ai}][inputGroups][${ri}][${fi}][value]`}
                            value={field.value || ''}
                        />
                        {fi === 1 && field.source && (
                            <>
                                <input
                                    type="hidden"
                                    name={`_specifico_groups[${ai}][inputGroups][${ri}][${fi}][source]`}
                                    value={field.source}
                                />
                                <input
                                    type="hidden"
                                    name={`_specifico_groups[${ai}][inputGroups][${ri}][${fi}][fallback]`}
                                    value={field.fallback || ''}
                                />
                            </>
                        )}
                    </React.Fragment>
                )))}
            </React.Fragment>
        ))}
    </>
);

// Posts only the rows whose value differs from the mapped table. A row left at
// the table's value is not stored, so it keeps following the table when the
// shared groups change. The marker tells the save handler the payload was
// sent, so it can clear the stored overrides when no row differs.
const HiddenInheritValuesPayload = ({ inherited, inheritValues }) => {
    const previewGroups = Array.isArray(inherited?.groups) ? inherited.groups : [];
    return (
        <>
            <input type="hidden" name="_specifico_inherit_values_present" value="1" />
            {previewGroups.map((g, gi) =>
                (g.inputGroups || []).map((row, ri) => {
                    const tableValue = row[1]?.value || '';
                    const value = inheritValues[gi]?.[ri] ?? tableValue;
                    if (value === tableValue) {
                        return null;
                    }
                    return (
                        <input
                            key={`${gi}-${ri}`}
                            type="hidden"
                            name={`_specifico_inherit_values[${gi}][${ri}]`}
                            value={value}
                        />
                    );
                })
            )}
        </>
    );
};

const VariationValues = ({ variations, activeVariation, onSelectVariation, groups, values, onChange, onReset, onCopyToAll }) => {
    const [showFields, setShowFields] = useState(true);
    const previewGroups = Array.isArray(groups) ? groups : [];

    if (previewGroups.length === 0) {
        return null;
    }

    // What the shopper sees while the field is empty: the variation's own
    // WooCommerce value on a linked row, else the product's value.
    const sourced = variations.find((v) => v.id === activeVariation)?.sourced || {};
    const placeholderFor = (cell) => {
        if (!cell) {
            return '';
        }
        const own = cell.source && !cell.typed ? sourced[cell.source] : '';
        return own || cell.value || cell.sourceValue || cell.fallback || '';
    };

    return (
        <div className="border border-[#EFEFF4] rounded-xl overflow-hidden">
            <div className="px-4 py-3.5 bg-[#FAFAFC] border-b border-[#EFEFF4] flex items-center justify-between gap-3 flex-wrap">
                <div className="flex-1 min-w-[210px]">
                    <div className="font-semibold text-[12.5px] text-[#54546A]">{ __( 'Per-variation values', 'specifico' ) }</div>
                    <div className="font-semibold text-[11.5px] text-[#9A9AAE] mt-[3px]">{ __( 'Edit a value for one variation. Empty fields fall back to the product value.', 'specifico' ) }</div>
                </div>
                <div className="flex-none min-w-[230px]">
                    <select
                        aria-label={ __( 'Variation', 'specifico' ) }
                        value={activeVariation ?? ''}
                        onChange={(e) => onSelectVariation(Number(e.target.value))}
                        className={META_FIELD + ' w-full cursor-pointer'}
                    >
                        {variations.map(v => (
                            <option key={v.id} value={v.id}>
                                {v.label || `#${v.id}`}{v.default ? ` · ${__( 'default', 'specifico' )}` : ''}
                            </option>
                        ))}
                    </select>
                </div>
                <button type="button" onClick={() => setShowFields(prev => !prev)} className="inline-flex items-center gap-1.5 font-bold text-[12px] text-[#6B66F7] flex-none">
                    {showFields ? __( 'Hide fields', 'specifico' ) : __( 'Show fields', 'specifico' )}
                    <svg width="11" height="11" viewBox="0 0 12 12" fill="none" style={{ transform: showFields ? 'none' : 'rotate(-90deg)' }}><path d="M3 4.5 6 7.5 9 4.5" stroke="#6B66F7" strokeWidth="1.5" strokeLinecap="round" strokeLinejoin="round"/></svg>
                </button>
            </div>

            {showFields && (
                <div className="px-4 pt-1.5 pb-4">
                    {previewGroups.map((g, gi) => (
                        <div key={gi}>
                            {g.title && (
                                <div className="font-bold text-[10.5px] tracking-[0.08em] uppercase text-[#A2A2B4] mt-3.5 mb-2">{g.title}</div>
                            )}
                            <div className="flex flex-col gap-2">
                                {(g.inputGroups || []).map((row, ri) => {
                                    const rowKey = row[0]?.key || `position-${gi}-${ri}`;
                                    return (
                                    <div key={rowKey} className="grid grid-cols-[140px_1fr] gap-2.5 items-center">
                                        <span className="font-semibold text-[13px] text-[#A2A2B4] bg-[#F5F5F9] px-[11px] py-2 rounded-lg truncate" title={row[0]?.value}>
                                            {row[0]?.value}
                                        </span>
                                        <input
                                            type="text"
                                            value={values[rowKey] ?? ''}
                                            placeholder={placeholderFor(row[1])}
                                            onChange={(e) => onChange(rowKey, e.target.value)}
                                            className={META_FIELD + ' placeholder:!text-[#A2A2B4]'}
                                        />
                                    </div>
                                    );
                                })}
                            </div>
                        </div>
                    ))}
                    <div className="mt-3 flex items-center justify-between gap-3 flex-wrap">
                        <div className="font-medium text-[11.5px] text-[#9A9AAE]">{ __( "Empty fields inherit the product value. Rows linked to WooCommerce show the variation's own value. Attribute rows update automatically and cannot be edited here.", 'specifico' ) }</div>
                        <div className="flex items-center gap-2">
                            <button type="button" onClick={onReset} className="h-8 px-3 bg-white border border-[#E7E7EF] rounded-lg font-bold text-[12px] text-[#77778B] hover:bg-[#F5F5F9] transition-colors">
                                { __( 'Reset variation', 'specifico' ) }
                            </button>
                            {variations.length > 1 && (
                                <button type="button" onClick={onCopyToAll} className="h-8 px-3 bg-[#EDEBFF] border-none rounded-lg font-bold text-[12px] text-[#6B66F7] hover:bg-[#E2DFFF] transition-colors">
                                    { __( 'Copy to all', 'specifico' ) }
                                </button>
                            )}
                        </div>
                    </div>
                </div>
            )}
        </div>
    );
};

const HiddenVariationPayload = ({ variations, varValues }) => {
    const inputs = [
        <input key="present" type="hidden" name="_specifico_var_values_present" value="1" />,
    ];
    variations.forEach(v => {
        const rows = varValues[v.id] || {};
        Object.keys(rows).forEach(rowKey => {
            const value = rows[rowKey];
            if (value === undefined || value === null || value === '') {
                return;
            }
            inputs.push(
                <input
                    key={`${v.id}-${rowKey}`}
                    type="hidden"
                    name={`_specifico_var_values[${v.id}][${rowKey}]`}
                    value={value}
                />
            );
        });
    });
    return <>{inputs}</>;
};

export default Options;
