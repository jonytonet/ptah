import { existsSync } from 'node:fs';
import { resolve } from 'node:path';

/**
 * The forge-* Blade components of ptah PHP, for the kit parity tests. Inside
 * the PHP checkout they sit next to resources/js; from @ptah-ui/kit (the source of
 * truth of the front end) the checkout is PTAH_PHP_DIR, default ../ptah-fix.
 */
export const bladeViewsDir = (): string => {
    const inside = resolve(__dirname, '../../views/components');
    if (existsSync(inside)) return inside;

    return resolve(__dirname, '../..', process.env.PTAH_PHP_DIR ?? '../ptah-fix', 'resources/views/components');
};
