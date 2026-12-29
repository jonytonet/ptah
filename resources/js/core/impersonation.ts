/**
 * Enter as another user, and go back (Ptah\Support\Impersonation, 1.74.0).
 * Framework-free. Both ways end in a full page load: everything the page holds
 * belongs to the person before.
 */
import type { PtahApi } from './api';
import { forgetDrafts } from './layout';
import { forgetSnapshots } from './snapshot';

export const REASON_MAX = 500;

export interface AccountAnswer {
    ok: boolean;
    redirect?: string;
    message?: string;
    errors?: Record<string, string[]>;
}

/** Posts to one of the two addresses; null when the page is on its way, the refusal otherwise. */
export async function switchAccount(api: PtahApi, url: string, body: { user_id?: number | string; reason?: string } = {}): Promise<string | null> {
    const answer = await api.post<AccountAnswer>(url, body);
    if (!answer.ok) {
        return answer.errors?.reason?.[0] ?? answer.message ?? '';
    }
    // Drafts and kept pages are of the person who was here.
    forgetDrafts();
    forgetSnapshots();
    window.location.assign(answer.redirect ?? '/');

    return null;
}
