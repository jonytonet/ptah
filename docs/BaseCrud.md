# BaseCrud — Complete Documentation

**Package:** `jonytonet/ptah`  
**Namespace:** `Ptah\Livewire\BaseCrud`  
**Livewire:** 4+
**Laravel:** 11+

> **React or Vue (since 1.59.0).** This document describes the engine and its
> Livewire screen. The same engine also answers the React and Vue stacks
> through the headless API: every option here — columns, filters, renderers,
> hooks, permissions, views, master/detail, import/export — is configured the
> same way and behaves the same there. See [Stacks.md](Stacks.md) for the
> `<PtahCrud>` component and what differs, and [HeadlessApi.md](HeadlessApi.md)
> for the endpoints.

---

## Table of Contents

1. [Overview](#overview)
2. [Basic Usage](#basic-usage)
3. [⚙️ CRUD Configuration](Configuration.md) — **Visual Modal + CLI Command**
4. [Initialization Parameters](#initialization-parameters)
5. [Public Properties](#public-properties)
6. [Public Methods](#public-methods)
7. [CrudConfig — Column Structure](#crudconfig--column-structure)
8. [Column Types](#column-types)
9. [Cell Formatting Helpers](#cell-formatting-helpers)
10. [Renderer DSL](#renderer-dsl)
11. [Conditional Row Styles](#conditional-row-styles)
12. [Filters](#filters) · **[Grouping rows in the table](#grouping-rows-in-the-table)** (group headers, subtotals, one row per group)
13. [Quick Date Filters](#quick-date-filters)
14. [Advanced Search](#advanced-search)
15. [Column Visibility](#column-visibility)
16. [Bulk Actions](#bulk-actions)
17. [SearchDropdown in Forms](#searchdropdown-in-forms) — see also [SearchDropdown.md](SearchDropdown.md)
18. [WhereHas — Parent Entity Filter](#wherehas--parent-entity-filter)
19. [Multi-tenant (companyFilter)](#multi-tenant-companyfilter)
20. [Totalisers](#totalisers)
21. [Export](#export) · [Import](#import) · [Record History](#record-history) · [Board and Calendar](#board-and-calendar-views) · [Attachments](#attachments)
22. [User Preferences (V2.3)](#user-preferences-v23)
23. [Livewire Events](#livewire-events)
24. [Permissions](#permissions)
25. [Error Recovery](#error-recovery)
26. [FormValidatorService](#formvalidatorservice)
27. [Display Name](#display-name)
28. [Broadcast / Real-time](#broadcast--real-time)
29. [Configurable JOINs](#configurable-joins)
30. [Lifecycle Hooks](#lifecycle-hooks)
31. [CRUD Notifications](#crud-notifications)
32. [configGroupBy — Record Grouping](#configgroupby--record-grouping)
33. [Image Input](#image-input)
34. [Partial Structure (Blade)](#partial-structure-blade)
35. [Keyboard Shortcuts](#keyboard-shortcuts)
36. [Multi-Config per Route](#multi-config-per-route)
    - [Locking rows to a fixed scope (`lockedFilters`)](#locking-rows-to-a-fixed-scope-lockedfilters)
    - [Any restriction: a query scope (`scope`)](#any-restriction-a-query-scope-scope)
37. [Deploying a screen: the config lives in the database](#deploying-a-screen-the-config-lives-in-the-database)
38. [Making a new screen appear in the menu](#making-a-new-screen-appear-in-the-menu)
39. [Testing a BaseCrud screen](#testing-a-basecrud-screen)

---

## Overview

`BaseCrud` is a Livewire 4 component that generates a complete CRUD screen with:

- Dynamic table with sort, pagination and filters
- Create/edit modal with validation
- Soft delete and restore
- Per-user column visibility
- Global search with OR on relations
- Quick period filters (today/week/month/quarter/year)
- Advanced search with multiple criteria and AND/OR logic
- Bulk actions (multi-select, delete, export, custom actions)
- SearchDropdown integrated in forms
- Parent entity filter via `whereHas`
- Totalisers (sum/count/avg/max/min)
- Synchronous and asynchronous export
- Persisted user preferences (V2.1)
- Automatic error recovery (clears corrupted preferences)
- Cache with model-based invalidation
- **Conditional row styles** with guard against invalid fields
- **Column icons** (header + cell) via Boxicons or FontAwesome
- **Custom filters** with support for `whereHas`, `whereHas` + aggregate and backwards-compatibility aliases
- **Configurable JOINs** (LEFT / INNER) declared in CrudConfig — no Eloquent, with full filter, sort and export support
- **Automatic audit** of `created_by` / `updated_by` / `deleted_by` via `HasAuditFields` trait — filled automatically via Eloquent events; `save()` and `deleteRecord()` inject the values explicitly as an additional layer; `bulkDelete()` uses `->each()` to ensure events fire on every record
- **Lifecycle hooks** (`beforeCreate`, `afterCreate`, `beforeUpdate`, `afterUpdate`) — extension hooks in the save cycle, with support for mutating `$data` by reference and redirection via `RedirectResponse`
- **configGroupBy** — declarative `GROUP BY` record grouping in CrudConfig, without Eloquent
- **`image` input** — image field in the form with live preview (URL or local file via FileReader)
- **Partitioned Blade** — base view split into 7 independent partials to ease maintenance
- **Multi-Config per Route** — same model can have a different CrudConfig for each URL path; a global (route-less) config acts as fallback for all routes

> 📝 **Configuration:** To configure columns, filters, actions and other CRUD options, see [**Configuration.md**](Configuration.md) — complete documentation of the **Visual Modal** and the **CLI Command** (`ptah:config`).

---

## Basic Usage

```blade
{{-- Minimum required --}}
@livewire('ptah-base-crud', ['model' => 'Product'])

{{-- With subfolder (generated by ptah:forge Product/ProductStock) --}}
@livewire('ptah-base-crud', ['model' => 'Product/ProductStock'])

{{-- With advanced parameters --}}
@livewire('ptah-base-crud', [
    'model'            => 'Product',
    'initialFilter'    => [['status', '=', 'active']],
    'whereHasFilter'   => 'category',
    'whereHasCondition'=> ['id', '=', 5],
    'companyFilter'    => 1,
])
```

The `model` is the identifier BaseCrud uses to:
1. Look up the configuration in the `crud_configs` table (field `model`)
2. Resolve the Eloquent Model via `resolveEloquentModel()` — `/` becomes `\` in the namespace

```
'model' => 'Product/ProductStock'
   ├─ crud_configs.model = 'Product/ProductStock'
   └─ App\Models\Product\ProductStock (namespace)
```

> `ptah:forge Product/ProductStock` automatically saves `Product/ProductStock` in the `model` column of `crud_configs` and generates the view with the correct identifier.

---

## Initialization Parameters

Passed to `@livewire(...)` or `<livewire ...>`.

| Parameter | Type | Default | Description |
|---|---|---|---|
| `model` | `string` | — | **Required.** Model identifier. Without subfolder: `'Product'`. With subfolder: `'Product/ProductStock'` (generated automatically by `ptah:forge Product/ProductStock`). The `/` is converted to `\` when resolving the namespace, e.g. `App\Models\Product\ProductStock` |
| `initialFilter` | `array` | `[]` | **Default** filters the screen opens with: `[['field', 'op', 'value'], ...]`. The user can change or clear them. See the note below on the `op` element |
| `whereHasFilter` | `string` | `''` | Relation name for pre-filtering. `#[Locked]`, and checked at mount against the model's REAL relations (dotted paths walked segment by segment) — a name that is not a relation throws `InvalidArgumentException`. Never pass request input here |
| `whereHasCondition` | `array` | `[]` | Relation condition: `['field', 'op', 'value']`. `#[Locked]`. The pre-filter applies to the listing AND to edit, save, delete and restore |
| `companyFilter` | `int` | `ptah_company_id()` | Company ID for the multi-tenant filter. The default reads the session key named by `config('ptah.permissions.company_session_key')`, which is `ptah_company_id` — **not** `company_id` |
| `lockedFilters` | `array` | `[]` | A **hard, immutable** row scope: `['column' => value, ...]`. Enforced on every query the screen runs — list, totalizadores, export, print and single-record reads — and `#[Locked]`, so a forged request cannot escape it. Use this, never `initialFilter`, for anything security-sensitive. See [Locking rows to a fixed scope](#locking-rows-to-a-fixed-scope-lockedfilters) |
| `configRoute` | `?string` | `null` | Which screen's config to load (1.58.0), e.g. `'integration-monitor'`. `null` = the page path. Only needed when you want another screen's config; a BaseCrud mounted later by a parent already gets the page's. `#[Locked]` |
| `scope` | `?string` | `null` | A class implementing `Ptah\Contracts\CrudQueryScope` (1.58.0): any restriction `lockedFilters` cannot express — a range, an `IN` over a composed relation. Applied wherever `lockedFilters` is. `#[Locked]`. See [Any restriction: a query scope](#any-restriction-a-query-scope-scope) |
| `scopeParams` | `array` | `[]` | Handed to the scope's `apply()`. `#[Locked]` |

> **`initialFilter` discards the operator.** Each triple is read as `[$field, , $value]` and
> stored as `filters[$field] = $value`; the operator actually applied comes from that
> column's own filter definition in the config. So `['price', '>', 100]` does **not**
> produce `price > 100` — it seeds the `price` filter with `100` and the configured
> operator decides the rest.

---

## Public Properties

All public properties are accessible in the view via `$this->` or directly in the Blade template.

### Table state

| Property | Type | Default | Description |
|---|---|---|---|
| `$model` | `string` | `''` | Model identifier |
| `$crudConfig` | `array` | `[]` | Full CrudConfig |
| `$sort` | `string` | `'id'` | Sort column |
| `$direction` | `string` | `'DESC'` | Direction: `ASC` or `DESC` |
| `$perPage` | `int` | `25` | Records per page |
| `$search` | `string` | `''` | Global search term |
| `$showTrashed` | `bool` | `false` | Show soft-deleted records |
| `$trashedCount` | `int` | `0` | Number of records in trash |
| `$showFilters` | `bool` | `false` | Filter panel visible |

### Filters

| Property | Type | Default | Description |
|---|---|---|---|
| `$filters` | `array` | `[]` | Filter values: `[field => value]` |
| `$dateRanges` | `array` | `[]` | Date ranges: `[field_start => date, field_end => date]` |
| `$savedFilters` | `array` | `[]` | Named saved filters |
| `$savingFilterName` | `?string` | `null` | Name being edited when saving a filter |
| `$textFilter` | `array` | `[]` | Active filter badges: `[{label, field, value}]` |
| `$quickDateFilter` | `string` | `''` | Active period: `today\|week\|month\|quarter\|year` |
| `$quickDateColumn` | `string` | `'created_at'` | Date column for quick filter |

### Advanced search

| Property | Type | Default | Description |
|---|---|---|---|
| `$advancedSearchActive` | `bool` | `false` | Advanced search mode active |
| `$advancedSearchFields` | `array` | `[]` | Criteria: `[{field, operator, value, logic}]` |
| `$searchHistory` | `array` | `[]` | Last 10 global searches |

### Column visibility

| Property | Type | Default | Description |
|---|---|---|---|
| `$formDataColumns` | `array` | `[]` | Map `[field => bool]` of visible columns |
| `$hiddenColumnsCount` | `int` | `0` | Hidden column counter |

### Bulk actions

| Property | Type | Default | Description |
|---|---|---|---|
| `$selectedRows` | `array` | `[]` | IDs of selected rows (string[]) |
| `$selectAll` | `bool` | `false` | All selected |
| `$bulkActionInProgress` | `bool` | `false` | Bulk action in progress |
| `$showBulkActions` | `bool` | `false` | Bulk actions area visible |

### Create/edit modal

| Property | Type | Default | Description |
|---|---|---|---|
| `$formData` | `array` | `[]` | Form data |
| `$editingId` | `?int` | `null` | ID of the record being edited |
| `$showModal` | `bool` | `false` | Modal visible |
| `$creating` | `bool` | `false` | Save in progress |
| `$formErrors` | `array` | `[]` | Validation errors |

### Deletion

| Property | Type | Default | Description |
|---|---|---|---|
| `$showDeleteConfirm` | `bool` | `false` | Delete confirmation visible |
| `$deletingId` | `?int` | `null` | ID of the record to delete |

### SearchDropdown in form

| Property | Type | Default | Description |
|---|---|---|---|
| `$sdSearches` | `array` | `[]` | Search terms: `[field => query]` |
| `$sdResults` | `array` | `[]` | Results: `[field => [{value, label}]]` |
| `$sdLabels` | `array` | `[]` | Displayed labels: `[field => label]` |

### Preferences and UI

| Property | Type | Default | Description |
|---|---|---|---|
| `$columnOrder` | `array` | `[]` | Custom column order |
| `$columnWidths` | `array` | `[]` | Custom column widths |
| `$viewDensity` | `string` | `'global'` | `global` (inherits the user's Appearance density preset), `compact`, `comfortable`, `spacious` |
| `$viewMode` | `string` | `'auto'` | Listing layout: `auto` (table on wide screens, cards on narrow), or an explicit `table`/`cards` pin |

### External filter / multi-tenant

| Property | Type | Default | Description |
|---|---|---|---|
| `$whereHasFilter` | `string` | `''` | Relation for pre-filtering |
| `$whereHasCondition` | `array` | `[]` | Relation condition |
| `$companyFilter` | `int` | `0` | Company ID (0 = no filter) |

### Export

| Property | Type | Default | Description |
|---|---|---|---|
| `$showExportMenu` | `bool` | `false` | Export menu visible |
| `$exportStatus` | `string` | `''` | Export status message |

---

## Public Methods

### Table

| Method | Parameters | Description |
|---|---|---|
| `sortBy()` | `string $column` | Sort by column (toggle ASC/DESC) |
| `updatedSearch()` | — | Resets pagination when search changes |
| `updatedFilters()` | — | Resets pagination and updates badges |
| `updatedDateRanges()` | — | Resets pagination and updates badges |
| `updatedPerPage()` | — | Resets pagination and saves preference |
| `toggleFilters()` | — | Opens/closes the filter panel |
| `clearFilters()` | — | Clears all filters |
| `toggleTrashed()` | — | Toggles display of soft-deleted records |
| `setViewDensity()` | `string $density` | Sets the screen's own density: `global` (inherit the user's global Appearance density preset), `compact`, `comfortable` or `spacious` — picking any of the 4 pins it for this screen, see [Configuration.md — Density](Configuration.md#per-user-appearance-profile--6th-tab) |

### Modal

| Method | Parameters | Description |
|---|---|---|
| `openCreate()` | — | Opens modal in create mode |
| `openEdit()` | `int $id` | Opens modal in edit mode |
| `closeModal()` | — | Closes and clears the modal |
| `save()` | — | Saves the record (create or edit) |

### Deletion

| Method | Parameters | Description |
|---|---|---|
| `confirmDelete()` | `int $id` | Opens delete confirmation |
| `cancelDelete()` | — | Cancels deletion |
| `deleteRecord()` | — | Executes deletion (soft or hard) |
| `restoreRecord()` | `int $id` | Restores a soft-deleted record |

A soft delete's confirmation toast includes an **Undo** button: it re-emits `ptah-toast-undo`
on `window` with the deleted record's ID, which `base-crud.blade.php` listens for
(`@ptah-toast-undo.window="$wire.restoreRecord($event.detail.id)"`) to call `restoreRecord()` —
a hard delete has no undo option, since there is nothing left to restore.

### Saved filters

| Method | Parameters | Description |
|---|---|---|
| `saveNamedFilter()` | `string $name` | Saves a set of filters with a name |
| `loadNamedFilter()` | `string $name` | Loads filters by name |
| `deleteNamedFilter()` | `string $name` | Removes a saved filter |

### Column visibility

| Method | Parameters | Description |
|---|---|---|
| `getVisibleColumns()` | — | Returns visible (filtered) columns |
| `updateColumns()` | — | Persists visibility changes |
| `showAllColumns()` | — | Makes all columns visible |
| `hideAllColumns()` | — | Hides all columns |
| `resetColumnsToDefault()` | — | Resets default visibility |

### Text filters (badges)

| Method | Parameters | Description |
|---|---|---|
| `buildTextFilter()` | — | Rebuilds active badge array |
| `removeTextFilterBadge()` | `string $field` | Removes a filter by field |

### Bulk actions

| Method | Parameters | Description |
|---|---|---|
| `toggleSelectAll()` | — | Selects/deselects the entire page |
| `toggleSelectRow()` | `int\|string $id` | Toggles selection of a row |
| `bulkDelete()` | — | Deletes selected records |
| `bulkExport()` | `string $format = 'excel'` | Exports selected records |
| `executeBulkAction()` | `string $action` | Executes a configured bulk action |

### Quick date filters

| Method | Parameters | Description |
|---|---|---|
| `applyQuickDateFilter()` | `string $period` | Applies/removes a period filter (toggle) |
| `updatedQuickDateFilter()` | — | Updated automatically when `$quickDateFilter` changes |

### Advanced search

| Method | Parameters | Description |
|---|---|---|
| `toggleAdvancedSearch()` | — | Enables/disables advanced search |
| `addAdvancedSearchField()` | `string $field, string $operator, mixed $value, string $logic = 'AND'` | Adds a search criterion |
| `removeAdvancedSearchField()` | `int $index` | Removes a criterion by index |

### Search history

| Method | Parameters | Description |
|---|---|---|
| `clearSearchHistory()` | — | Clears search history |

### Preferences

| Method | Parameters | Description |
|---|---|---|
| `savePreferences()` | — | Persists preferences (V2.1) |

### SearchDropdown (form)

| Method | Parameters | Description |
|---|---|---|
| `openDropdown()` | `string $field` | Loads the first items (no query) when focused/clicked — skipped when `colsSDInitWithData` is `false` and no term was typed yet (see [SearchDropdown.md](SearchDropdown.md#basecrud-inline-widget-configuration-surface)) |
| `searchDropdown()` | `string $field, string $query` | Filters suggestions by typed text (min 1 char, 300ms debounce) |
| `selectDropdownOption()` | `string $field, mixed $value, string $label` | Confirms selection and updates `formData` and `sdLabels` |
| `filterSearchDropdown()` | `string $field, string $query` | Search in the filter panel |

### Export

| Method | Parameters | Description |
|---|---|---|
| `export()` | `string $format = 'excel'` | Synchronous export (download token) |
| `queueExport()` | `string $format = 'excel'` | Queued export, for large result sets |

### Formatting

| Method | Parameters | Description |
|---|---|---|
| `formatCell()` | `array $col, mixed $row` | Formats the value of a cell |
| `getRowStyle()` | `mixed $row` | Returns inline CSS based on `contitionStyles` |
| `getDefaultPermissionIdentifier()` | — | `strtolower(model).'.index'` — e.g. `"product.index"` (no pluralisation) |
| `updateTrashedCount()` | — | Updates `$trashedCount` |

---

## CrudConfig — Column Structure

The `CrudConfig` is retrieved from the database (`crud_configs` table) by the `CrudConfigService`.

### General structure

```json
{
  "crud": "Product",
  "companyField": "company_id",
  "quickDateColumn": "created_at",
  "permissions": {
    "permissionIdentifier": "product.index",
    "showDeleteButton": false,
    "export": "export-products"
  },
  "uiPreferences": {
    "compactMode": false,
    "perPage": 25
  },
  "cols": [ ...ColDef[] ],
  "joins": [ ...Join[] ],
  "totalizadores": { ... },
  "exportConfig": { ... },
  "bulkActions": [ ...BulkAction[] ],
  "customFilters": [ ...CustomFilter[] ],
  "contitionStyles": [ ...CondStyle[] ]
}
```

### Column definition (`ColDef`)

| Key | Type | Description |
|---|---|---|
| `colsNomeFisico` | `string` | Actual field name in the table |
| `colsNomeLogico` | `string` | Label displayed to the user. For `id`, `created_at` and `updated_at` fields, the default is automatically localised via `trans('ptah::ui.col_id')` etc. — use the `surname=`/`label=` modifier in `ptah:forge` to override |
| `colsTipo` | `string` | Column type — see [Column Types](#column-types) |
| `colsGravar` | `'S'\|'N'` | Field included when saving |
| `colsRequired` | `'S'\|'N'` | Required in the form |
| `colsHelper` | `string\|null` | Legacy formatting helper — see [Helpers](#cell-formatting-helpers) |
| `colsRenderer` | `string\|null` | Renderer DSL — `badge`, `pill`, `boolean`, `money`, `link`, `image`, `truncate` |
| `colsRendererBadges` | `array\|null` | List of `{"value", "label", "color", "icon"}` for `badge`/`pill` — see [Badge / Pill](#badge--pill) |
| `colsCellStyle` | `string\|null` | Inline CSS on the cell `<span>` |
| `colsCellClass` | `string\|null` | Additional Tailwind classes on the cell |
| `colsCellIcon` | `string\|null` | Icon class prefixed to the cell content (not the header). Supports Boxicons (`bx bx-*`) and FontAwesome (`fas fa-*`) |
| `colsMinWidth` | `string\|null` | Minimum width of the cell (`<td>`), e.g. `"120px"` |
| `colsMask` | `string\|null` | Registered mask name. Built in: `digits`, `decimal`; `cpf`, `cnpj`, `phone`, `cep`… come from the `br` preset — see [Masks](#masks-colsmask) |
| `colsMaskTransform` | `string\|null` | Server-side transform applied before persisting: `money_to_float`, `digits_only`, `plate_clean`, `date_br_to_iso`, `date_iso_to_br`, `uppercase`, `lowercase`, `trim` |
| `colsMaskEmpty` | `string\|null` | What an emptied masked field saves: `null` or `zero`. Unset: a nullable column saves `null` (and the money input stays empty instead of `R$ 0,00`), a NOT NULL one keeps what the mask makes of it (`0` for money). Since 1.59.2 |
| `colsRelacao` | `string\|null` | Eloquent relation name. A **nested dotted path** is supported (e.g. `invoice.receivingStatus` + `colsRelacaoExibe: name`): the cell descends the chain, the searchdropdown filter applies `whereHas` against the related key (numeric id) or display column (text), and sorting by this column orders by the foreign key, not by the displayed value (nested can't JOIN). Eager-loaded automatically |
| `colsRelacaoExibe` | `string\|null` | Relation field to display — a column or an accessor (`full_name`). The search and the column's text filter use it only when it is a real column of the related table |
| `colsRelacaoBusca` | `string\|array\|null` | Where to search/filter this relation by text, as real columns — needed when `colsRelacaoExibe` is an accessor: `["company_name", "user.name"]` (dotted paths go deeper). Since 1.46.1 |
| `colsRelacaoLink` | `string\|null` | Page of the related screen, as a local path (`clients`): the relation's text becomes a link that opens that record. See [Link to the related record](#link-to-the-related-record). Since 1.73.0 |
| `colsSearchable` | `bool` | `false` takes the column out of the global search (default: searched) |
| `colsRelacaoNested` | `string\|null` | Dot notation for nested relations: `category.parent.name` |
| `colsOrderBy` | `string\|null` | Actual column for ORDER BY |
| `colsMetodoCustom` | `string\|null` | `Class\method(%field%)`, relative to `App\Services\` (the prefix is always added) |
| `colsSelect` | `array\|null` | Select options as a **label => value** map: `{"Ativo": "1", "Inativo": "0"}` (the label is the key), or a list (`[{"value": "1", "label": "Ativo"}]`) — see [Option order](#option-order) |
| `colsSelectOrder` | `array\|null` | The options' values (or labels) in order. The config editor writes it on save — see [Option order](#option-order) |
| `colsSDModel` | `string\|null` | SearchDropdown model (e.g. `BusinessPartner` or FQCN) |
| `colsSDLabel` | `string\|null` | Table field used as label (e.g. `name`) |
| `colsSDValor` | `string\|null` | Table field used as value (e.g. `id`) |
| `colsSDOrder` | `string\|null` | Ordering: `"name ASC"` (default: `{sdLabel} ASC`) |
| `colsSDTipo` | `'model'\|'service'` | Data source (`model` = direct Eloquent, `service` = a class implementing `SearchDropdownSource`) |
| `colsSDLimit` | `int` | Maximum items returned (default: `15`) |
| `colsSDMode` | `'model'\|'service'` | Legacy alias of `colsSDTipo`, read only when it holds `model` or `service`. It does NOT choose a modal mode (an old example said `create`/`edit`/`both`; nothing reads that) |
| `colsSDDependsOn` | `string\|null` | **Cascading dropdown** — physical name of the parent form field. The child stays disabled until the parent has a value and is cleared (recursively, with its own descendants) whenever the parent changes |
| `colsSDFilterColumn` | `string\|null` | Column on the child model used to filter the options by the parent value (default: same name as `colsSDDependsOn`) |
| `colsOnChange` | `string\|null` | **Calculated fields** — sandboxed expression run when this field changes (variables `data`, `value`; helpers `merge/now/upper/lower/slug/uuid`). An array result replaces the form data: `merge(data, {'total': data['qty'] * data['price']})`. Errors are logged and never break the form |
| `colsFormBlock` | `string\|null` | **Form section** — groups this field under a section heading in the create/edit modal. Adjacent fields with the same block share the section |
| `colsValidations` | `array\|null` | FormValidatorService rules: `["email","minLength:3"]`. Required is `colsRequired`, not a rule here; `min:N`/`max:N` compare the NUMBER, `minLength`/`maxLength` the length |
| `colsSource` | `string\|null` | **JOIN** — qualified SQL name used in `WHERE` and `ORDER BY` (e.g. `suppliers.name`). Required for filters and sort to work on JOIN columns. `colsNomeFisico` must be the alias (e.g. `supplier_name`) |
| `colsHelpText` | `string\|null` | Help text displayed below the field in the create/edit form |
| `colsEditableForm` | `bool` | If `false`, the field does NOT appear in the create/edit form (default: `true`) |
| `colsVisibleList` | `bool` | If `false`, the column starts hidden in the list by default (default: `true`) |
| `colsPermission` | `string` | Column-level visibility gate. With `ptah.permissions.driver = gate` (1.56.0) it is a **Gate ability** (Spatie, Bouncer, policies — no ptah module needed); with the default `ptah` driver it needs the `permissions` module and is an `obj_key` registered in `ptah_page_objects` — or, when that key collides across pages, its qualified form `{page.slug}::{obj_key}` (see [Permissions.md § Column-level permissions](Permissions.md#column-level-permissions)). Empty means public (no gate) — the default for every column |
| `colsAlign` | `string\|null` | Column alignment in the table: `text-start`, `text-center`, `text-end` (default: `text-start`) |
| `colsReverse` | `bool\|'S'\|'N'\|int` | If `true`, `'S'`, `1` or `'1'`, applies `font-medium` on the cell to highlight the value (default: `false`) |

---

## Column Types

Value of `colsTipo`:

| Type | Description |
|---|---|
| `text` | Free-text field |
| `textarea` | Multi-line text |
| `richtext` | Formatted text (1.73.0): bold, italic, underline, headings, lists, quotes, and links. Use a `text` or `longText` column. Only the tags `p br strong em u s h2 h3 ul ol li blockquote a` are kept, without attributes, both on saving and on opening (`Ptah\Support\RichText`). The listing shows the first 120 characters in one line, with only bold, italic, and underline; Excel, PDF, and the history show the text without tags. To print it with its format in a view of yours: `{!! RichText::clean($value) !!}` |
| `repeater` | A list of lines inside the record (1.73.0), such as the items of a budget, kept as JSON in one column. `colsRepeater` names the fields. See [Lists inside a record](#lists-inside-a-record) |
| `manytomany` | Several records of another screen (1.73.0), such as the tags of a product, kept in a pivot table. See [Many-to-many fields](#many-to-many-fields) |
| `number` | Numeric field |
| `date` | Date without time |
| `datetime` | Date with time |
| `boolean` | On/off switch on a NOT NULL column; Yes/No select on a nullable one |
| `select` | Select with fixed options (`colsSelect`) |
| `searchdropdown` | Field with dynamic search (SD) |
| `file` | File upload |
| `password` | Never filled when editing; empty keeps the current one; saved hashed |
| `image` | Image with live preview (URL or local file) |
| `color` | Native colour picker **plus an editable hex field** |
| `time` | Time only |
| `datetime-local` | Date with time (same as `datetime`) |
| `range` | Slider |
| `email` / `url` / `tel` | Text with the matching HTML5 keyboard and validation |

#### Option order

`crud_configs.config` is a `json` column, and MySQL (and PostgreSQL's `jsonb`)
re-orders the keys of every JSON object — shortest key first — so a
`colsSelect` map comes back out of order (`{"Pendente": 1, "Em atendimento": 2,
"Ok": 3}` returns as Ok, Pendente, Em atendimento). Lists keep their order, so
the form, the filters and the board read the order from, in this precedence
(1.69.3):

1. `colsSelectOrder` — the values (or labels) in order; the config editor
   writes it next to the map on every save;
2. `colsRendererBadges` — the badge list's `value`s;
3. `colsSelect` itself when written as a list (`[{"value": "open", "label":
   "Aberto"}]`, `["open", "closed"]`).

Options the order does not name keep their place after the named ones.

### The `color` type

The **listing** has had a `color` renderer for a long time — it draws the swatch
— and the form had no way to enter one, so a Tags screen made the user type the
hex by hand.

It renders two controls, not just the native picker, because
`<input type="color">` is a small square that does not say *which* colour is in
it — and in a Tags screen the hex is the data, it goes into CSS. The text field
beside it shows the value and accepts one, so someone who already has the hex
(copied from a design) pastes it instead of hunting in a gradient.

It accepts `#abc`, `abc` and `#AABBCC`, and normalises to lowercase six-digit hex
when the field loses focus. While you are typing, the raw value is kept — it has
to be, or the third character of `#abc` could never be reached. Something that is
not a colour stays as you typed it and is saved as typed — the server has no
built-in colour rule. Add one in `colsValidations` (`regex:`) if it matters.

An empty field shows a neutral grey in the picker rather than black — black looks
like a choice — and that grey is **not** stored. Only a real interaction writes.
An optional colour gets a clear button; a required one does not, since offering a
control that empties a field the form will then refuse is an invitation to a
validation error.

> `datetime` was in this list all along and fell through to a plain text input,
> so a column configured as datetime never had the native control either. Fixed
> with the same change.

---

## Cell Formatting Helpers

Configured in `colsHelper` of the column (legacy helpers).

| Helper | Result |
|---|---|
| `dateFormat` | `12/01/2025` |
| `dateTimeFormat` | `12/01/2025 14:30` |
| `currencyFormat` | `R$ 1.234,56` |
| `yesOrNot` | `Yes` / `No` |
| `flagChannel` | Coloured badge: **G** green, **Y** yellow, **R** red |

### Custom method (`colsMetodoCustom`)

```
"ProductService\\getStatus(%id%)"
"Branch\\CompaniesService\\getLabel(%id%, %status%, 'active')"
```

- The pattern is `Class\method(arg1, arg2, ...)`, relative to `App\Services\`.
- The prefix `App\Services\` is **always** added — writing it yourself gives
  `App\Services\App\Services\…`, which does not exist, and the cell shows the raw value.
- Each comma-separated token becomes a separate PHP argument:
  - `%field%` → replaced by the field value in the record
  - `'literal'` or `"literal"` → string passed directly
  - Numeric value → passed as a number
- The return is always escaped via `e()`. For raw HTML, use `colsMetodoRaw: true`.

#### `colsMetodoRaw`

| Key | Type | Default | Description |
|---|---|---|---|
| `colsMetodoRaw` | `bool` | `false` | If `true`, the HTML returned by the method is inserted without `e()` |

```json
{
  "colsMetodoCustom": "Branch\\StatusService\\badge(%type%)",
  "colsMetodoRaw": true
}
```

> **Warning:** use `colsMetodoRaw: true` only when you fully trust the return value. User-supplied values must never be inserted without sanitisation.

---

## Renderer DSL

`colsRenderer` is the modern and recommended way to format cells.

| Renderer | Description | Config Keys |
|---|---|---|
| `badge` | `<span>` with coloured background (padded, soft borders) | `colsRendererBadges` |
| `pill` | Same as `badge` but with fully rounded borders | `colsRendererBadges` |
| `boolean` | Badge "Yes" (green) / "No" (grey), labels configurable | `colsRendererBoolTrue`, `colsRendererBoolFalse` |
| `money` | `R$ 1.234,56` by default (`BRL`); `USD` → `$ 1,234.56`, `EUR` → `€ 1.234,56` | `colsRendererCurrency`, `colsRendererDecimals`, `colsRendererCents` (1.57.0: the column stores cents — `123456` shows as `R$ 1.234,56` in the cell, footer total, group subtotals, print, Excel and PDF; the form still edits the stored integer. Since 1.62.0 the filter, the de/até range and the advanced search take reais — `2.160,00`, `2160`, `R$ 2.160,00` and `2160.00` all find `216000`; a value that is not an amount drops the filter. Link filters `?f[...]` stay raw, in cents) |
| `link` | `<a href>` from `colsRendererLinkTemplate` (default `#`; `%value%`/`%field%` replaced with the RAW values); new tab only with `colsRendererLinkNewTab: true`. The text is `colsRendererLinkLabel` (which takes `%value%`/`%field%` too), else the value through the column's `colsMask` — `(41) 98888-7777` linking to `https://wa.me/5541988887777` (1.58.6) | `colsRendererLinkTemplate`, `colsRendererLinkLabel`, `colsRendererLinkNewTab` |
| `image` | `<img src="[value]">` thumbnail | `colsRendererImageWidth`, `colsRendererImageHeight` |
| `truncate` | Truncated text with full `title` on hover | `colsRendererMaxChars` |
| `number` | Number formatted with locale separators (`1,234.56`) | `colsRendererDecimals` (default: 2), `colsRendererLocale` (default: pt-BR) |
| `progress` | Visual progress bar with percentage | `colsRendererMax` (default: 100), `colsRendererColor` (default: blue) |
| `rating` | SVG stars; supports half stars | `colsRendererMax` (default: 5) |
| `color` | Colour swatch + hex code | — |
| `code` | Monospace `<code>` with grey background | — |
| `filesize` | Bytes → B / KB / MB / GB humanised | — |
| `duration` | Minutes or seconds → "1h 35min" | `colsRendererDurationUnit` (`minutes` \| `seconds`) |
| `qrcode` | QR Code via qrcode.js CDN (Alpine `x-init`) | `colsRendererQrSize` (default: 64px) |

### Badge / Pill

Named colours: `green`, `red`, `yellow`, `blue`, `indigo`, `purple`, `pink`, `gray`.  
Hex colours (`#RRGGBB`, 1.68.0): the badge is `class="… pc-hexbadge" style="--pb:#f59e0b"`
and the stylesheet derives both sides from `--pb` — an 8% tint as the background and, as the
text, the hex mixed 45% with black (with white in dark mode; on a painted row, with its
`--pc-hexbadge-ink`), ≥ 4.5:1 for any hex. Before 1.68.0
the raw hex was the text colour (`#f59e0b` on a light row was 1.8:1). The value must be a bare hex
colour; anything else falls back to the named palette. The same HTML comes out of the Rust port,
and `.pc-hexbadge` is in `ptah-ui.css`, `ptah-components.css` and the print view.

`colsRendererBadges` is a **list** of entries (a `"value": "color"` map matches nothing and every cell renders grey):

```json
{
  "colsNomeFisico": "status",
  "colsRenderer": "badge",
  "colsRendererBadges": [
    {"value": "active",   "label": "Active",   "color": "green"},
    {"value": "inactive", "label": "Inactive", "color": "red"},
    {"value": "pending",  "label": "Pending",  "color": "#F59E0B"}
  ]
}
```

### Cell style, class and icon

`colsCellIcon` accepts any icon class and is prefixed to the `<td>` cell content (not the header):

```json
{ "colsCellIcon": "bx bxs-user" }
```

```json
{ "colsCellIcon": "fas fa-tag" }
```

```json
{ "colsCellIcon": "heroicon-o-star" }
```

The default layout (`forge-dashboard-layout`) already includes the necessary CDNs:

```html
<link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css" rel="stylesheet">
```

Full column styling example:

```json
{
  "colsCellStyle": "font-weight:600;",
  "colsCellClass": "text-indigo-700 italic",
  "colsCellIcon":  "fas fa-tag",
  "colsMinWidth":  "140px"
}
```

### Masks (`colsMask`)

A mask is referenced by NAME, and the names are defined by your application.

> **This section used to list nineteen masks — `cpf`, `cnpj`, `rg`, `pis`, `ncm`,
> `ean13`, `cep`, `plate`, `credit_card` and more.** Only two of them ever did
> anything. The validator accepted every name, the form implemented `money_brl`
> and `uppercase`, and every other name rendered a plain text input and stored
> whatever was typed. So the table promised behaviour that did not exist, and the
> package carried a country's document formats as a maintenance liability while
> delivering none of it. Brazil's CNPJ going alphanumeric in 2026 would have been
> a breaking change in a package used outside Brazil.

The package now ships two masks, and they are the two that are nobody's law:

| Mask | What it does | Display |
|---|---|---|
| `digits` | Stores only the digits | none — plain input |
| `decimal` | Stores a float, reading either `1.234,56` or `1,234.56` | none — plain input |

`decimal` has **no typing pattern**: the form shows the plain input (`type=number`
for a numeric column) and the comma is only read on save. For a currency field that
formats while typing, use `money_brl`.

Everything else you declare. There are three ways in, and they compose.

#### 1. A shipped preset

```php
// config/ptah-masks.php
'presets' => ['br'],
```

`br` gives you `cpf`, `cnpj` (the 2026 alphanumeric format), `documento` (takes
either a CPF or a CNPJ in one field), `cep`, `telefone`, `placa`, `pis` and
`inscricao_estadual`. The names match what the old table listed, so a live
`crud_config` with `colsMask: "cpf"` starts working with nothing else to change.

**It is not activated by the locale, and that is a decision.** A locale is an
interface *language*, not a jurisdiction: a Brazilian company running its ERP in
English still needs CPF, and a Portuguese company running `pt_BR` has NIF, not
CPF. A locale also changes per request, so a user switching language would lose
the mask mid-session and a stored document would stop being formatted on the
edit screen. Which masks exist is a property of the application, not of who is
looking at it.

If you want the language to decide, the criterion is yours:

```php
// A service provider
if (app()->getLocale() === 'pt_BR') {
    \Ptah\Support\PtahMask::preset('br');
}
```

A preset is best-effort data about someone else's law. What you define yourself
overrides it, so when a format moves before the next ptah release you override
the one mask you care about.

#### 2. `config/ptah-masks.php`

```php
return [
    'presets' => ['br'],

    // Wins over the preset and over the built-ins.
    'cpf' => [
        'pattern' => '000.000.000-00',
        'store' => 'digits',
    ],

    // More than one shape: the SMALLEST that still holds what was typed wins,
    // which is the only way a phone field works in a country with both eight-
    // and nine-digit numbers.
    'telefone' => [
        'pattern' => ['(00) 0000-0000', '(00) 00000-0000'],
        'store' => 'digits',
    ],
];
```

#### 3. `PtahMask::define()`

```php
use Ptah\Support\PtahMask;

PtahMask::define('sku', [
    'pattern' => 'AAA-0000',
    'store' => fn (mixed $v): string => strtoupper(preg_replace('/\W/', '', (string) $v)),
]);
```

A **closure** `store` works only here, not in the config file: `php artisan
config:cache` serialises that file and a closure is not serialisable.

#### The pattern language

| Token | Accepts |
|---|---|
| `0` | a digit |
| `A` | a letter |
| `*` | a letter or a digit |

Every other character is a literal the mask inserts. A literal only appears once
there is something after it, so a half-typed CPF reads `055` and not `055.`.

Characters that cannot fill the current slot are skipped rather than consuming
it, so pasting `(11) 98765-4321` into `(00) 00000-0000` keeps the digits and
discards the punctuation, and pasting a letter into a digit position discards the
letter.

#### `store` — what reaches the database

| Rule | Result |
|---|---|
| `digits` | `055.465.309-52` → `05546530952` |
| `alnum` | `12.ABC.345/01DE-35` → `12ABC34501DE35` |
| `upper` / `lower` | trimmed and cased |
| `trim` | trimmed |
| `decimal` | `R$ 1.253,08` → `1253.08`, and `$1,253.08` → `1253.08` |
| `raw` | untouched |

The store rule runs on the **server**, in `save()`. The client-side mask is
convenience; what lands in the column cannot depend on it.

`colsMaskTransform` still exists and still wins when set, because live configs
use it and changing what they store would alter production data on a package
upgrade. With a registered `colsMask` and no transform, the mask's own `store`
rule applies — which is the point: `colsMask: "cpf"` alone now normalises.

#### An emptied field: null or zero (1.59.2)

`money_to_float` and the `decimal` store rule read an empty value as `0`. On a
column where empty means "not informed" — a free-delivery threshold, a discount
cap, a branch price that falls back to the product's — that turns "never" into
"always". So an emptied masked field on a **nullable** column saves `null`, without
going through the mask, and the `money_brl` input stays empty (placeholder
`R$ 0,00`) instead of showing `R$ 0,00`. A NOT NULL column keeps the old behaviour.
`colsMaskEmpty: "null"` or `"zero"` decides field by field, whatever the column.

#### Precedence

Weakest first: the built-ins, then `presets`, then `PtahMask::preset()`, then
`config/ptah-masks.php`, then `PtahMask::define()`. The built-ins are a floor,
not a fence — redefine `decimal` if your application means something else by it.

#### A name nobody defined

Falls back to a plain input and stores the value untouched — exactly what
`colsMask: "cpf"` did before any of this existed, so a host that has not declared
its masks yet sees no change. The CLI validator, on the other hand, now *tells*
you the name is unknown instead of accepting it silently.

### Nested relations (`colsRelacaoNested`)

Dot notation for chained relations, without `colsMetodoCustom`:

```json
{ "colsRelacaoNested": "category.parent.name" }
```

Resolved via `resolveNestedValue()` at any depth.

---

## Conditional Row Styles

Configured in `contitionStyles` of CrudConfig. Applies inline CSS to the `<tr>` when the condition is met — and to the card of the card view and of the board (kanban, 1.68.0; see [Board and Calendar views](#board-and-calendar-views)).

```json
"contitionStyles": [
  {
    "field": "status",
    "condition": "==",
    "value": "inactive",
    "style": "opacity: 0.5; color: #999;"
  },
  {
    "field": "business_partner_id",
    "condition": "==",
    "value": "2",
    "style": "background:#D4EDDA;color:#155724;"
  }
]
```

> **Note:** the field key is `field`. The legacy alias `colsNomeFisico` is still accepted as a fallback for backwards compatibility, but use `field` in new configs.

**Readable text on a painted row (1.67.7 / 1.68.0).** A `style` that sets a background without a
`color` gets a text colour that reads on it — `#1e293b` on a light background, `#f8fafc` on a dark
one, chosen by luminance (`Ptah\Support\RowStyle::readable()` in Blade, `rowStyle()` in React/Vue);
a `color` the rule sets, or a background that cannot be read (`var(--x)`), is kept as is. The same
call also sets, on the row (and on the card of the card view and of the board):

- `--pc-row-ink` — that text colour. The row's action buttons (`.pc-act`, `.ptah-c-act_*`, the
  `columns`-mode actions `.ptah-c-act_inline`), the colour renderer's code and the named badges take
  it at rest, on hover and in the focus ring, so they stay ≥ 4.5:1 on a light row in dark mode and on
  a dark row in light mode;
- `color-scheme` (light/dark, so the native checkboxes match the row), `--pc-sticky-bg` /
  `--pc-sticky-hover` (the fixed actions cell takes the row's background) and `--pc-hexbadge-ink`.

The API still sends the raw style (`style` of a row in `GET {screen}`, of a card in
`GET {screen}/kanban`); the front end computes the rest.

> **Note:** the top-level key is `contitionStyles` (misspelling intentional — it
> is the persisted contract every writer/reader agrees on). The correctly
> spelled `conditionStyles` is accepted as a **read-only alias** (used when
> `contitionStyles` is absent) but is never written by any tool in ptah.

| Operator | Description |
|---|---|
| `==` | Equal (string comparison) |
| `!=` | Not equal (string comparison) |
| `>` | Greater than (cast to float) |
| `<` | Less than (cast to float) |
| `>=` | Greater than or equal (cast to float) |
| `<=` | Less than or equal (cast to float) |
| `*` | **No test — the rule applies to every row.** Aliases: `always`, `any` |

### Using a value from the row (`{{column}}`)

A `style` can read a value out of the row it is painting:

```json
"contitionStyles": [
  {
    "field": "color",
    "condition": "always",
    "style": "background-color: {{color}}1a; color: {{color}}"
  }
]
```

One rule, every colour. This is what a Tags table needs — each tag carries its
own hex and the badge has to be that hex — and the old model could only do it
with one rule per known colour, which does not scale past a handful. The
workaround was `colsMetodoCustom` + `colsMetodoRaw` returning pre-coloured HTML
from a presenter, which works and pushes presentation out of the declarative
config into host code for something the config should be able to say.

`*` (or `always`) exists for the same reason: "paint each tag in its own colour"
is not a condition, and expressing it with the old vocabulary meant `!=` against
a value the column never holds.

The same placeholders work in **`colsCellStyle`**, which is usually what you
actually want — the colour belongs to the badge, not to the whole row:

```json
{
  "colsNomeFisico": "name",
  "colsCellStyle": "background-color: {{color}}1a; color: {{color}}; padding: 2px 8px; border-radius: 6px"
}
```

#### What a placeholder is allowed to resolve to

The value comes from a database column — which in a CRUD means a user typed it —
and it lands inside a `style` attribute. Blade escapes the attribute so quotes
cannot break out of it, but that is not the whole risk: a CSS value is its own
language, and `url(https://tracker/x)` inside a `background-color` is a request
to a third party made from an authenticated page.

So a placeholder resolves only to a value that cannot carry a payload:

- a hex colour, `#rgb` through `#rrggbbaa`;
- or **letters only**, 2 to 24 of them, which covers the CSS colour keywords
  (`teal`, `rebeccapurple`) and cannot contain `:`, `;`, `(`, `)`, `/` or a
  space — the characters you would need to say anything else.

Anything else and the **whole style is dropped**, not just the placeholder. A
half-substituted declaration is a rule the author never wrote, and applying it
silently is worse than applying nothing.

A dropped rule falls through to the next one, so a tag whose colour column is
empty still gets whatever plain rule comes after it.

> **Known rough edge.** The CrudConfig editor's style preview prints the style
> exactly as you typed it, so a templated style previews as
> `border-left: 3px solid {{color}}` — inert, and not what a row will look like.
> The preview has no row to read from, so showing the literal is the honest
> option until it grows a sample value. The listing itself substitutes
> correctly; verified on real data, hex and keyword and empty alike.

### Security behaviour

If the field in `field` **does not exist** in the model attributes (`getAttributes()`), the rule is **silently ignored** — no error, no false match. This prevents a typo in the field name from causing incorrect styles across the entire table.

Returned by `getRowStyle($row)`, applied via `style="{{ $this->getRowStyle($row) }}"`.


---

## Filters

> **Accordion or modal** (1.62.0): `PTAH_CRUD_FILTER_PANEL=modal` opens the filter panel in a dialog over the screen instead of unfolding it above the listing — the same filters, clear-all and saved filters. Escape, the backdrop and the ✕ close it. The default, `accordion`, is how every release before behaved. It applies to the Livewire, React and Vue screens.
>
> **One block per filter** (1.64.2): in the accordion and the dialog, each filter sits in its own block with the column's name as its title. A block that is filtering lights up, with an accent stripe on its left, and shows a **clear** button that empties that field only. The button clears the value, the operator, the date range and the searchdropdown label, along with the filters that depend on that field. In Livewire the same thing is available as `$this->filterFieldActive('field')` and `clearFilterField('field')`.

### Form filters (`$filters`)

Applied automatically when `$filters[field]` has a value.

```php
$this->filters['status'] = 'active';
$this->filters['name']   = 'John';
```

Operators are inferred automatically:
- an operator set in `$filterOperators[field]` wins;
- a `select` column → `=`;
- a `text`/`textarea`/`email`/`tel`/`url` column → `LIKE %value%` for any non-empty value;
- otherwise → `=`.

### Date ranges (`$dateRanges`)

Supports two patterns:

```php
// Ptah pattern
$this->dateRanges['created_at_start'] = '2025-01-01';
$this->dateRanges['created_at_end']   = '2025-12-31';

// Legacy ERP pattern
$this->dateRanges['created_at_from'] = '2025-01-01';
$this->dateRanges['created_at_to']   = '2025-12-31';
```

### Custom filters (`customFilters`)

Defined in CrudConfig, processed separately via `FilterService::processCustomFilters()`.

#### Direct filter on a table field

```json
"customFilters": [
  {
    "field": "status",
    "type": "select",
    "operator": "="
  }
]
```

#### Filter via `whereHas` (relation)

`whereHas` is the **relation name**; `colRelation` is the **column inside the relation**:

```json
"customFilters": [
  {
    "field": "category_name",
    "type": "relation",
    "operator": "LIKE",
    "whereHas": "category",
    "colRelation": "name"
  }
]
```

#### Filter via `whereHas` with aggregate

```json
"customFilters": [
  {
    "field": "total_items",
    "type": "relation",
    "operator": ">=",
    "whereHas": "items",
    "colRelation": "id",
    "aggregate": "count"
  }
]
```

#### Accepted keys per field

| Key | Accepted legacy alias | Description |
|---|---|---|
| `field` | — | Field name in the table or filter key |
| `operator` | `defaultOperator` | Operator: `=`, `!=`, `>`, `<`, `>=`, `<=`, `LIKE` |
| `type` | `colsFilterType` | Type: `text`, `select`, `date`, `number`, `relation` |
| `whereHas` | — | Eloquent relation name (required for `type: relation`; without it the filter is a plain `WHERE` on `field`) |
| `colRelation` | `field_relation` | Column inside the relation that the value is compared with |
| `aggregate` | — | Aggregation function for whereHas: `count`, `sum`, `avg`, `min`, `max` |

> Legacy aliases (`defaultOperator`, `colsFilterType`, `field_relation`) are accepted for backwards compatibility, but use the new keys in new configs.

To activate in the template, use `wire:model="filters.{field}"`.

### Tabs with a count

Since 1.73.0. `tabs` puts tabs over the listing, each with its number of records:
**All 40 · Open 12 · Late 3**.

```json
"tabs": [
  {"key": "open", "label": "Open", "filters": [{"field": "status", "value": "open"}]},
  {"key": "late", "label": "Late", "icon": "bx bx-time", "color": "danger", "filters": [
    {"field": "due_date", "operator": "<", "value": "{today}"},
    {"field": "status", "operator": "IN", "value": ["open", "partial"]}
  ]}
]
```

| Key | What it takes |
|---|---|
| `key` | Letters, digits, `-` and `_`. It goes to the address: `/orders?tab=late` |
| `label` | The text of the tab |
| `icon`, `color` | Optional. The color (`primary`, `success`, `danger`, `warning`) paints the number |
| `filters` | One or more conditions, all required. `field` is a column of the table, or one with `colsSource` |
| `operator` | `=` (default), `!=`, `>`, `>=`, `<`, `<=`, `IN`, `NOT IN`, `IS NULL`, `IS NOT NULL` |
| `value` | A value, a list (or `a,b`) for `IN` and `NOT IN`, `{today}`, `{today-30}`, `{today+7}` or `{user}` (the ID of who is signed in) |

- "All" always comes first, and is where the screen opens.
- The number is what a click shows: it follows the company, the permissions, the search and the filters.
  All the numbers come from one query.
- Totals, cards, kanban, calendar, print, Excel and PDF follow the active tab.
- The tab is not saved in the preferences of the person. The address keeps it.
- A tab over a column the person may not read does not show.
- A tab with anything wrong is left out whole, and `ptah:config:doctor` says why.

From the command line, one `--tab=` per tab (the same key again replaces it). In the visual editor,
**General → Tabs over the list** takes the same lines:

```bash
php artisan ptah:config Order --tab="late:label=Late:color=danger:where=due_date < {today};status IN open,partial"
```

In the headless API, the schema brings `tabs`, the listing takes `tab=late` and answers `tabCounts`
(`""` is "All") and `state.tab`. Without `tabs` in the config, none of these keys exists.

### Charts over the listing

Since 1.75.1. `charts` draws charts over the listing. They count what the listing shows, and a click on a bar filters it:

```json
"charts": [
  {"key": "month", "type": "trend", "label": "Revenue", "aggregate": "sum", "field": "total",
   "format": "money", "date_field": "issued_at", "group": "month", "days": 365},
  {"key": "status", "type": "breakdown", "style": "donut", "label": "By status", "group_by": "status"},
  {"key": "customer", "type": "breakdown", "label": "Best customers", "aggregate": "sum", "field": "total",
   "format": "money", "group_by": "customer.name", "limit": 5}
]
```

| Key | What it takes |
|---|---|
| `key` | Letters, digits, `-` and `_` |
| `type` | `trend` (one bar per day, week, or month) or `breakdown` (one bar per value of a column) |
| `style` | How it is drawn. A `trend`: `bar` (default), `line`, or `area`. A `breakdown`: `bar` (default) or `donut` |
| `label` | The title |
| `aggregate`, `field` | `count` (default), or `sum` and `avg` of a column. A money column in cents is shown in reais |
| `format` | `number` (default), `money`, `percent` |
| `color` | `primary` (default), `success`, `danger`, `warn` |
| `date_field`, `group`, `days` | Of a `trend`: the date (default `created_at`), `day` (default), `week`, or `month`, and how far back it goes (default 30, up to 366) |
| `group_by`, `limit` | Of a `breakdown`: a column, or `relation.column` of a `belongsTo`; and how many bars come before "Others" (default 5, up to 20) |
| `labels` | Of a `breakdown`: `{"open": "Open"}`. Without it, the options of the column name the bars |

- `line` and `area` read better than bars with many days. A `donut` shows the part of each in the whole, with the
  percentage, so it takes `count` or `sum`, never `avg`; above 6 slices, bars are easier to read. The click, "See
  numbers", and the keyboard work the same in every style.
- They follow the search, the filters, the tab, the trash, the company, and the scope of the screen.
- A click on a bar filters the listing and the other charts. Another click takes the filter off, and so does
  "Clear filters". Totals, exports, kanban, and calendar follow it too. It is not kept for the next visit.
- They are asked after the records, so a slow chart does not hold the listing. On a large table, an index on the
  column of `group_by` or `date_field` helps.
- "Charts" in the toolbar hides them, and the choice is kept for that person and screen. "See numbers" shows a table.
- A chart over a column the person may not read, or that the table does not have, does not show. One with anything
  wrong in the configuration is left out, and `ptah:config:doctor` says why.

From the command line, one `--chart=` per chart (the same key again replaces it). In the visual editor,
**General → Charts over the list** takes the same lines:

```bash
php artisan ptah:config Order \
  --chart="month:type=trend:style=area:label=Revenue:aggregate=sum:field=total:format=money:date_field=issued_at:group=month:days=365" \
  --chart="status:type=breakdown:label=By status:group_by=status:labels=open=Open;paid=Paid"
```

In the headless API, the schema brings `charts` (`key`, `type`, `style`, `label`), and `GET /crud/{screen}/charts` takes the
state of the listing and answers the bars. Each has a `filter`, which goes back as `charts[status]==open`.
Without `charts` in the config, none of these keys exists.

### Compare records

Since 1.73.0. Off by default. With it on, the bar of the selected rows has **Compare**, for 2 to 10
records: one line per field, one column per record, each value as the listing draws it. The fields that
differ are marked, "Only differences" hides the rest, and a search finds a field.

```json
"compare": { "enabled": true }
```

Editor: gear → General → Features → "Compare the selected records side by side". CLI:
`--set="compare.enabled=true"`. For every screen that does not say: `PTAH_CRUD_COMPARE=true` (config
`ptah.crud.compare`).

- All the columns the person may read are compared, in their order, with the ones they took off the
  listing. A denied column, an attribute the model hides, and a password stay out.
- Only records of the listing on screen are read: company, locked filters, search, and filters count.
- The row checkboxes show for whoever may read the screen, even without the delete permission.
- A listing with `groupBy` has no records to compare.

### Lists inside a record

Since 1.73.0. A `repeater` column keeps a list of lines in the record itself: the items of a budget, the
contacts of a supplier. Each line has the same few fields. Use it when nobody needs the lines on a screen of
their own; when they do, make a table and a [detail tab](#masterdetail).

```json
{
  "colsNomeFisico": "items",
  "colsNomeLogico": "Items",
  "colsTipo": "repeater",
  "colsRepeater": "product=Product,required\nqty=Quantity,number,required\nunit=Unit,select(Box=box|Can=can)\narrives=Arrival,date",
  "colsRepeaterMin": 1,
  "colsRepeaterMax": 20
}
```

| Key | Meaning |
|---|---|
| `colsRepeater` | One field per line, or separated by `;`: `name=Label,type,required`. The types are `text` (default), `number`, `date`, `boolean`, and `select(Label=value\|Label=value)` |
| `colsRepeaterMin` | Fewest lines, when there is any. To ask for at least one line, use `colsRequired` |
| `colsRepeaterMax` | Most lines (default 100) |

- **Column.** Use `json` in the migration, and `'items' => 'array'` in the casts of the model. A `text`
  column without a cast works too. An empty list is saved as `null` when the column takes it, else as `[]`.
- **What is saved.** Only the fields of `colsRepeater`, each with its type: numbers as numbers (`1.234,50` is
  1234.5), dates as `2026-12-31`, booleans as `true` or `false`. An empty line is dropped. A field that you
  take out of `colsRepeater` leaves the record the next time somebody saves it.
- **What is shown.** The listing, the exports, the print, and the history show the lines as text:
  `Cable, 3, Box; Fuse, 2, Can`.
- **Left out.** The column has no sorting, no filter, and no place in the search or the import.

### Many-to-many fields

Since 1.73.0. A `manytomany` column links the record to several records of another table: the tags of a
product, the teams of a user. The form shows a chip for each link and a search to add more. The column is not
in the table of the screen: the links are rows of a pivot table.

```json
{
  "colsNomeFisico": "tags",
  "colsNomeLogico": "Tags",
  "colsTipo": "manytomany",
  "colsSDModel": "Tag",
  "colsSDLabel": "name",
  "colsPivotTable": "product_tag",
  "colsPivotForeign": "product_id",
  "colsPivotRelated": "tag_id"
}
```

```bash
php artisan ptah:config Product \
  --column="tags:manytomany:label=Tags:sd_model=Tag:sd_label=name:pivot=product_tag:pivot_foreign=product_id:pivot_related=tag_id"
```

| Key | Meaning |
|---|---|
| `colsPivotTable` | The table that keeps the links |
| `colsPivotForeign` | Its column with the id of this record |
| `colsPivotRelated` | Its column with the id of the other record |
| `colsSDModel`, `colsSDLabel`, `colsSDValor`, `colsSDFilters`, … | Where the options come from: the same keys as [SearchDropdown](#searchdropdown) |

When the model already has a `belongsToMany` relation, leave these keys out and use
the name of the relation as `colsNomeFisico`.

- **What can be linked.** Only an option that the field would offer, with the company and the `colsSDFilters`. A
  link that the record already has stays valid.
- **What is saved.** The record and its links go in one transaction. `created_at` and `updated_at` of the pivot
  table are filled when they exist. A link to a record in the trash is not shown, and is not removed.
- **What is shown.** The listing shows up to 5 names and a "+3" for the others; [Compare](#compare-records) shows them all.
  The exports, the print, and the history show the names as text: `Blue, Red`.
- **Filter.** The filter panel finds the records with one of the chosen links, without any of them, or with no
  link at all. It works in the address too: `?f[tags]=3`.
- **In the API.** `GET {screen}/{id}` returns `[{"value": "3", "label": "Blue"}]`. To save, send that list or only
  the ids: `[3, 7]`. A field that is not sent does not change.
- **Left out.** The column has no sorting, and no place in the search or the import.

### Link to the related record

Since 1.73.0. With `colsRelacaoLink` a relation column opens the related record in its own
screen, already filtered:

```json
{
  "colsNomeFisico": "client_id",
  "colsRelacao": "client",
  "colsRelacaoExibe": "name",
  "colsRelacaoLink": "clients"
}
```

The cell links to `/clients?f[id]=42`. The value is the path of the page, not a route name or an
external address. The text stays plain when the record has no relation, when the person has no
read permission on the related screen, and when the cell already has a link of its own. Excel, PDF and
print never get the link. From the command line: `relation_link=clients`; in the visual editor, the
**Relation** tab of the column.

### URL filters (`?f[...]`) — since v1.6.0

Open a BaseCrud screen already filtered from a link — useful for cross-screen
navigation that carries context (e.g. from an invoice to the quotations of that
supplier). The `f` prefix is **required**: `?f[field]=value` (a bare `?[id]=4`
does nothing).

#### Formats

```
/route?f[status]=1                              # equals
/route?f[business_partners_id]=123              # FK / relation column (filters the raw id)
/route?f[status]=1&f[type]=A                    # multiple filters
/route?f[name][op]=LIKE&f[name][val]=ACME       # explicit operator
/route?f[status][]=1&f[status][]=2              # list → IN
```

Since 1.73.0 `f[id]` works on every screen, even without an `id` column in the
config (a column denied to the person still never filters).

Accepted operators: `=`, `!=`, `>`, `>=`, `<`, `<=`, `LIKE`, `NOT LIKE`, `IN`,
`NOT IN`, `BETWEEN` (as `?f[price][op]=BETWEEN&f[price][val]=10,50`). Anything outside the
list falls back to `=`. `BETWEEN` on a non-numeric/non-date column is discarded
(never silently mismatched).

#### Behaviour

- URL filters **override** the saved preferences (panel / advanced search /
  quick date) for the fields they carry, while active.
- **Not persisted** — they never enter the user's saved preferences and vanish
  on clear.
- A yellow **"Filtros do link"** banner shows the active link filters with a
  **Clear** button (`clearUrlFilters()`); clearing restores the saved prefs.
  Since 1.70.1 it shows each value as the table does — the `label` of the
  `colsRendererBadges` item or of the `colsSelect` option, Yes/No on a boolean
  column — and the operator in words: `Status: except Delivered, Cancelled`
  (`!=` / `NOT IN`), `contains …` (`LIKE`), `a – b` (`BETWEEN`). The React/Vue
  API's `/url` sends the same text in `value`.
- The banner's title can be the screen's own (1.71.0): `"urlFiltersTitle": "Pending titles"`
  in the config, or the General tab of the editor. Empty keeps "Filtros do link". The React/Vue
  API's `/url` sends it as `title` (null when not set).
- Applying any filter through the **panel** (or a quick date)
  also drops the URL filters — the user decides.
- **Whitelist:** only columns flagged `colsIsFilterable` plus custom-filter
  fields (`field` / `colRelation`) are accepted; any other name is silently
  ignored. You cannot filter by an arbitrary column via the URL.
- **Tenant-safe by construction:** the company/branch scope and any locked
  filters are applied independently of `$this->filters`/`$this->urlFilters`, so
  a forged `?f[company_id]=…` can only *narrow* within the current scope — never
  escape it. The `urlFilters` property is `#[Locked]`, so the client cannot
  rewrite it via a Livewire payload to bypass the whitelist.

#### Generating a link from another screen

```blade
<a href="{{ route('purchase.quotations', ['f' => ['business_partners_id' => $nfe->business_partners_id]]) }}">
    Ver cotações deste fornecedor
</a>
```

> The field name is the physical column (`colsNomeFisico`) or a custom-filter
> field/`colRelation`. On screens where the supplier is a *custom relation
> filter* (not a real column), use that filter's name.

---

## Quick Date Filters

Available periods:

| Value | Description |
|---|---|
| `today` | Today (00:00 → 23:59) |
| `yesterday` | Yesterday (00:00 → 23:59) |
| `week` | This week (Mon → Sun) |
| `last7` | Last 7 days |
| `last30` | Last 30 days |
| `month` | This month (1st → last day) |
| `lastMonth` | Last month |
| `quarter` | This quarter |
| `year` | This year |

```blade
<button wire:click="applyQuickDateFilter('today')">Today</button>
<button wire:click="applyQuickDateFilter('month')">This month</button>
```

The column used is `$quickDateColumn` (default `created_at`, configurable via `crudConfig['quickDateColumn']`).

---

## Advanced Search

```blade
<button wire:click="toggleAdvancedSearch()">Advanced Search</button>

@if ($advancedSearchActive)
    {{-- Add criterion --}}
    <button wire:click="addAdvancedSearchField('price', '>=', 100, 'AND')">
        Price >= 100
    </button>

    {{-- Remove criterion --}}
    @foreach ($advancedSearchFields as $i => $asf)
        <button wire:click="removeAdvancedSearchField({{ $i }})">✕</button>
    @endforeach
@endif
```

### Criterion structure

```php
[
    'field'    => 'price',      // Table field
    'operator' => '>=',         // Operator: =, !=, >, <, >=, <=, LIKE, IN, NOT IN
    'value'    => 100,          // Value
    'logic'    => 'AND',        // 'AND' or 'OR'
]
```

Fields with `logic = 'OR'` are grouped into a separate `WHERE (... OR ...)`.

---

## Copying from the listing

- **Copy / filter buttons:** resting the mouse on a cell (~300 ms) shows small
  buttons in its corner, over the content — no layout change.
  - **Copy** copies the text the user sees (the formatted value) and confirms
    with a toast.
  - **Filter by this value** (filterable columns only) filters the listing by
    the RECORD's value, not the cell text: a money cell filters the number, a
    select its stored value, a date its whole day, an empty cell the empty ones.

  Not shown on the actions/checkbox columns, empty cells, the footer or in
  print. Off per screen with `uiPreferences.copyCell: false` (editor → General).

### What the search and the filters compare

- The global search and a column's text filter only use **real columns**: a
  column whose `colsNomeFisico` (or relation `colsRelacaoExibe`) is an accessor
  is skipped — declare `colsRelacaoBusca` for a relation shown by an accessor.
  (Until 1.46.1 a single accessor broke the whole search: the list came back
  empty.)
- A masked column compares what was typed **as it is stored**: the column's
  `colsMaskTransform` (or its mask's store rule) is applied to the typed value
  — `529.982.247-25` finds the CPF stored as `52998224725`.
- A **text** column is matched with `LIKE` even when the typed value looks like
  a number — part of a CPF, a phone, a barcode.

### The operators of the filter panel

| Filter | Operators |
|---|---|
| Text | contains, **does not contain**, equals, different, starts with, **does not start with**, ends with, **does not end with**, is empty, has value |
| Number | =, ≠, >, ≥, <, ≤, **between**, is empty, has value |
| Select | **is / is not** (several values: any of / none of), and (empty) / (filled) among the options |
| Searchdropdown | =, ≠, is empty, has value (several values: any of / none of) |
| Date | from / to, each with its operator, and **Filled: any / is empty / has a value** |

Bold: 1.64.1. Text comparisons ignore case.
- **Between** holds a pair `filters[field] = [from, to]`; either side may be empty (≥ from, ≤ to). Switching to it keeps the typed value as "from", and switching back keeps "from". On a money column in cents both sides are typed in reais. The chip reads `100 – 500`.
- **Is not** on a select excludes the chosen value. Like any SQL `<>`, it does not return the rows where the column is NULL; use "(empty)" for those.
- **Filled** on a date filters by the column itself (`operators[field] = IS NULL | IS NOT NULL`). While it is set, the from/to range is off and its inputs are disabled.

### Filtering the empty ones

Text and number filters have **is empty** / **has value** in the operator list;
selects have **(empty)** / **(filled)** at the end of their options;
searchdropdown filters have them in their operator list. On a **text** column
(read from the database schema), "empty" means NULL **or** `''` — a phone erased
in the form is saved as `''`. On numbers and dates it is NULL only (`''` would
compare as 0 in MySQL).
- **Selecting text:** dragging **on the text** selects it; dragging on the
  empty part of a cell scrolls a wide table, as before.
- **Clickable rows** (`configLinkLinha`): the template takes `%field%` like a
  link row action (1.70.1) — `/pets/%pet_id%`, `/store/orders?order=%id%`. Each
  value is URL-encoded; a column denied to the user or in the model's `$hidden`
  is never substituted; a field that comes out empty or null leaves the row
  **without a link** (never `/clients/`). The listing reads every column of the
  table, so the field need not be a visible column. Table, cards and the
  React/Vue API (`link`); a URL with an unsafe scheme is dropped.
- **Clickable rows** (`configLinkLinha`): a click that ends a text selection
  inside the row does not open the record. A double-click on a word still opens
  it — use the copy button there.

## Column Visibility

```blade
{{-- Individual toggle --}}
<input type="checkbox" wire:model.live="formDataColumns.name" wire:change="updateColumns()">

{{-- Batch actions --}}
<button wire:click="showAllColumns()">Show All</button>
<button wire:click="hideAllColumns()">Hide All</button>
<button wire:click="resetColumnsToDefault()">Reset</button>
<button wire:click="resetColumnLayout()">Reset layout</button>  {{-- also forgets order and widths --}}

{{-- Reorder: move a column to a position of the menu (1.69.0) --}}
<button wire:click="moveColumn('name', 0)">Move up</button>

{{-- Counter --}}
@if ($hiddenColumnsCount > 0)
    {{ $hiddenColumnsCount }} hidden columns
@endif
```

In the table view, use the computed `visibleCols` passed by `render()`:

```blade
@foreach ($visibleCols as $col)
    <th>{{ $col['colsNomeLogico'] }}</th>
@endforeach
```

The toolbar's **Columns** menu (1.69.0, the same as the React/Vue screens):
"Show all", "Hide all" and "Reset layout" (confirmed; every column visible, no
saved order, no saved widths) on top; each column with a drag handle (⠿), its
checkbox and ↑/↓ buttons (↑ disabled on the first, ↓ on the last; focus stays
on the button). `columnMenu()` is the list it shows — every column but `id`,
action columns, denied columns and `$hidden` attributes, in the user's order —
and `GET {screen}/columns` answers the same list. A move keeps the hidden
columns and `id` in their place. Everything is saved in the same preferences
record the HeadlessApi reads (`column_order`, `columns`, `column_widths`), so
switching between Livewire and React/Vue keeps the choice.

---

## Bulk Actions

### Configuration in CrudConfig

```json
"bulkActions": [
  {
    "label": "Approve Selected",
    "action": "approve",
    "method": "App\\Services\\ProductBulk@approve",
    "permission": "products.approve",
    "confirm": "Approve the selected products?",
    "icon": "bx-check"
  }
]
```

**Since 1.55.0 the bar draws them.** When rows are selected, each configured action is a
button next to "Delete selected" (before, `executeBulkAction()` existed and no button
reached it). `confirm` asks first (`true` for a generic question, or the text);
`icon` is a Boxicons name.

**Who may run one:** reading the screen, plus the action's `permission` — a Gate
ability — when it has one, or the edit permission when it has none (a bulk action changes
records). The server applies the same rule the button does. The row checkboxes appear
when the user may delete **or** run any bulk action, so a screen whose only bulk action
is "activate" no longer has to allow deleting to show them. Not in the trash view.

**The class must implement `Ptah\Contracts\BulkActionHandler` (1.49.0).** The
part after `@` is a **key** handed to it, never a method ptah calls — before
1.49.0 any class and any public method named there ran. A class without the
interface is not called (a warning is logged) and `ptah:config:doctor`
reports it as an error.

```php
use Ptah\Contracts\BulkActionHandler;

class ProductBulk implements BulkActionHandler
{
    public function handleBulkAction(array $ids, string $model, string $key): void
    {
        match ($key) {
            'approve' => Product::whereIn('id', $ids)->update(['status' => 'approved']),
            default   => null,
        };
    }
}
```

`$ids` are already re-scoped to the screen (company / master-detail lock).
The `crud-bulk-action` browser event is dispatched as before.

### Template

```blade
{{-- Row checkbox --}}
<input type="checkbox"
    wire:click="toggleSelectRow({{ $row->id }})"
    @checked(in_array((string) $row->id, $selectedRows))>

{{-- Select all --}}
<input type="checkbox" wire:click="toggleSelectAll()" @checked($selectAll)>

{{-- Actions panel --}}
@if (count($selectedRows) > 0)
    <button wire:click="bulkDelete()">Delete Selected</button>
    <button wire:click="bulkExport('excel')">Export</button>

    @foreach ($bulkActions as $ba)
        <button wire:click="executeBulkAction('{{ $ba['action'] }}')">
            {{ $ba['label'] }}
        </button>
    @endforeach
@endif
```

### Batch deletion (bulkDelete)

`bulkDelete()` and `bulkForceDelete()` delete the selection **one record at a
time, each in its own transaction**, through the same guards as a single delete
(see [Refusing a delete](#refusing-a-delete)):
- **Refused rows are skipped** — they stay selected, and a second toast says how
  many were left out and the most common reason. One refused row never undoes
  the others.
- **The count is what really went** — `crud-bulk-deleted` carries the number
  deleted, not the size of the selection, and is not fired when nothing was.
- **Eloquent events fired** — `deleting`/`deleted` + `HasAuditFields` fill `deleted_by` correctly on each record

### Events fired by bulk

| Event | Payload |
|---|---|
| `crud-bulk-deleted` | `model, count` |
| `crud-bulk-action` | `model, action, ids` |
| `ptah:export-download` | `url` |

---

## SearchDropdown in Forms

> 📄 **Full documentation:** [SearchDropdown.md](SearchDropdown.md) — covers the standalone component, custom service, return event, DTO, complete examples and use as a filter.

Fields of type `searchdropdown` offer Select2-like UX inside the create/edit modal:

- **Focus on the field** → loads the first records automatically (no typing required)
- **Typing** → real-time filtering with 300ms debounce, case-insensitive
- **Selection** → the selected label persists in the input; the `id` goes to `formData`
- **Arrow** → chevron button opens/closes the dropdown
- **Empty** → displays "No results found" if the search returns no items

### Column configuration

```json
{
  "colsNomeFisico": "business_partner_id",
  "colsNomeLogico": "Partner",
  "colsTipo": "searchdropdown",
  "colsGravar": true,
  "colsSDModel": "BusinessPartner",
  "colsSDLabel": "name",
  "colsSDValor": "id",
  "colsSDOrder": "name ASC",
  "colsSDTipo": "model",
  "colsSDLimit": 15,
  "colsRelacao": "businessPartner",
  "colsRelacaoExibe": "name"
}
```

> **`colsRelacao` + `colsRelacaoExibe`** are used to pre-fill the label in **edit** mode: ptah looks up `$record->businessPartner->name` and displays it in the input. Without them, a model-mode dropdown reads the label from `colsSDModel`: it finds the row whose `colsSDValor` is the record's value and shows its `colsSDLabel` (since 1.60.5; before, the field opened blank). The listing column still needs `colsRelacao` to show the name instead of the id.

### Cascading (dependent) dropdowns

A searchdropdown can depend on another form field — the classic Country → State → City chain. Each child declares its parent with `colsSDDependsOn`; depth is unlimited because every level only knows its own parent.

```json
[
  { "colsNomeFisico": "country_id", "colsTipo": "searchdropdown",
    "colsSDModel": "Country", "colsSDLabel": "name" },

  { "colsNomeFisico": "state_id", "colsTipo": "searchdropdown",
    "colsSDModel": "State", "colsSDLabel": "name",
    "colsSDDependsOn": "country_id" },

  { "colsNomeFisico": "city_id", "colsTipo": "searchdropdown",
    "colsSDModel": "City", "colsSDLabel": "name",
    "colsSDDependsOn": "state_id" }
]
```

Behaviour:

- **Parent empty → child locked.** The input is disabled with a "Select {parent} first…" placeholder and returns no options.
- **Options filtered by the parent value.** The child query gains `WHERE {colsSDFilterColumn} = {parent value}`. `colsSDFilterColumn` defaults to the parent field name (`states.country_id ← country_id`); set it when the column differs. The column name is validated by `SqlIdentifier` like every dynamic identifier.
- **Parent changed → descendants cleared.** Selecting a new country clears state *and* city (value, label and cached results), recursively. Works when the parent is a searchdropdown **or** a plain `select`/input (via the Livewire `updatedFormData` hook).
- **Edit mode works untouched** — the record loads with all levels filled, so each dropdown is already filtered by its parent.
- **Filter panel too** — the same dependency applies between searchdropdown filters (filter the grid by state, then by city).

> Cascading currently applies to `colsSDTipo: "model"`. For `service` mode, implement the dependency inside your service method.

Configure it in the CrudConfig modal: column editor → **SearchDropdown** tab → *Cascading dropdown* section (`Depends on` + `Filter column`).

---

## Grouping rows in the table

A listing can group its rows, with **no code and no SQL view** — two keys of
the screen's config, in the CrudConfig editor (General tab) or in the JSON.
There are two ways, for two different questions:

| You want | Use | What the table shows |
|---|---|---|
| Every row, **grouped under a header**, with a subtotal per group and the grand total at the end | [`groupBreak`](#group-break-quebra-with-subtotals) | All rows; a header row per group ("Situação: Cancelado"); a subtotal row after each group; the footer total |
| **One row per group** (distinct values) with the group's sum, count, average… | [`groupBy`](#configgroupby--record-grouping) + `groupByAggregates` | One line per group, the aggregates in their columns |

### Example: orders grouped by status, with subtotals

```json
{
  "groupBreak": "status",
  "totalizadores": {
    "enabled": true,
    "columns": [
      { "field": "total", "aggregate": "sum" },
      { "field": "id",    "aggregate": "count" }
    ]
  }
}
```

```
SITUAÇÃO: CANCELADO
   2  PED-002  Mundo Animal   R$ 246,90
   6  PED-006  Maria Silva    R$ 740,70
  10  PED-010  Zeta Rações    R$ 1.234,50
   3 (count)                  R$ 2.222,10   ← subtotal of the group
SITUAÇÃO: ATRASADO
   3  PED-003  Pet Feliz      R$ 370,35
   …
  24 (count)                  R$ 37.035,00  ← grand total (footer)
```

- The break field becomes the **first sort** (the user's sort stays second), so
  a group's rows are always together. It is a real column of the screen's
  table — checked before it reaches the query.
- The **subtotal uses each totalizer's own aggregate**: `sum` sums, `count`
  counts the group's rows, `avg`/`min`/`max` are taken over the group — the same
  rules as the footer (a NULL value is ignored). A `count` is never formatted as
  money. *(Until 1.66.0 every subtotal was a sum: a `count` of `id` showed the
  sum of the ids.)*
- Without `totalizadores` the groups still get their headers, just no subtotal row.
- **By period:** a date column can be broken by day, month or year —
  `"groupBreakPeriod": "month"` gives one group per month ("Outubro 2026").
- The header shows the break column **as its cell is drawn** (a badge stays a
  badge), and the subtotals follow the column's money/currency formatting.
- Works the same in Livewire (Tailwind and Bootstrap), React, Vue and the
  headless API (`breaks` in the listing response). The print screen and the
  Excel/PDF exports list the rows without the group headers.

Editor: CrudConfig → **General** → *Group break (field)* / *Break a date by*; the
totals in **General** → *Show Totalizer*. Details: [Group break](#group-break-quebra-with-subtotals),
[Totalisers](#totalisers), [configGroupBy](#configgroupby--record-grouping).

---

## Power features (ScriptCase-style)

### Master/Detail

Add an expand arrow per row that opens a **nested BaseCrud** filtered by the parent's key — Order → OrderItems:

```json
{
  "masterDetail": [
    { "model": "OrderItem", "foreignKey": "order_id", "title": "Order items" }
  ]
}
```

The child grid is a full BaseCrud (filters, modal, export…) mounted lazily on expansion with a **locked filter** (`order_id = {row id}`) that is enforced on every query and immune to the child's *Clear filters* — records from other parents can never leak. Multiple detail entries are supported (one grid per entry). Configure the first entry in the CrudConfig modal → General tab → *Master/Detail*.

### Group break ("quebra") with subtotals

```json
{
  "groupBreak": "status",
  "totalizadores": { "enabled": true, "columns": [{ "field": "amount", "aggregate": "sum" }] }
}
```

Rows stay individual (unlike `groupBy`), but the break field becomes the primary sort and the table renders a header per group plus a subtotal row (using the Totalizer columns, each by its own aggregate since 1.66.1) and keeps the grand total in the footer. Field name is validated by `SqlIdentifier`. Overview and example: [Grouping rows in the table](#grouping-rows-in-the-table).

**By period (1.55.0).** For a date column, `"groupBreakPeriod": "day" | "month" | "year"`
breaks by the period instead of the exact value — one group per month of `created_at`,
headed "Outubro 2026" (in the app's locale). Editor: General → "Break a date by".

```json
{ "groupBreak": "created_at", "groupBreakPeriod": "month" }
```

A `colsRenderer: money` column's subtotals and footer total are formatted like its cells
(currency included) since 1.55.0 — they only followed `colsHelper: currencyFormat`.

### Form preview (config modal)

While configuring columns in the CrudConfig modal, click **"Preview form"** (footer)
to open an **inert** mirror of the create/edit form built from the columns you've
marked as savable — including section headings (`colsFormBlock`), required marks,
help text and the cascade gating hint. It's visual only: no data binding, no
validation, no queries, no actions — just the layout the end user will see.

> Where the field options live in the modal: **Basic** tab → `colsFormBlock` /
> `colsOnChange`; **SearchDropdown** tab → cascade (`colsSDDependsOn` /
> `colsSDFilterColumn`, shown only for searchdropdown columns).

### Other power features

- **Duplicate record** — copy icon per row opens the create modal pre-filled with the source row's savable fields (guarded/audit fields never copied).
- **Card (mosaic) view** — toolbar toggle switches the listing between table and responsive cards (first visible column becomes the card title); persisted per user like density.
- **Print view** — Export menu → *Print* opens the browser dialog with a print stylesheet (toolbar, filters, pagination, selection and action columns hidden).
- **Calculated fields** (`colsOnChange`) and **form sections** (`colsFormBlock`) — see the column options table above.

### Case-insensitive search

The search uses `LOWER(field) LIKE ?` compatible with MySQL and SQLite:

```php
$q->whereRaw('LOWER(' . $sdLabel . ') LIKE ?', ['%' . mb_strtolower($query) . '%']);
```

So typing `"CHOC"`, `"choc"` or `"Choc"` returns the same results.

### Via Service (`colsSDTipo = 'service'`)

```json
{
  "colsSDModel": "Product\\ProductService\\active",
  "colsSDTipo": "service"
}
```

The class must implement `Ptah\Contracts\SearchDropdownSource` (1.49.0); ptah
calls `searchDropdown(string $query, string $key)` with the last segment as
`$key` — a key, never a method name ptah invokes — and it returns
`array<array{value: mixed, label: string}>`. See
[SearchDropdown.md § Via custom service (BaseCrud)](SearchDropdown.md#via-custom-service-basecrud).

### Internal flow

```
Focus on input  →  openDropdown($field)      →  sdResults[$field] = first N items
Typing          →  searchDropdown($field, q) →  sdResults[$field] = filtered items
Selection       →  selectDropdownOption()    →  formData[$field] = value
                                               sdLabels[$field] = label
                                               sdResults[$field] = [] (closes)
```

---

## WhereHas — Parent Entity Filter

Allows opening the CRUD already filtered by a parent entity (e.g. products of a specific category).

```blade
@livewire('ptah-base-crud', [
    'model'             => 'Product',
    'whereHasFilter'    => 'category',
    'whereHasCondition' => ['id', '=', 5],
])
```

Internally generates:

```php
$query->whereHas('category', fn($q) => $q->where('id', '=', 5));
```

---

## Multi-tenant (companyFilter)

When `$companyFilter > 0`, automatically applies `WHERE {table}.{companyField} = $companyFilter`.

The company column is configured in `crudConfig['companyField']` (default: `company_id`).

```blade
@livewire('ptah-base-crud', [
    'model'         => 'Product',
    'companyFilter' => auth()->user()->company_id,
])
```

If not passed, falls back to `ptah_company_id()` — the session key in
`config('ptah.permissions.company_session_key')`, default `ptah_company_id`.
A host writing `session('company_id')` gets no tenant filter at all.

---

## Totalisers

```json
"totalizadores": {
  "enabled": true,
  "columns": [
    { "field": "total_value", "aggregate": "sum" },
    { "field": "quantity",    "aggregate": "sum" },
    { "field": "total_value", "aggregate": "avg" }
  ]
}
```

| Aggregate | Description |
|---|---|
| `sum` | Sum |
| `count` | Count |
| `avg` | Average (2 decimals) |
| `max` | Maximum |
| `min` | Minimum |

The same field can be totalled more than once (above: sum AND average of
`total_value`). The footer shows every value under its column, each named
("Sum", "Average") when there is more than one; the print screen does the
same. A `count` is never formatted as money, even under a currency column.
(Until 1.43.0 the last aggregate of a field overwrote the others.)

Accessible in the view via `$totData` — one value per field, the FIRST
aggregate declared for it — and `$totItems`, every total in order
(`[['field' => ..., 'aggregate' => ..., 'value' => ...], ...]`):

```blade
Total: $ {{ number_format($totData['total_value'] ?? 0, 2, '.', ',') }}
```

---

## Export

### Overview

BaseCrud includes a complete export system for **Excel** (.xlsx) and **PDF** with the following features:

- ✅ **Visible columns only** — exports only the columns currently visible in the table (excludes action columns)
- ✅ **Automatic formatting** — dates, booleans, monetary values and long text formatted
- ✅ **Respects filters** — the component builds the row set through the same
  `buildBaseQuery()` as the listing (search / filters / company scope / sort), so
  the export matches exactly what the table shows (as of v1.3.0)
- ✅ **Bulk export** — exports only selected records
- ✅ **Custom labels** — uses the labels (surnames) configured in CrudConfig
- ✅ **PDF totalisers** — automatically includes aggregations (sum, avg, etc.) if configured
- ✅ **Multilingual** — UI strings translated via `__('ptah::ui.*')`
- ✅ **Row cap** — bounded by `exportConfig.maxRows` (default 5000)
- ✅ **"Limite" badge** (since v1.6.0) — the Export button shows a warning badge
  when the filtered total exceeds `exportConfig.maxRows`, so the user knows to
  refine the filters (or use Excel). Suppressed on grouped listings, where
  `total()` counts groups rather than rows.

### Required Dependencies

The export system requires these packages in your `composer.json`:

```json
{
  "require": {
    "maatwebsite/excel": "^3.1",
    "setasign/fpdf": "^1.9",
    "barryvdh/laravel-dompdf": "^3.0"
  }
}
```

> **Note:** If you installed Ptah via `composer require jonytonet/ptah`, these dependencies were already installed automatically.
>
> **No Chrome needed.** Both PDF drivers are pure PHP and work on any operating system (Windows, Linux, macOS).

### PDF driver (`ptah.export.pdf_driver`, since v1.66.0)

| Driver | Package | What it is |
|---|---|---|
| `fpdf` (**default**) | `setasign/fpdf` | Draws the table directly and **streams the rows** from the database in chunks. Built for volume: a ~1,200-page stock list (≈59,000 rows) takes ~25 s and ~40 MB. |
| `dompdf` (deprecated) | `barryvdh/laravel-dompdf` | The old driver: renders the `ptah::exports.pdf` Blade view. Builds the whole document in memory — about 290 MB and 30 s for 1,000 rows, and it runs out of a 1 GB limit at 5,000. |

Choose it with `PTAH_PDF_DRIVER=fpdf|dompdf` in `.env` (any other value is the default, `fpdf`).
**Going back to the old look:** `PTAH_PDF_DRIVER=dompdf`. A custom
`resources/views/vendor/ptah/exports/pdf.blade.php` is read **only** by the `dompdf` driver;
`ptah:upgrade-check` warns when you have one.

The FPDF document shows what the dompdf one did: title, export date and record count, only the exported
(authorised) columns, the cells formatted the same way (cents as currency, booleans as Sim/Não, long text cut),
the header row repeated on every page, "Page X of N" in the footer, the screen's orientation
(`exportConfig.orientation`; more than 6 columns forces landscape) and the totalizers box. Column widths follow the text
(measured on the first 100 rows); a cell wraps up to 4 lines and then ends in `...`.

> **Accents.** FPDF's built-in fonts are Windows-1252: Portuguese, Spanish, French, German and most Western
> European text print correctly. Characters outside it (Cyrillic, Greek, CJK, emoji) are dropped or replaced by `?`.
> Use `dompdf` (DejaVu Sans) if you need them.
>
> If `fpdf` is selected but `setasign/fpdf` is not installed (for example it was removed from the app), the export
> fails with a message telling you to `composer require setasign/fpdf` (and logs it); a queued export is marked *failed* with that message.
>
> **Deprecation.** `barryvdh/laravel-dompdf` stays in Ptah's `require` in this version so apps that call it directly keep working,
> but it is deprecated and a future version will drop it. An app that uses dompdf itself should declare it in its own
> `composer.json` (`ptah:upgrade-check` reports it).

### Volume: what limits an export

| Limit | Where | Applies to |
|---|---|---|
| `exportConfig.maxRows` (default 5000; the generator/editor write 10000) | the screen's config | the **synchronous** export (every format) and the queued **dompdf** PDF |
| `ptah.export.async_max_rows` (`PTAH_EXPORT_ASYNC_MAX_ROWS`, default `0` = unlimited) | `config/ptah.php` | the **queued** export of Excel and, with the `fpdf` driver, PDF |
| `exportConfig.asyncExport` (`enabled` + `pdf: true`) and `asyncThreshold` | the screen's config | sends the export to the queue on its own above the threshold |
| `GenerateCrudExportJob::$timeout` (600 s) | the job | ≈1,200 pages took ~30 s |

So a very large PDF goes through the queue: enable `asyncExport` with `pdf: true` (and an `asyncThreshold`, so the
button switches by itself), keep `async_max_rows` at `0` or set a ceiling, and use a real queue (`database`, `redis`…).
`crud.max_per_page` only limits the listing page, not the export.

### Configuration

```json
"exportConfig": {
  "enabled": true,
  "maxRows": 5000,
  "formats": ["excel", "pdf"]
}
```

- **`enabled`**: Enables/disables export. A missing key means **off** — the Forge and the CrudConfig editor write `true` explicitly
- **`maxRows`**: Safety cap on exported rows (default: `5000`)
- **`formats`**: Available formats — `["excel", "pdf"]`

> **v1.3.0:** export was reworked to the same token model as the print screen.
> The old `Ptah\Jobs\BaseCrudExportJob` path was removed (the job never shipped);
> the queued path described below (`GenerateCrudExportJob`) came in v1.11.0.

### Architecture (token model)

```
BaseCrud::export()/bulkExport()   → build the filtered query via buildBaseQuery(),
     │                              collect ordered ids, cache a user-scoped token
     ▼
dispatch('ptah:export-download', url)  → JS opens /ptah/export/download/{token}
     ▼
ExportController::download($token)     → reads the cached ids (model resolved
     │                                   server-side, allowlist re-checked), builds
     │                                   whereIn(pk, ids) + primary sort
     ▼
CrudExport.php (Excel) / exports/pdf.blade.php (PDF)  → the file
```

Because the component (not the controller) selects the rows, the export can
**never diverge** from the listing, and the client never names a model or
reapplies filters — closing the old `?model=User` dump and the "export ignores
filters" drift. Sorting by a **relation** column degrades to primary-key order
in the file (the download rebuilds a flat `whereIn` query).

### Large-volume export (queued) — since v1.11.0

For big datasets, the synchronous path can time out while generating the file.
The **queued** mode processes it on the worker and lets the user download it later
from a panel. Opt-in per screen:

```json
"exportConfig": {
  "enabled": true,
  "maxRows": 5000,
  "formats": ["excel", "pdf"],
  "asyncExport": { "enabled": true, "excel": true, "pdf": false },
  "asyncThreshold": 1000
}
```

- **`asyncExport.enabled`**: opt-in (default `false`). Without it no format is queued.
- **`asyncExport.excel`** / **`asyncExport.pdf`** (since v1.50.0): decide which formats
  appear in the queued export. `excel` defaults to **on**, `pdf` to **off**
  (`HasCrudExport::asyncFormatAllowed`).
- **`asyncThreshold`** (since v1.50.0): when the filtered total exceeds it and a real
  queue exists (see *Auto-degrade*), `export()` sends the file to the queue on its own.
  `0` or absent disables the automatic switch (configs written by the generator/editor carry `1000`).

- **How it works.** `BaseCrud::queueExport($format)` collects the filtered/ordered
  ids through the **same** `buildBaseQuery()` as the listing, records them in a
  `ptah_exports` row, and dispatches `GenerateCrudExportJob`. The job generates the
  file from those ids only (same "component selects the rows" guarantee as the sync
  path — the query is never rebuilt outside Livewire) and stores it on the configured
  disk. **Security:** the job runs the same allowlist + read-permission gate
  (`ExportAuthorizer`) **before** generating anything, and records the *resolved*
  model class — `BaseCrud::$model`/`$companyFilter` are `#[Locked]`, so a forged
  request can't pair one screen's scoped ids with another model's data.
- **Auto-degrade.** If `queue.default=sync` or the `ptah_exports` table is absent,
  `queueExport` transparently falls back to the synchronous download; the toolbar
  shows a "needs a queue" hint. **Requires a real queue connection** (`QUEUE_CONNECTION`
  ≠ `sync`) and a running worker to actually process in the background.
- **Panel.** Drop `<livewire:ptah-exports-panel />` on a page (e.g. an "Exports"
  screen): it lists the current user's exports with status, download and remove, and
  polls only while something is queued/processing.
- **Download** is gated: owner + `ExportAuthorizer` + not expired + active company.
- **Config** (`config/ptah.php` → `export`): `disk` (`PTAH_EXPORT_DISK`, default
  `local`), `path` (`PTAH_EXPORT_PATH`), `ttl_hours` (`PTAH_EXPORT_TTL_HOURS`, 48),
  `async_max_rows` (`PTAH_EXPORT_ASYNC_MAX_ROWS`, 0 = unlimited for Excel; PDF stays
  bounded by `maxRows`). Prune expired files with `php artisan ptah:export-prune`
  (schedule it).
- **Migration:** run `php artisan migrate` to create `ptah_exports` (shipped with the
  package). Without it, exports simply run synchronously (auto-degrade).

### Print screen (`/ptah/print`)

Beyond the file exports above, the export menu has a **Print** option that opens a
dedicated, chrome-free HTML page in a new tab with **all the filtered records**
(up to `exportConfig.maxRows`, default `5000`) — not just the current paginated
page. The page is built for `window.print()` and for copying into a spreadsheet.

**How it works (single source of truth):**

```
Toolbar "Print"  → BaseCrud::printView()        (builds the snapshot)
     │  - reuses buildBaseQuery() + applyGroupingAndSort()  → same query as the listing
     │  - renders every cell with formatCell()             → same look as the listing
     │  - computes totalizadores (SQL aggregate, full set)
     │  - caches the payload under a user-scoped token (10 min TTL)
     ▼
dispatch('ptah:open-print', url) → JS opens /ptah/print/{token} in a new tab
     ▼
CrudPrintController::print()  → reads the cached payload and returns the view
     ▼
ptah::livewire.base-crud.crud-print  → clean HTML + totals + Print/Copy/Close
```

Because the component (not the controller) builds the snapshot, the printout can
**never diverge** from what the listing shows: same filters, same search, same
company scope, same cell formatting and the same totals.

**Buttons on the print page:**

- **🖨 Print** — `window.print()`; a print stylesheet hides the toolbar.
- **📋 Copy (Excel)** — copies the table as `text/html` (pastes into Excel /
  Google Sheets as a real table, columns already split) with a `text/plain` TSV
  fallback. Uses the Clipboard API, falling back to `execCommand('copy')`.
- **Close** — closes the tab.

**Totals footer:** if `totalizadores` is configured, the totals appear under their
columns (computed over the **whole filtered set**, before the `maxRows` cut, so
they can legitimately exceed the printed rows). Currency columns
(`colsRenderer: "money"` or `colsHelper: "currencyFormat"`) are formatted as money.

**Notes / limits:**
- Gated by `exportConfig.enabled` (same toggle as the file exports).
- The token is read with `Cache::get` and stays valid for 10 minutes, so the page
  can be reopened (or reloaded) within that window — deliberate.
- The snapshot token is bound to the user who generated it; the controller returns
  `403` for another user and `404` once the token expires.
- Sorting by a **nested relation** column is not applied to the printout (same as
  the listing — see *Nested relationship paths*).

### Visible Columns

The system exports **only the columns currently visible** in the BaseCrud table:

- ✅ Respects the visibility configured by the user (👁️ icon)
- ✅ Respects column order (drag & drop)
- ❌ Automatically excludes columns of type `action`
- ✅ Uses `labels` configured in CrudConfig as headers

**Internal method:** `getVisibleColumnsForExport()` skips `action` and `password`
columns (the file would carry the hash) and returns, per column,
`{field, label, type}` — plus `permission` when the column has a `colsPermission` tag,
so the file generation re-checks it.

**JOINs (since v1.50.0):** columns that come from a configured JOIN reach the file.
The payload carries the screen's `joins`, and `ExportController` /
`GenerateCrudExportJob` apply them with `Ptah\Support\CrudJoins`.

### Automatic Formatting

**Excel (via CrudExport):**
- Dates: `d/m/Y H:i:s`
- Booleans: `Sim` / `Não`
- Header: Bold with light grey background
- Auto-size columns

**PDF (via Blade template):**
- A4 layout
- Styled table with alternating row colours
- Header with model name and export date
- Long text truncated at 100 characters
- **Totalisers (automatic)** — whenever `totalizadores` is configured (as in the listing footer)
- Translated strings via `__('ptah::ui.*')` for multilingual support

### PDF Totalisers

If you have totalisers configured in your CrudConfig, they will be automatically included in the exported PDF:

```json
{
  "totalizadores": {
    "enabled": true,
    "columns": [
      {
        "field": "total",
        "label": "Grand Total",
        "aggregate": "sum"
      },
      {
        "field": "quantity",
        "label": "Count",
        "aggregate": "count"
      }
    ]
  }
}
```

**Supported aggregations:**
- `sum` — Sum
- `avg` — Average
- `count` — Count
- `max` — Maximum
- `min` — Minimum

Totalisers appear in a dedicated section in the PDF footer, with formatted values (numbers with thousand and decimal separators).

> **Note:** Before 1.50.1 the PDF also required `ui.showTotalizador: true` — a key nothing wrote — so totals never printed; that switch is gone. Excel does not currently include totalisers (tabular data only).

### Blade Template

```blade
{{-- Export button --}}
<button wire:click="$toggle('showExportMenu')" 
        class="ptah-btn-secondary">
    <i class="fas fa-download"></i> Export
</button>

{{-- Format menu --}}
@if ($showExportMenu)
    <div class="ptah-export-menu">
        <button wire:click="export('excel')" class="ptah-menu-item">
            <i class="fas fa-file-excel"></i> Excel
        </button>
        <button wire:click="export('pdf')" class="ptah-menu-item">
            <i class="fas fa-file-pdf"></i> PDF
        </button>
    </div>
@endif
```

> Queued exports report through a toast and the `<livewire:ptah-exports-panel />`
> panel; there is no processing-status property to render.

### Bulk Export

To export only selected records, use `bulkExport()`:

```blade
{{-- Bulk action panel --}}
@if (count($selectedRows) > 0)
    <div class="ptah-bulk-panel">
        <span>{{ count($selectedRows) }} selected</span>
        
        {{-- Export buttons --}}
        <button wire:click="bulkExport('excel')" class="ptah-btn-sm">
            <i class="fas fa-file-excel"></i> Export Excel
        </button>
        
        <button wire:click="bulkExport('pdf')" class="ptah-btn-sm">
            <i class="fas fa-file-pdf"></i> Export PDF
        </button>
    </div>
@endif
```

**Flow:**
1. User selects records via checkboxes
2. Clicks "Export Excel" or "Export PDF"
3. `bulkExport()` caches the selected IDs under a user-scoped token and fires `ptah:export-download`
4. JavaScript opens a new tab with `/ptah/export/download/{token}`
5. `ExportController::download()` generates the file from only the provided IDs

### Column Customisation

Exported columns are **automatically** the same as those visible in the table. To control which columns appear:

**1. Via visual interface (👁️ icon)**
- Click the eye icon in the toolbar
- Check/uncheck the desired columns
- The export will use only the checked ones

**2. Via code (hidden by default)**
```json
{
  "colsNomeFisico": "internal_notes",
  "colsNomeLogico": "Internal Notes",
  "colsVisibleList": false
}
```

**3. Via column order**
- Use drag & drop to reorder
- The export respects the new order

### Custom Formatting

To customise the formatting of exported values, edit the `formatValue()` method in [CrudExport.php](../src/Exports/CrudExport.php):

```php
protected function formatValue($value, string $type = '')
{
    // Format dates
    if ($value instanceof \DateTimeInterface) {
        return $value->format('d/m/Y H:i:s');
    }
    
    // Format booleans
    if (is_bool($value)) {
        return $value ? 'Sim' : 'Não';
    }
    
    // EXAMPLE: Format monetary values
    if ($type === 'money') {
        return '$ ' . number_format((float)$value, 2, '.', ',');
    }
    
    // EXAMPLE: Format enums/selects
    if ($type === 'select' && is_numeric($value)) {
        return $this->getSelectLabel($value);
    }
    
    return $value ?? '';
}
```

### Troubleshooting

#### Excel shows no headers

**Cause:** Column labels are empty in CrudConfig.

**Solution:** The system now uses automatic fallback. If `colsNomeLogico` (label) is empty, it formats `colsNomeFisico` (field):
- `created_at` → `Created At`
- `category_id` → `Category Id`

For custom text, fill in `colsNomeLogico` in the **Columns** tab of the CrudConfig Modal.

#### PDF returns 500 error

**Common cause:** with `PTAH_PDF_DRIVER=fpdf` (default), `setasign/fpdf` missing (the message says so);
with `dompdf`, a Blade template with a syntax error or invalid data.

**Solution:**
1. Check the Laravel log: `storage/logs/laravel.log`
2. With the `dompdf` driver, test the template in isolation:
   ```bash
   php artisan tinker
   >>> Barryvdh\DomPDF\Facade\Pdf::loadView('ptah::exports.pdf', ['data' => collect([]), 'columns' => [], 'modelName' => 'Test', 'date' => now()->format('Y-m-d H:i:s')])->download('test.pdf');
   ```

#### Export does not respect filters

As of **v1.3.0** the export builds its row set from the same `buildBaseQuery()`
as the listing (via the token model), so it always matches the visible rows.
If you are on an older version, upgrade — the pre-1.3 controller reapplied a
naive filter that ignored search / operators / relations / company scope.

#### Very large exports

The synchronous export is capped by `exportConfig.maxRows` (default 5000).
For larger volumes (see *Volume: what limits an export* above), enable the queued path (`exportConfig.asyncExport`, see
*Large-volume export*; `queueExport()` / `GenerateCrudExportJob`), refine the filters
before exporting, or raise `maxRows` (mind the memory cost).

### Best Practices

#### 1. Record limit
```json
"exportConfig": {
  "maxRows": 10000
}
```

#### 2. Cache heavy queries
If your table has millions of records, consider adding indexes on filtered columns:

```php
// migration
$table->index(['status', 'created_at']);
$table->index('company_id');
```

#### 3. Computed columns
If you have columns with complex `colsRenderer`, consider creating an accessor in the Model to ease export:

```php
// Model
protected function totalValue(): Attribute
{
    return Attribute::make(
        get: fn() => $this->quantity * $this->price
    );
}
```

#### 4. Multilingual labels
The label (`colsNomeLogico`) is fixed text — it is **not** evaluated as Blade, so
`{{ __('...') }}` would appear literally. Write the final text:

```json
{
  "colsNomeLogico": "Product name"
}
```

### Full Example

```blade
{{-- Toolbar with export --}}
<div class="ptah-toolbar">
    {{-- Left: Search and filters --}}
    <div class="flex gap-2">
        <input type="text" 
               wire:model.live.debounce.300ms="search" 
               placeholder="Search...">
        
        <button wire:click="$toggle('showFilters')">
            <i class="fas fa-filter"></i> Filters
        </button>
    </div>
    
    {{-- Right: Actions --}}
    <div class="flex gap-2">
        {{-- Export --}}
        @if ($effectivePerms['canExport'])
            <div class="relative" x-data="{ open: false }">
                <button @click="open = !open" class="ptah-btn-secondary">
                    <i class="fas fa-download"></i> Export
                </button>
                
                <div x-show="open" 
                     @click.outside="open = false"
                     class="ptah-dropdown">
                    <button wire:click="export('excel')" 
                            @click="open = false">
                        <i class="fas fa-file-excel text-green-600"></i>
                        Excel (.xlsx)
                    </button>
                    
                    <button wire:click="export('pdf')" 
                            @click="open = false">
                        <i class="fas fa-file-pdf text-red-600"></i>
                        PDF
                    </button>
                </div>
            </div>
        @endif
        
        {{-- Create new --}}
        @if ($effectivePerms['canCreate'])
            <button wire:click="openCreate()" class="ptah-btn-primary">
                <i class="fas fa-plus"></i> New
            </button>
        @endif
    </div>
</div>

{{-- Bulk selection panel --}}
@if (count($selectedRows) > 0)
    <div class="ptah-bulk-panel">
        <div class="flex items-center gap-4">
            <span class="font-medium">
                {{ count($selectedRows) }} record(s) selected
            </span>
            
            <div class="flex gap-2">
                <button wire:click="bulkExport('excel')" class="ptah-btn-sm">
                    <i class="fas fa-file-excel"></i> Excel
                </button>
                
                <button wire:click="bulkExport('pdf')" class="ptah-btn-sm">
                    <i class="fas fa-file-pdf"></i> PDF
                </button>
                
                <button wire:click="bulkDelete()" 
                        class="ptah-btn-sm ptah-btn-danger"
                        onclick="return confirm('Delete {{ count($selectedRows) }} record(s)?')">
                    <i class="fas fa-trash"></i> Delete
                </button>
            </div>
            
            <button wire:click="clearSelection()" class="ptah-link">
                Clear selection
            </button>
        </div>
    </div>
@endif
```

---

## Import

Spreadsheet import into a screen — the counterpart of export, **off by
default**:

```json
"importConfig": {
  "enabled": true,
  "mode": "create",
  "key": "sku",
  "maxRows": 2000,
  "maxKb": 10240
}
```

| Key | Default | Meaning |
|---|---|---|
| `enabled` | `false` | Shows **Import** in the toolbar |
| `mode` | `create` | `create` inserts every row; `upsert` updates the record whose `key` matches (inside the screen's scope) and inserts the rest |
| `key` | — | Field that identifies an existing record in `upsert` mode |
| `maxRows` | `2000` | Rows per file |
| `maxKb` | `10240` | File size limit |

The user uploads a CSV or XLSX, matches its columns to the form's fields
(pre-matched by field name or label, accents and case ignored), reviews the
result and imports. What the import accepts:

- **CSV as Excel saves it in Brazil** — `;` separator, Windows-1252, BOM.
- **Labels** where the form sends keys: `Ativo` in a select column becomes its
  value; `sim`/`não`, `yes`/`no`, `1`/`0`, `x` in a boolean.
- **Names** where the form sends ids: `Parafusos` in a searchdropdown column
  (with `colsSDModel`) becomes the category id — looked up **inside the
  active company**, so a name never resolves to another tenant's record. A
  name that matches two records is an error asking for the id.
- **`1.234,56`** in a number column, and Excel date serials in date columns.

What it guarantees:

- **Only the form's fields.** The fields a file may fill are exactly the
  savable form columns (no image, no audit or primary-key column, no column
  the user's column permissions deny). The mapping is client state and is
  checked again on import.
- **The form's rules.** Each row runs through the same `FormValidatorService`
  rules and mask transforms as a save, and through the lifecycle hooks and
  audit stamps. Created rows get the active company and the screen's locked
  filters, like a record created from the screen.
- **All or nothing.** While any row has a problem the review lists it by
  spreadsheet line and field, and the import button does not appear. The
  import runs in one transaction; a row the database refuses (a duplicate
  unique key, a constraint) rolls the whole file back and is named by line.
- **The screen's gates.** Import requires what **New** requires
  (`showCreateButton`, `permissions.create`, the Permissions module's
  `create`) plus the optional `permissions.import` gate; `upsert` also
  requires update.

Large files are imported synchronously; a queued import is not implemented
yet (see KnownLimitations.md).

---

## Record History

Who changed what, and when — shown by a **History** button in the edit modal.

```bash
php artisan ptah:history:install   # writes the migration into database/migrations
php artisan migrate
```

```php
use Ptah\Traits\RecordsHistory;

class Product extends Model
{
    use HasAuditFields, RecordsHistory;

    // optional: fields never recorded, besides $hidden
    protected array $historyExcept = ['search_index'];
}
```

- Recorded on the **model**: a change from a spreadsheet import, the API or a
  queued job is recorded like one from the form. Each create, update, delete
  and restore writes the fields that changed (`[old, new]`), the user, the
  guard that user signed in with (two guards reuse ids) and the active company.
- Never recorded: `$hidden` attributes, timestamps, audit stamps,
  `$historyExcept`. Long values are truncated at 500 characters.
- Auxiliary by design: without the table, or if the insert fails, the save
  goes on and a warning is logged. `ptah:check` reports a model using the trait
  without the table.
- The screen shows what the screen may show. The record is loaded through
  the screen's scope (another company's record is not reachable); only fields
  configured on the screen are listed — with select labels and yes/no — minus
  those the user's column permissions deny; any other changed field is
  counted, not shown. `"history": {"enabled": false}` hides the button on one
  screen; `permissions.history` puts it behind a gate.

The migration is written into the app instead of shipped with the package on
purpose: package migrations run on the host's next `migrate` without being
asked for (see SchemaIsFrozenTest).

---

## Board and Calendar views

Two more view modes, next to table and cards, over the **same listing** —
search, filters, the company scope and locked filters apply exactly as in the
table. Turn them on in the editor (gear icon → General → Features) or:

```json
"kanbanConfig":   { "field": "status", "title": "name", "limit": 50 },
"calendarConfig": { "start": "due_date", "end": "end_date", "title": "name" }
```

- **Board** — one column per option of `field` (a select column). Dragging a
  card to another column, or its keyboard "Move to" select, updates the
  record: the same update gates as the form (`showEditButton`,
  `permissions.edit`, the Permissions module), the value checked against the
  options, the record re-read through the screen's scope, the lifecycle hooks
  and the audit stamp (and history, when the model records it). Each column
  shows up to `limit` cards and counts the rest.
- **Calendar** — a month grid (Sunday first) with each record on its `start`
  day, spanning to `end` when set; clicking opens the edit modal. Up to 500
  records per month; beyond that it asks to refine the filters.
- Card titles use `title`, else the first visible text column; denied and
  `$hidden` columns never appear. `title` may name an **accessor**
  (`getCardLabelAttribute` → `"title": "card_label"`) to compose a label such
  as "10:30 · Rex · Banho". An accessor that reads a relation runs one query
  per card — list the relations in `with` and they are eager-loaded (names
  that are not relationships on the model are ignored):

```json
"kanbanConfig":   { "field": "status", "title": "card_label", "with": ["pet", "service"] },
"calendarConfig": { "start": "starts_at", "title": "card_label", "with": ["pet"] }
```

- **Board cards are painted by `contitionStyles`** (1.68.0), the same rule as
  the row in the table and the card view: the first matching rule's style goes
  on the card, with the same readable text colour (a background without a
  `color` gets `#1e293b` or `#f8fafc` by luminance — `Ptah\Support\RowStyle`,
  `rowStyle()` in React/Vue); the title and subtitle then follow the card's
  colour (see [Conditional Row Styles](#conditional-row-styles)). A card of a `locked`
  column is painted too (since 1.68.0 it is no longer dimmed: the lock icon
  and the sunken column mark it), and so are the "Other values" cards. In the API, each card of
  `GET {screen}/kanban` carries `style` — the raw style or `null`, the same
  field the listing sends for a row. Calendar events are not painted.

### Column order: `columns`

The board's columns follow the order of the field's options (see
[Option order](#option-order)). `kanbanConfig.columns` sets the board's own
order — a list of values; the ones it names come first, in that order, the
rest after:

```json
"kanbanConfig": {
  "field": "status",
  "columns": ["pending_payment", "payment_approved", "preparing", "ready", "delivered", "cancelled"]
}
```

### Workflow statuses: `locked` and `transitions`

A status that **starts a workflow** must not be set by a drag. If concluding an
appointment creates the service order, the pet's record and the charge, a free
board lets anyone skip all three by dropping the card on "Concluded". Declare
which moves exist:

```json
"kanbanConfig": {
  "field": "status",
  "locked": ["in_progress", "completed"],
  "transitions": {
    "pending":   ["confirmed", "cancelled"],
    "confirmed": ["pending", "cancelled", "no_show"]
  },
  "lockedMessage": "Iniciar/concluir é feito pelo painel do setor."
}
```

- `locked` — columns that accept no drop and let no card out. They render
  dimmed with a lock and show `lockedMessage`.
- `transitions` — origin → allowed destinations. Once the key is present, an
  origin that is not listed moves nowhere. Without it, every move between
  unlocked columns is allowed (the previous behaviour).
- The board only offers the allowed destinations (drag targets and the "Move
  to" select), and `moveCard()` checks the rule again on the server against
  the record's current value — a hand-crafted request is refused with
  `lockedMessage` as a toast.
- Cards in the "Other values" column may go to any unlocked column.

---

## Two people on the same record

On by default (1.72.0). Before it, the last person to save a form erased what the other had just
saved, without a word.

- **Different fields:** both changes are kept. The person who saves last sees a second message with the
  fields that the other person changed.
- **The same field:** nothing is saved. The form stays open and shows, for each of these fields, "Your
  value" and "Saved value", with who changed it and when. The person chooses one and saves again.
- **A deleted record:** the form says so, and what was typed stays on the screen.
- **Kanban:** a card that another person already moved is not moved again; the board reloads.

Who changed the record comes from its history (`RecordsHistory`) or, without it, from `updated_by`.
Password and hidden fields are not compared: they open empty.

To turn it off on one screen, use gear → General → Features → "Warn when two people edit the same
record", or the key:

```json
"conflictCheck": { "enabled": false }
```

For every screen that does not say: `PTAH_CRUD_CONFLICT_CHECK=false` (config `ptah.crud.conflict_check`).
The screen's own key always wins. The API contract is in [HeadlessApi.md](HeadlessApi.md#writes).

---

## Form draft (kept in the browser)

Off by default. When a screen turns it on, what the user types in the create
or edit modal survives closing it — kept in the browser's `localStorage`, never
on the server.

```json
"formDraft": { "enabled": true, "exclude": ["document", "card_number"], "ttlDays": 7 }
```

Editor: gear → General → Features → "Keep a form draft in the browser". CLI:
`--set="formDraft.enabled=true"`.

**For every screen at once** (1.60.3): `PTAH_CRUD_FORM_DRAFT=true` (config
`ptah.crud.form_draft`) turns it on for each screen that does not say. A
screen's own `formDraft.enabled` always wins, so one screen can still opt out
with `false`; saving a screen in the editor writes the key only when its box
differs from the host default. With the draft on, closing the modal never asks
"discard changes?" — nothing is lost.

- **One draft per user + screen + mode + record.** "New" only ever restores the
  create draft — never values from an edit. An edit restores the draft of THAT
  record id; opening another id shows that record (or its own draft).
- **An edit draft is dropped if the record changed** in the database since the
  draft began (a fingerprint of the original values), with a notice — it never
  writes over someone else's change.
- **Buttons.** "Clear all" on "New" and "Revert to original" on an edit appear
  when a field differs from what the modal opened with. A successful save
  deletes the draft. With a draft active, closing the modal no longer asks to
  discard.
- **Never stored** (localStorage is plain text on disk): password fields,
  uploads, `$hidden` attributes, denied columns, audit fields and the fields in
  `exclude` (use it for CPF, card numbers and the like).
- **Cleared** on logout through the package's navbar/sidebar form, when another
  user's page loads in the same browser, and after `ttlDays` (default 7). A
  session that merely expires keeps the draft, so the user can sign in again
  and continue. A host with its own logout can clear them with
  `Object.keys(localStorage).filter(k => k.startsWith('ptah:draft:')).forEach(k => localStorage.removeItem(k))`.
- A duplicated record ("Duplicate") opens without a draft, so the copy is
  neither overwritten by nor saved as the create draft.

## Attachments

Files per record, from an **Attachments** button in the edit modal.

```bash
php artisan ptah:attachments:install   # writes the migration into database/migrations
php artisan migrate
```

```php
use Ptah\Traits\HasAttachments;

class Order extends Model
{
    use HasAttachments;
}
```

- Files go to `config('ptah.attachments.disk')` (`PTAH_ATTACHMENTS_DISK`,
  default `local`, which is **private**) under a random name; the original
  name is kept for the download. Type allowlist and size limit:
  `ptah.attachments.mimes` / `max_kb` (`PTAH_ATTACHMENTS_MAX_KB`).
- There is no public URL. Downloads stream through the screen, which re-reads
  the record through its scope and looks the attachment up **under that
  record** — another record's or company's file is never served.
- Listing and downloading need read (plus the optional
  `permissions.attachments` gate); uploading and deleting need update.
- Deleting is a soft delete; the file stays on disk.
- `"attachments": {"enabled": false}` hides it on one screen.

---

## User Preferences (V2.3)

Saved in `user_preferences` with key `crud.{Model}`, group `crud`.

**Per company (1.56.0).** With the company module on, the key is
`crud.{Model}@company:{id}`: each company keeps its own page, filters, search, order
and columns. On company 1 at page 20, switching to company 3 opens company 3's own
state (its filter, its page), and coming back to company 1 reopens page 20. A company
with nothing saved yet starts from the screen's earlier `crud.{Model}` preferences.

**The page is remembered** (`table.currentPage`, it was always 1), unless the URL
carries `?page=`. A saved page past the last one — fewer rows now, a narrower
filter — opens the last page instead of an empty list.

### Full Schema

```json
{
  "_version": "2.3.0",
  "_lastModified": "2025-12-01T14:30:00+00:00",
  "company": 1,
  "table": {
    "orderBy": "id",
    "direction": "DESC",
    "perPage": 25,
    "columns": [],
    "currentPage": 1
  },
  "filters": {
    "lastUsed": {},
    "saved": {},
    "customFilter": [],
    "quickDate": "month",
    "quickDateColumn": "created_at"
  },
  "columns": {
    "name": true,
    "status": true,
    "price": false
  },
  "columnWidths": {},
  "columnOrder": [],
  "viewMode": "auto",
  "viewDensity": "comfortable",
  "searchHistory": ["João", "produto x"],
  "advancedSearch": {
    "active": false,
    "fields": []
  }
}
```

Since v1.50.0, picking **Comfortable** for a screen sticks (before, it was read back
as "follow the profile's density"); rows saved with an older `_version` are migrated
on load.

---

## Livewire Events

### Dispatched by BaseCrud (`dispatch()`)

| Event | Payload | When |
|---|---|---|
| `crud-saved` | `model` | After successful save |
| `crud-deleted` | `model` | After deletion |
| `crud-restored` | `model` | After restoration |
| `crud-bulk-deleted` | `model, count` | After bulk delete |
| `crud-bulk-action` | `model, action, ids` | After bulk action |
| `ptah:export-download` | `url` | Opens the export download (token) — full and bulk export |
| `ptah:open-print` | `url` | Opens the print screen (token) |

### How to listen in the parent component

```php
use Livewire\Attributes\On;

#[On('crud-saved')]
public function onProductSaved(string $model): void
{
    // ...
}
```

---

## Permissions

Configured in `crudConfig['permissions']`. Two kinds of keys live there:

- **Visibility flags** — `showCreateButton`, `showEditButton`, `showDeleteButton`,
  `showTrashButton` (boolean, absent = on). Set one to `false` to turn that action off.
- **Gate names** — `create`, `edit`, `delete`, `restore`, `export`, `import`,
  `history`, `attachments` take a **string**: the name of a Laravel Gate the user must
  pass (`Auth::user()->can($gate)`). A boolean there is ignored — `"delete": false`
  does **not** block deleting (see `HasCrudForm::crudConfigAllows`).

```json
"permissions": {
  "showDeleteButton": false,
  "export": "export-products"
}
```

The view receives the resolved result in `$effectivePerms` (flags, gates and the
Permissions module combined — `BaseCrud::getEffectivePermissions()`):

```blade
@if ($effectivePerms['canCreate'])
    <button wire:click="openCreate()">New</button>
@endif
```

Keys: `canRead`, `canCreate`, `canUpdate`, `canDelete`, `canRestore`, `canExport`.
`$permissions` still exposes the raw `permissions` array, which is not a decision.

The default permission identifier is returned by `getDefaultPermissionIdentifier()`:

```php
// Model "Product"          → "product.index"
// Model "Purchase/Order"   → "purchase.order.index"
```

---

## Error Recovery

If the listing query (`rows()`) throws a `QueryException`:

1. User preferences are cleared (`UserPreference::remove()` + `CacheService::forgetPreferences()`).
2. The error is logged via `Log::error()` with the stack trace and passed to `report()`.
3. A `ptah-toast` (danger) tells the user the load or the search failed.
4. An empty `LengthAwarePaginator` is returned (screen does not break).

Other exceptions are not caught here.

---

## FormValidatorService

The `FormValidatorService` (injected into `BaseCrud`) validates form fields using the rules defined in `colsValidations` for each column.

### Supported Rules

| Rule | Example | Description |
|---|---|---|
| `email` | `"email"` | Email format |
| `url` | `"url"` | URL format |
| `integer` | `"integer"` | Integer number |
| `numeric` | `"numeric"` | Number (decimal included) |
| `alpha` | `"alpha"` | Unicode letters only |
| `alphanum` | `"alphanum"` | Letters and digits |
| `ncm` | `"ncm"` | Valid NCM (8 digits; accepts `0000.00.00` or `00000000`) |
| `cpf` | `"cpf"` | Validates Brazilian CPF |
| `cnpj` | `"cnpj"` | Validates Brazilian CNPJ, also the format with letters (July 2026) |
| `phone` | `"phone"` | Validates phone number (10–11 digits, area code included) |
| `min:X` | `"min:0"` | Minimum value (**numeric** only — for text length use `minLength`) |
| `max:X` | `"max:9999"` | Maximum value (**numeric** only — for text length use `maxLength`) |
| `minLength:X` | `"minLength:3"` | Minimum characters |
| `maxLength:X` | `"maxLength:255"` | Maximum characters |
| `between:X,Y` | `"between:1,100"` | Value between X and Y |
| `regex:pattern` | `"regex:^[A-Z]+$"` | Regular expression |
| `digits:N` | `"digits:8"` | Exactly N digits |
| `digitsBetween:N,M` | `"digitsBetween:8,11"` | Between N and M digits |
| `in:a,b,c` | `"in:active,inactive"` | Value must be one of the options |
| `notIn:a,b,c` | `"notIn:deleted"` | Value must not be any of the options |
| `after:ref` | `"after:today"` | Date after reference (`today` or `YYYY-MM-DD`) |
| `before:ref` | `"before:2030-01-01"` | Date before reference |
| `dateFormat:fmt` | `"dateFormat:Y-m-d"` | Specific date format (PHP `DateTime::createFromFormat`) |
| `confirmed:field` | `"confirmed:password_confirmation"` | Field must match another form field |
| `unique:Target,col` | `"unique:Product,email"` | Uniqueness; `Target` is a model class (`Product`, or a FQCN) **or a table name** (`products`). Ignores the record on edit via `id`. If neither exists the rule is not enforced: a warning is logged and `ptah:config:doctor` reports it |

### Column configuration

There is **no `required` rule** in `colsValidations` — it does nothing. A field is
mandatory through `"colsRequired": true`; an empty optional field skips the other rules.

```json
{
  "colsNomeFisico": "email",
  "colsRequired": true,
  "colsValidations": ["email", "maxLength:255"]
}
```

```json
{
  "colsNomeFisico": "price",
  "colsRequired": true,
  "colsValidations": ["numeric", "min:0", "max:999999"]
}
```

Errors are populated in `$formErrors[field]` and displayed in the form modal.

---

## Display Name

By default, BaseCrud displays the **model class name** in the modal header and toolbar. The `displayName` property allows overriding this name with a user-friendly label.

### Where to configure

**General** tab of the CrudConfig modal, **"Display Name"** field.

### JSON key

```json
{
  "displayName": "Business Partners"
}
```

### Behaviour

The `$crudTitle` variable in the view uses the following fallback chain:

```php
$this->crudConfig['displayName']
    ?? $this->crudConfig['crud']            // legacy key
    ?? class_basename(str_replace('/', '\\', $this->model)) // class name
```

Leaving `displayName` empty uses the class name (unchanged previous behaviour).

### Modal title (one record)

The create/edit modal names **one** record: "New Business Partner". Set it in
the same tab ("Name of one record" and "Title prefix") or in JSON:

```json
{ "displayName": "Contas bancárias", "displayNameSingular": "Conta bancária", "displayNameGender": "f" }
```

Fallback chain for the modal title:

1. `displayNameSingular`, then `displayName`;
2. the `obj_label` of the screen's `permissionIdentifier` — **only when no
   other screen uses that key** and the label is not a model path (no `/`). An
   area key shared by several screens (`financeiro`, `clientes`) carries the
   label of whichever screen registered it first, so it never names a screen;
3. the class name in words (`Clients/PetOwner` → "Pet Owner").

`displayNameGender: "f"` switches the prefix to `modal_new_prefix_f` ("Nova" in
pt_BR, "New" in English). `ptah:permission:sync` now labels a new page object
with the class name in words instead of the model path.

---

## Broadcast / Real-time

BaseCrud refreshes itself through **Laravel Echo** when a broadcast event
arrives — no extra code in the parent component. The event only has to say
**"something changed"**: the screen then reloads the rows with the viewer's
own permissions and scope.

### Activate

Gear icon → **General** → **Real-time (Broadcast)** → **Enabled**, or:

```json
{
  "broadcast": {
    "enabled": true,
    "type": "private",
    "perCompany": true,
    "channel": null,
    "event": null
  }
}
```

| Key | Default | Meaning |
|---|---|---|
| `type` | `public` (editor suggests `private`) | `private` / `presence` → `echo-private:` / `echo-presence:` (Echo authorises the subscription through your `Broadcast::channel()`); `public` → `echo:` |
| `perCompany` | `false` | Appends the active company: `page-product-observer.3` — one branch's change does not refresh another's screens |
| `channel` | `page-{kebab-model}-observer` | Channel name |
| `event` | `.page{Model}Observer` | Event name (leading dot: no namespace) |

> **A public channel is readable by anyone who has the websocket key — and the
> key ships in the page's JavaScript.** Never put record data on it. Prefer
> `private`; on any channel, send an event with no payload (below).
> `ptah:check` warns about screens broadcasting on a public channel.

### Backend: an event that carries nothing

```php
// app/Events/PageProductObserver.php
class PageProductObserver implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets;

    public function __construct(public int $companyId) {}

    public function broadcastOn(): PrivateChannel
    {
        // same name the screen listens on (perCompany: true → ".{companyId}")
        return new PrivateChannel('page-product-observer.'.$this->companyId);
    }

    public function broadcastAs(): string
    {
        return 'pageProductObserver'; // without the dot; Echo adds it
    }

    /** Only "it changed" — the screen reloads with the viewer's own permissions. */
    public function broadcastWith(): array
    {
        return [];
    }
}
```

```php
// app/Observers/ProductObserver.php
public function saved(Product $product): void
{
    broadcast(new PageProductObserver((int) $product->company_id))->toOthers();
}
```

```php
// routes/channels.php — who may listen
Broadcast::channel('page-product-observer.{companyId}', function ($user, int $companyId) {
    return ptah_can('pageProduct', 'read', $user, $companyId);
});
```

`handleBaseCrudUpdate()` is an empty stub: Livewire re-renders after the
listener fires, and the rows come from the viewer's own query.

---


```
@livewire('ptah-base-crud', ['model' => 'Product'])
        │
        ▼
    boot()          ← Injects services; if $model already defined, reloads crudConfig
        │             from DB (ensures updated config after saving CrudConfig Modal)
        ▼
    mount()         ← Sets $model, whereHas, companyFilter; loads CrudConfig
                      (if not loaded in boot), initialises columns, preferences, trashedCount
        │
        ▼
    render()        ─────────────────────────────────────────────────────┐
        │                                                                 │
        ▼                                                                 ▼
getRowsProperty()                                             view(ptah::livewire.base-crud)
  [computed]                                                       rows, visibleCols,
        │                                                          formCols, permissions,
        ├─ resolveEloquentModel()                                  totData, bulkActions,
        ├─ SoftDeletes?                                            hasActiveFilters
        ├─ eager load relations
        ├─ companyFilter (WHERE)
        ├─ whereHasFilter (whereHas)
        ├─ search → buildGlobalSearchFilters() (OR on relations)
        ├─ buildActiveFilters() → FilterService::applyFilters()
        ├─ processDateRangeFilters(dateRanges)
        ├─ quickDateFilter → getQuickDateRange()
        ├─ processCustomFilters()
        ├─ applyJoins() → applies JOIN[] from crudConfig, returns joined tables
        ├─ getOrderByRelationInfo() → LEFT JOIN (skipped if table already joined) or simple orderBy
        └─ paginate($perPage)
```
---

## Configurable JOINs

BaseCrud supports declarative JOINs in `CrudConfig` without any Eloquent relationships. Useful for bringing in columns from external, legacy tables or tables without a defined `Model`.

### How it works

1. `applyJoins()` is called right after `newQuery()` in **all queries** (listing, totalisers, export)
2. It iterates `crudConfig['joins']`, applies each JOIN and builds the `SELECT` as `mainTable.* + aliases`
3. Columns coming from the JOIN are accessible via the **alias** in `$row->supplier_name`
4. Filters and `ORDER BY` use `colsSource` (qualified name) — not the alias, as aliases don't work in `WHERE` in MySQL

### JOIN Schema

```json
"joins": [
  {
    "type":     "left",
    "table":    "suppliers",
    "first":    "products.supplier_id",
    "second":   "suppliers.id",
    "distinct": false,
    "select": [
      { "column": "suppliers.name",  "alias": "supplier_name"  },
      { "column": "suppliers.phone", "alias": "supplier_phone" }
    ]
  }
]
```

| Field | Type | Required | Description |
|---|---|---|---|
| `type` | `"left"\|"inner"` | No (default `"left"`) | `LEFT JOIN` or `INNER JOIN` |
| `table` | `string` | Yes | Exact table name in the database |
| `first` | `string` | Yes | Left column of the `ON` clause (e.g. `products.supplier_id`) |
| `second` | `string` | Yes | Right column of the `ON` clause (e.g. `suppliers.id`) |
| `distinct` | `bool` | No (default `false`) | Applies `SELECT DISTINCT` — recommended in 1-to-many JOINs |
| `select` | `{column, alias}[]` | No | Extra columns in `SELECT`. If empty, the JOIN is applied but adds no columns |

> **LEFT vs INNER:** use `left` when the data may not exist (e.g. nullable `supplier_id`). Use `inner` when the match is mandatory and you want to filter records without a pair.

### Configuring the corresponding column

For each JOIN alias, create a `ColDef` in the **Columns** tab of the CrudConfig Modal:

```json
{
  "colsNomeFisico": "supplier_name",
  "colsSource":     "suppliers.name",
  "colsNomeLogico": "Supplier",
  "colsTipo":       "text",
  "colsGravar":     "N",
  "colsIsFilterable": "S"
}
```

- **`colsNomeFisico`** = alias (how the field arrives in Blade via `$row->supplier_name`)
- **`colsSource`** = qualified SQL name (`suppliers.name`) — used in `WHERE` and `ORDER BY`
- **`colsGravar: "N"`** = listing-only column, not in the create/edit form

> The `colsSource` field can be filled in the **Basic** sub-tab of the column editor — identified by the blue "JOIN" badge.

### Duplicate protection

The CrudConfig Modal displays a **real-time inline warning** when typing the table name: if a JOIN with that table already exists, the input changes to a red border, the button is disabled and a message explains the conflict.

The `addJoin()` method also validates server-side before adding.

### Support in secondary queries

The JOINs are applied automatically (`applyJoins()` → `Ptah\Support\CrudJoins`) in:

| Query | Where |
|---|---|
| Main listing | `rows()` |
| Totalisers | `totalizadoresItems()` / `totalizadoresData()` |
| Export — row selection | `export()` / `queueExport()` (through `buildBaseQuery()`) |
| Export — the file (since v1.50.0) | `ExportController` / `GenerateCrudExportJob`, with the `joins` carried in the payload (`Ptah\Support\CrudJoins`) — columns that come from a JOIN reach the file |

### Full Example: Products + Supplier

**1. Define the JOIN in CrudConfig:**

```json
"joins": [
  {
    "type":   "left",
    "table":  "suppliers",
    "first":  "products.supplier_id",
    "second": "suppliers.id",
    "select": [
      { "column": "suppliers.name",  "alias": "supplier_name"  },
      { "column": "suppliers.cnpj",  "alias": "supplier_cnpj"  }
    ]
  }
]
```

**2. Add the columns:**

```json
{ "colsNomeFisico": "supplier_name", "colsSource": "suppliers.name",
  "colsNomeLogico": "Supplier", "colsTipo": "text", "colsGravar": "N" },
{ "colsNomeFisico": "supplier_cnpj", "colsSource": "suppliers.cnpj",
  "colsNomeLogico": "Supplier CNPJ", "colsTipo": "text", "colsGravar": "N",
  "colsMask": "cnpj" }
```

**3. Resulting query:**

```sql
SELECT products.*, suppliers.name AS supplier_name, suppliers.cnpj AS supplier_cnpj
FROM products
LEFT JOIN suppliers ON products.supplier_id = suppliers.id
WHERE suppliers.name LIKE '%acme%'
ORDER BY suppliers.name ASC
```

---

## Lifecycle Hooks

`HasCrudForm` exposes four hooks that can be overridden in the child component to execute logic before or after persisting a record.

### Signatures

```php
// Before INSERT — mutate $data by reference
protected function beforeCreate(array &$data): void {}

// Before UPDATE — mutate $data by reference; access to the original $record
protected function beforeUpdate(array &$data, \Illuminate\Database\Eloquent\Model $record): void {}

// After INSERT — return RedirectResponse to redirect; null = default behaviour
protected function afterCreate(\Illuminate\Database\Eloquent\Model $record): mixed { return null; }

// After UPDATE — return RedirectResponse to redirect; null = default behaviour
protected function afterUpdate(\Illuminate\Database\Eloquent\Model $record): mixed { return null; }
```

### Execution order in `save()`

```
validate()
  ↓
buildData()          (password columns are hashed here — 1.48.0)
  ↓
applyMaskTransforms()
  ↓
blanksToNull()       (a cleared field becomes null when the column accepts it)
  ↓
beforeCreate(&$data)   ← or beforeUpdate(&$data, $record)
  ↓
created_by / updated_by
  ↓
applyWriteScope()    (active company + locked filters overwrite $data)
  ↓
create() / update()
  ↓
afterCreate($record)   ← or afterUpdate($record)
  ↓
closeModal() + dispatch('crud-saved') + success toast
  ↓
if RedirectResponse returned → redirect
```

> **A config hook (`lifecycleHooks`) that throws is logged and the save continues** —
> right for a notification, wrong for a barrier. A **overridden** `before*` method
> that throws is not swallowed: it aborts the save with `crud_save_error`. To make
> a config-hook failure abort the save, throw
> `Ptah\Exceptions\CrudHookAbort` (or a `ValidationException`, which renders as
> a field error), or declare the hook in `lifecycleHooksCritical`. An `after*`
> hook cannot roll the record back: there is no transaction around the save.
> See [Configuration.md](Configuration.md#lifecycle-hooks-dynamic-code).
>
> A class hook (`@Class::method`) must live under `ptah.crud.hook_namespaces`
> (default `App\CrudHooks`); otherwise it is refused and never runs, and
> `ptah:config:doctor` reports it.

### Example — beforeCreate

```php
protected function beforeCreate(array &$data): void
{
    // Auto-generate slug before inserting
    $data['slug'] = \Str::slug($data['name']);
}
```

> Do not set the company (or a locked filter's column) in a hook: `applyWriteScope()`
> runs **after** the hooks and overwrites it with the active company.

### Example — beforeUpdate

```php
protected function beforeUpdate(array &$data, Model $record): void
{
    // Keep the name normalised
    if (isset($data['name'])) {
        $data['name'] = mb_convert_case(trim($data['name']), MB_CASE_TITLE);
    }
}
```

> Do not hash passwords in a hook: since v1.48.0 `colsTipo: password` columns already
> reach `beforeCreate`/`beforeUpdate` hashed (an empty one is left out on edit), so
> hashing again would store a hash of a hash.

### Example — afterCreate (with redirect)

```php
protected function afterCreate(Model $record): mixed
{
    // After creating an order, redirect to the details page
    return redirect()->route('orders.show', $record->id);
}
```

### Example — afterUpdate

```php
protected function afterUpdate(Model $record): mixed
{
    // Send notification without redirecting
    $record->notify(new StatusChangedNotification());

    return null; // keeps the modal closed
}
```

> **Note:** the `before*` hooks receive `$data` by reference — any changes to the array inside the hook are reflected in the persisted data. The `after*` hooks receive the already-persisted `Model` with `id` filled in.

---

### Refusing a delete

A delete — single, bulk or force — can be refused in three ways, checked in
this order:

1. **The model**, by implementing `Ptah\Contracts\GuardsDeletion`. It is asked
   **before the confirmation opens**, so the user sees the reason at once, and
   again on delete (the record may have come into use in between):

   ```php
   class Brand extends Model implements GuardsDeletion
   {
       public function deletionBlockedReason(): ?string
       {
           return $this->products()->exists() ? 'Marca em uso por produtos ativos.' : null;
       }
   }
   ```

2. **The `beforeDelete` hook** (editor → Hooks → "Before Delete", or
   `lifecycleHooks.beforeDelete`), a hook class like the save hooks:
   `beforeDelete(array &$data, Model $record, object $component)`. Throw
   `CrudHookAbort('…')` and its message is the reason. Unlike the save hooks,
   **any** failure of `beforeDelete` refuses the delete — failing to delete is
   safe, deleting past a broken guard is not. Opt out with
   `"lifecycleHooksCritical": {"beforeDelete": false}`.
3. **A `deleting` model event** that returns `false` or throws (a
   `ValidationException` shows its first message).

4. **`afterDelete` (1.55.0)** runs once the record is deleted — cache invalidation, an
   audit line, a sync — with the same signature. The record is already gone: a failure
   does not undo it, and when the hook throws `CrudHookAbort` (or is declared critical)
   it is shown as a warning toast; otherwise it is logged.

A refused delete shows the reason as an error toast and leaves nothing behind:
the row stays in the list, no "Deleted" toast or Undo, no `crud-deleted`, and
no `deleted_by` — it is stamped only after the soft delete happened.

## CRUD Notifications

Turns a model's `created` / `updated` / `deleted` events into notifications through the always-on notification centre (see [Notifications.md](Notifications.md)) — entirely config-driven, no code beyond one trait.

### Activate

**Notifications** tab of the CrudConfig modal. Requires `ptah.notifications.enabled` (the tab shows setup instructions instead of the rule list while it is off).

### Wiring the model

```php
use Ptah\Traits\SendsCrudNotifications;

class Product extends Model
{
    use SendsCrudNotifications;
}
```

Without the trait, rules configured in the tab are never fired — the tab itself warns when the resolved model class does not use it.

### JSON key

```json
{
  "notifications": {
    "rules": [
      {
        "event": "created",
        "audience": "staff",
        "audienceValue": "",
        "title": "New: %name% (#%id%)",
        "body": "",
        "url": "/products/%id%",
        "type": "info",
        "category": "",
        "icon": "",
        "actionLabel": "",
        "notifySelf": false
      }
    ]
  }
}
```

Full field reference: [Configuration.md § Notifications Configuration](Configuration.md#notifications-configuration). Full runtime behaviour (placeholder allowlist, precedence across multiple `CrudConfig` rows, queued/`afterCommit` delivery, why there is no `dedupe_key`): [Notifications.md § Config-driven CRUD notifications](Notifications.md#config-driven-crud-notifications).

### Realtime delivery

Notifications reach the bell through its `wire:poll` by default — no extra setup. Optionally enabling `ptah.notifications.broadcast` (Reverb/Echo) delivers them near-instantly instead; see [Notifications.md § Realtime (optional)](Notifications.md#realtime-optional).

---

## configGroupBy — Record Grouping

Allows grouping listing records via a declarative `GROUP BY` in `CrudConfig`, without any adjustments to the Eloquent Model.

### How to configure

In the **General** tab of the CrudConfig Modal (or by editing the JSON directly), add the `groupBy` key:

```json
{
  "groupBy": "branch_group_id"
}
```

### Internal behaviour

When `groupBy` is present, ptah:

1. Applies `SELECT MIN({table}.id) AS id, {table}.{field}` — guarantees a representative `id` per group.
2. Applies `GROUP BY {table}.{field}`.
3. Applies `ORDER BY {table}.{field} {direction}` — uses the direction from user preferences.
4. Returns paginated (`.paginate($perPage)`).
5. **Ignores** subsequent sort/order logic — the `groupBy` block returns early.

> The reduced SELECT means only the grouped field, the minimum `id` and the aggregates below arrive in the blade. Columns from other relations will likely be absent. Use `configGroupBy` when the intent is to list distinct groups (e.g. one row per company, one row per category).

### Aggregates per group (1.57.0)

`groupByAggregates` adds a sum, count, average, minimum or maximum per group — a
ranking, "revenue per client" — without a SQL view:

```json
{
  "groupBy": "client_id",
  "groupByAggregates": [
    { "field": "fee", "aggregate": "sum" },
    { "field": "*", "aggregate": "count", "alias": "gigs" }
  ],
  "cols": [
    { "colsNomeFisico": "client_id", "colsNomeLogico": "Cliente" },
    { "colsNomeFisico": "fee", "colsNomeLogico": "Receita", "colsRenderer": "money", "colsRendererCents": true },
    { "colsNomeFisico": "gigs", "colsNomeLogico": "Eventos" }
  ]
}
```

```sql
SELECT MIN(gigs.id) AS id, gigs.client_id, SUM(`gigs`.`fee`) AS `fee`, COUNT(*) AS `gigs` ...
```

- `aggregate`: `sum`, `count`, `avg`, `min`, `max`. `field` is a column of the
  screen's table (`*` only with `count`).
- The result comes back under `alias` — the field's own name by default (`count` for
  `count` of `*`) — so a column with that `colsNomeFisico` shows it, with its renderer
  (a `money` column in cents included). The alias cannot be `id` or the grouped field.
- An entry with an unknown aggregate or an unsafe name is ignored, and so is one whose
  field the user may not read (`colsPermission`).

### Real-world usage example

```json
"groupBy": "company_id"
```

```sql
-- Internally generated query
SELECT MIN(products.id) AS id, products.company_id
FROM products
GROUP BY products.company_id
ORDER BY products.company_id ASC
LIMIT 25 OFFSET 0
```

### Grouping label in the view (optional)

The package includes the translation key `ptah::ui.groupby_label`:

```php
// en
'groupby_label' => 'Grouped by :field'

// pt_BR
'groupby_label' => 'Agrupado por :field'
```

Use it in the custom view when you want to show a visual indicator of the active grouping.

---

## Image Input

The `image` type renders a real file upload field in the modal form, powered by `Livewire\WithFileUploads`. It supports both uploading a local file (stored on disk) and pasting an external URL as a fallback.

### Prerequisites

Run `php artisan storage:link` once to expose `storage/app/public` under `public/storage/`. Without this step, stored images will not be served by the browser.

### Column configuration

Minimal (auto-derived path):

```json
{
  "colsNomeFisico": "photo",
  "colsNomeLogico": "Photo",
  "colsTipo": "image",
  "colsGravar": "S"
}
```

Full configuration with explicit upload options:

```json
{
  "colsNomeFisico": "photo",
  "colsNomeLogico": "Product Photo",
  "colsTipo": "image",
  "colsGravar": "S",
  "colsRequired": "S",
  "colsUploadPath": "products/photos",
  "colsUploadMaxSize": 1024,
  "colsUploadAllowedTypes": ["jpg", "png", "webp"],
  "colsRenderer": "image",
  "colsRendererImageWidth": 60
}
```

### Form behaviour

The field renders **two controls** and a **live preview**:

| Control | Description |
|---|---|
| File input | Opens the native file picker. The selected file is immediately displayed as a preview via `FileReader.readAsDataURL()` (client-side, instant). The actual file is transferred to the server via `Livewire\WithFileUploads` as a `TemporaryUploadedFile` held in `$imageUploads[field]`. |
| URL text field | Allows pasting an external URL directly (e.g. `https://cdn.example.com/photo.jpg`); the preview updates immediately on each keystroke. Used as a fallback when no file is selected. |
| `<img>` preview | Visible whenever a file is selected or a URL is present. Relative paths stored in the DB are resolved to `asset('storage/{path}')`. |
| "Uploading…" indicator | Shown via `wire:loading` while Livewire is transferring the file. |
| "Remove file" button | Shown when a file has been selected; resets the upload, preview and `formData[field]`. |

### What is saved

When the user selects a **local file**, `BaseCrud` calls `$upload->store($path, 'public')` and saves the returned relative path in the database column.

When the user pastes a **URL**, the URL string is saved directly (no file is downloaded to the server).

| Scenario | DB value stored |
|---|---|
| File uploaded | Relative path: `images/product/AbCdEf123.jpg` |
| External URL | Full URL: `https://cdn.example.com/photo.jpg` |
| No change (edit) | Previous value untouched |
| Field cleared | `NULL` when the column accepts null; otherwise an empty string |

> The storage disk is always `public`. Files are placed inside `storage/app/public/{path}/`.

### Auto-derived upload path

When `colsUploadPath` is empty, the path is automatically derived from the model class name:

| Model | Auto path |
|---|---|
| `App\Models\Product` | `images/product` |
| `App\Models\Product\ProductSupplier` | `images/product/product-supplier` |
| `App\Models\Nfe\NfeItem` | `images/nfe/nfe-item` |

**Logic:** strip `App\Models\`, split by `\` or `/`, apply `Str::kebab()` to each segment, join with `/`, prefix with `images/`.

### Upload options

| Property | Type | Default | Description |
|---|---|---|---|
| `colsUploadPath` | string | `''` | Storage folder, relative to `storage/app/public/`. When empty, the path is auto-derived from the model name (see table above). |
| `colsUploadMaxSize` | int | `2048` | Maximum file size in **KB**. |
| `colsUploadAllowedTypes` | array | — (no extension filter) | Allowed file extensions. Without the key any extension passes; the real MIME is always checked and must be `image/*` (SVG is never accepted). |

### Edit behaviour

When editing a record that already has an image, the existing image is shown as the initial preview. If the user does not select a new file, the existing value in `formData[field]` is left untouched (the record is not changed).

> **Old file not deleted:** when a new file replaces the existing one, the old file remains on disk. Cleaning up orphaned files is the developer's responsibility (e.g. in the `beforeUpdate` lifecycle hook).

### Displaying in the table listing

Use `renderer=image` on the column to show a thumbnail in the table cell. Optional size settings:

```json
{
  "colsRenderer": "image",
  "colsRendererImageWidth": 60,
  "colsRendererImageHeight": 60
}
```

The renderer resolves relative paths via `asset('storage/{path}')`, and passes HTTP URLs and `data:` strings through unchanged.

### Full CLI example

```bash
php artisan ptah:config "App\Models\Product" \
  --column="photo:image:required:label=Product Photo:upload_path=products/photos:upload_max_size=1024:upload_allowed_types=jpg,png,webp:renderer=image:image_width=60"
```

### Translation keys

| Key | en | pt_BR |
|---|---|---|
| `cfg_col_type_image` | `image — Image with Preview` | `image — Imagem com Preview` |
| `image_pick_file` | `Pick a file…` | `Escolher arquivo…` |
| `image_preview_label` | `preview` | `visualização` |
| `image_uploading` | `Uploading…` | `Enviando…` |
| `image_remove_file` | `Remove file` | `Remover arquivo` |
| `image_or_url` | `or paste a URL` | `ou cole uma URL` |
| `image_error_size` | `The file must not exceed :max KB.` | `O arquivo não pode exceder :max KB.` |
| `image_error_type` | `Allowed file types: :types.` | `Tipos permitidos: :types.` |
| `image_error_mime` | `Invalid file: please upload an image (SVG is not allowed).` | `Arquivo inválido: envie uma imagem (SVG não é permitido).` |

---

## Partial Structure (Blade)

The main view `ptah::livewire.base-crud` (`resources/views/livewire/base-crud/base-crud.blade.php` —
keyboard-shortcut handling, the bulk-actions floating bar and the toast-undo
listener live here too, it is not a thin skeleton) directly includes 14 of the **18**
partials under `resources/views/livewire/base-crud/partials/` — namespace
`ptah::livewire.base-crud.partials.*`. Simplified:

```blade
<div class="ptah-base-crud" ...>
    @if (!empty($urlFilters))
        @include('ptah::livewire.base-crud.partials._url-filters-banner')
    @endif

    @if (!empty($crudConfig))
        @include('ptah::livewire.base-crud.partials._toolbar')
        @include('ptah::livewire.base-crud.partials._filter-panel')

        @if ($viewMode === 'kanban')
            @include('ptah::livewire.base-crud.partials._kanban')
        @elseif ($viewMode === 'calendar')
            @include('ptah::livewire.base-crud.partials._calendar')
        @elseif ($viewMode === 'cards')
            @include('ptah::livewire.base-crud.partials._cards')
        @elseif ($viewMode === 'table')
            @include('ptah::livewire.base-crud.partials._table')
        @else
            {{-- 'auto': both, each gated by its breakpoint (see Responsive layout) --}}
            <div class="hidden md:block">@include('ptah::livewire.base-crud.partials._table')</div>
            <div class="md:hidden">@include('ptah::livewire.base-crud.partials._cards')</div>
        @endif

        @include('ptah::livewire.base-crud.partials._pagination')
    @endif

    @include('ptah::livewire.base-crud.partials._modal-form')
    @include('ptah::livewire.base-crud.partials._modal-delete')
    @include('ptah::livewire.base-crud.partials._modal-import')
    @include('ptah::livewire.base-crud.partials._modal-history')
    @include('ptah::livewire.base-crud.partials._modal-attachments')
    @include('ptah::livewire.base-crud.partials._scripts')
</div>
```

### Responsive layout (`viewMode`)

`$viewMode` defaults to **`auto`** and accepts `auto`, `table`, `cards` — plus `kanban`
and `calendar` on a screen that configures them (see *Board and Calendar views*):

| Value | Behaviour |
|---|---|
| `auto` *(default)* | Table on `≥ md`, cards below. Decided by CSS at render time. |
| `table` | Table on every viewport (horizontal scroll on a phone). |
| `cards` | Cards on every viewport, including wide screens. |
| `kanban` | Board (only with `kanbanConfig`; picked from the toolbar). |
| `calendar` | Month calendar (only with `calendarConfig`; picked from the toolbar). |

**Why a third state instead of just switching on a phone.** `$viewMode` is a
*persisted per-user preference*, while the layout question is *per-device*.
Writing `cards` because someone opened the screen on their phone would hand
their desktop session a card grid the next morning. `auto` persists nothing
device-specific.

**Why CSS and not a viewport round-trip.** The server cannot know the viewport.
Having Alpine measure it and tell the server costs a wrong-layout flash on
first paint and another on every rotation. Under `auto` both layouts are
rendered and CSS picks one, so the switch is instant and survives resize.

The cost is duplicated markup, measured rather than assumed: on a real 4-row
listing, **+11,826 bytes raw and +984 bytes after gzip** (2.1% of the
response) — the duplicated structure is repetitive, so gzip absorbs nearly all
of it. There is no extra database or formatting work: both layouts consume the
same rows through the same `formatCell()`. The hidden half sits in
`display:none`, which the browser does not lay out. An explicit `table`/`cards`
pin renders only that layout and costs nothing.

Set `ptah.crud.responsive_cards` to `false` to make `auto` behave exactly like
`table` (the pre-1.25.0 behaviour). **If your application published
`config/ptah.php` before this release, that key is absent from your copy** —
Laravel merges package config shallowly, so a new *nested* key never reaches an
existing published file. Absence reads as `true`, which is the intended
default; to disable it you must add the key to your own config file, and the
`PTAH_CRUD_RESPONSIVE_CARDS` env var alone will not reach you.

**Existing installations get the new default.** Every preference blob written
before this release stored `viewMode: 'table'` because that was the default,
not a choice, so reading them literally would mean the responsive layout never
reaches a single existing user. The preference schema version (`2.2.0`) is what
makes the migration precise: pre-2.2.0 blobs storing `table` are read as
`auto`, while a `table` pin chosen *after* upgrading is respected. A legacy
`cards` value was always deliberate and is never touched.

### Sorting in the card view

The table sorts by clicking a column header, which folds two gestures into one
(pick the column, click again to reverse). That does not translate to a touch
screen, and the card view had no sorting at all — the order came from whatever
the table view had last chosen, so on a phone, where the table is never opened,
every listing was stuck on `id DESC`.

`_sort-bar.blade.php` splits it into two controls: a `<select>` for the column
and a button for the direction. Both are built from `sortableColumns()`, the
same method that decides which table headers are clickable, so the select and
the headers cannot drift apart. It renders nothing when a screen has no
sortable column.

`sortBy()` still serves the table headers — it *toggles* direction when the same
column returns, which is right for a header and wrong for a dropdown, where
re-picking the current option would silently reverse the listing. The select
binds to `$sort` and goes through `updatedSort()`, which keeps the direction,
resets the page, saves preferences, and re-validates the incoming value against
`sortableColumns()`: a column the user is not allowed to read must not be
namable, or the ordering becomes an oracle for it.

The remaining 4 files are included from elsewhere, not directly from `base-crud.blade.php`:
`_break-subtotal` is nested inside `_table.blade.php` (rendered once per group break),
`_row-action` inside `_table` and `_cards` (one row action), `_sort-bar` inside `_cards`,
and `_config-form-preview` belongs to the visual **CrudConfig editor** (`crud-config.blade.php`),
not to the runtime BaseCrud screen at all.

### File → Responsibility

| File | Responsibility |
|---|---|
| `_toolbar.blade.php` | Top bar: New button, global search, filters, trash, export, columns, density, view mode, config, refresh, clear, per-page |
| `_modal-form.blade.php` | Create/edit modal: `@teleport('body')` + Alpine, fields by type (`text`, `number`, `date`, `select`, `searchdropdown`, `boolean`, `textarea`, `image`, …) |
| `_table.blade.php` | Table: `<thead>` with drag/sort/resize, `<tbody>` with rows/actions/empty state, `<tfoot>` with totalisers |
| `_filter-panel.blade.php` | Filter panel (`@if ($showFilters)`): date shortcuts, filterable fields, saved filters, panel footer |
| `_scripts.blade.php` | `@once` block with styles and JS for column drag-and-drop and resize |
| `_config-form-preview.blade.php` | Live preview of a field inside the CrudConfig editor modal — included by `crud-config.blade.php`, not by `base-crud.blade.php` |
| `_cards.blade.php` | Card/mosaic listing — the narrow-viewport layout under `auto`, or pinned via `$viewMode === 'cards'` |
| `_kanban.blade.php` | Board view (`kanbanConfig`) |
| `_calendar.blade.php` | Month calendar view (`calendarConfig`) |
| `_row-action.blade.php` | One row action (link / livewire / javascript), shared by the table and the cards |
| `_sort-bar.blade.php` | Column + direction controls for the card view (the table's clickable headers have no equivalent gesture on a touch screen) |
| `_url-filters-banner.blade.php` | Banner shown when the screen was opened with `?f[...]` URL filters |
| `_break-subtotal.blade.php` | Group-break subtotal row — included from inside `_table.blade.php`, not directly |
| `_pagination.blade.php` | Pagination div: first/last/next/prev links, record counter |
| `_modal-delete.blade.php` | Delete confirmation modal: `@teleport('body')` + Alpine |
| `_modal-import.blade.php` | Spreadsheet import modal (see *Import*) |
| `_modal-history.blade.php` | Record history modal (see *Record History*) |
| `_modal-attachments.blade.php` | Attachments modal (see *Attachments*) |

> **Publish only the partial you need to customise:**
> `php artisan vendor:publish --tag=ptah-views-base-crud` publishes the whole
> `base-crud/` directory (views + partials) to
> `resources/views/vendor/ptah/livewire/base-crud/` — delete the files you don't
> intend to override so Laravel keeps resolving them from the package.

---

## Keyboard shortcuts

Handled by `_hotkeys()` in `base-crud.blade.php` (bound via `@keydown.window`), except
sidebar collapse which lives in `forge-dashboard-layout.blade.php`. Ignored while
typing in an `input`/`textarea`/`select`/`[contenteditable]`, and while any dialog
(modal, bulk-delete confirm, this very overlay) is open — `?` included. Press `?` to
see this list in the app itself.

| Key | Action | Requires |
|---|---|---|
| `/` | Focus the global search input | — |
| `n` | Open the create modal (`prepareCreate()`) | create permission |
| `f` | Toggle the filter panel | — |
| `v` | Cycle the view: auto → table → cards → auto (board and calendar are picked from the toolbar) | — |
| `r` | Refresh the listing (`$wire.$refresh()`) | — |
| `a` | Fold / unfold the fixed actions column (1.64.0; table view only, not in a nested master/detail grid) | the column |
| `Ctrl+B` / `Cmd+B` | Collapse / expand the sidebar | — |

Letters work in either case (Caps Lock on), since 1.64.0.

---

## Row actions only on the rows that call for them (1.70.0)

`actionVisibleWhen` on a `colsTipo: action` column shows the action only on the rows that match. Without it, the action shows on every row, as before.

**Rules**: a list of `{field, condition, value}`, all of which must hold (AND). The conditions are the ones of the conditional row styles (`==`, `!=`, `>`, `<`, `>=`, `<=`, `*`, and the aliases `eq`, `ne`, `gt`…) plus `in` and `not in`, whose value is a list (or `"a,b"`). `==`/`!=`/`in` compare as text and `>`/`<` as numbers, like `contitionStyles`. A rule without a condition means `==`.

```json
{
  "colsTipo": "action", "colsNomeLogico": "Settle",
  "actionType": "livewire", "actionValue": "settle(%id%)", "actionIcon": "bx bx-check",
  "actionVisibleWhen": [
    { "field": "status", "condition": "in", "value": ["pending", "partial"] },
    { "field": "total", "condition": ">", "value": 0 }
  ]
}
```

**A class that decides**: `"actionVisibleWhen": "@App\\CrudActions\\CanSettle"`, a class with `__invoke(Model $row): bool`, resolved from the container (so it can take dependencies). For a rule that does not fit in fields: a date, a relation, the user.

```php
final class CanSettle
{
    public function __invoke(Model $row): bool
    {
        return $row->status === 'pending' && $row->due_date->isFuture();
    }
}
```

**Disabled instead of hidden**: `"actionWhenHidden": "disable"` draws the action where it does not apply, greyed out and not clickable, with `actionDisabledReason` as its tooltip (default: "Not available for this record."). The reason is also read by screen readers.

**It fails closed.** The action does not show when:
- the row does not have the rule's field;
- the field is a column denied to the user, or in the model's `$hidden`;
- the condition is unknown;
- the class does not exist (logged once) or throws (reported).

This is a screen matter only: the method or route the action calls must still check the record on the server.

- The editor (Actions tab) has the rules, the class, "when it does not apply" (hide / disable) and the reason. `ptah:config` asks for them as text: `status in pending|partial; total > 0`.
- In the React/Vue API, a hidden action does not come in the row's `actions`; a disabled one comes with `disabled: true`, its `reason`, and an empty `value`.
- Livewire, React and Vue; table, cards and the "⋯" menu.

---

## Row actions: the fixed actions column (1.64.0)

`PTAH_CRUD_ROW_ACTIONS` (`ptah.crud.row_actions`):

- **`merged` (default):** the custom actions (`colsTipo: action`) sit in the fixed actions column on the right, before edit / duplicate / delete, with a thin divider. The column stays in view when the table scrolls sideways, as the cards already did.
  - Each action is a 32×32 icon button named by its label (`title` and `aria-label`), coloured by `actionColor`.
  - **Past 4 icons** in the cell (custom + default), or when an action has no icon, every custom action moves into a **"⋯" menu**. The menu is a `role="menu"`: arrows, Home and End move; Enter or Space run an item; Escape closes it and gives the focus back. It is drawn over the table, so the table's scroll does not cut it. The default buttons never go into the menu.
  - The column exists when the user has the default buttons **or** a custom action. A read-only user with custom actions keeps it.
  - The actions are read from the config, not from the visible columns. Before, every action column was keyed `id`, so "hide all columns" hid them all.
- **`columns`:** one column per custom action, as before.

**Folding the column.** The fixed column's header is a button: the icon replaces the "ACTIONS" title. It folds the column to a 1.75rem strip and unfolds it again; the `a` key does the same.
- Folded, the cells are empty and no row button is in the Tab order.
- The choice is kept per user and screen: `ui.actionsCollapsed` in the preferences, `actions_collapsed` in the React/Vue API.
- The switch is instant: the server only stores it, without rendering the table again or reloading the rows.
- Livewire, React and Vue.
| `?` | Show this shortcuts overlay | — |

---

## Multi-Config per Route

The same model can have **different CrudConfig settings for each URL path**. This is useful when the same entity needs to be displayed differently in distinct contexts — for example, a full admin view versus a read-only staff view.

### How it works

At `mount()`, BaseCrud captures the current URL path in `$configRoute` (e.g. `admin/products`). `CrudConfigService::find()` then resolves the configuration using this priority:

```
1. crud_configs WHERE model = 'Product' AND route = 'admin/products'   ← screen-specific
2. crud_configs WHERE model = 'Product' AND route = ''                 ← global fallback
```

If a route-specific config exists, it is used. Otherwise, the global (route-less) config is the fallback. No manual parameter is needed — the lookup is fully automatic.

**Mounted after the page loaded.** A BaseCrud that a parent component renders later — a
`key()` that changes with a filter, an `@if`, a tab — mounts inside the Livewire update
request. Since 1.58.0 the path is the **page's** (read from the Livewire snapshot, which is
checksummed), not the update endpoint's; before, such a list silently fell back to the
global config and lost the screen's columns, buttons, actions and `permissionIdentifier`.
The config editor of that list saves to the same screen.

**Another screen's config.** Pass it explicitly:

```blade
@livewire('ptah-base-crud', ['model' => 'Integration/ConnectorRun', 'configRoute' => 'integration-monitor'], key($filterKey))
```

### crud_configs table structure

| `model`     | `route`          | Purpose                              |
|-------------|------------------|--------------------------------------|
| `Product`   | `''`             | Global config — applies to all routes without a specific entry |
| `Product`   | `admin/products` | Specific config for `/admin/products` |
| `Product`   | `sales/products` | Specific config for `/sales/products` |

### Creating a route-specific config

**Via CLI (`ptah:config`):**

```bash
# Create/update config scoped to a specific route
php artisan ptah:config "App\Models\Product" \
  --route="admin/products" \
  --column="name:text:required" \
  --column="price:number:required"

# Different columns for the sales route
php artisan ptah:config "App\Models\Product" \
  --route="sales/products" \
  --column="name:text:readonly" \
  --column="status:select:readonly"

# List config for a specific route
php artisan ptah:config "App\Models\Product" --route="admin/products" --list
```

**Via Visual Modal:** open the config modal from the toolbar — it automatically saves the config for the current URL path.

### Practical example: Helpdesk Tickets

```bash
# Full config for the admin panel (/admin/tickets)
php artisan ptah:config "App\Models\Ticket" \
  --route="admin/tickets" \
  --column="title:text:required" \
  --column="status:select:options=open:Aberto,in_progress:Em andamento,resolved:Resolvido:renderer=badge:badges=open|yellow|Aberto,in_progress|blue|Em andamento,resolved|green|Resolvido" \
  --column="priority:select:options=low,medium,high,urgent:renderer=badge:badges=low|gray|Low,medium|yellow|Medium,high|orange|High,urgent|red|Urgent" \
  --column="agent_id:searchdropdown:sd_model=App\Models\User:sd_value=id:sd_label=name"

# Read-only view for agents (/helpdesk/tickets) — no agent assignment column
php artisan ptah:config "App\Models\Ticket" \
  --route="helpdesk/tickets" \
  --column="title:text:readonly" \
  --column="status:select:readonly" \
  --column="priority:select:readonly"
```

> **`options=` accepts two forms.** `value:Label` pairs set the label explicitly
> (`open:Aberto`); a bare list uses each value as its own option and humanises the
> label (`low` becomes "Low"). Both are stored as the `colsSelect` map that the
> modal form and the filter panel read. `|` is **not** an options separator — it
> belongs to `badges=`, where it means `value|color|label`. Full syntax in
> [Commands.md](Commands.md).

### Blade usage

No special parameter is needed in the Blade view. The `configRoute` is captured automatically from `request()->path()`:

```blade
{{-- /admin/tickets → loads route-specific config for 'admin/tickets' --}}
{{-- Falls back to global config if no route-specific entry exists --}}
@livewire('ptah-base-crud', ['model' => 'Ticket'])
```

> **Tip:** Always create a global config first (`--route=''` or omit `--route`). It acts as the base for all routes and ensures the component works even on paths that don't have a specific entry.

### Locking rows to a fixed scope (`lockedFilters`)

A route-specific config changes *how* a screen looks (columns, totals, read-only).
`lockedFilters` changes *which rows* it can ever show — it restricts EVERY query the
screen runs to a fixed set of column values. It is `#[Locked]` (set once at `mount()`),
so a forged or manipulated request **cannot escape it**.

This is how the same model powers both a global admin list and a per-user scoped view.

**Where the lock is enforced.** Not only the visible rows: every read path goes through one
of two guarded queries, so no number can ever disagree with the scope.

| Path | Guarded by |
|---|---|
| Listing rows | `buildBaseQuery()` |
| Totalizadores | `buildBaseQuery()` — the same filtered query as the listing |
| Export (sync and queued) and print | `buildBaseQuery()` |
| Bulk actions, edit, delete, restore | `scopedQuery()` / `recordInScope()` |

Column names pass `SqlIdentifier::isSafe()` before reaching the `where`.

**`lockedFilters` vs `initialFilter` vs `companyFilter`:**

| Parameter | Purpose | Can the user change/clear it? | Scope |
|---|---|---|---|
| `initialFilter` | A **default** filter to start on | **Yes** — it writes into `$filters`, a client-writable property | any column(s) |
| `companyFilter` | Multi-tenant company scope | No (server-set) | the company column — `company_id`, or `crudConfig.companyField` |
| `lockedFilters` | A **hard, immutable** scope | **No** — re-applied on every query | any column(s) |

For anything security-sensitive (tenant, owner, "only mine") use `lockedFilters`, never
`initialFilter`: clearing the filter panel, or a hand-crafted Livewire payload, drops an
`initialFilter` and reveals every row.

**A locked column is written on save, too — on purpose.** Create and edit set every
`lockedFilters` column to its locked value, overriding what the form sent: otherwise a
scope column that is also a form field (or a forged payload) would move the record out
of the scope — to another company, another parent. So a locked column cannot be an
editable field. If the screen should only *start* on a value the user may change, that is
not a scope: use `initialFilter`, and gate who may see other rows with permissions or a
query scope — not with a filter the user can clear.

```blade
{{-- "My attendances": SAME model as the admin appointment list, but locked to
     the logged-in professional. Pair it with a route-specific config that
     defines this screen's columns + totalizador. --}}
@php
    $employeeId = app(\App\Services\Scheduling\EmployeeService::class)->idForUser(auth()->id());
@endphp

@livewire('ptah-base-crud', [
    'model' => 'Scheduling/Appointment',
    'lockedFilters' => ['employee_id' => $employeeId],
])
```

> **Security:** always compute the scoping value server-side (controller, route closure, or
> a `@php` block as above) and pass it in — never read it from the request. `#[Locked]`
> stops the client tampering with it after mount, but it cannot make a request-supplied
> value trustworthy in the first place.

Multiple columns are ANDed:

```blade
@livewire('ptah-base-crud', [
    'model' => 'Scheduling/Appointment',
    'lockedFilters' => ['employee_id' => $employeeId, 'branch_id' => $branchId],
])
```

### Any restriction: a query scope (`scope`)

`lockedFilters` locks equality only. For a range (the day, in the user's timezone) or a
composed scope (partner → credentials → connectors), implement
`Ptah\Contracts\CrudQueryScope` and pass the class (1.58.0):

```php
namespace App\CrudScopes;

use Illuminate\Database\Eloquent\Builder;
use Ptah\Contracts\CrudQueryScope;

class ConnectorRunHistoryScope implements CrudQueryScope
{
    public function __construct(private IntegrationMonitorServiceInterface $monitor) {}

    public function apply(Builder $query, array $params): void
    {
        $query->whereBetween('created_at', [$params['from'], $params['to']]);

        if (! empty($params['partner'])) {
            $query->whereIn('outbound_connector_id', $this->monitor->connectorIdsOfPartner($params['partner']));
        }
    }
}
```

```blade
@livewire('ptah-base-crud', [
    'model'       => 'Integration/ConnectorRun',
    'scope'       => \App\CrudScopes\ConnectorRunHistoryScope::class,
    'scopeParams' => ['from' => $fromUtc, 'to' => $toUtc, 'partner' => $partnerId],
], key(md5(json_encode([$fromUtc, $toUtc, $partnerId]))))
```

- Applied wherever `lockedFilters` is: the listing (and with it totals, print, both
  exports) and `scopedQuery()` / `recordInScope()` — edit, duplicate, save, delete,
  restore, bulk actions. The user cannot clear it.
- Resolved through the container (`app($class)`), so the constructor can inject services.
- `scope` and `scopeParams` are `#[Locked]` and reach the component only through
  `mount()` — host code. Compute the params server-side, as with `lockedFilters`.
- A class that does not implement the contract throws at mount: never a list without the
  restriction you asked for.
- Only **restrict**. The call is wrapped in a `where(...)` group, so an `orWhere` inside it
  cannot widen past the company scope and the locks — but it still widens the scope itself.
- To change the scope from a filter on the parent, change the `key()`: the BaseCrud is
  re-mounted with the new params (and keeps its screen config, see above).
- Prefer this to subclassing BaseCrud and overriding `buildBaseQuery()`: that override did
  not reach `scopedQuery()`, so edit/save/delete saw rows outside the scope.

---

## Deploying a screen: the config lives in the database

A `crud_configs` row is **data, not a file**, so deploying your code does not carry it.
This catches people out precisely because everything else about the screen — the route,
the Blade view, the model — is in git.

The workflow that keeps the two in sync:

```bash
# 1. Development: export every config to versionable JSON
php artisan ptah:config:export-all          # -> database/ptah/crud-configs/*.json

# 2. Commit those JSON files alongside the code that needs them

# 3. Deploy: register them in the target database
php artisan ptah:config:import-all          # reads database/ptah/crud-configs
```

### Shipping ONE new config without touching the others

`ptah:config:import-all` takes an optional `{path?}` and imports **every `*.json` in that
directory**, calling `save()` (an upsert on model + route) per file. It never truncates the
table. So a directory holding only the new config is a surgical, non-destructive deploy —
anything edited through the visual modal in production stays untouched:

```bash
mkdir -p database/ptah/deploy-2026-09
cp database/ptah/crud-configs/Scheduling.Appointment__health.meus-atendimentos.json \
   database/ptah/deploy-2026-09/

php artisan ptah:config:import-all database/ptah/deploy-2026-09
```

Running the plain `import-all` over the whole folder would instead overwrite **every**
config with the committed snapshot, discarding any production edit made since the export.
Prefer the single-directory form whenever you are adding rather than restoring.

---

## Making a new screen appear in the menu

The sidebar is database-driven, and `database/seeders/MenuRegistry.php` in the host app is
the canonical source. A route plus a config is not enough — a new screen stays invisible
until the registry is synced into the `menus` table:

```bash
# Adding entries: non-destructive, keeps rows edited through the menu UI
php artisan ptah:menu-sync
```

`ptah:forge Module/Entity` appends an entry to `MenuRegistry.php` automatically (pass
`--no-menu` to skip); a screen wired by hand needs the entry added by hand.

> **`--fresh` clears the `menus` table before syncing** — the command's own help marks it
> destructive, and since v1.50.0 it asks for confirmation (or `--force`, for scripts).
> To drop entries that left the registry, prefer `--prune` (deactivates, never deletes;
> `--prune --dry-run` lists them first). `--fresh` is the right call when the registry is the only source of truth (a first
> install, or a deliberate rebuild) and the wrong one for adding a screen to a live system,
> where it discards every menu row created or reordered through the UI. Use plain
> `ptah:menu-sync` unless you mean to rebuild the whole menu.

---

## Testing a BaseCrud screen

BaseCrud renders from data: columns, filters and totals all come from the `crud_configs`
row for that model and route. A test that mounts the component against an empty
`crud_configs` table therefore renders almost nothing, and asserting on the markup tells
you very little.

Two approaches, both used in this package's own suite:

**1. Seed the config, then assert on behaviour.** Write the row directly (or import a JSON
export) and drive the component:

```php
CrudConfig::updateOrCreate(
    ['model' => Appointment::class, 'route' => ''],
    ['config' => [
        'crud' => Appointment::class,
        'cols' => [
            ['colsNomeFisico' => 'title', 'colsNomeLogico' => 'Title', 'colsTipo' => 'text'],
        ],
        'permissions' => [],
    ]]
);

Livewire::test('ptah-base-crud', ['model' => Appointment::class])->assertOk();
```

**2. Assert on the returned rows, not the HTML.** For scoping, ordering and filtering the
useful assertion is which records came back, independent of how they are rendered:

```php
$component = Livewire::test('ptah-base-crud', [
    'model' => Appointment::class,
    'lockedFilters' => ['employee_id' => 7],
]);

$ids = collect($component->instance()->rows()->items())->pluck('id')->all();

$this->assertEqualsCanonicalizing([$mine->id], $ids);
```

See `tests/Feature/Crud/CrudLockedFiltersScopeTest.php` for a worked example that also
covers the totalizador and the escape attempts.
