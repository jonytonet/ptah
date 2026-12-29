import { cleanup, fireEvent, render, screen } from '@testing-library/react';
import { useState } from 'react';
import { afterEach, describe, expect, it, vi } from 'vitest';
import { words } from '../../core/i18n';
import { pastedRich, richAddress, richValue, showRich } from '../../core/rich-text';
import { PtahRichText } from '../../react/crud/rich-text';

const t = words('en');
afterEach(cleanup);

describe('Formatted text, the shared part', () => {
    it('keeps from what is pasted the tags of the editor and the address of a link', () => {
        expect(pastedRich('<style>p{}</style><p class="Mso" style="x">a <span><b onclick="x">b</b></span></p><img src=x onerror=alert(1)><a href="https://x.io" target=x>c</a><a href="javascript:x">d</a>')).toBe(
            '<p>a <b>b</b></p><a href="https://x.io">c</a>d',
        );
    });

    it('gives an address its scheme', () => {
        expect(['site.com', 'me@site.com', '/x', ' https://a.b ', 'https://', 'javascript:x'].map(richAddress)).toEqual(['https://site.com', 'mailto:me@site.com', '/x', 'https://a.b', '', 'https://javascript:x']);
    });

    it('is empty when there is no text, and does not write what is already there', () => {
        const area = document.createElement('div');
        area.innerHTML = '<p><br></p>';
        expect(richValue(area)).toBe('');
        showRich(area, '');
        expect(area.innerHTML).toBe('<p><br></p>');
        showRich(area, '<p>a</p>');
        const kept = area.firstChild;
        showRich(area, '<p>a</p>');
        expect(area.firstChild).toBe(kept);
        showRich(area, null);
        expect(area.innerHTML).toBe('');
    });
});

describe('Formatted text (React)', () => {
    it('shows the value, sends what is typed, and follows a value from outside', () => {
        const sent = vi.fn();
        const Host = () => {
            const [value, setValue] = useState('<p>one</p>');

            return (
                <>
                    <PtahRichText id="body" label="Body" value={value} required invalid describedBy="e" t={t} onValue={(html) => { sent(html); setValue(html); }} />
                    <button onClick={() => setValue('<p>theirs</p>')}>take</button>
                </>
            );
        };
        render(<Host />);

        const area = screen.getByRole('textbox', { name: 'Body' });
        expect(area.innerHTML).toBe('<p>one</p>');
        expect([area.getAttribute('aria-required'), area.getAttribute('aria-invalid'), area.getAttribute('aria-describedby')]).toEqual(['true', 'true', 'e']);

        area.innerHTML = '<p>one <b>two</b></p>';
        fireEvent.input(area);
        expect(sent).toHaveBeenLastCalledWith('<p>one <b>two</b></p>');
        expect(area.innerHTML).toBe('<p>one <b>two</b></p>');

        fireEvent.click(screen.getByText('take'));
        expect(area.innerHTML).toBe('<p>theirs</p>');
        expect(screen.getByRole('group', { name: 'Formatting of Body' }).querySelectorAll('button')).toHaveLength(10);
        expect(screen.getByRole('button', { name: 'Bold' }).getAttribute('aria-pressed')).toBe('false');
    });
});
