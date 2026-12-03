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
