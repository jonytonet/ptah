import { describe, expect, it } from 'vitest';
import { defaultButtonCount, hasActionsColumn, nextMenuIndex, rowActionsMerged, rowActionsOverflow } from '../../core/crud/screen';

const all = { canUpdate: true, canDelete: true, canCreate: true, canRestore: true };
const none = { canUpdate: false, canDelete: false, canCreate: false, canRestore: false };
const icon = { icon: 'bx bx-star' };

describe('row actions helpers (1.64.0)', () => {
    it('merged is the default', () => {
        expect(rowActionsMerged(undefined)).toBe(true);
        expect(rowActionsMerged({})).toBe(true);
        expect(rowActionsMerged({ rowActionsMerged: true })).toBe(true);
        expect(rowActionsMerged({ rowActionsMerged: false })).toBe(false);
    });

    it('counts the default buttons of a row', () => {
        expect(defaultButtonCount(all, false, { trashed: false })).toBe(3);
        expect(defaultButtonCount({ ...all, canDelete: false }, false, { trashed: false })).toBe(2);
        // The trash: only restore, on a deleted row.
        expect(defaultButtonCount(all, true, { trashed: true })).toBe(1);
        expect(defaultButtonCount({ ...all, canRestore: false }, true, { trashed: true })).toBe(0);
        expect(defaultButtonCount(none, false, { trashed: false })).toBe(0);
    });

    it('the column exists for the row buttons or, merged, for a custom action', () => {
        const withAction = [{ actions: [{}] }] as never;
        expect(hasActionsColumn(true, false, withAction)).toBe(true);
        expect(hasActionsColumn(false, false, withAction)).toBe(false);
        expect(hasActionsColumn(false, true, [])).toBe(true);
        expect(hasActionsColumn(true, false, [{ actions: [] }])).toBe(false);
    });

    it('overflows above 4 buttons or when a custom action has no icon; never without customs', () => {
        expect(rowActionsOverflow([icon], 3)).toBe(false);
        expect(rowActionsOverflow([icon, icon], 3)).toBe(true);
        expect(rowActionsOverflow([icon, icon, icon, icon], 0)).toBe(false);
        expect(rowActionsOverflow([icon, icon, icon, icon, icon], 0)).toBe(true);
        expect(rowActionsOverflow([{ icon: null }], 0)).toBe(true);
        expect(rowActionsOverflow([], 9)).toBe(false);
    });

    it('moves inside the menu: arrows wrap, Home and End, other keys are not movements', () => {
        expect(nextMenuIndex('ArrowDown', 2, 3)).toBe(0);
        expect(nextMenuIndex('ArrowUp', 0, 3)).toBe(2);
        expect(nextMenuIndex('ArrowDown', -1, 3)).toBe(0);
        expect(nextMenuIndex('Home', 2, 3)).toBe(0);
        expect(nextMenuIndex('End', 0, 3)).toBe(2);
        expect(nextMenuIndex('x', 0, 3)).toBeNull();
        expect(nextMenuIndex('ArrowDown', 0, 0)).toBeNull();
    });
});
