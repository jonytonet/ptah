# Headless CRUD API

The BaseCrud over JSON, for a React, Vue or any other client (since 1.59.0).

It is **the same engine** as the Livewire screen — the same query, form, hooks,
permissions and guards — driven by a plain HTTP request instead of a Livewire
component. A screen configured for Livewire works through the API with the same
`crud_configs` row, and the two can serve the same model side by side.

> **Status.** Listing, form, delete/restore, preferences, searchdropdown
> lookups, image upload, duplicate, bulk and row actions, export and print
> are here. See [What is not here yet](#what-is-not-here-yet).

## Why

| | Livewire screen | API |
|---|---|---|
| A page change, 25 rows of 5,000 | ~70 ms | ~10 ms |
| Response of that interaction | ~440 KB (HTML + state) | ~11 KB (JSON) |
| State kept between requests | the component snapshot, sent back each time | none |

Measured in-process (no network, no gzip) on the package's test database; the
queries are the same in both. What the API skips is Livewire's own work: the
snapshot round trip, hydration and re-rendering the screen's HTML.

## Enable it

```env
PTAH_CRUD_API=true
```

```php
// config/ptah.php
'crud_api' => [
    'enabled'    => env('PTAH_CRUD_API', false),
    'prefix'     => 'ptah/api',
    'middleware' => ['web', 'auth'],   // session auth; ['api', 'auth:sanctum'] for tokens
],
```

Off by default: nothing changes for a project that does not turn it on.

## Register a screen

A screen exists for the API only after it is registered — in a service
provider's `boot()` or a routes file. **The client never names a model.**

```php
use Ptah\Crud\CrudScreen;

CrudScreen::register('products', \App\Models\Product::class);
```

Everything `@livewire('ptah-base-crud', [...])` takes in `mount()` is set here,
on the server:

```php
CrudScreen::register('my-appointments', \App\Models\Appointment::class)
    ->configRoute('my-appointments')                       // which screen config; default: the key
    ->lockedFilters(fn () => ['employee_id' => auth()->user()->employee_id])
    ->scope(\App\CrudScopes\TodayScope::class, fn () => ['tz' => auth()->user()->timezone])
    ->whereHas('customer', ['active', '=', 1])
    ->authorize(fn ($request) => $request->user()->can('see-appointments'));
```

- A closure is resolved **on every request**. Compute it from the session or
  the user — never from the request input.
- There is no client-held state to protect: the model, the config and the
  scope never travel to the browser.

## Endpoints

All under `/{prefix}/crud`, named `ptah.api.crud.*`.

| Method | Path | What |
|---|---|---|
| `GET` | `/{screen}/schema` | Columns, form fields, filters and what this user may do |
| `GET` | `/{screen}` | One page of the listing |
| `GET` | `/{screen}/{id}` | A record's form data |
| `POST` | `/{screen}` | Create — body `{"data": {...}}` |
| `PUT` | `/{screen}/{id}` | Update — body `{"data": {...}}`, only the fields being changed; add `base` to [check for conflicts](#writes) |
| `DELETE` | `/{screen}/{id}` | Delete (soft when the model soft-deletes) |
| `POST` | `/{screen}/{id}/restore` | Restore from the trash |
| `GET` | `/{screen}/create` | The defaults of a new record's form |
| `POST` | `/{screen}/{id}/duplicate` | A record copied into a new form — nothing is saved |
| `GET`/`POST` | `/{screen}/lookup/{field}` | Options of a searchdropdown — `q`, `context` (the form so far, for cascades), `filter=1` for the filter panel |
| `POST` | `/{screen}/bulk` | A bulk action — body `{"action", "ids", "state"}`; `delete`, `restore`, `force-delete` or a configured action |
| `GET` | `/{screen}/charts` | The charts over the listing (1.75.0), for the state in the query; answers `data`, one entry per chart, with `points` or `items`. Each bar has a `filter`, which goes back as `charts[key]`. 404 on a screen without charts |
| `POST` | `/{screen}/compare` | 2 to 10 records side by side (1.73.0) — body `{"ids", "state"}`; answers `records` and `fields` (`field`, `label`, `same`, `cells`). 403 unless the screen has `compare` on, 422 when the ids are not 2 to 10 records of the listing |
| `POST` | `/{screen}/export` | Export or print — body `{"format": "excel"\|"pdf"\|"print", "state", "ids"?}`; answers a one-time `url` |
| `GET` | `/{screen}/preferences` | The user's choices for this screen |
| `PUT` | `/{screen}/preferences` | Change them — only the keys sent |
| `POST` | `/{screen}/saved-filters` | Save a set of filters under a name — body `{"name", "filters"}` |
| `DELETE` | `/{screen}/saved-filters` | Forget a named filter — body `{"name"}` |

### Listing parameters

| Parameter | Example |
|---|---|
| `page`, `per_page` | `?page=2&per_page=50` (capped by `ptah.crud.max_per_page`) |
| `sort`, `direction` | `?sort=name&direction=asc` — a column the screen does not sort by falls back to the default |
| `search` | `?search=acme` |
| `filters[field]` | `?filters[status]=active` |
| `operators[field]` | `?operators[amount]=>=` |
| `date_ranges[field_start]`, `date_ranges[field_end]` | `?date_ranges[created_at_start]=2026-11-01` |
| `quick_date` | `?quick_date=last7` |
| `tab` | `?tab=late` — a tab of the config (1.73.0); the answer brings `tabCounts`. An unknown one is "All" |
| `trashed` | `?trashed=1` — only where the screen offers the trash |
| `restore` | `?restore=1` — reopen where the user left (below) |
| `remember` | `?remember=1` — save what this request applied (below) |

### Reopening where the user left

The Livewire screen reopens with the user's last search, filters, sort and
page. The API keeps that, as two explicit switches — so a request without
them still answers only what it was asked:

- **`?restore=1`** — applies what the user left saved and returns it in
  `state`, for the client to mirror in its controls and in the URL. Send it
  alone, when the screen opens.
- **`?remember=1`** — saves the state this request applied. Send it with every
  change the user makes, **with the complete state** (an omitted search or
  filter is saved as cleared; `?search=&filters=` clears explicitly).

```js
// on open
const first = await get(`/ptah/api/crud/products?restore=1`);
setState(first.state);

// on every change
await get(`/ptah/api/crud/products?${qs({ ...state, remember: 1 })}`);
```

It is the same preferences record the Livewire screen reads and writes — per
user, per screen and, with the company module, per company. A user who moves
between the two screens finds the same search, filters, page and columns.

### Preferences

```json
{
  "columns":       { "name": true, "amount": false },
  "column_order":  ["status", "name"],
  "column_widths": { "name": 240 },
  "view_mode":     "auto",
  "view_density":  "compact",
  "saved_filters": { "Arquivados": { "status": "archived" } },
  "search_history": ["acme"]
}
```

`PUT /{screen}/preferences` takes any of `columns`, `column_order`,
`column_widths`, `view_mode`, `view_density`, `charts_hidden` (screens with charts,
1.75.0) and `clear_search_history: true`.
A key that is not a column of the screen is ignored. The schema and the
listing follow the column choices: a hidden column is in neither. The same
object comes in `schema.preferences`, so one call draws the screen.

### Listing response

```json
{
  "data": [
    {
      "id": 12,
      "cells": {
        "name":   { "value": "Acme",  "html": "Acme" },
        "amount": { "value": 1234.5,  "html": "R$ 1.234,50" }
      },
      "style": null
    }
  ],
  "meta": { "page": 1, "per_page": 25, "total": 312, "last_page": 13,
            "sort": "name", "direction": "ASC", "search": "", "trashed": false },
  "state": { "page": 1, "per_page": 25, "sort": "name", "direction": "ASC", "search": "",
             "filters": {}, "operators": {}, "date_ranges": {}, "date_operators": {},
             "quick_date": "", "trashed": false },
  "totals": [ { "field": "amount", "aggregate": "sum", "value": 98765.4, "text": "R$ 98.765,40" } ],
  "breaks": [],
  "messages": []
}
```

- `value` is the raw value; `html` is what the Livewire screen shows for that
  cell — the same renderer, already escaped. Draw `html` to get every renderer
  for free, or `value` with a renderer of your own.
- Only the columns this user may see are present.
- `totals[].text` is the total as the Livewire footer prints it (a `money`
  column in its currency, a count never as money); `value` stays raw.
- `breaks` (screens with `groupBreak`): one entry per group of this page —
  `start` (index in `data` of its first row), `count`, `label` (the column),
  `title` (the group header, HTML already escaped) and `subtotals` (field →
  formatted sum over the group's rows of the page), as the Livewire table
  draws its break header and subtotal rows. Empty without a break.

### Writes

```json
// 201 / 200
{ "ok": true, "id": 12, "errors": {}, "messages": [{ "text": "Salvo!", "level": "success" }] }

// 422
{ "ok": false, "id": null, "errors": { "name": "Nome is required." }, "messages": [] }
```

`messages` are the toasts the Livewire screen would have shown (a hook's
refusal, "cannot delete: has orders"…).

**Two people on the same record** (1.72.0). `GET /{screen}/{id}` also answers `base`: one opaque
fingerprint for each field. Send it back in the update, `{"data": {...}, "base": {...}}`, and the server
compares each field with what is saved now. In a multipart request `base` is a JSON string, like `data`.

- A field that only the other person changed keeps their value. The answer is `200`, with a second
  message at level `info` that names these fields.
- A field that both changed stops the save, with `409`:

```json
// 409
{
  "ok": false, "id": null,
  "messages": [{ "text": "Also kept, changed by Ana while you were editing: Stock.", "level": "info" }],
  "errors": { "_general": "Ana changed this record while you were editing it. ..." },
  "conflicts": [{ "field": "name", "label": "Name", "theirs": "Bolt M8", "mine": "Bolt M10", "value": "Bolt M8", "base": "5f0c..." }],
  "merged": [{ "field": "stock", "label": "Stock", "value": 7, "text": null, "base": "91ab..." }],
  "changedBy": { "name": "Ana", "at": "28/12/2026 14:30", "self": false }
}
```

`theirs` and `mine` are texts to show; `value` is the saved value, to put in the form when the person
chooses it. `self` is true when the same user saved it in another window. To save again, replace the
`base` of each field in `conflicts` and `merged` with the new one, and put the `value` of each `merged`
field in the form. A record deleted meanwhile answers `404` with the reason in `errors._general`. Without
`base` nothing is compared, as before. A kanban move accepts `from`, the column in which the person saw
the card: when the card is no longer there, the answer is `422`.

**Files.** An `image` field is uploaded in a multipart request: `data` as a
JSON string and the file under `files[field]`. Send an update with files as
`POST /{screen}/{id}` (PHP only parses a multipart body on POST). Size, real
MIME type and allowed extensions are checked by the same code as a Livewire
upload.

**Rows.** Each row of the listing also carries `actions` — the configured row
actions this user may run, already resolved: a `link` with its href (a
`javascript:` URL never leaves the server), an `action` (a Livewire action of
the config: its name, for your own handler) or `javascript`; with `icon`,
`color` and `confirm`.

**Export.** `state` is the listing state (search, filters, sort): the export
holds the rows the user is looking at. Open the returned `url` in the browser. Above
`exportConfig.asyncThreshold` rows, with `asyncExport.enabled` and a real queue,
the export goes to the queue: `url` is null and a message says so. The finished
file is in `GET /{prefix}/exports`.

### Other endpoints of a screen

What the React and Vue screens use for the rest. Same prefix, `/{prefix}/crud`, and
the same checks. The ones of a feature that is off for the screen, or that this user
may not use, are refused.

| Method | Path | What |
|---|---|---|
| `GET` | `/{screen}/columns` | The columns the person may show, hide and reorder |
| `POST` | `/{screen}/columns/reset` | Back to the columns of the config |
| `GET` | `/{screen}/filters/meta` | Operators and options of the filter panel |
| `GET` | `/{screen}/filters/url` | The filters of a link (`?f[...]`) that the screen accepts |
| `POST` | `/{screen}/filters/by-cell` | The filter for the value of a cell of a record |
| `PUT` | `/{screen}/filters/labels` | Remember the label of a searchdropdown filter |
| `GET` | `/{screen}/form/triggers` | The fields that recalculate the form |
| `POST` | `/{screen}/form/change` | Run a field change (formulas, cascades) |
| `POST` | `/{screen}/form/draft` | What the browser needs to keep a draft of the form; with `draft` in the body, restores it |
| `GET` | `/{screen}/{id}/details` | The master/detail grids of a record |
| `GET` | `/{screen}/{id}/history` | The history of a record |
| `GET` | `/{screen}/kanban` | The board |
| `POST` | `/{screen}/{id}/move` | Move a card to another column |
| `GET` | `/{screen}/calendar` | One month (`month=2026-12`; empty for the current one) |
| `GET` | `/{screen}/attachments/counts` | How many attachments each record has |
| `GET`, `POST` | `/{screen}/{id}/attachments` | List, or upload (multipart) |
| `GET` | `/{screen}/{id}/attachments/{attachment}/download` | Download one |
| `DELETE` | `/{screen}/{id}/attachments/{attachment}` | Remove one |
| `GET`, `POST` | `/{screen}/import` | What the import accepts, or upload the spreadsheet |
| `POST` | `/{screen}/import/preview` | Check the rows with the chosen columns |
| `POST` | `/{screen}/import/run` | Import them |
| `DELETE` | `/{screen}/import/{token}` | Discard an upload |
| `GET` | `/{screen}/config/can` | May this user edit the config of the screen? |
| `GET`, `PUT` | `/{screen}/config` | Read or save the config, as the visual editor does |
| `POST` | `/{screen}/config/preview` | The form with a config that is not saved yet; it saves nothing |
| `POST` | `/{screen}/config/audience-count` | How many people a notification rule reaches |
| `POST` | `/{screen}/config/actions/{action}` | The other buttons of the editor |

## The layout

| Method | Path | What |
|---|---|---|
| `GET` | `/{prefix}/menu` | The menu tree the Livewire sidebar draws |
| `GET` | `/ptah/search?q=` | The records of the [search of the top bar](Configuration.md#search-everything-forgeglobal_search) (1.73.0), by screen; 404 while it is off |
| `GET` | `/{prefix}/dashboard` | The widgets of the [dashboard](Dashboard.md) |
| `GET` | `/{prefix}/notifications` | The bell; `enabled` is false while the module is off |
| `POST` | `/{prefix}/notifications/read-all` | Mark all as read |
| `POST` | `/{prefix}/notifications/{id}/open` | Mark one as read and answer where it leads |
| `POST` | `/{prefix}/notifications/{id}/dismiss` | Take one off the list |
| `GET` | `/{prefix}/exports` | The queued exports of this user |
| `DELETE` | `/{prefix}/exports/{id}` | Remove one |
| `GET` | `/{prefix}/me` | The signed-in user, the active company, the locale and the registered screens |

## Sign-in and administration

They exist with their [module](Modules.md) on, for the React and Vue pages of
`ptah:install`. Those under `admin/` check the same permission as the Livewire
screen: `access`, `departments`, `roles` and `pages` are for a master.

| Prefix | Paths |
|---|---|
| `/{prefix}/auth` | `GET config`; `POST login`, `logout`, `two-factor`, `two-factor/email`, `forgot-password`, `reset-password`. Signed in: `GET`/`PUT profile`; `PUT password`, `appearance`; `POST`/`DELETE photo`; `POST two-factor/totp`, `two-factor/totp/confirm`, `two-factor/email-method`, `two-factor/disable`, `two-factor/recovery-codes`; `GET`/`DELETE sessions`, `DELETE sessions/{session}` |
| `/{prefix}/admin/access` | `GET`/`POST users`, `GET`/`PUT users/{user}`, `POST users/{user}/password-link`, `GET`/`POST users/{user}/roles`, `DELETE users/{user}/roles/{userRole}`, `GET audit` |
| `/{prefix}/admin` | `GET`/`POST roles`, `GET`/`PUT`/`DELETE roles/{role}`, `GET`/`PUT roles/{role}/permissions`, `GET`/`POST pages`, `PUT`/`DELETE pages/{ptahPage}`, `GET`/`POST pages/{ptahPage}/objects`, `PUT`/`DELETE pages/{ptahPage}/objects/{object}`, `GET permission-guide` |
| `/{prefix}/admin` | `GET`/`POST companies`, `GET`/`PUT`/`DELETE companies/{company}`, `GET`/`POST company-switcher`, `GET`/`POST departments`, `GET`/`PUT`/`DELETE departments/{department}` |
| `/{prefix}/admin/menu` | `GET`/`POST` the items, `GET`/`PUT`/`DELETE {id}`, `POST {id}/toggle` |
| `/{prefix}/admin/settings` | `GET`/`PUT` the [settings](Settings.md), `POST {key}/reset` |
| `/{prefix}/admin/ai` | `GET`/`POST models`, `GET`/`PUT`/`DELETE models/{model}`, `POST models/{model}/default`, `GET chat`, `GET`/`POST chat/conversations`, `GET chat/conversations/{conversation}`, `POST chat/messages`, `POST chat/confirmations` |

## Answers

| Status | Meaning |
|---|---|
| `403` | The screen (or the action) is not allowed for this user |
| `404` | Unknown screen, or a record outside this screen's scope |
| `409` | Another person changed the same field; the body says which ([Writes](#writes)) |
| `422` | Validation failed, or the action was refused with a reason |

## What holds, because it is the same code

- Company scope, `lockedFilters`, `CrudQueryScope` and the `whereHas`
  pre-filter on the listing **and** on show/update/delete/restore.
- `showCreateButton` / `showEditButton` / `showDeleteButton`, the Gate names of
  the config, the ptah ACL or the `gate` permission driver.
- Column permissions and `$hidden` attributes: a denied column is in neither
  the schema nor the cells.
- Select and searchdropdown values are checked against their options.
- Lifecycle hooks, mask transforms, audit fields, `GuardsDeletion`.

## What is not here yet

Everything the Livewire screen does has an endpoint here, including spreadsheet
import, kanban/calendar, record history, attachments, form drafts,
master/detail grids and advanced search. The one exception is asking for an
export in the background: a large one still goes to the queue on its own — see
[Stacks.md](Stacks.md) and [KnownLimitations.md](KnownLimitations.md).
