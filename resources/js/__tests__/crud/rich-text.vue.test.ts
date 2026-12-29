import { cleanup, fireEvent, render, screen } from '@testing-library/vue';
import { afterEach, describe, expect, it, vi } from 'vitest';
import { defineComponent, h, ref } from 'vue';
import { words } from '../../core/i18n';
import { PtahRichText } from '../../vue/crud/rich-text';

afterEach(cleanup);

describe('Formatted text (Vue)', () => {
    it('shows the value, sends what is typed, and follows a value from outside', async () => {
        const sent = vi.fn();
        render(
            defineComponent(() => {
                const value = ref('<p>one</p>');

                return () => [
                    h(PtahRichText, { id: 'body', label: 'Body', value: value.value, required: true, invalid: true, describedBy: 'e', t: words('en'), onValue: (html: string) => { sent(html); value.value = html; } }),
                    h('button', { onClick: () => { value.value = '<p>theirs</p>'; } }, 'take'),
                ];
            }),
        );

        const area = screen.getByRole('textbox', { name: 'Body' });
        expect(area.innerHTML).toBe('<p>one</p>');
        expect([area.getAttribute('aria-required'), area.getAttribute('aria-invalid'), area.getAttribute('aria-describedby')]).toEqual(['true', 'true', 'e']);

        area.innerHTML = '<p>one <b>two</b></p>';
        await fireEvent.input(area);
        expect(sent).toHaveBeenLastCalledWith('<p>one <b>two</b></p>');
        expect(area.innerHTML).toBe('<p>one <b>two</b></p>');

        await fireEvent.click(screen.getByText('take'));
        expect(area.innerHTML).toBe('<p>theirs</p>');
        expect(screen.getByRole('group', { name: 'Formatting of Body' }).querySelectorAll('button')).toHaveLength(10);
        expect(screen.getByRole('button', { name: 'Bold' }).getAttribute('aria-pressed')).toBe('false');
    });
});
