import type { LookupItem } from './types';

/** One related record of a `manytomany` field. */
export interface LinkItem {
    value: string;
    label: string;
}

const textOf = (value: unknown): string => (value === null || value === undefined || typeof value === 'object' ? '' : String(value));

/** The related records of a value: the server sends a list of `{value, label}`. */
export function linkItems(value: unknown): LinkItem[] {
    if (!Array.isArray(value)) {
        return [];
    }

    return value.flatMap((item: unknown) => {
        const pair = item !== null && typeof item === 'object' ? (item as Record<string, unknown>) : { value: item };
        const id = textOf(pair.value);

        return id === '' ? [] : [{ value: id, label: textOf(pair.label) || id }];
    });
}

export function addLink(items: LinkItem[], option: LookupItem): LinkItem[] {
    const value = String(option.value);

    return items.some((item) => item.value === value) ? items : [...items, { value, label: textOf(option.label) || value }];
}

export const dropLink = (items: LinkItem[], at: number): LinkItem[] => items.filter((_, i) => i !== at);

/** What the list still offers: the options that are not chosen yet. */
export const linkOptions = (items: LinkItem[], found: LookupItem[]): LookupItem[] => found.filter((option) => !items.some((item) => item.value === String(option.value)));

export const linksText = (value: unknown): string =>
    linkItems(value)
        .map((item) => item.label)
        .join(', ');
