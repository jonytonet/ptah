import { readFileSync } from 'node:fs';
import { resolve } from 'node:path';
import { describe, expect, it } from 'vitest';

// Every root that defines the palette (--pc-primary) also defines the text that
// sits on it (--pc-on-primary). 1.67.6: the .pf root (the AI chat of the layout,
// outside .pc-root) left it undefined, so the chat title and the user's bubble
// were drawn in the body text colour over the primary background.
describe('ptah-ui.css tokens', () => {
    const css = readFileSync(resolve(__dirname, '../../ptah-ui.css'), 'utf8').replace(/\/\*[\s\S]*?\*\//g, '');
    const blocks = [...css.matchAll(/([^{}]+)\{([^{}]*)\}/g)];

    it('defines --pc-on-primary wherever --pc-primary is defined', () => {
        const palette = blocks.filter(([, , body]) => /--pc-primary\s*:/.test(body));
        expect(palette.length).toBeGreaterThan(2);
        const missing = palette.filter(([, , body]) => !/--pc-on-primary\s*:/.test(body)).map(([, selector]) => selector.trim());
        expect(missing).toEqual([]);
    });

    // 1.67.7 (parity campaign, dark mode): the primary (#1d4ed8) and the danger
    // (#ef4444) as TEXT were 2.2:1 and 3.9:1 on the dark surface — the selected
    // tab, the flat buttons, the sorted column, today in the calendar, the field
    // errors, the required star. Text takes the ink tokens, which the dark
    // theme lightens; borders and backgrounds keep the raw colour.
    it('draws primary and danger text with the ink tokens', () => {
        const raw = blocks
            .filter(([, , body]) => /(^|[;\s])color:\s*var\(--(pc-primary|pc-danger|pf-c|pl-primary)\)/.test(body))
            .map(([, selector]) => selector.trim());
        expect(raw).toEqual([]);
    });

    it('lightens the ink tokens in dark mode', () => {
        const dark = (token: RegExp) => blocks.some(([, selector, body]) => /\.ptah-dark \.(pc-root|pf)/.test(selector) && token.test(body));
        expect(dark(/--pc-danger-ink\s*:[^;]*(lite|#ffffff)/)).toBe(true);
        expect(dark(/--pf-ink\s*:[^;]*(lite|#ffffff)/)).toBe(true);
        expect(dark(/--pc-accent-ink\s*:[^;]*(lite|#ffffff)/)).toBe(true);
    });
});

// 1.68.0 (UI review): layout and contrast rules that a refactor could undo silently.
describe('ptah-ui.css review fixes (1.68.0)', () => {
    const css = readFileSync(resolve(__dirname, '../../ptah-ui.css'), 'utf8').replace(/\/\*[\s\S]*?\*\//g, '');
    const blocks = [...css.matchAll(/([^{}]+)\{([^{}]*)\}/g)].map(([, selector, body]) => [selector.trim(), body] as const);
    const rule = (selector: string) => blocks.find(([sel]) => sel.split(/\s*,\s*/).includes(selector))?.[1] ?? '';

    // WCAG 2 contrast of two #rrggbb colours.
    const lum = (hex: string) => {
        const [r, g, b] = [1, 3, 5].map((i) => parseInt(hex.slice(i, i + 2), 16) / 255).map((c) => (c <= 0.03928 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4));
        return 0.2126 * r + 0.7152 * g + 0.0722 * b;
    };
    const ratio = (a: string, b: string) => {
        const [x, y] = [lum(a), lum(b)].sort((m, n) => n - m);
        return (x + 0.05) / (y + 0.05);
    };
    // color-mix(in srgb, hex p%, base) for a hex badge's ink.
    const mix = (hex: string, p: number, base: string) =>
        '#' + [1, 3, 5].map((i) => Math.round(parseInt(hex.slice(i, i + 2), 16) * p + parseInt(base.slice(i, i + 2), 16) * (1 - p)).toString(16).padStart(2, '0')).join('');

    it('keeps the column grip out of the flow, so the labels sit on their columns', () => {
        expect(rule('.pc-th-in')).toMatch(/position:\s*relative/);
        expect(rule('.pc-th-grip')).toMatch(/position:\s*absolute/);
        expect(css).toMatch(/\.pc-grid th:focus-within \.pc-th-grip/);
        expect(css).toMatch(/th\.pc-align-right \.pc-th-sort[^{]*\{[^}]*justify-content:\s*flex-end/);
    });

    it('draws a hex badge with an ink derived from the hex, readable on light and dark', () => {
        const badge = rule('.pc-hexbadge');
        expect(badge).toMatch(/color:\s*color-mix\(in srgb, var\(--pb\) 45%, var\(--pc-hexbadge-ink, #000\)\)/);
        // The amber of the review (#f59e0b) and a pale yellow, on a light row and on the dark canvas.
        for (const hex of ['#f59e0b', '#fde047', '#10b981', '#ffffff']) {
            expect(ratio(mix(hex, 0.45, '#000000'), '#fffbeb')).toBeGreaterThanOrEqual(4.5);
        }
        for (const hex of ['#f59e0b', '#1e3a8a', '#7f1d1d', '#000000']) {
            expect(ratio(mix(hex, 0.45, '#ffffff'), '#0f172a')).toBeGreaterThanOrEqual(4.5);
        }
        expect(blocks.some(([sel, body]) => /\.ptah-dark \.pc-root/.test(sel) && /--pc-hexbadge-ink:\s*#fff/.test(body))).toBe(true);
    });

    it('keeps the row buttons and the active menu toggle legible', () => {
        expect(rule('.pc-row-btns')).toMatch(/opacity:\s*\.7/);
        expect(rule('.pa-menu-toggle[data-active]')).toMatch(/color:\s*#047857/);
        expect(ratio('#047857', '#ffffff')).toBeGreaterThanOrEqual(4.5);
        expect(rule('.pa-menu-row[data-inactive]')).toBe('');
    });

    // Sobras da revisão (1.68.0): on a painted row the action icons kept the
    // theme's colours (1.1–1.6:1 on a light row in dark mode).
    it('draws the action icons of a painted row in the row ink, hover and focus included', () => {
        const ink = "[style*='--pc-row-ink']";
        expect(rule(`${ink} .pc-act`)).toMatch(/color:\s*var\(--pc-row-ink\)/);
        expect(rule(`${ink} .pc-act[data-color]`)).toMatch(/color:\s*var\(--pc-row-ink\)/);
        expect(rule(`${ink} .pc-act:hover`)).toMatch(/opacity:\s*1/);
        expect(rule(`${ink} .pc-act:focus-visible`)).toMatch(/outline-color:\s*var\(--pc-row-ink\)/);
        // The ink rowStyle() picks, on the rows of the review: >= 3:1 even faded to .7 at rest.
        for (const [fg, bg] of [['#1e293b', '#fef3c7'], ['#f8fafc', '#7f1d1d']]) {
            expect(ratio(mix(fg, 0.7, bg), bg)).toBeGreaterThanOrEqual(3);
        }
    });

    // Últimos detalhes de contraste (1.68.0). The focus ring of the row buttons drew
    // raw --pc-primary: 2.33:1 on the dark page. Every 2px ring reads the accent ink.
    it('draws every focus ring in the accent ink, >= 3:1 on both themes', () => {
        expect(css).not.toMatch(/outline:\s*2px solid var\(--pc-primary\)/);
        expect(rule('.pc-act:focus-visible')).toMatch(/outline:\s*2px solid var\(--pc-accent-ink, var\(--pc-primary\)\)/);
        for (const primary of ['#1d4ed8', '#5b21b6']) {
            expect(ratio(primary, '#ffffff')).toBeGreaterThanOrEqual(3);
            expect(ratio(mix(primary, 0.55, '#ffffff'), '#0f172a')).toBeGreaterThanOrEqual(3);
            expect(ratio(mix(primary, 0.55, '#ffffff'), '#1e293b')).toBeGreaterThanOrEqual(3);
        }
    });

    // The delete icon of a plain row, faded to .7 at rest (Livewire drew raw #ef4444:
    // 2.62:1 light, 2.85:1 dark; both sides now use the danger ink pair).
    it('keeps the delete icon >= 3:1 at the rest opacity of the row buttons', () => {
        expect(rule('.pc-act--del')).toMatch(/color:\s*var\(--pc-danger-ink/);
        expect(ratio(mix(mix('#ef4444', 0.75, '#000000'), 0.7, '#ffffff'), '#ffffff')).toBeGreaterThanOrEqual(3);
        expect(ratio(mix(mix('#ef4444', 0.55, '#ffffff'), 0.7, '#0f172a'), '#0f172a')).toBeGreaterThanOrEqual(3);
    });

    // The named badge palette (green … gray of badgeColorClasses) and the colour
    // renderer's code (`■ teal`): in dark mode the badge text sat at 1.3–3.5:1 on a
    // painted row and the code at 1.73:1 on the page. Text takes the row ink when
    // there is one; the dark shades hold >= 4.5:1 on the plain, the hovered and the
    // zebra row; the light shades are declared so a stack without them in its
    // Tailwind build (the Rust/Vue apps) still colours the badge.
    it('keeps the named badge palette and the colour code >= 4.5:1 in both themes', () => {
        const palette: Array<[string, string, string]> = [
            ['green', '50', '700'], ['yellow', '50', '800'], ['red', '50', '700'], ['blue', '50', '700'],
            ['indigo', '50', '700'], ['purple', '50', '700'], ['pink', '50', '700'], ['gray', '50', '600'],
        ];
        const hexOf = (body: string, prop: string) => (body.match(new RegExp(`${prop}:\\s*(?:var\\(--pc-row-ink, )?(#[0-9a-f]{6})`)) ?? [])[1] ?? '';
        for (const [name, bgShade, textShade] of palette) {
            const lightBg = hexOf(rule(`.pc-root .bg-${name}-${bgShade}`), 'background-color');
            const lightText = hexOf(rule(`.pc-root .text-${name}-${textShade}`), 'color');
            expect([name, ratio(lightText, lightBg) >= 4.5]).toEqual([name, true]);
            const dark = rule(`.ptah-dark .pc-root .text-${name}-${textShade}`);
            expect(dark).toMatch(/color:\s*var\(--pc-row-ink, #[0-9a-f]{6}\)/);
            const darkText = hexOf(dark, 'color');
            for (const row of ['#0f172a', '#1e293b', '#172033']) {
                // The chip: currentColor 14% over the row.
                expect([name, row, ratio(darkText, mix(darkText, 0.14, row)) >= 4.5]).toEqual([name, row, true]);
            }
        }
        expect(rule('.pc-root code.text-gray-700')).toMatch(/color:\s*var\(--pc-row-ink, var\(--pc-text-2\)\)/);
    });

    // A wide grid: the column under the fixed actions cell read as cut off
    // (its sort arrow hidden). The content fades into the fixed cell while
    // there is more to scroll.
    it('fades the content into the fixed column while the grid can scroll right', () => {
        expect(rule('.pc-grid-wrap')).toMatch(/overflow-x:\s*auto/);
        expect(css).toMatch(/@supports \(animation-timeline: scroll\(\)\)\s*\{\s*\.pc-grid-wrap\s*\{\s*scroll-timeline:\s*--pc-grid-x x/);
        const fade = rule('.pc-grid .pc-sticky::before');
        expect(fade).toMatch(/right:\s*100%/);
        expect(fade).toMatch(/opacity:\s*0/);
        expect(fade).toMatch(/animation-timeline:\s*--pc-grid-x/);
        expect(fade).toMatch(/pointer-events:\s*none/);
        expect(css).toMatch(/@keyframes pc-more-x\s*\{\s*from, 96%\s*\{\s*opacity:\s*1;?\s*\}\s*to\s*\{\s*opacity:\s*0;?\s*\}/);
    });

    it('capitalises only the first letter of the calendar title and keeps the form labels in one case', () => {
        expect(rule('.pc-cal-ttl')).not.toMatch(/capitalize/);
        expect(rule('.pc-cal-ttl::first-letter')).toMatch(/uppercase/);
        expect(rule('.pc-fm .pc-label--caps')).not.toMatch(/uppercase/);
        expect(rule('.pc-kanban-col--locked .pc-kanban-card')).toBe('');
    });
});

// 0.1.1: the ring of the server-rendered badges (Sim/Não, status chips). The classes come from
// HasCrudRenderers::badgeColorClasses / render.rs badge_colors; a stack whose Tailwind build
// never scanned that HTML drew them without the border.
describe('server badge ring', () => {
    const css = readFileSync(resolve(__dirname, '../../ptah-ui.css'), 'utf8');
    const rings = ['green-600/20', 'yellow-600/20', 'red-600/10', 'blue-700/10', 'indigo-700/10', 'purple-700/10', 'pink-700/10', 'gray-500/10'];

    it('draws an inset ring for ring-1 ring-inset', () => {
        expect(css).toMatch(/\.pc-root \.ring-1\.ring-inset \{ box-shadow: inset 0 0 0 1px var\(--pc-badge-ring/);
    });

    it.each(rings)('colours ring-%s', (ring) => {
        expect(css).toContain(`.pc-root .ring-${ring.replace('/', '\\/')} { --pc-badge-ring:`);
    });

    it('follows the text colour in dark mode', () => {
        expect(css).toMatch(/\.ptah-dark \.pc-root \.ring-1\.ring-inset, \.dark \.pc-root \.ring-1\.ring-inset \{ box-shadow: inset 0 0 0 1px color-mix\(in srgb, currentColor/);
    });
});
