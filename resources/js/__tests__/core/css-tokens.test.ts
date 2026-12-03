import { readFileSync } from 'node:fs';
import { resolve } from 'node:path';
import { describe, expect, it } from 'vitest';

// Every root that defines the palette (--pc-primary) also defines the text that
// sits on it (--pc-on-primary). 1.67.6: the .pf root (the AI chat of the layout,
// outside .pc-root) left it undefined, so the chat title and the user's bubble
// were drawn in the body text colour over the primary background.
describe('ptah-ui.css tokens', () => {
    const css = readFileSync(resolve(__dirname, '../../ptah-ui.css'), 'utf8').replace(/\/\*[\s\S]*?\*\//g, '');

    it('defines --pc-on-primary wherever --pc-primary is defined', () => {
        const blocks = [...css.matchAll(/([^{}]+)\{([^{}]*)\}/g)];
        const palette = blocks.filter(([, , body]) => /--pc-primary\s*:/.test(body));
        expect(palette.length).toBeGreaterThan(2);
        const missing = palette.filter(([, , body]) => !/--pc-on-primary\s*:/.test(body)).map(([, selector]) => selector.trim());
        expect(missing).toEqual([]);
    });
});
