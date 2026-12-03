import { describe, expect, it } from 'vitest';
import { luminance, rowStyle } from '../../core/crud/screen';

// 1.67.7 (parity campaign, dark mode): a conditional style that paints the row
// (`background-color:#fef3c7`) left the theme's light text on a light row,
// 1.3:1 — the text follows the row's colour now.
describe('rowStyle', () => {
    it('gives a painted row a text colour that reads on it', () => {
        expect(rowStyle('background-color:#fef3c7')).toEqual({ backgroundColor: '#fef3c7', color: '#1e293b' });
        expect(rowStyle('background: rgb(127, 29, 29)')).toEqual({ background: 'rgb(127, 29, 29)', color: '#f8fafc' });
    });

    it('keeps a colour the style chose, and leaves what it cannot read alone', () => {
        expect(rowStyle('background-color:#fef3c7; color: #92400e')).toEqual({ backgroundColor: '#fef3c7', color: '#92400e' });
        expect(rowStyle('background-color: var(--x)')).toEqual({ backgroundColor: 'var(--x)' });
        expect(rowStyle('font-weight:600')).toEqual({ fontWeight: '600' });
        expect(rowStyle(null)).toBeUndefined();
    });

    it('measures the luminance of hex and rgb colours', () => {
        expect(luminance('#fff')).toBeCloseTo(1);
        expect(luminance('#000000')).toBe(0);
        expect(luminance('rgba(255, 255, 255, .5)')).toBeCloseTo(1);
        expect(luminance('teal')).toBeNull();
    });
});
