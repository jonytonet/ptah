import { describe, expect, it } from 'vitest';
import { historyText, markText, panelWords, splitCards, timeAgo } from '../../core/panel';
import type { PanelCard, PanelMark } from '../../core/panel';

const now = Date.parse('2026-12-29T12:00:00Z');
const before = (seconds: number) => new Date(now - seconds * 1000).toISOString();

describe('panel', () => {
    it('says how long ago in the locale', () => {
        expect(timeAgo(before(20), 'pt_BR', now)).toBe('agora mesmo');
        expect(timeAgo(before(5 * 60 + 40), 'pt_BR', now)).toBe('há 5 minutos');
        expect(timeAgo(before(3 * 3600), 'en', now)).toBe('3 hours ago');
        expect(timeAgo(before(25 * 3600), 'en', now)).toBe('25 hours ago');
        expect(timeAgo(before(2 * 86400), 'en', now)).toBe('2 days ago');
        // The clock of the server may be ahead.
        expect(timeAgo(before(-30), 'en', now)).toBe('just now');
    });

    it('puts what needs somebody apart, in the order of the server', () => {
        const card = (key: string, tone: PanelCard['tone']): PanelCard => ({ key, tone, label: key, value: '' });
        const { urgent, others } = splitCards([card('a', 'success'), card('b', 'danger'), card('c', 'none'), card('d', 'warn')]);
        expect([urgent.map((c) => c.key), others.map((c) => c.key)]).toEqual([['b', 'd'], ['a', 'c']]);
    });

    it('describes the history', () => {
        const mark = (tone: PanelMark['tone'], text?: string): PanelMark => ({ from: before(1800), to: before(0), tone, text });
        expect(historyText([mark('success'), mark('warn'), mark('danger'), mark('none')], 'pt_BR')).toBe('Histórico: 4 períodos, 2 com problema');
        expect(markText(mark('none'), 'pt_BR')).toMatch(/^\d\d:\d\d – \d\d:\d\d: Sem verificação$/);
        expect(markText(mark('warn', '6 checks'), 'en')).toContain(': 6 checks');
        expect(panelWords('fr')).toBe(panelWords('en'));
    });
});
