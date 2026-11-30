import { describe, expect, it } from 'vitest';
import { dialogDrag } from '../../core/drag';

/** A pointer event as the dialog header receives it. */
const ev = (type: string, x: number, y: number, buttons: number, target: Element) =>
    ({ type, clientX: x, clientY: y, button: 0, buttons, pointerId: 1, target, currentTarget: document.body }) as unknown as PointerEvent;

describe('dialog drag (core/drag.ts)', () => {
    it('moves the panel while the button is held', () => {
        const panel = document.createElement('div');
        const head = document.createElement('div');
        const drag = dialogDrag(() => panel);

        drag.down(ev('pointerdown', 100, 100, 1, head), head);
        drag.move(ev('pointermove', 40, 140, 1, head));
        expect(panel.style.translate).toBe('-60px 40px');
    });

    it('a release outside the header ends the drag — a hover afterwards moves nothing (1.63.3)', () => {
        const panel = document.createElement('div');
        const head = document.createElement('div');
        const drag = dialogDrag(() => panel);

        drag.down(ev('pointerdown', 100, 100, 1, head), head);
        // React delegates: the header's own pointerup never came. The window saw it.
        window.dispatchEvent(new Event('pointerup'));
        drag.move(ev('pointermove', 20, 20, 0, head));
        expect(panel.style.translate).toBe('');
    });

    it('a move with no button held is never a drag, even with the release missed', () => {
        const panel = document.createElement('div');
        const head = document.createElement('div');
        const drag = dialogDrag(() => panel);

        drag.down(ev('pointerdown', 100, 100, 1, head), head);
        drag.move(ev('pointermove', 20, 20, 0, head));
        drag.move(ev('pointermove', 10, 10, 1, head));
        expect(panel.style.translate).toBe('');
    });
});
