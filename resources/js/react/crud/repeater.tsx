import { useEffect, useRef } from 'react';
import { fillWord } from '../../core/crud/form';
import type { Words } from '../../core/i18n';
import { REPEATER_ICONS, blankRow, cellText, isOn, moveRow, removeRow, repeaterRows, setCell, type RepeaterRow } from '../../core/repeater';
import type { Repeater } from '../../core/types';

interface RepeaterProps {
    id: string;
    /** The id of the visible name of the field. */
    labelledBy: string;
    repeater: Repeater;
    value: unknown;
    invalid?: boolean;
    describedBy?: string;
    t: Words;
    onValue: (rows: RepeaterRow[]) => void;
}

function Glyph({ name }: { name: keyof typeof REPEATER_ICONS }) {
    return (
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={2} strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
            <path d={REPEATER_ICONS[name]} />
        </svg>
    );
}

/** The lines of a list (`repeater`): add, remove, and reorder. */
export function PtahRepeater({ id, labelledBy, repeater, value, invalid, describedBy, t, onValue }: RepeaterProps) {
    const lines = useRef<HTMLDivElement>(null);
    const add = useRef<HTMLButtonElement>(null);
    const focus = useRef<'last' | 'add' | null>(null);
    const rows = repeaterRows(value);

    useEffect(() => {
        const next = focus.current === 'last' ? lines.current?.lastElementChild?.querySelector<HTMLElement>('input, select') : focus.current === 'add' ? add.current : null;
        focus.current = null;
        next?.focus();
    }, [value]);

    return (
        <div id={id} role="group" aria-labelledby={labelledBy} aria-describedby={describedBy} className={`pc-rep${invalid ? ' pc-rep--error' : ''}`}>
            <div className="pc-rep-lines" ref={lines}>
                {rows.map((row, at) => {
                    const line = { line: String(at + 1) };
                    const [up, down, remove] = [t.repeaterUp, t.repeaterDown, t.repeaterRemove].map((text) => fillWord(text, line));

                    return (
                        <div className="pc-rep-line" key={at}>
                            <span className="pc-rep-n" aria-hidden="true">
                                {at + 1}
                            </span>
                            <div className="pc-rep-cells">
                                {repeater.fields.map((field) => {
                                    const set = (next: unknown) => onValue(setCell(rows, at, field.name, next));
                                    const cell = row[field.name];

                                    return (
                                        <label key={field.name} className={`pc-rep-cell${field.type === 'boolean' ? ' pc-rep-cell--check' : ''}`}>
                                            <span>
                                                {field.label}
                                                {field.required && (
                                                    <span className="pc-required" aria-hidden="true">
                                                        {' '}
                                                        *
                                                    </span>
                                                )}
                                            </span>
                                            {field.type === 'boolean' ? (
                                                <input type="checkbox" checked={isOn(cell)} onChange={(event) => set(event.target.checked)} />
                                            ) : field.type === 'select' ? (
                                                <select className="pc-input" value={cellText(cell)} aria-required={field.required || undefined} onChange={(event) => set(event.target.value)}>
                                                    <option value="" />
                                                    {field.options?.map((option) => (
                                                        <option key={option.value} value={option.value}>
                                                            {option.label}
                                                        </option>
                                                    ))}
                                                </select>
                                            ) : (
                                                <input
                                                    className="pc-input"
                                                    type={field.type}
                                                    step={field.type === 'number' ? 'any' : undefined}
                                                    value={cellText(cell)}
                                                    aria-required={field.required || undefined}
                                                    onChange={(event) => set(event.target.value)}
                                                />
                                            )}
                                        </label>
                                    );
                                })}
                            </div>
                            <div className="pc-rep-tools">
                                <button type="button" className="pc-rich-btn" title={up} aria-label={up} disabled={at === 0} onClick={() => onValue(moveRow(rows, at, -1))}>
                                    <Glyph name="up" />
                                </button>
                                <button type="button" className="pc-rich-btn" title={down} aria-label={down} disabled={at === rows.length - 1} onClick={() => onValue(moveRow(rows, at, 1))}>
                                    <Glyph name="down" />
                                </button>
                                <button
                                    type="button"
                                    className="pc-rich-btn"
                                    title={remove}
                                    aria-label={remove}
                                    onClick={() => {
                                        focus.current = 'add';
                                        onValue(removeRow(rows, at));
                                    }}
                                >
                                    <Glyph name="remove" />
                                </button>
                            </div>
                        </div>
                    );
                })}
            </div>
            {rows.length === 0 && <p className="pc-rep-none">{t.repeaterNone}</p>}
            <button
                type="button"
                ref={add}
                className="pc-rep-add"
                data-ptah-repeater-add={id}
                disabled={rows.length >= repeater.max}
                onClick={() => {
                    focus.current = 'last';
                    onValue([...rows, blankRow(repeater.fields)]);
                }}
            >
                <Glyph name="add" /> {t.repeaterAdd}
            </button>
        </div>
    );
}
