import type { Repeater, RepeaterField } from './types';

/** One line of a `repeater` field. */
export type RepeaterRow = Record<string, unknown>;

/** The lines of a value; the server sends a list, and anything else has none. */
export function repeaterRows(value: unknown): RepeaterRow[] {
    return Array.isArray(value) ? value.map((row) => (row !== null && typeof row === 'object' ? (row as RepeaterRow) : {})) : [];
}

export const isOn = (value: unknown): boolean => value === true || value === 1 || value === '1' || value === 'true';

/** A cell as its input wants it. */
export const cellText = (value: unknown): string => (value === null || value === undefined || typeof value === 'object' ? '' : String(value));

export function blankRow(fields: RepeaterField[]): RepeaterRow {
    return Object.fromEntries(fields.map((field) => [field.name, field.type === 'boolean' ? false : '']));
}

export function setCell(rows: RepeaterRow[], at: number, name: string, value: unknown): RepeaterRow[] {
    return rows.map((row, i) => (i === at ? { ...row, [name]: value } : row));
}

export const removeRow = (rows: RepeaterRow[], at: number): RepeaterRow[] => rows.filter((_, i) => i !== at);

export function moveRow(rows: RepeaterRow[], at: number, by: number): RepeaterRow[] {
    const out = [...rows];
    const [row] = out.splice(at, 1);
    out.splice(at + by, 0, row);

    return out;
}

/** A line as text, as the server writes it in the list: "Cable, 3, Box". */
export function repeaterLine(repeater: Repeater, row: RepeaterRow): string {
    return repeater.fields
        .flatMap((field) => {
            const text = cellText(row[field.name]);
            if (field.type === 'boolean') {
                return isOn(row[field.name]) ? [field.label] : [];
            }
            if (text === '') {
                return [];
            }
            const day = field.type === 'date' ? /^(\d{4})-(\d{2})-(\d{2})$/.exec(text) : null;

            return [day ? `${day[3]}/${day[2]}/${day[1]}` : (field.options?.find((option) => option.value === text)?.label ?? text)];
        })
        .join(', ');
}

/** The icons of a line (24×24 strokes), the same in React and Vue. */
export const REPEATER_ICONS = {
    up: 'M6 15l6-6 6 6',
    down: 'M6 9l6 6 6-6',
    remove: 'M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3',
    add: 'M12 5v14M5 12h14',
};
