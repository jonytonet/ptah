import { useEffect, useMemo, useRef, useState } from 'react';
import { isFailedLookup } from '../../core/controller';
import { fillWord, optionLines } from '../../core/crud/form';
import { debounce } from '../../core/form';
import type { Words } from '../../core/i18n';
import { addLink, dropLink, linkItems, linkOptions, type LinkItem } from '../../core/links';
import type { LookupItem } from '../../core/types';
import { useFloating } from '../float';

export interface LinksProps {
    id: string;
    value: unknown;
    disabled?: boolean;
    required?: boolean;
    invalid?: boolean;
    describedBy?: string;
    placeholder?: string;
    /** The options open above the field. */
    opensUp?: boolean;
    t: Words;
    search: (query: string) => Promise<LookupItem[]>;
    onValue: (items: LinkItem[]) => void;
}

/** Several related records (`manytomany`): a chip for each one, and a search to add more. */
export function PtahLinks({ id, value, disabled, required, invalid, describedBy, placeholder, opensUp, t, search, onValue }: LinksProps) {
    const items = linkItems(value);
    const [query, setQuery] = useState('');
    const [found, setFound] = useState<LookupItem[] | null>(null);
    const [active, setActive] = useState(-1);
    const [loading, setLoading] = useState(false);
    const [failed, setFailed] = useState(false);
    const seq = useRef(0);
    const root = useRef<HTMLDivElement>(null);
    const input = useRef<HTMLInputElement>(null);
    const open = found !== null;
    const list = useFloating<HTMLUListElement>(root, open, opensUp === true);
    const options = linkOptions(items, found ?? []);

    const fetchNow = (text: string) => {
        const mine = ++seq.current;
        setLoading(true);
        setFound((current) => current ?? []);
        void search(text).then((answer) => {
            if (mine === seq.current) {
                setFailed(isFailedLookup(answer));
                setFound(answer);
                setActive(-1);
                setLoading(false);
            }
        });
    };
    const latest = useRef(fetchNow);
    latest.current = fetchNow;
    const run = useMemo(() => debounce((text: string) => latest.current(text), 250), []);
    const close = () => {
        run.cancel();
        seq.current++;
        setFound(null);
        setLoading(false);
        setActive(-1);
    };
    useEffect(() => () => run.cancel(), [run]);
    // Locked (the parent was cleared), or an error under the field: the list closes.
    useEffect(() => {
        if (disabled || invalid) {
            close();
        }
    }, [disabled, invalid]); // eslint-disable-line react-hooks/exhaustive-deps

    const pick = (option: LookupItem) => {
        onValue(addLink(items, option));
        setActive(-1);
        if (query !== '') {
            setQuery('');
            fetchNow('');
        }
        input.current?.focus();
    };
    const drop = (at: number) => {
        onValue(dropLink(items, at));
        input.current?.focus();
    };
    const optionId = (index: number) => `${id}-opt-${index}`;
    const moveTo = (next: number) => {
        setActive(next);
        document.getElementById(optionId(next))?.scrollIntoView?.({ block: 'nearest' });
    };

    return (
        <div
            className="pc-combo"
            ref={root}
            onBlur={(event) => {
                if (!root.current?.contains(event.relatedTarget as Node | null)) {
                    close();
                    setQuery('');
                }
            }}
        >
            <div className={`pc-links${invalid ? ' pc-links--error' : ''}`} onClick={(event) => event.target === event.currentTarget && input.current?.focus()}>
                {items.map((item, at) => (
                    <span className="pc-chip" key={item.value}>
                        <span className="pc-links-name">{item.label}</span>
                        <button type="button" title={fillWord(t.linksRemove, { name: item.label })} aria-label={fillWord(t.linksRemove, { name: item.label })} onClick={() => drop(at)}>
                            &times;
                        </button>
                    </span>
                ))}
                <input
                    ref={input}
                    id={id}
                    type="text"
                    role="combobox"
                    aria-expanded={open}
                    aria-controls={`${id}-list`}
                    aria-autocomplete="list"
                    aria-activedescendant={open && active >= 0 ? optionId(active) : undefined}
                    aria-invalid={invalid || undefined}
                    aria-required={required || undefined}
                    aria-describedby={describedBy}
                    autoComplete="off"
                    placeholder={placeholder ?? t.typeToSearch}
                    disabled={disabled}
                    value={query}
                    onFocus={() => !open && run(query)}
                    onChange={(event) => {
                        // A search is not a change of the record: the form stays as it was.
                        event.stopPropagation();
                        setQuery(event.target.value);
                        run(event.target.value);
                    }}
                    onKeyDown={(event) => {
                        if (event.key === 'ArrowDown') {
                            event.preventDefault();
                            if (open) {
                                moveTo(Math.min(options.length - 1, active + 1));
                            } else {
                                fetchNow(query);
                            }
                        } else if (event.key === 'ArrowUp' && open) {
                            event.preventDefault();
                            moveTo(Math.max(0, active - 1));
                        } else if (event.key === 'Enter') {
                            // Enter here chooses; it never sends the form.
                            event.preventDefault();
                            if (open && !loading && options[active]) {
                                pick(options[active]);
                            }
                        } else if (event.key === 'Backspace' && query === '' && items.length > 0) {
                            drop(items.length - 1);
                        } else if (event.key === 'Escape' && open) {
                            event.stopPropagation();
                            close();
                        }
                    }}
                />
            </div>
            {open && (
                <ul ref={list} className={`pc-combo-list${opensUp ? ' pc-combo-list--up' : ''}`} id={`${id}-list`} role="listbox" aria-multiselectable="true" aria-busy={loading || undefined}>
                    {loading && (
                        <li className="pc-combo-note" role="status">
                            {t.lookupLoading}
                        </li>
                    )}
                    {!loading && failed && (
                        <li className="pc-combo-note pc-combo-note--error" role="alert">
                            {t.lookupFailed}
                        </li>
                    )}
                    {!loading && !failed && options.length === 0 && <li className="pc-combo-note">{t.noResults}</li>}
                    {!loading &&
                        options.map((option, index) => (
                            <li
                                key={String(option.value)}
                                id={optionId(index)}
                                role="option"
                                aria-selected={index === active}
                                className="pc-combo-item"
                                onMouseMove={() => setActive(index)}
                                onMouseDown={(event) => event.preventDefault()}
                                onClick={() => pick(option)}
                            >
                                {String(option.label)}
                                {optionLines(option).map((line, n) => (
                                    <span key={n} className="pc-combo-line">
                                        {line}
                                    </span>
                                ))}
                            </li>
                        ))}
                </ul>
            )}
        </div>
    );
}
