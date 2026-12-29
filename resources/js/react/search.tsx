/** Search everything (Ctrl+K): the button of the top bar and its dialog. Mirrors vue/search.ts. */
import { useEffect, useMemo, useRef, useState } from 'react';
import type { MouseEvent as ReactMouseEvent, KeyboardEvent as ReactKeyboardEvent } from 'react';
import type { MenuLink, PtahApi, Words } from '../core';
import { trapFocus } from '../core/focus';
import { isSearchShortcut, recordSearch, SEARCH_MIN, searchSections } from '../core/global-search';
import type { RecordSearch, SearchLine } from '../core/global-search';

export interface PtahSearchProps {
    api: PtahApi;
    /** `search.url` of the menu. */
    url: string;
    links: MenuLink[];
    t: Words;
    onFollow: (url: string, target?: string) => void;
}

export function PtahSearch({ api, url, links, t, onFollow }: PtahSearchProps) {
    const [open, setOpen] = useState(false);
    // The query and what it found stay for the next time it opens.
    const [query, setQuery] = useState('');
    const [found, setFound] = useState<RecordSearch>({ groups: [], status: 'idle' });
    const [active, setActive] = useState(0);
    const panel = useRef<HTMLDivElement>(null);
    const input = useRef<HTMLInputElement>(null);
    const search = useMemo(() => recordSearch(api, url, setFound), [api, url]);
    useEffect(() => () => search.stop(), [search]);

    useEffect(() => {
        const onKey = (event: KeyboardEvent) => {
            if (isSearchShortcut(event)) {
                event.preventDefault();
                setOpen((value) => !value);
            }
        };
        document.addEventListener('keydown', onKey);

        return () => document.removeEventListener('keydown', onKey);
    }, []);

    useEffect(() => {
        if (!open || !panel.current) {
            return;
        }
        const release = trapFocus(panel.current);
        input.current?.focus();
        input.current?.select();

        return release;
    }, [open]);

    const sections = searchSections(links, query, found.groups, t.searchScreens);
    const lines = sections.flatMap((section) => section.lines);
    const at = Math.min(active, Math.max(lines.length - 1, 0));
    const go = (line: SearchLine | undefined) => {
        if (!line) {
            return;
        }
        setOpen(false);
        if (line.record) {
            window.location.assign(line.url);
        } else {
            onFollow(line.url, line.target);
        }
    };
    const move = (step: number) => {
        if (lines.length > 0) {
            const next = (at + step + lines.length) % lines.length;
            setActive(next);
            document.getElementById(`pl-search-${next}`)?.scrollIntoView?.({ block: 'nearest' });
        }
    };
    const onKeyDown = (event: ReactKeyboardEvent) => {
        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            move(event.key === 'ArrowDown' ? 1 : -1);
        } else if (event.key === 'Enter') {
            event.preventDefault();
            go(lines[at]);
        }
    };
    const short = [...query.trim()].length < SEARCH_MIN;

    return (
        <>
            <button type="button" className="pl-icon-btn pl-search-btn" aria-label={t.searchOpen} title={`${t.searchOpen} (Ctrl+K)`} aria-keyshortcuts="Control+K Meta+K" onClick={() => setOpen(true)}>
                <i className="bx bx-search" aria-hidden="true" />
                <kbd className="pl-search-kbd" aria-hidden="true">
                    Ctrl K
                </kbd>
            </button>
            {open && (
                <div
                    className="pl-search"
                    onMouseDown={(event) => event.target === event.currentTarget && setOpen(false)}
                    onKeyDown={(event) => {
                        if (event.key === 'Escape') {
                            event.stopPropagation();
                            setOpen(false);
                        }
                    }}
                >
                    <div ref={panel} className="pl-search-panel" role="dialog" aria-modal="true" aria-label={t.searchOpen}>
                        <div className="pl-search-field">
                            <i className="bx bx-search" aria-hidden="true" />
                            <input
                                ref={input}
                                type="text"
                                autoComplete="off"
                                spellCheck={false}
                                role="combobox"
                                aria-autocomplete="list"
                                aria-controls="pl-search-list"
                                aria-expanded={lines.length > 0}
                                aria-activedescendant={lines.length > 0 ? `pl-search-${at}` : undefined}
                                aria-label={t.searchPlaceholder}
                                placeholder={t.searchPlaceholder}
                                value={query}
                                onChange={(event) => {
                                    setQuery(event.target.value);
                                    setActive(0);
                                    search.type(event.target.value);
                                }}
                                onKeyDown={onKeyDown}
                            />
                            <button type="button" className="pl-search-close" aria-label={t.close} onClick={() => setOpen(false)}>
                                <i className="bx bx-x" aria-hidden="true" />
                            </button>
                        </div>
                        {lines.length > 0 && (
                            <div id="pl-search-list" className="pl-search-list" role="listbox" aria-label={t.searchOpen}>
                                {sections.map((section, index) => (
                                    <div key={index} role="group" aria-label={section.title}>
                                        <p className="pl-search-head" aria-hidden="true">
                                            {section.title}
                                        </p>
                                        {section.lines.map((line) => (
                                            <a
                                                key={line.at}
                                                id={`pl-search-${line.at}`}
                                                className="pl-search-line"
                                                role="option"
                                                tabIndex={-1}
                                                aria-selected={line.at === at}
                                                href={line.url}
                                                onMouseMove={() => setActive(line.at)}
                                                onClick={(event: ReactMouseEvent) => {
                                                    if (!event.ctrlKey && !event.metaKey && !event.shiftKey) {
                                                        event.preventDefault();
                                                        go(line);
                                                    }
                                                }}
                                            >
                                                <span className="pl-search-title">{line.title}</span>
                                                {line.detail !== '' && <span className="pl-search-detail">{line.detail}</span>}
                                            </a>
                                        ))}
                                    </div>
                                ))}
                            </div>
                        )}
                        <p className="pl-search-note" role="status">
                            {found.status === 'loading' && <span>{t.searchLoading}</span>}
                            {found.status === 'failed' && <span className="pl-search-failed">{t.searchFailed}</span>}
                            {found.status === 'idle' && lines.length === 0 && <span>{short ? t.searchHint : t.searchNone}</span>}
                        </p>
                    </div>
                </div>
            )}
        </>
    );
}
