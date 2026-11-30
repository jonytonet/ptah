/**
 * React side of the floating list (1.63.1, core/float.ts): while `open`, the
 * element the returned ref is put on stays fixed under `anchor` — a dialog
 * body that scrolls no longer hides it. `options.menu` (1.64.0): a menu keeps
 * its own width, its right edge on the anchor's.
 */
import { useLayoutEffect, useRef } from 'react';
import type { RefObject } from 'react';
import { floatPanel } from '../core/float';
import type { FloatOptions } from '../core/float';

export function useFloating<T extends HTMLElement>(anchor: RefObject<HTMLElement | null>, open: boolean, up = false, options?: FloatOptions): RefObject<T | null> {
    const panel = useRef<T | null>(null);
    const menu = options?.menu;

    useLayoutEffect(() => {
        if (!open || !anchor.current || !panel.current) {
            return undefined;
        }

        return floatPanel(anchor.current, panel.current, up, { menu });
    }, [open, up, anchor, menu]);

    return panel;
}
