/**
 * The editor of a formatted text (`richtext`): what React and Vue share.
 *
 * The server writes the HTML again on opening and on saving, with a short list
 * of tags, so what the browser sends is never trusted. `pasted` only keeps
 * what is pasted close to what the server will keep.
 */
import type { Words } from './i18n';

export type RichTool = 'bold' | 'italic' | 'underline' | 'h2' | 'h3' | 'ul' | 'ol' | 'quote' | 'link' | 'clear';

export const RICH_TOOLS: { name: RichTool; path: string; word: keyof Words }[] = [
    { name: 'bold', path: 'M7 5h6a3.5 3.5 0 0 1 0 7H7zM7 12h7a3.5 3.5 0 0 1 0 7H7z', word: 'richBold' },
    { name: 'italic', path: 'M10 5h8M6 19h8M14 5l-4 14', word: 'richItalic' },
    { name: 'underline', path: 'M7 4v7a5 5 0 0 0 10 0V4M5 20h14', word: 'richUnderline' },
    { name: 'h2', path: 'M4 5v14M12 5v14M4 12h8M16 11c0-2 4-2 4 .2 0 1.8-4 3.3-4 5.8h4', word: 'richH2' },
    { name: 'h3', path: 'M4 5v14M12 5v14M4 12h8M16 9.5h4l-2.5 3c3.5 0 3.5 4.5-1.5 4', word: 'richH3' },
    { name: 'ul', path: 'M9 6h11M9 12h11M9 18h11M4 6h.01M4 12h.01M4 18h.01', word: 'richUl' },
    { name: 'ol', path: 'M10 6h10M10 12h10M10 18h10M4 5l1.5-1v4.5M4 14.5c0-1.5 3-1.5 3 .2 0 1.3-3 2-3 3.3h3', word: 'richOl' },
    { name: 'quote', path: 'M7 7h4v5c0 3-1 4-4 5M15 7h4v5c0 3-1 4-4 5', word: 'richQuote' },
    { name: 'link', path: 'M10 14a4 4 0 0 0 6 .4l3-3a4 4 0 0 0-5.7-5.7l-1 1M14 10a4 4 0 0 0-6-.4l-3 3a4 4 0 0 0 5.7 5.7l1-1', word: 'richLink' },
    { name: 'clear', path: 'M6 5h13M12.5 5l-1 4M10.5 14l-1 5M7 19h5M4 4l16 16', word: 'richClear' },
];

const COMMANDS: Partial<Record<RichTool, string>> = { bold: 'bold', italic: 'italic', underline: 'underline', ul: 'insertUnorderedList', ol: 'insertOrderedList' };
const BLOCKS: Partial<Record<RichTool, string>> = { h2: 'h2', h3: 'h3', quote: 'blockquote' };
const ADDRESS = /^(https?:\/\/|mailto:|tel:|\/|#)/i;
const KEPT = /^(P|DIV|BR|STRONG|B|EM|I|U|S|STRIKE|DEL|H[1-6]|UL|OL|LI|BLOCKQUOTE)$/;

export type RichState = Partial<Record<RichTool, boolean>>;

/** What the field holds: empty when there is no text, however many tags the browser left. */
export function richValue(area: HTMLElement): string {
    return (area.textContent ?? '').trim() === '' ? '' : area.innerHTML;
}

/** Puts a value from outside in the area, unless it is what is already there. */
export function showRich(area: HTMLElement, value: unknown): void {
    const html = value === null || value === undefined ? '' : String(value);
    if (html !== richValue(area)) {
        area.innerHTML = html;
    }
}

/** An address typed by a person: `site.com` and `me@site.com` get their scheme. */
export function richAddress(typed: string): string {
    const url = typed.trim();
    if (url === '' || url === 'https://') {
        return '';
    }

    return ADDRESS.test(url) ? url : (url.includes('@') ? 'mailto:' : 'https://') + url;
}

/** What is pasted, with the tags of the editor and no attribute but the address of a link. */
export function pastedRich(html: string): string {
    const page = new DOMParser().parseFromString(html, 'text/html');
    page.querySelectorAll('script, style, template, iframe, object, svg, math, title, meta, link').forEach((el) => el.remove());
    page.body.querySelectorAll('*').forEach((el) => {
        const href = el.tagName === 'A' ? (el.getAttribute('href') ?? '') : '';
        [...el.attributes].forEach((attribute) => el.removeAttribute(attribute.name));
        if (ADDRESS.test(href)) {
            el.setAttribute('href', href);
        } else if (!KEPT.test(el.tagName)) {
            el.replaceWith(...el.childNodes);
        }
    });

    return page.body.innerHTML;
}

export function pasteRich(event: ClipboardEvent): void {
    const html = event.clipboardData?.getData('text/html');
    if (html) {
        event.preventDefault();
        document.execCommand('insertHTML', false, pastedRich(html));
    }
}

function anchorAt(area: HTMLElement): HTMLAnchorElement | null {
    const node = document.getSelection()?.anchorNode;
    const link = (node instanceof Element ? node : node?.parentElement)?.closest('a') ?? null;

    return link && area.contains(link) ? link : null;
}

/** The tools that are on where the cursor is; null when it is somewhere else. */
export function richState(area: HTMLElement): RichState | null {
    if (!area.contains(document.getSelection()?.anchorNode ?? null) || typeof document.queryCommandState !== 'function') {
        return null;
    }
    const on: RichState = { link: anchorAt(area) !== null };
    for (const [tool, command] of Object.entries(COMMANDS)) {
        on[tool as RichTool] = document.queryCommandState(command);
    }
    const block = document.queryCommandValue('formatBlock').toLowerCase();
    for (const [tool, tag] of Object.entries(BLOCKS)) {
        on[tool as RichTool] = block === tag;
    }

    return on;
}

function askLink(area: HTMLElement, t: Words): void {
    const selection = document.getSelection();
    const range = selection?.rangeCount ? selection.getRangeAt(0).cloneRange() : null;
    const link = anchorAt(area);
    const typed = window.prompt(t.richLinkAsk, link?.getAttribute('href') ?? 'https://');
    if (typed === null || !selection) {
        return;
    }
    area.focus();
    if (link) {
        selection.selectAllChildren(link);
    } else if (range) {
        selection.removeAllRanges();
        selection.addRange(range);
    }
    const url = richAddress(typed);
    if (url === '') {
        document.execCommand('unlink');
    } else if (selection.isCollapsed) {
        const made = document.createElement('a');
        made.href = url;
        made.textContent = url.replace(/^(mailto|tel):/i, '');
        document.execCommand('insertHTML', false, made.outerHTML);
    } else {
        document.execCommand('createLink', false, url);
    }
}

/** A button of the bar. `on` is the last richState(). */
export function runRich(area: HTMLElement, tool: RichTool, on: RichState, t: Words): void {
    area.focus();
    const command = COMMANDS[tool];
    const block = BLOCKS[tool];
    if (command) {
        document.execCommand(command);
    } else if (block) {
        document.execCommand('formatBlock', false, `<${on[tool] ? 'p' : block}>`);
    } else if (tool === 'link') {
        askLink(area, t);
    } else {
        document.execCommand('removeFormat');
        document.execCommand('unlink');
        document.execCommand('formatBlock', false, '<p>');
    }
}

/** Enter starts a <p>, as the server writes it. */
export function readyRich(): void {
    document.execCommand?.('defaultParagraphSeparator', false, 'p');
}
