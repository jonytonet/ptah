/**
 * Search everything (Ctrl+K; partials/global-search.blade.php): the screens of
 * the menu, which the layout already has, and the records the server finds in
 * the screens that opt in. Framework-free; react/search.tsx and vue/search.ts
 * draw it.
 */
import type { PtahApi } from './api';
import { searchMenu, trailOf } from './layout';
import type { MenuLink, SearchGroup } from './types';

export const SEARCH_MIN = 2;
const SCREENS = 6;
const WAIT_MS = 250;

export function isSearchShortcut(event: KeyboardEvent): boolean {
    return (event.ctrlKey || event.metaKey) && !event.altKey && !event.shiftKey && event.key.toLowerCase() === 'k';
}

export interface SearchLine {
    /** Its place in the whole list: the arrows walk over it. */
    at: number;
    title: string;
    detail: string;
    url: string;
    target?: string;
    /** A record opens its screen filtered on it, with a page load: the screen may be the one already open. */
    record: boolean;
}

export interface SearchSection {
    title: string;
    lines: SearchLine[];
}

/** The screens first, then the records of each screen. */
export function searchSections(links: MenuLink[], query: string, groups: SearchGroup[], screensTitle: string): SearchSection[] {
    let at = 0;
    const screens = searchMenu(links, query).slice(0, SCREENS);
    const sections: SearchSection[] = [
        { title: screensTitle, lines: screens.map((link) => ({ at: at++, title: link.label, detail: trailOf(link).join(' · '), url: link.url, target: link.target, record: false })) },
        ...groups.map((group) => ({ title: group.title, lines: group.items.map((item) => ({ at: at++, title: item.title, detail: item.detail, url: item.url, record: true })) })),
    ];

    return sections.filter((section) => section.lines.length > 0);
}

export interface RecordSearch {
    groups: SearchGroup[];
    status: 'idle' | 'loading' | 'failed';
}

/** Asks for the records a moment after the last key; only the newest answer counts. */
export function recordSearch(api: PtahApi, url: string, show: (state: RecordSearch) => void): { type: (query: string) => void; stop: () => void } {
    let timer: ReturnType<typeof setTimeout> | undefined;
    let asked = 0;
    let groups: SearchGroup[] = [];
    const answer = (found: SearchGroup[], status: RecordSearch['status']) => {
        groups = found;
        show({ groups, status });
    };

    return {
        type(query) {
            clearTimeout(timer);
            const mine = ++asked;
            const term = query.trim();
            if ([...term].length < SEARCH_MIN) {
                answer([], 'idle');

                return;
            }
            // What is on the screen stays until the new answer.
            show({ groups, status: 'loading' });
            timer = setTimeout(() => {
                api.search(url, term)
                    .then((found) => mine === asked && answer(found, 'idle'))
                    .catch(() => mine === asked && answer([], 'failed'));
            }, WAIT_MS);
        },
        stop() {
            clearTimeout(timer);
            asked++;
        },
    };
}
