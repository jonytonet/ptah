import { describe, expect, it } from 'vitest';
import { luminance, rowStyle } from '../../core/crud/screen';
import { kanbanCardPaint } from '../../core/crud/boards';

// 1.67.7 (parity campaign, dark mode): a conditional style that paints the row
// (`background-color:#fef3c7`) left the theme's light text on a light row,
// 1.3:1 — the text follows the row's colour now.
const LIGHT = { backgroundColor: '#fef3c7', color: '#1e293b', colorScheme: 'light', '--pc-sticky-bg': '#fef3c7', '--pc-sticky-hover': '#fef3c7', '--pc-hexbadge-ink': '#000', '--pc-row-ink': '#1e293b' };

describe('rowStyle', () => {
    it('gives a painted row a text colour that reads on it', () => {
        expect(rowStyle('background-color:#fef3c7')).toEqual(LIGHT);
        expect(rowStyle('background: rgb(127, 29, 29)')).toEqual({
            background: 'rgb(127, 29, 29)',
            color: '#f8fafc',
            colorScheme: 'dark',
            '--pc-sticky-bg': 'rgb(127, 29, 29)',
            '--pc-sticky-hover': 'rgb(127, 29, 29)',
            '--pc-hexbadge-ink': '#fff',
            '--pc-row-ink': '#f8fafc',
        });
    });

    // 1.68.0: the fixed actions cell kept the theme's surface on a painted row,
    // and the checkboxes were black boxes on a light row in dark mode.
    it('carries the background to the fixed actions cell and the scheme to the checkboxes', () => {
        const style = rowStyle('background-color:#dcfce7; color:#14532d')!;
        expect(style.color).toBe('#14532d');
        expect(style.colorScheme).toBe('light');
        expect(style['--pc-sticky-bg']).toBe('#dcfce7');
        expect(style['--pc-sticky-hover']).toBe('#dcfce7');
    });

    // 1.68.0: the action icons of a painted row kept the theme's colours
    // (1.1–1.6:1 on a light row in dark mode); they take the row's ink — the
    // rule's own text colour when it chose one.
    it('hands the row ink to the action icons', () => {
        expect(rowStyle('background-color:#fef3c7')!['--pc-row-ink']).toBe('#1e293b');
        expect(rowStyle('background-color:#7f1d1d')!['--pc-row-ink']).toBe('#f8fafc');
        expect(rowStyle('background-color:#dcfce7; color:#14532d')!['--pc-row-ink']).toBe('#14532d');
        expect(rowStyle('background-color: var(--x)')).not.toHaveProperty('--pc-row-ink');
        expect(rowStyle('font-weight:600')).not.toHaveProperty('--pc-row-ink');
    });

    it('keeps a colour the style chose, and leaves what it cannot read alone', () => {
        expect(rowStyle('background-color:#fef3c7; color: #92400e')).toEqual({ ...LIGHT, color: '#92400e', '--pc-row-ink': '#92400e' });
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

// 1.68.0: the kanban card is painted by the same rule as its row.
describe('kanbanCardPaint', () => {
    const card = (style: string | null | undefined) => ({ id: 1, title: 'T', subtitle: 'S', style });

    it('paints the card and lets its text follow the readable colour', () => {
        expect(kanbanCardPaint(card('background-color:#fef3c7'))).toEqual({
            card: LIGHT,
            title: { color: 'inherit' },
            subtitle: { color: 'inherit', opacity: '.8' },
        });
    });

    it('leaves the text to the theme when the rule gives no readable colour', () => {
        expect(kanbanCardPaint(card('background: var(--x)'))).toEqual({ card: { background: 'var(--x)' } });
        expect(kanbanCardPaint(card('font-weight:600'))).toEqual({ card: { fontWeight: '600' } });
    });

    it('paints nothing without a style (no rule matched, or a calendar event)', () => {
        expect(kanbanCardPaint(card(null))).toEqual({});
        expect(kanbanCardPaint(card(undefined))).toEqual({});
        expect(kanbanCardPaint(card(''))).toEqual({});
    });
});
