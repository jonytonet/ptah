import { PtahApi } from '../core/api';
import type { PersonalFavorite, PersonalLayer } from '../core/types';

// jsdom has no PointerEvent: a mouse event under that name carries the button and the position.
if (typeof window.PointerEvent === 'undefined') {
    window.PointerEvent = MouseEvent as unknown as typeof PointerEvent;
}

export const itens = { label: 'Itens', url: '/items', type: 'menuLink', icon: 'bx bx-cube', children: [], ptah_key: 'm1' };
export const clientes = { label: 'Clientes', url: '/clientes', type: 'menuLink', children: [], ptah_key: 'm3' };
export const fornecedores = { label: 'Fornecedores', url: '/fornecedores', type: 'menuLink', children: [], ptah_key: 'm4' };

/** `GET /menu` of a signed-in user: a link and a group of two links, with the personal layer. */
export function personalMenu(personal: { enabled?: boolean; favorites?: PersonalFavorite[]; layer?: PersonalLayer | null } = {}) {
    const enabled = personal.enabled ?? true;

    return {
        data: [itens, { label: 'Cadastros', type: 'menuGroup', icon: 'bx bx-folder', ptah_key: 'm2', children: [clientes, fornecedores] }],
        flat: [],
        jump: false,
        brand: { name: 'ERP', logo: null, logo_dark: null },
        shell: { company_switcher: false, notifications: false, admin: [] },
        personal: {
            enabled,
            url: enabled ? '/ptah/menu/personal' : null,
            favorites: personal.favorites ?? [],
            layer: enabled ? ('layer' in personal ? (personal.layer ?? null) : { order: {}, favorites: [], folders: {} }) : null,
        },
    };
}

export const boot = (menu: ReturnType<typeof personalMenu>) => ({ menu, me: { user: { id: 9, name: 'Ana', email: 'ana@example.test' }, company_id: 1, locale: 'pt_BR', screens: [] } });

/**
 * A stand-in for the server of the personal menu: `GET /menu` answers `menu`,
 * `PUT personal.url` records its body and answers it back as the saved layer
 * (what an honest server's sanitizing would leave of it).
 */
export function personalApi(menu: ReturnType<typeof personalMenu>, options: { failSave?: boolean } = {}) {
    const puts: Record<string, unknown>[] = [];
    const gets: string[] = [];
    const json = (status: number, body: unknown) => new Response(JSON.stringify(body), { status, headers: { 'Content-Type': 'application/json' } });
    const handler = async (input: RequestInfo | URL, init: RequestInit = {}): Promise<Response> => {
        const url = String(input);
        const method = (init.method ?? 'GET').toUpperCase();
        if (method === 'PUT' && url === '/ptah/menu/personal') {
            if (options.failSave) {
                return json(500, { message: 'boom' });
            }
            const body = JSON.parse(String(init.body)) as Record<string, unknown>;
            puts.push(body);

            // PHP answers the empty layer with empty lists, not maps.
            return json(200, { data: Object.keys(body).length === 0 ? { order: [], favorites: [], folders: [] } : body });
        }
        if (method === 'GET' && url === '/ptah/api/menu') {
            gets.push(url);

            return json(200, menu);
        }

        return json(404, { message: `No fake for ${method} ${url}` });
    };

    return { api: new PtahApi({ fetch: handler as typeof fetch }), puts, gets };
}
