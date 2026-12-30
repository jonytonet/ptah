# Changelog

All notable changes to `jonytonet/ptah` are documented here.

Format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).
Versions follow [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

---

## [Unreleased]

## [1.75.1] - 2026-12-30

The tag `v1.75.0` was created by mistake on the code of 1.74.4, without anything below. Use 1.75.1.

### Added

- **Charts over the listing.** `charts` in the configuration of a screen draws bars per day, week, or month (`trend`), or
  per value of a column (`breakdown`), with a count, a sum, or an average. `style` draws them as a `line`, an `area`, or
  a `donut`. They count what the listing shows, with its
  search, filters, tab, company, and permissions. A click on a bar filters the listing and the other charts, and
  another click takes the filter off. They load after the records, and each person may hide them. In Livewire, React,
  and Vue. From the command line: `ptah:config Order --chart="status:type=breakdown:label=By status:group_by=status"`.
  See [Charts over the listing](docs/BaseCrud.md#charts-over-the-listing).

### Fixed

- **A `breakdown` of the dashboard over a true or false column** had a bar without a name on PostgreSQL.
- Two bars of a `breakdown` with the same value could change places at each visit.
- On PostgreSQL, a group of a `breakdown` with nothing to sum came first, with 0, and took the place of a real bar.
- A `breakdown` over a date showed it as the database writes it (`2026-10-08 10:00:00`), not as `08/10/2026 10:00`.

### Documentation

- [HeadlessApi.md](docs/HeadlessApi.md) lists every endpoint: filters, form, import, attachments, boards, the config
  editor, the sign-in, and the administration. It also said that React and Vue never export through the queue: a large
  export does.

## [1.74.4] - 2026-12-30

### Changed

- **A listing makes fewer queries.** A screen reads its configuration in one query. With the database cache of
  Laravel, a screen without a configuration of its own made five for it on every request. In Livewire, React, and Vue.
- The cache of a screen (`cacheStrategy`, `ptah.crud.cache_enabled`, `ptah.crud.cache_ttl`) has no effect now: it kept
  only the id of that configuration, never the data. The settings are still accepted.
- The package is tested with `laravel/mcp` 1.x as well. Every 0.8 release has security advisories: a project that has
  `laravel/mcp`, directly or through Laravel Boost, should update it to 1.2.1 or later (Laravel 12 and 13).

## [1.74.3] - 2026-12-30

### Fixed

- **`php artisan route:cache` broke the sign-in of the React and Vue stacks.** With cached routes, the pages of the
  sign-in, the passwords, the two-factor code, the dashboard, and the profile answered 500, since 1.59.0. Livewire was
  not affected.

## [1.74.2] - 2026-12-29

### Fixed

- **A scroll bar under a listing that fits.** In a listing without the column of actions, the handle that resizes the
  last column was 4px out of the table. In Livewire, React, and Vue.

### Changed

- `resources/js` is the one of `@ptah-ui/kit` 0.6.0. Its new `PtahPanel` has no use in this package yet.

## [1.74.1] - 2026-12-29

### Fixed

- **The rule `cnpj` refused a CNPJ with letters**, issued since July 2026: `12.ABC.345/01DE-35` was "invalid" in
  the form, although the mask already took it. The labels of a search field (`colsSDMaskOne: cnpj`) show it with
  its punctuation too.

### Documentation

- The skill for coding agents knows the features of 1.72 to 1.74.
- The editor completes `compare` and `conflictCheck` in the configuration of a screen.

## [1.74.0] - 2026-12-29

### Added

- **Enter as another user.** With `PTAH_IMPERSONATION=true`, the Users screen has a button that opens the
  application as another person. It is for a MASTER, or for a role with `read` on the object `ptah.impersonate`.
  Nobody enters as a MASTER, and a reason is required. A bar on every page has the way back, the start and the
  end go to the permission audit, and the record history shows both people. The password, e-mail, two-factor, and
  sessions of the person stay locked meanwhile, and the new middleware `ptah.own-account` locks pages of your
  application the same way. See [Entering as another user](docs/Permissions.md#entering-as-another-user).

### Fixed

- **The gear of the top bar opened an empty panel** for a person without any administration screen. It is now
  hidden, except on a phone for who has more than one company, because the company is changed there.
- **The toolbar of the listing broke in two lines with room to spare.** The search now gets narrower first. The
  tabs over the listing no longer show a vertical scroll bar.
- **The search of the permission audit on PostgreSQL.** A text, such as the name of an object, gave an error
  500, because it was compared with the number of the user. Entries of the same second are now in order.
- **Upper and lower case in the admin searches on PostgreSQL.** Users, roles, departments, pages, companies, the
  audit, the AI models, and the notifications only found the exact case: `maria` did not find `Maria`. MySQL and
  SQLite already ignored it.

## [1.73.0] - 2026-12-29

### Added

- **Many-to-many fields.** `colsTipo: manytomany` links a record to several others, such as the tags of a
  product: a chip for each one, and a search to add more. It works with a `belongsToMany` relation of the
  model, or with the `colsPivot*` keys (`pivot=`, `pivot_foreign=`, `pivot_related=` in `ptah:config`). The
  links are saved with the record, and they are in the listing, the filters, the exports, and the history. See
  [Many-to-many fields](docs/BaseCrud.md#many-to-many-fields).
- **Lists inside a record.** `colsTipo: repeater` keeps a list of lines in one JSON column, such as the items
  of a budget. `colsRepeater` names the fields of each line (`product=Product,required; qty=Quantity,number`),
  and the form draws the lines with buttons to add, remove, and reorder. The server keeps only the known fields,
  each with its type, and says which line has a mistake. The listing, the exports, and the history show the
  lines as text. See [Lists inside a record](docs/BaseCrud.md#lists-inside-a-record).
- **Formatted text fields.** `colsTipo: richtext` draws an editor with bold, italic, underline, headings,
  lists, quotes, and links. The server never keeps the HTML that it receives: it writes a new one, with a short
  list of tags and no attributes. The listing shows one line of it, with
  bold, italic, and underline; Excel, PDF, and the history show the text without tags.
- **Search everything (Ctrl+K).** With `PTAH_GLOBAL_SEARCH=true` the top bar has a button that finds the
  screens of the menu and the records of the screens registered with `CrudScreen::register(...)->globalSearch()`: up to 5 per screen, with
  the search, company, locks, and permissions of that screen. Off by default.
- **Compare records.** With `compare.enabled` (gear → General → Features, or `PTAH_CRUD_COMPARE=true` for
  every screen), the bar of the selected rows has "Compare": 2 to 10 records side by side, one line per
  field, with a search and "Only differences". Columns that the person may not read stay out. Off by
  default. In the API: `POST {screen}/compare`.
- **Tabs with a count over the listing.** `tabs` in the config (`--tab=` in `ptah:config`, a field in the
  visual editor): "All 40, Open 12, Late 3". The numbers follow the company, permissions, search and
  filters, in one query. The active tab goes to the address (`?tab=late`), and the totals, boards, print
  and exports follow it.
- **A relation links to its record.** With `colsRelacaoLink` (`relation_link=` in `ptah:config`, and a
  field in the visual editor), the text of a relation column opens the related screen filtered by that
  record (`/clients?f[id]=42`). It stays plain text for a person who may not read that screen, and in
  Excel, PDF, and print.

### Fixed

- **The filters of a link were lost in React and Vue** (`?f[id]=42`), in a screen that the person had already visited: the first
  answer of the server replaced the filtered listing with the whole one.
- The round button of the AI chat covered the buttons of a dialog on a phone. It now stays under the dialogs.
- **The totals of the Livewire listing were under the wrong column** in a screen with the checkbox of the
  selection or with rows that expand.
- **The PDF printed the same total twice** when the config declared it twice. The listing already showed it once.
- **The label of a link filter came from an action button** (`?f[id]=42` said "Open customer: 42") when the
  button used the same field as a column.
- A `textarea` field was drawn with a single line in the Livewire form. It now has many lines, as in React
  and Vue.
- The visual editor of a screen answered a server error when the config had something invalid. It now
  stays open and says what is wrong.

### Changed

- `?f[id]=` filters every screen, even when the config has no `id` column. A denied column still never
  filters.

## [1.72.0] - 2026-12-28

### Added

- **Two people on the same record no longer erase each other's changes.** Until now the last save won.
  When they change different fields, both changes are kept and a message names the fields. When they
  change the same field, nothing is saved: the form shows both values, who changed it and when, and asks
  which one to keep. A form whose record was deleted says so. It works on Livewire, React and Vue, and is
  **on by default**. `PTAH_CRUD_CONFLICT_CHECK=false` turns it off for every screen, and
  `conflictCheck.enabled` for one screen, also in the config editor.
- **Kanban: a card that another person already moved is not moved again.** The board says so and reloads.
- **HTTP API:** the form answers `base`, the update accepts it and may answer `409`. A client that does
  not send `base` works as before. See [HeadlessApi.md](docs/HeadlessApi.md#writes).

### Fixed

- **A toast with `color: 'info'` had no background** on Livewire, so its text was drawn over the page.

## [1.71.3] - 2026-12-28

### Fixed

- **The password of the admin was hard to find.** `ptah:install` printed it in the middle of its output,
  before the one of npm, and the Quick Start said that another command shows it. It is now in the last
  lines of the installer.
- **The first `ptah:forge --api` of an application failed**, and its API answered 500: it needs
  `install:api` and the `api` module, which nothing said. The command now runs both when they are
  missing.
- **`ptah:install` waited forever without a terminal**, as when an AI agent runs it. Each question now
  takes its default there.
- **The generated menu was in Portuguese in every application.** The administration group, and names
  such as `Product` or `Catalog`, are now in Portuguese only when `app.locale` is. Menus that exist keep
  their labels.
- **`ptah:forge` with a `datetime` or `timestamp` field wrote a date input**, which dropped the time. It is
  now a date and time input, as in the Rust and Go packages. Screens that exist keep their configuration.
- **A long name covered the icon in the cards of the dashboard.**

### Changed

- The admin that the installer creates is named `Admin`, not `Administrador`. `PTAH_ADMIN_NAME` changes it.
- **`ptah:config:doctor`, `ptah:permission:why`, `ptah:audit-prune`, and `ptah:preferences:realign`
  answer in English**, as the other commands do. A script that looks for the Portuguese text in their
  output needs the new one. The reason codes of `ptah:permission:why` do not change.

## [1.71.2] - 2026-12-28

### Fixed

- **Company module on Laravel 13: the second login answered 500.** New Laravel 13 applications ship
  `cache.serializable_classes = false`, so a cache store that serializes (database, file, Redis) does
  not give objects back, and the companies were cached as models. From the second read on,
  `getUserCompanies()`, `getDefault()` and `getById()` threw a `TypeError`, and the list of companies
  was queried on every read. They are now cached as plain rows. No action needed: entries of an
  earlier version are read again.

### Changed

- **The totals of a screen are one query.** Each total was a query of its own over the whole filtered
  table, and the React/Vue listing ran them twice and also counted a trash it does not show. On a
  screen with four totals, that was nine reads of the table besides the page and its count; now it
  is one. A query that groups, limits, or is a union still runs one query per total.

## [1.71.1] - 2026-12-27

### Fixed

- **`ptah:config --column=`: a modifier that says a default was ignored on an existing column.**
  `status:text:nullable` did not turn `required` off, nor did `:filterable` undo `:not_filterable`,
  and the command reported success. Every modifier and option written in the definition is applied.
- **`ptah:config --column="id:…"` replaced a row action.** An action is stored as a column of field
  `id`; the definition now changes only the column of that field.
- **`ptah:config`: new options kept the order of the previous ones.** `options=` (and the wizard)
  now writes `colsSelectOrder` with the options, so MySQL and `jsonb` do not re-order them either.
- **`ptah:config` wizard: a select could not be saved, and badges were never drawn.** The wizard now
  asks for the options of a select, and writes the badges as the list of `{value, color, label}` the
  screen reads (it wrote a `value: color` map).
- **`ptah:check` said a screen was fine when its listing query failed, and cleared the preferences of
  the `--as` user.** The query now runs before the screen: a failure is an error with the database's
  message, and nothing is removed.
- **`ptah:check --write` failed on short text columns.** The sample now fits the column's length.
- **Badges, progress bars, ratings, colors, images and links without part of their style.** Their
  classes are written in PHP, where the application's Tailwind did not look: gray stars, a bar with
  no color, badges with no ring. `ptah:install` now adds that file to the `@source` lines of
  `resources/css/app.css` (an existing Livewire application adds the line shown in the installation
  guide, then runs `npm run build`), and the React/Vue stylesheet has the classes under `.pc-root`.

## [1.71.0] - 2026-12-10

### Added

- **`urlFiltersTitle`** (PetPlace): the screen's own title for the "Link filters" banner, e.g.
  `"urlFiltersTitle": "Pending titles"`. Trimmed and shown as text; empty or missing keeps the
  default words. Livewire banner, the visual editor (General tab, Livewire and React/Vue) and the
  React/Vue API: `/filters/url` now answers `{ data, title }`, `title` null when not set. The kit
  shows it from `@ptah-ui/kit` 0.2.1; an older kit ignores it and keeps the default words.

### Fixed

- **Fields and icon buttons without an accessible name** (PetPlace a11y sweep):
  - the BaseCrud search has `aria-label` ("Search"), and so do the search boxes of `x-forge-table`
    and of the permission screens (audit, departments, pages and their objects) and the
    searchdropdown of the filter panel;
  - `x-forge-input` and `x-forge-textarea` without a `label` are named by their placeholder (an
    explicit `aria-label` / `aria-labelledby` wins) — this covers the admin lists (users, companies,
    roles, menu, AI models);
  - the back link of `x-forge-page-header` has `aria-label` and `title` ("Back");
  - the `x-forge-textarea` label is tied to the field (`for` + a stable `id`, or the `id` given), as
    `x-forge-input` does.
  The React/Vue `ForgeInput` / `ForgeTextarea` take the placeholder as their name too.

## [1.70.1] - 2026-12-09

### Fixed

- **`%field%` in the row link** (`configLinkLinha`, PetPlace): only `%id%` was replaced, so
  `/pets/%pet_id%` was followed literally. The row link now fills `%field%` like a link row action
  (the new `RowTemplate`: URL-encoded, never a denied or `$hidden` column), and a field that comes
  out empty or null leaves the row without a link instead of pointing at `/clients/`. Table, cards
  and the React/Vue API (`link`). A `false` field now fills as `0` (it was empty) in a link row action
  too, as in the Rust package.
- **The "Link filters" banner showed the stored values** (`pending, partial, overdue`). It now shows
  the option labels, as the table does (`colsRendererBadges` / `colsSelect`, Yes/No on a boolean
  column), and the operator in words: `Status: except Delivered, Cancelled` for `!=` / `NOT IN`,
  `contains …`, `a – b`. The React/Vue API's `/url` sends the same text in `value`, so the kit
  needs no update.

## [1.70.0] - 2026-12-09

### Added

- **A row action only on the rows that call for it** (PetPlace's request): `actionVisibleWhen` on a
  `colsTipo: action` column.
  - A list of `{field, condition, value}` rules, ANDed. The conditions are the row styles' ones plus
    `in` and `not in`.
  - Or `"@App\\CrudActions\\CanSettle"`, a class with `__invoke(Model $row): bool`.
  - `actionWhenHidden: "disable"` draws it disabled instead, with `actionDisabledReason` as the
    tooltip.
  - It fails closed: a field the row lacks, a denied or `$hidden` column, an unknown condition, or a
    class that is missing or throws all hide the action.
  - Table, cards and the "⋯" menu. In the React/Vue API a hidden action is left out, and a disabled
    one comes with `disabled: true`, `reason` and an empty `value`.
  - The config editor, `ptah:config`'s wizard and the JSON schema know the three keys.
  - See "Row actions only on the rows that call for them" in `docs/BaseCrud.md`.

---

## [1.69.3] - 2026-12-09

### Fixed

- **Select options and board columns came out in the database's order, not the configured one.**
  `crud_configs.config` is a `json` column: MySQL (and PostgreSQL's `jsonb`) re-orders the keys of a
  JSON object by length, so a `colsSelect` map such as `{"Aguardando pagamento": …, "Pronto": …}`
  came back shortest label first — in the form, the filters and the kanban board (PetPlace's store
  orders board showed "Entregue, Cancelado, Em separação…" instead of the flow). The order is now
  read from a list, in this precedence: `colsSelectOrder`, then `colsRendererBadges`, then
  `colsSelect` written as a list (`SelectOptions::ordered`, applied when the config loads). The config
  editor opens the options in that order and writes `colsSelectOrder` on save, as the Rust port does.

### Added

- `kanbanConfig.columns`: the board's own column order (a list of values; the rest follow).
- `colsSelectOrder` in the JSON schema (IDE completion), and `colsSelect` accepts a list there.
- Tests: `SelectOrderTest`.

---

## [1.69.2] - 2026-12-08

Found while porting a real app to the Rust package (laravel-rust-ptah) and comparing both sides.

### Security

- **The React/Vue listing sent a password column's stored hash in `cells.value`** (the `html` was
  already `••••••`). The `value` of a `colsTipo: password` cell is now `null`.

### Fixed

- **A text `colsSelect` (`"open:Aberto,closed:Fechado"`, or a bare list) crashed the listing**
  (`array_flip()` on a string) and gave the API form no options. It is read as the label => value map
  when the config loads (`SelectOptions::normalize`, the parser the CLI already used), as the Rust port
  reads it.
- @ptah-ui/kit (copy in `resources/js`): `PtahCrudModal` and `PtahConfirmDialog` are exported, and the
  Yes/No badges get their ring (`ring-1 ring-inset ring-*`) in apps whose Tailwind does not scan the
  server's HTML.
- Tests: `HubPortFeedbackApiTest`.

---

## [1.69.1] - 2026-12-07

### Security

- **`colsMetodoRaw: true` printed the record's value unescaped when the method did not run.** With a `colsMetodoCustom` that is not a `Class\method(...)` pattern, `resolveCustomMethod()` returned the raw value and `formatCell()` handed it to `{!! !!}` as trusted HTML — a stored value like `<script>` ran in the listing. `colsMetodoRaw` trusts the method's output only: when the method does not run (bad pattern, missing class or method, an exception) the cell is the value escaped, whatever `colsMetodoRaw` says.

### Fixed

- **A `colsMetodoCustom` whose class or method does not exist showed the value escaped twice** (`Tom & Jerry` → `Tom &amp;amp; Jerry` on screen): `resolveCustomMethod()` escaped it and `formatCell()` escaped it again. `resolveCustomMethod()` now returns `null` when the method did not run, and `formatCell()` escapes the value once. Same behaviour as the Rust port's `cell_method` ([laravel-rust-ptah](https://github.com/jonytonet/laravel-rust-ptah) 0.2.0), where the difference was found.
- Tests: `CrudRenderersTest::a_custom_method_that_does_not_exist_shows_the_value_escaped_once`, `raw_does_not_unescape_the_value_when_the_method_did_not_run`.

---

## [1.69.0] - 2026-12-04

### Added

- **The Livewire "Columns" menu is the React/Vue one.** The toolbar's menu had only "Show all" / "Hide all" and a checkbox per column, in the config's order; the columns could only be reordered by dragging the table header. It now has, like `PtahCrudColumnsMenu`: "Show all", "Hide all" and **"Reset layout"** on top (confirmed; every column visible, no saved order, no saved widths — what `POST {screen}/columns/reset` does), and each column with a **drag handle (⠿)**, its checkbox, its label and **↑/↓ buttons** (↑ disabled on the first, ↓ on the last, labelled "Move :label up/down"; after a move the focus stays on the button). The list follows the user's order. New public methods `moveColumn(string $field, int $to)` and `resetColumnLayout()`, and `columnMenu()` (`#[ServerOnly]`): the list the menu shows — every column but `id`, action columns, denied columns and the model's `$hidden` attributes. `GET {screen}/columns` now answers through it, so both stacks list the same columns in the same order.
- **Same preferences record.** Everything is saved where the HeadlessApi reads it (`column_order`, `columns`, `column_widths`): a move on the Livewire screen is the React/Vue menu's order and the other way round. A move keeps `id` and the hidden columns in their place (ptah-ui's `moveColumn()` rule); the header drag now keeps them too (see Fixed).
- The Columns button's accessible name carries the hidden count ("Columns (2 hidden)"), and the menu is a labelled group, `aria-busy` while saving.
- New keys `col_reset_layout`, `col_reset_confirm`, `col_move_up`, `col_move_down`, `col_drag_hint`, `col_hidden_count`, `col_none` (en and pt_BR, the texts of ptah-ui's `extrasWords`); CSS `.ptah-c-col_dd*` on tokens (light and dark).
- New tests: `LivewireColumnsMenuTest`.

### Changed

- **The hidden-columns badge counts what the menu offers.** `hiddenColumnsCount` no longer counts a `$hidden` model attribute or an action column (which the menu never lists), the same number the React/Vue badge shows.

### Fixed

- **Dragging a table header sent the hidden columns to the end.** The header knows only the columns on screen, and `reorderColumns()` saved that list as the whole order: a hidden column (and `id` when off screen) fell behind every other one, in the Livewire screen and in the React/Vue menu that reads the same record. The header drag now calls `reorderVisibleColumns()`, which puts the new order into the slots the visible columns hold and leaves the others where they were (the menu's `moveColumn()` rule). `reorderColumns()` is unchanged for callers that send the whole order.
- **The header's drag grip had fixed greys** (`text-gray-300` / `hover:text-gray-500`), outside the theme: it now uses `--ptah-text-muted` / `--ptah-text-secondary` (`th .ptah-drag-grip`), so it follows the tone and dark mode.
- Tests: `LivewireColumnsMenuTest::the_header_drag_keeps_the_hidden_column_and_id_in_their_place`.

---

## [1.68.0] - 2026-12-03

**Upgrade notes** (details below):

- **Exports follow the language.** A host on Laravel's default `APP_LOCALE=en` that exported Portuguese gets `Yes`/`No` and `1,253.08` now; set `APP_LOCALE=pt_BR` (or `PTAH_FORCE_LOCALE=true` + `PTAH_LOCALE=pt_BR`) to keep the old output, and check any script that reads the exported files.
- **The React/Vue front end is on npm as [`@ptah-ui/kit`](https://www.npmjs.com/package/@ptah-ui/kit) 0.1.0.** Nothing to do for a ptah PHP host: `ptah:install --stack=react|vue` keeps compiling `vendor/jonytonet/ptah/resources/js` through the `@ptah` alias. Only an app that installed the old local `@ptah/ui` by hand renames it (`@ptah/ui/…` → `@ptah-ui/kit/…`).
- **HeadlessApi:** each card of `GET {screen}/kanban` gains a `style` field (additive; a client that ignores it is unaffected).
- Released together with [laravel-rust-ptah](https://github.com/jonytonet/laravel-rust-ptah) 0.1.0, the Rust port (same JSON contract and CrudConfig).

### Added

- **The kanban cards are painted by `contitionStyles`.** The board's cards carried only a title and a subtitle, on the theme's surface, while the same record's row in the table and its card in the card view were painted by the screen's conditional styles. Each card now gets its row's style — the same `getRowStyle()` — with the same readable text colour (`Ptah\Support\RowStyle::readable()` in Blade, `rowStyle()` in React/Vue: a background without a `color` gets `#1e293b` or `#f8fafc` by luminance); the title and the subtitle follow the card's colour when it has one. The cards of a `locked` column (no longer dimmed, see the UI review below) and of "Other values" are painted as well.
- **HeadlessApi:** each card of `GET {screen}/kanban` carries `style` — the raw style or `null`, the same field `GET {screen}` sends for a row — and the React/Vue board paints it (`kanbanCardPaint()` in `core/crud/boards.ts`). Calendar events keep their shape.
- New regression tests in `CrudBoardsTest`, `BoardsApiTest`, `row-style.test.ts` and `boards.{react,vue}.test`.
- Same behaviour in the Rust port, [laravel-rust-ptah](https://github.com/jonytonet/laravel-rust-ptah) 0.1.0 (parity).
- Optional web font: `ptah.theme.font_url` (`PTAH_FONT_URL`, default `null`). When set, `forge-dashboard-layout` and `forge-auth` link the stylesheet; the host's CSS names the family. Nothing changes by default — ptah forces no font on a host and `ptah:install` writes none.

### Changed

- **The export and the dashboard follow the language.** A boolean is `Yes`/`No` in en (it was "Sim"/"Não" in any language) and numbers use the locale's separators (`1,253.08` in en, `1.253,08` in pt_BR) — XLSX/CSV, PDF (FPDF and dompdf) and the dashboard's number and percent widgets (`ExportCell::number()` / `ExportCell::bool()`). Money keeps its currency's convention (`R$ 1.253,08`). A new boolean column in the config editor starts with the translated Yes/No instead of a fixed "Yes"/"No". **Upgrade note:** the language is the app's (`APP_LOCALE`, or `PTAH_LOCALE` with `PTAH_FORCE_LOCALE=true`). An app left on Laravel's default `APP_LOCALE=en` that showed Portuguese exports now gets `Yes`/`No` and `1,253.08`; set `APP_LOCALE=pt_BR` to keep the old output, and check any spreadsheet or script that reads the exported files.

- **The React/Vue front end is published on npm as `@ptah-ui/kit`** (it was the local, never published `@ptah/ui`). Same subpaths: `@ptah-ui/kit/react`, `@ptah-ui/kit/vue`, `@ptah-ui/kit/core`, `@ptah-ui/kit/ui.css`; the npm package ships built ES modules with type declarations (React and Vue are optional peer dependencies). Its sources are still this package's `resources/js`. **Upgrade note:** nothing to do for a ptah PHP host — `ptah:install --stack=react|vue` never wrote `@ptah/ui`; it keeps compiling `vendor/jonytonet/ptah/resources/js` through the `@ptah` alias (`@ptah/react`, `@ptah/vue`, `@ptah/core`, `@ptah/ptah-ui.css`), unchanged. Only an app that installed the old `@ptah/ui` from a local checkout by hand renames the dependency and its imports (`@ptah/ui/…` → `@ptah-ui/kit/…`).

UI review (React/Vue of `@ptah-ui/kit`, the Livewire screens where they share the defect, and the Rust port — same CSS, same HTML):

- **Table header.** The column grip (drag to reorder) left the flow: it sits in the header cell's left padding, shows on hover and on keyboard focus, and the whole header stays draggable (`.pc-th-grip` absolute; `_table.blade.php` the same with Tailwind). The label follows the column's alignment — numbers right, `center` centred — and right-aligned cells use tabular figures. The fixed actions column has a deeper edge shadow (light and dark).
- **Row buttons** rest at 70% opacity instead of 35% (`.pc-row-btns`, `.ptah-row-btns`): they were under 3:1 until the row was hovered.
- **Form labels**: one style. The custom blocks (select, lookup, switch, masked, money…) no longer get an uppercase label beside the sentence-case one of a plain input (`.pc-fm .pc-label--caps` keeps only its spacing).
- **Calendar**: the title capitalises only its first letter ("Dezembro de 2026", not "Dezembro De 2026"; Livewire `first-letter:uppercase`); the ‹ › arrows became 16px chevrons, still labelled "Mês anterior" / "Próximo mês".
- **Kanban**: a card of a `locked` column is no longer dimmed (75% opacity took its text under 4.5:1); the lock icon and the sunken column say it.
- **Admin menu**: the search box and the "Novo Item" button are the CRUD toolbar's (`.pc-search-box` with the magnifier, `.pc-tbtn--primary` with the plus); the ÍCONE column draws each icon in its `.pa-menu-icon` tile; an inactive item mutes its content but not its toggle and buttons; the "Ativo" toggle is `#047857` in light mode (the success green was 2.5:1; dark keeps it).
- **AI chat**: tables in an answer are styled (borders, padding, muted header, horizontal scroll); the input shows the `--pc-ring` focus ring instead of the browser's black outline; the header buttons are 2rem targets with hover and `:focus-visible`.
- **Config editor**: one title, translated ("Configurar CRUD" / "Configure CRUD") instead of "CRUD Config" over "Configurar CRUD"; the edit buttons are the listing's blue pencil (SVG), not the orange ✏ emoji.
- **Filters**: "Limpar tudo" is neutral (muted, underlined, as the chips' clear) instead of red. (The "0,00" of a money filter is the placeholder, not an applied value.)
- **Profile**: the tab cards are at most 40rem wide.
- **Layout (React/Vue)**: with a logo image the brand name beside it is for screen readers only (`pc-sr-only`) and the image is decorative — the brand showed twice ("logo + name").
- **Dashboard**: a KPI value wraps between words (`overflow-wrap: break-word`), not in the middle of one.

Language audit (en / pt_BR) — every screen, PHP and the Rust port:

- **Text fixed in one language now comes from the translations.** 213 new `ptah::ui` keys (same set in `en` and `pt_BR`, the pt-BR text kept as it was). Blade: the Livewire config editor (`crud-config`: help, examples, placeholders — "Sintaxe:", "Dica:", "Regras importantes", "— Nenhuma —", the mask descriptions, `%campo%` → `%field%` in en), the permission guide (labels and the comments of the code samples), the 2FA e-mail (it was all Portuguese), `exports/pdf` ("Exportação -"), `forge-list` ("Nenhum item encontrado."), `forge-table` ("Buscar...", "Actions"), `forge-navbar` (Toggle sidebar / Expand / Collapse menu), `forge-breadcrumb`, `forge-auth` ("Todos os direitos reservados"), the auth pages and the profile (E-mail, the photo and QR code `alt`), companies, pages, roles, users, menu and AI model screens. `src/`: the toasts of the permission and company screens, the export errors (`ExportController`, `ExportAuthorizer`, `GenerateCrudExportJob`), the auth and menu API errors, the config editor's "Configuration saved successfully!" and duplicated-JOIN message, the "Dashboard" label of the menu.
- **React/Vue (`@ptah-ui/kit`):** the forge kit's "Loading"/"Metric"/"Breadcrumb"/"Pagination" and the empty table's "Nenhum registro encontrado.", the "E-mail" and QR `alt` of the profile, the AI model placeholder, ~45 placeholders of the config editor ("ex:", "Fornecedor", "/pedidos/%id%/detalhe"…), the permission guide's samples (an English version, `GUIDE_CODE_EN`) and the raw "HTTP 500"/"Error" messages, which fall back to the translated error.
- Tests: `UiTranslationKeysExistTest` also reads `resources/views` and checks that `en` and `pt_BR` have the same keys; `BladeHardcodedTextTest` (no visible text hard-coded in the package's views, with a justified exception list: `forge-demo`, brand names, technical tokens); `ScreenLanguageRenderTest` (screens, the 2FA e-mail and the PDF rendered in en and pt_BR carry no word of the other language); vitest `i18n-catalogs.test.ts` (each catalog has the same keys and placeholders in en and pt) and `i18n-literals.test.ts` (no visible literal outside the catalogs in `react/` and `vue/`). How to choose the language: [InstallationGuide.md — Language / locale](docs/InstallationGuide.md#language--locale).

### Fixed

- **A badge with a hex colour was unreadable.** `colsRendererBadges` with `"color": "#f59e0b"` drew the raw hex as the text: 1.83:1 on a light painted row, 2.15:1 on white. The badge is now `class="… pc-hexbadge" style="--pb:#f59e0b"` (`HasCrudRenderers::renderBadgeShape()`; the hex is still checked to be a bare colour, anything else falls back to the named palette) and `.pc-hexbadge` derives the ink — the hex mixed 45% with black, with white in dark mode, ≥ 4.5:1 for any hex — in `ptah-ui.css`, `ptah-components.css` and the print view. Same HTML in the Rust port.
- **A row painted by `contitionStyles` left the fixed actions cell and the checkboxes behind.** The sticky cell kept the theme's surface, and in dark mode the native checkboxes were black boxes on a light row. `rowStyle()` (React/Vue) and `RowStyle::readable()` (Blade) now also set `color-scheme` (light/dark by luminance), `--pc-sticky-bg` / `--pc-sticky-hover` (the row's background, which `.pc-sticky` and `.ptah-c-sticky_cell` read) and `--pc-hexbadge-ink`.
- **The action icons of a painted row were hard to see.** On a light row in dark mode edit / duplicate / delete kept the theme's colours: 1.4–1.6:1 (React and Vue) and 1.2–1.6:1 (Livewire); on a dark row in light mode 1.1:1. `rowStyle()` and `RowStyle::readable()` add `--pc-row-ink` (the rule's own text colour, or the one picked by luminance), and the action buttons of such a row (`.pc-act`, `.ptah-c-act_*`, the divider) take it — at rest, on hover (a tint of the ink instead of fading to 80%) and in the focus ring. Measured at rest, light row 5.3:1 and dark row 5.4:1 in both themes, on all four fronts (Livewire, React, Rust React, Rust Vue); the row's other text is unchanged.
- **A wide listing hid the column under the fixed actions cell without a hint.** At 1422px the 15 columns of a sales screen need 1615–1690px for 1107px of room, so "Priority" ran half under the actions column (header cut, its sort arrow hidden — the arrow was there, behind the column) and "Date" onward was out of sight. Scrolling stays (no reasonable compaction fits 15 columns), and the content now fades into the fixed cell while the table can still scroll right, and stops fading at the end of the scroll or when nothing overflows: a scroll-driven animation (`scroll-timeline` on `.pc-grid-wrap` / `.ptah-c-tbl_wrap`, a gradient `::before` on the sticky cells in the cell's own colour, hover and selection included). Browsers without scroll-driven animations keep the shadow as before.
- **A dashboard widget that failed showed the exception in English** ("Model "App\Nope" does not exist."). It shows the translated `dashboard_widget_error`; the detail goes to the log and, with `APP_DEBUG`, follows in parentheses (`DashboardService::compute()`).
- **Last contrast details (Livewire, React/Vue and the Rust port share the fix):**
  - The **delete** icon of a plain Livewire row was 2.62:1 (light) / 2.85:1 (dark) at the 70% rest opacity: raw `--color-danger`. `.ptah-c-act_del` (and a custom action with `data-color="danger"`) takes `--ptah-danger-strong` / `--ptah-danger-lite`, the pair `.pc-act--del` already used: 3.46:1 / 4.69:1 at rest, ≥ 3.9:1 on hover.
  - **Focus ring** of the row buttons: React/Vue drew `--pc-primary`, 2.33:1 on the dark page; every 2px ring of `ptah-ui.css` reads `--pc-accent-ink` now (the accent in light, its lite tint in dark). Livewire: edit / duplicate / restore / delete had only the browser's ring (3.41:1 on delete) and custom / "⋯" used raw `--ptah-primary` in dark; they get the 2px accent ring, `--ptah-primary-lite` in dark.
  - **Named colours in dark mode.** The colour renderer's code (`■ teal`, `<code class="text-gray-700">`) was 1.73:1 on the dark page and 1.03:1 on a dark painted row; the named badge palette (green … gray) of React/Vue was 1.3–3.5:1 on a painted row in dark mode and 4.47–4.9:1 for red/indigo on a plain one. The code and the dark badge text take the row's ink (`--pc-row-ink`), else the theme's secondary text / the -300 shade (≥ 4.5:1 on the plain, hovered and zebra row). `ptah-ui.css` also declares the light palette (the print view's values), which the Rust and Vue apps' Tailwind builds never had: their blue/indigo/pink/yellow badges were uncoloured. Livewire keeps its light chips (≥ 4.7:1 everywhere); the print view is light-only and already ≥ 4.5:1.
  - **`columns`-mode actions on a painted row** (`_row-action.blade.php`, `text-{colour}`) kept the Tailwind colour. They carry `ptah-c-act_inline` and follow `--pc-row-ink` (rest, hover, focus) like the fixed actions column: 1.5:1 → 9.58:1 on a dark painted row, 3.38:1 (danger) → 13.14:1 on a light one. On the plain row of the dark page `text-primary` was 2.66:1; it takes `--ptah-primary-lite` there (8.29:1).
  - Tests: `ContrastGuardTest` (delete at the rest opacity, the focus ring in both themes, the `columns` actions and the colour code), `css-tokens.test.ts` (every focus ring, the delete icon, the named palette in both themes); `css-neutral-baseline.json` regenerated.
- Tests: `SelectBadgeRegressionTest` (hex badge, and a "hex" that is not a colour), `RowStyleTest` / `CrudRowReadableTextTest` / `CrudBoardsTest` (the new declarations, the locked card without opacity), `DashboardWidgetsTest` (translated message, the log, debug), `ThemeFontUrlTest`, `css-tokens.test.ts` (grip out of the flow, hex-badge contrast for several hexes in light and dark, row buttons, menu toggle, calendar title, labels, kanban, row ink at rest/hover/focus, the fade), `row-style.test.ts` (`--pc-row-ink`), `PtahCssDistTest` (the row-ink rules and the scroll fade reach `dist/ptah.css`), the menu and config-editor tests. `tests/Fixtures/css-neutral-baseline.json` regenerated (it also catches up with the deeper sticky shadow and `--pc-sticky-bg` above).

## [1.67.7] - 2026-12-03

### Fixed

- **A total over a screen with JOINs was an SQL error.** `{"field": "id", "aggregate": "count"}` ran `count("id")` over `sales LEFT JOIN clients …`: "column reference id is ambiguous" on PostgreSQL (and on SQLite and MySQL), so the whole listing answered 500. A total of a JOIN column (`zone_name`, an alias) was no column at all. The total aggregates the column's `colsSource` now, and a column of the screen's table is qualified by it. The PDF's totals do the same.
- **The exported file held the stored values, not what the listing shows.** A relation column (`client_id` with `colsRelacao`/`colsRelacaoExibe`) went to the sheet and the PDF as the id (`2`), a nested one (`colsRelacaoNested`) empty, a select as its stored value (`paid` instead of "Pago") and a `date` column as `03/12/2026 00:00:00`. The export column carries the relation path and the select options now (`Ptah\Support\ExportCell`), the relations are eager loaded, and a `date` column is `d/m/Y` (`datetime` keeps `d/m/Y H:i:s`).
- **The exported file lost the listing's order.** The rows came back by the primary sort only when it was a column of the table — a group break (`groupBreak`), a sort by a relation or by a JOIN column, and the bulk export of a selection went out in another order. The ids already arrive in the listing's order; the file keeps it (sync and queued). The bulk export sorts the selection as the listing does, and its key is qualified (a bare `id` with a JOIN was ambiguous).
- **A text column of digits became a number in the sheet.** PhpSpreadsheet turned `01234567890` (a CPF, a phone, a zip code) into the number `1234567890`. A column that is not a `number` keeps its text; a number column still sums.
- **The PDF's title was the model's class name and its totals named the field.** The title is the screen's `displayName` ("Vendas", not "Sale"), a total is labelled with its column's `colsNomeLogico` ("Total", not "Total Cents"), and a `count` is a whole number (`29`, not `29,00`). The totals come from the screen's own config — its `configRoute`, then the model's global one — instead of whichever `crud_configs` row of the model came first.
- **A column the saved preferences never saw was missing from the column menu.** Loading the preferences replaced the config's columns with the saved map, so a column added to the config later — or one of another screen of the same model (`configRoute`), which shares `crud.{Model}` — could not be shown or hidden (`GET {screen}/columns` left it out and `PUT preferences` ignored it). The saved map is laid over the config's columns now.
- **React/Vue, dark mode: primary and danger text were unreadable.** The primary (`#1d4ed8`) as text on the dark surface was 2.2:1 — the selected tab, the flat buttons ("Salvar e criar outro", "Pré-visualizar formulário"), the sorted column's arrow, today in the calendar, the active menu group — and the danger red 3.9:1 (field errors, the required star, the delete actions, "Limpar tudo"; 3.8:1 on white too). Text takes the ink tokens now (`--pc-accent-ink`, new `--pc-danger-ink` and `--pf-ink`), which the dark theme lightens; borders and backgrounds keep the raw colour. The bell's counter is `#dc2626` (white on `#ef4444` was 3.8:1), and the dashboard's `primary` tone is `--ptah-primary-strong`, as the Livewire widgets. A new vitest forbids `color: var(--pc-primary|--pc-danger|--pf-c|--pl-primary)`.
- **React/Vue, dark mode: a row painted by `contitionStyles` was unreadable.** `background-color:#fef3c7` with no `color` left the theme's light text on the light row (1.3:1). `rowStyle()` gives such a row a text colour that reads on its background (`#1e293b` on a light one, `#f8fafc` on a dark one); a `color` the style sets is kept.
- **Livewire and the cards got the same text colour.** The Blade table row and card (and the React/Vue cards, which used the raw style) now go through the same rule: a background the style sets without a `color` gets `#1e293b` (light row) or `#f8fafc` (dark row), chosen by luminance; a `color` the style set, or a background it cannot read (`var(--x)`), stays as is. `Ptah\Support\RowStyle` mirrors `rowStyle()` of the React/Vue core.
- New regression tests in `ParityCampaignTwoApiTest`, `css-tokens.test.ts`, `row-style.test.ts`, `RowStyleTest` and `CrudRowReadableTextTest`.
- Found in the PHP × Rust parity campaign.

## [1.67.6] - 2026-12-03

### Fixed

- **A number filter broke the listing on PostgreSQL.** A value typed the Brazilian way (`4,5`) on a `number` column was inferred as text and compared raw (`discount > '4,5'`): PostgreSQL answered with an SQL error (a 500) and MySQL compared it as `4`. A `number` column is now always a number filter: `4,5` and `1.234,56` are read as decimals, and a value that is not a number matches no row. A keyed pair (`filters[x][from]=…&filters[x][to]=…`) was "Undefined array key 0"; any pair is read by position now. New helper `NumericFilterStrategy::number()`.
- **A date filter broke the listing on PostgreSQL.** The raw text reached the SQL: `date_ranges[ordered_at_start]=abc` was an SQL error, `01/11/2026` was read by Carbon as January 11, and a `LIKE` from the text panel of a `datetime` column ran `whereDate(…, 'LIKE', …)`, which PostgreSQL refuses. A date filter now takes `2026-11-01` (or the start of an instant) and the Brazilian `01/11/2026`; anything else matches no row, and an operator that is not a comparison is `=`. New helper `DateFilterStrategy::day()`.
- **`%` and `_` typed in the search were wildcards.** Searching `100%` listed every row, `a_b` matched `axb`, and "ends with `100%`" matched a value that only contained `100`. The search and the text filters (`LIKE`, starts/ends with and their negations, inside a relation too) now escape the typed text (`ESCAPE '!'`, the same in MySQL, PostgreSQL, SQLite and SQL Server). On PostgreSQL the column is cast to text before `LOWER()`, which does not exist for a timestamp or a number. New helper `Ptah\Support\LikePattern`.
- **A `whereHas` custom filter declared with a type ignored the relation.** `{"whereHas": "items", "colRelation": "qty", "aggregate": "sum", "type": "number"}` went to the numeric strategy, which compared `qty` on the screen's own table: no row matched. With `whereHas` the filter always runs inside the relation; the type still decides the input the panel draws.
- **An aggregate custom filter compared each related row alone.** `{"whereHas": "items", "colRelation": "qty", "aggregate": "sum", "operator": ">="}` grouped the subquery by the related model's own key, so "the items add up to 5" compared every line separately and a sale with lines of 3 and 4 never matched. The group is the relation's key to the parent now (`hasMany`/`hasOne`, `belongsToMany` pivot, `belongsTo` owner key), and a whole number binds as an integer (PDO sent the float as text, and SQLite never found `SUM(qty) >= '5'` true).
- **A custom filter's `type` was ignored by the panel.** The docs name `type` the key and `colsFilterType` the legacy alias, and the query reads both, but the Livewire filter panel, the headless `filters/meta` and `ptah:screen` read only the alias: a `"type": "number"` filter was drawn as a text input. All three read `type` first now (`FilterRule::typeOf()`).
- **A number field of the form saved text.** `2,50` typed in an unmasked `number` field was saved as is: on SQLite the `decimal` cast then threw `MathException` on every read, so the whole listing answered 500 until the row was fixed by hand; PostgreSQL and MySQL refused the INSERT with an SQL error. `1.234,56` is saved as `1234.56` now, and a value that is not a number is the field's `validation_numeric` error. A date the parser cannot read (`ontem`) is the field's `validation_date_invalid` error instead of the generic save error.
- **Rows with the same sort value changed order between pages.** Sorting by a column with repeated values (status, client) had no tie-break, so the database could return a row on page 1 and again on page 2 while another never showed. The key, ascending, is the last sort now.
- **A column that only shows a nested relation was offered for sorting.** A `colsRelacaoNested` column (`agent_zone` → `agent.zone.name`) had a `sortBy` in the schema and a sortable header, and sorting by it was `ORDER BY` a column the table does not have (an error on PostgreSQL). It is not sortable now unless it has `colsOrderBy`; asking for it falls back to the default order.
- **The `value` of every date cell was `null` in the headless listing.** A `date`/`datetime` cast hands a Carbon, which is not scalar. The value is `2026-11-30` for a `date` column and `2026-11-30T10:00:00` for the others now.
- **A board card titled `relation.column` read `#id`.** With the relation listed in `with`, `kanbanConfig`/`calendarConfig` `"title": "client.name"` now reads through it; without `with`, nothing changes.
- **Restoring a single record said nothing.** The delete, the bulk delete and the bulk restore show a toast; the single restore (the trash's button and the "undo" of a delete) now shows "Registro restaurado" (`ptah::ui.toast_restored`, en + pt_BR).
- **Deleting a record that does not exist answered 422 with no message.** `DELETE /ptah/api/crud/{screen}/{id}` for an id that does not exist or is out of the screen's scope answers `404` now, as `show` and `update` do.
- **Empty maps went out as `[]`.** The headless form's `labels` and `previews`, the save result's `errors` and the personal menu layer's `order` and `folders` (`GET /ptah/api/menu`) are `{}` when empty now, as when they have keys.
- **The menu screen showed the generic save error for an item removed while its modal was open.** `MenuList::save()` used `findOrFail()` inside its `try/catch (Throwable)`; it shows the `ptah::ui.menu_not_found` toast now and closes the modal.
- **React/Vue: the AI chat's title and the user's bubble were unreadable.** `--pc-on-primary` (the text over the primary colour) was defined for `.pc-root` but not for `.pf` and `.pl-shell`, so in the layout's chat the title, the header buttons and the user's messages were drawn in the body text colour over the primary background. Defined in both now; a new vitest requires it wherever `--pc-primary` is defined.
- New regression tests in `ParityCampaignApiTest`, `CrudDeletionTest`, `ModuleScreensToastFeedbackTest` and `css-tokens.test.ts`; `CrudApiTest` and `ExtrasApiTest` expect the `404` of a delete out of scope.
- Found in the PHP × Rust parity campaign.

## [1.67.5] - 2026-12-03

### Fixed

- **Three AI translation keys did not exist.** `ptah::ui.ai_widget_no_provider`, `ai_config_created` and `ai_config_updated` were used (the widget, `AiChatService`, `AiApiController`, the provider screen) but defined in neither `en` nor `pt_BR`, so the user read the raw key: a toast `ptah::ui.ai_config_created` after saving a provider, and `GET /ptah/api/admin/ai/chat/conversations` with no active provider answered `404` with the message `ptah::ui.ai_widget_no_provider`. The three keys exist now (en + pt_BR). A new test scans `src/` for every literal `ptah::ui.xxx` and requires it in both languages (a key built with a variable is ignored); it found no other missing key.
- **A failed first turn left an empty conversation in the history.** `AiChatService::prepareTurn()` created the `AiConversation` (and saved its title) before calling the provider, while `persistTurn()` only runs on success, so a provider error on the first message left an empty conversation in the history and the user's message was lost. A new conversation is only built in memory now and is saved, with its title and the first turn, by `persistTurn()`; a failed turn creates nothing, in `send()`, `stream()` (widget and headless SSE) and `runCommand()`. The title of an existing untitled conversation is saved with the turn as well.
- **The menu screen threw on an id that no longer exists.** `MenuList::toggleActive()` and `edit()` used `findOrFail()` without a catch, so a removed id raised `ModelNotFoundException` in Livewire. Both show the `ptah::ui.menu_not_found` toast now, as `delete()` does (`edit()` leaves the modal closed). The headless API keeps answering `404` for `show`, `update`, `toggle` and `destroy` — now through an explicit existence check in `MenuApiController`, since the Livewire component no longer throws.
- New regression tests in `UiTranslationKeysExistTest`, `AiFailedFirstTurnLeavesNoConversationTest` and `ModuleScreensToastFeedbackTest`.
- Found while porting ptah to Rust (`laravel-ptah`).

## [1.67.4] - 2026-12-02

### Fixed

- **`ptah:check` reported a false error on a custom filter over a relation.** `field_relation` / `colRelation` was validated as a relation path, but `FilterService` reads it as the COLUMN of the related model; the relation is `whereHas`. `{"field":"items_qty","whereHas":"items","field_relation":"qty","aggregate":"sum"}` on an `Order` with `items()` answered `relation "qty" is not a relationship on Order` while the screen worked. The check validates `whereHas` as the relation now; a filter without `whereHas` is checked as a column of the model, as it runs.
- **`ptah:screen` showed `via qty` for that filter and ignored `colRelation`.** It shows `via items.qty` (relation.column) now, reading `colRelation` before `field_relation` as the `FilterService` does; `whereHas` alone shows `via items`.
- **The menu screen showed the database error on save and delete.** `MenuList::save()` and `delete()` printed `$e->getMessage()` (`SQLSTATE…`, table, values) in the toast, and in `error` of `POST|PUT|DELETE /ptah/api/admin/menu`. Like the CRUD's save and delete, a `PDOException` shows `ptah::ui.crud_save_error_generic` / `crud_delete_error_generic` unless `app.debug`, and every failure goes to the log through `report()`; a validation or business message is still shown.
- **The menu screen's toasts were fixed text outside `ptah::ui`.** "Item … criado/atualizado", "Item ativado/desativado", "Item deleted." (English, on a Portuguese screen) and "Erro ao excluir" are `ptah::ui.menu_item_created`, `menu_item_updated`, `menu_item_activated`, `menu_item_deactivated`, `menu_item_deleted` and `menu_delete_error` now (en + pt_BR); the save error reuses `crud_save_error`.
- **`ptah:settings:install`, `ptah:attachments:install`, `ptah:history:install` and `ptah:field` could stamp two migrations with the same second.** Only `ptah:forge` had the strictly increasing counter (1.67.3); the others used `date('Y_m_d_His')`. The counter is `Ptah\Support\MigrationTimestamp::next()` now, shared by all of them; `ptah:forge` behaves as before.
- New regression tests in `CheckFilterRelationTest`, `MenuApiTest` and `MigrationTimestampTest`.
- Found while porting ptah to Rust (`laravel-ptah`).

## [1.67.3] - 2026-12-02

### Fixed

- **The `latest` dashboard widget left a date cell empty.** A `datetime`/`date` cast (and `created_at`) is a Carbon, which is not scalar, so the cell was `''`. A `DateTimeInterface` is shown as `d/m/Y H:i:s` now (the format the exports and the API displays already use); any other object with `__toString()` goes through its string.
- **The config editor did not match `-ies` plurals when resolving a JOIN.** `resolveJoinDefaults()` only knew "+s" and "-s", so `category.name` (or `x.category.name`) never became `categories.name`, and the same for `address` / `addresses`. It uses Laravel's `Str::plural()` / `Str::singular()` on top of the old rule now; what matched before still matches.
- **`ptah:config:relabel --all` renamed the action column's button to "Id".** The action column's `colsNomeFisico` is only a marker. Columns with `colsTipo: action` are skipped.
- **The `ptah:config` permissions wizard erased the section it found.** It replaced `permissions` with only the answers, dropping `permissionIdentifier` and the `show*Button` flags. It merges into the existing section now; an action left unanswered keeps its gate.
- **`ptah:config <Model> --no-interaction` never ended.** `confirm('Configure a column?')` returns its default (`true`) without a terminal and the column wizard returned `null` (empty field name), so the loop spun forever. It stops at the first `null` when the input is not interactive.
- **`ptah:config:import-all` stopped at the first invalid config.** A `ConfigValidationException` aborted the run halfway, leaving the rest unimported. The invalid file is listed as `refused`, the next ones are imported, and the command exits with `1` if any was refused (the valid ones stay imported).
- **`ptah:blueprint` could generate migrations out of FK order.** `ptah:forge` stamped `date('Y_m_d_His')`, so entities forged in the same second shared a stamp and were ordered by file name, not by foreign key. The stamp is strictly increasing within the process now (a repeated or older second advances one second past the last).
- **The menu screen's search was case-sensitive on PostgreSQL.** `like` is, there. It compares `LOWER(text)` with the lower-cased term now, on every database.
- **Deleting a menu item that does not exist showed Eloquent's "No query results for model [Ptah\Models\Menu] N".** The toast is `ptah::ui.menu_not_found` now. `DELETE /ptah/api/admin/menu/{id}` answers `404` for an id that is gone (it was a `422` carrying that text), as `show`, `update` and `toggle` already did.
- **The import's "file could not be read" showed the PhpSpreadsheet message.** Unless `app.debug`, the user reads `ptah::ui.import_unreadable_generic` and the exception goes to the log through `report()`.
- **A database error on delete showed its SQL to the user.** A refused delete (`crud_delete_refused`) printed `$e->getMessage()` — a foreign-key violation carries table and column names. Like the save, a `PDOException` shows `ptah::ui.crud_delete_error_generic` unless `app.debug`; a hook's, a `deleting` event's or the model's own message is still shown. The same for the `error` of a failed queued export (`ptah::ui.export_error_generic`), which the owner reads in the notification bell.
- **`calendarGoTo()` accepted years `0000` and `9999`.** It reads the same range as the month the server renders, `1900`–`2199`.
- New regression tests in `DashboardWidgetsTest`, `ConfigEditorJoinPluralTest`, `ConfigRelabelCommandTest`, `ConfigWizardFixesTest`, `ConfigBulkExportImportTest`, `ScaffoldCommandTest`, `MenuApiTest`, `ModuleScreensToastFeedbackTest`, `CrudImportTest`, `CrudDeleteGuardTest`, `GenerateCrudExportJobTest` and `CrudBoardsTest`.
- Found while porting ptah to Rust (`laravel-ptah`).

## [1.67.2] - 2026-12-02

### Fixed

- **The spreadsheet import's cell errors were hard-coded English.** "is not an option of", "is not yes/no for", "cannot resolve … (relation not configured)", "not found" and "matches more than one record" came out in English on a Portuguese screen and in the API's `errors`. They are `ptah::ui.import_not_option`, `import_not_yes_no`, `import_relation_unresolved`, `import_not_found` and `import_ambiguous` now (en + pt_BR).
- **A row the database refused showed raw SQL to the user in the import.** `runImport()` printed `$e->getMessage()` (`SQLSTATE…`, table, column, values) in the "Nothing was imported — line N was refused" banner, on the Livewire screen and in `POST /ptah/api/crud/{screen}/import/run`. It follows the form's save now: a database error shows `crud_save_error_generic` (unless `app.debug`) and the real error goes to the log through `report()`; a hook's own message is still shown.
- **The attachment upload 422 still named the engine's property.** The key was renamed to `files.0` but the text read "The attachment uploads.0 field…". The rules carry a translated attribute now (`ptah::ui.attachments_attribute`: "attachment" / "anexo"), on the Livewire screen and in the API.
- **A calendar month such as `2026-13` rolled over into January of the next year.** The month regex accepted any two digits and Carbon overflowed. Only a month `01`–`12` of a year `1900`–`2199` is read now; anything else falls back to the current month, as a malformed value already did (Livewire and `GET /ptah/api/crud/{screen}/calendar?month=`).
- New regression tests in `CrudImportTest`, `CrudAttachmentsTest`, `CrudBoardsTest`, `RecordsApiTest` and `BoardsApiTest`.
- Found while porting ptah to Rust (`laravel-ptah`).

## [1.67.1] - 2026-12-02

### Fixed

- **Saving the settings screen froze the inherited values into the company.** The form posts every field, and the screen (and `PUT /ptah/api/admin/settings`) wrote them all in the scope being saved: change only `invoice_due_days` for company 7 and `carrier` was stored for company 7 too, so a later change of the global `carrier` never reached it (`ptah_setting('carrier')` kept the old value, `source = company`). Now a key is written only if its value changed or the scope already had its own value.
  - Companies that already saved the form carry frozen copies: drop them with "Use the global value" on the screen (or `SettingsService::reset()`).
- **A CRUD-rule notification was lost when a field was long.** The dispatcher cut only `title`; a `type`, `category`, `icon` or `actionLabel` over its column, or a URL over 500 characters (e.g. `/x?%body%` with a long body), failed the INSERT on PostgreSQL/MySQL strict and the job only logged a warning. Each column is now cut to its migration width (20, 60, 60, 60); a URL over 500 characters is dropped, with a log warning, instead of being cut into a broken link.
- **`toRole()` without a company depended on the session's company.** `hasRole(…, null)` resolved the session, so in a web request (or a sync queue) with the session in company 3, a user holding any global role and `Finance` only in company 3 was notified by `ptah_notify_role('Finance', …)` meant for the global `Finance`. Without an explicit company only global bindings count now.
- **`NotificationService::tableExists()` memoized the "no" for the whole process.** A worker started before `migrate` discarded notifications until restarted. Only the "yes" is memoized now.
- **The notification rules of a screen were memoized forever.** Under Octane or a long worker an edited rule did not apply, and "no rules" stuck. Saving a CrudConfig (`CrudConfigService::forget()`) now bumps a generation in the cache store and every process drops its memo on its next dispatch. A direct edit of the `crud_configs` table is not seen until the memo is dropped (restart or cache clear).
- **`toRole()` and `toAll(onlyStaff: true)` ignored `ptah.modules.permissions`.** The docs say they return `0` with the module off, but only the table's existence was checked. They return `0` now.
- **The invalid `scope` message of the settings API was hard-coded English.** It is `ptah::ui.settings_scope_invalid` now (en + pt_BR).
- **`purgeRead()` never removed dismissed notifications that were never read**, which grew forever. It now also removes those dismissed (`dismissed_at`) before the window.

### Added

- **`php artisan ptah:notification-prune`**, parity with `laravel-ptah` (Rust): deletes read or dismissed notifications older than `--days` (default `ptah.notifications.retention_days`, 30) through `NotificationService::purgeRead()`. `--chunk`, `--dry-run`; `--days` below 1 is refused. Documented in `docs/Notifications.md` (Retention) and `docs/Commands.md`.
- New tests: `NotificationPruneCommandTest` and regressions in `SettingsTest`, `MenuApiTest`, `CrudNotificationDispatcherTest`, `NotificationServiceTest`.
- Found while porting ptah to Rust (`laravel-ptah`).

## [1.67.0] - 2026-12-02

### Changed

- **The menu now hides the items the signed-in user cannot open.** Until now it showed every item and the screen answered 403 when clicked. Ported from `laravel-ptah` (Rust), which already behaved this way. **This changes what users see**: a user whose role lacks `read` on a screen no longer finds its link.
  - **When:** only where the screens themselves enforce permissions — the `ptah` driver with `ptah.modules.permissions` on, or the `gate` driver (the same ability a BaseCrud screen checks, `ptah.permissions.gate_ability`). With the module off nothing changes. A guest sees the menu unchanged; a MASTER sees everything.
  - **How a link is tied to a permission:** (1) an explicit `permission` key on the item — `'reports'` (action `read`) or `'reports,update'`, the parameters of `ptah.can`; (2) the `ptah.can:key,action` and `ptah.master` middleware of the route the link's URL resolves to; (3) the `permissions.permissionIdentifier` of the CrudConfig whose `route` is the URL's path (`read`). A link tied to none of them, an external URL, `mailto:` and `#` **stay visible** — unknown is not forbidden. A group disappears only when it lost all of its children to the filter.
  - **Where:** one place, `MenuResolver::tree()`, so the Livewire sidebar, the React/Vue payload (`data-boot` and `GET /ptah/api/menu`), the jump box, the AI's `find_menu` and the personal menu agree (a favorite of a link the user can no longer open is dropped). The shared tree stays cached once and is filtered per user afterwards, so one user's menu never reaches another. The menu administration screen still lists everything.
  - **Cost:** one query for the CrudConfig rows of the menu's links and one route match per link, once per request; the permission map is the one the service already memoizes. If deciding fails (e.g. the permission tables are missing) the menu is shown whole and the error is reported.
  - **Keeping a link visible** for a host that wants it: the link is hidden only because its route (`ptah.can`/`ptah.master`) or its CrudConfig (`permissionIdentifier`) demands a permission the user lacks. Remove the lock, grant the permission, or — in the `config` driver — put a `permission` key on the item naming a key the user holds. Items of the `menus` table have no `permission` column (no migration was added); a screen on the global CrudConfig (route `''`) cannot be tied to its URL and stays visible.
- **Added:** `PermissionService::checkQuietly()` — `check()` without the audit row and the unknown-key warning, for callers that ask many questions to decide what to draw. The menu uses it, so it writes no audit rows.
- New tests: `MenuHidesForbiddenTest`.

## [1.66.2] - 2026-12-02

### Fixed

- **A click on a row of a screen generated by `ptah:forge` opened a 404.** The generator wrote `configLinkLinha` as `/{plural}/%id%`, but registers only the listing route (`/{entity}`), no record page. The generated config now leaves the row link empty; a host that adds a record page sets it in the editor (General → row link).
  - Screens generated before: clear the row link in the CrudConfig editor, or point it at a page that exists.
- **`DefaultAdminSeeder` created the binding `ptah:config:doctor` reports as a SECURITY ALERT.** It bound the admin to MASTER scoped to the default company; MASTER ignores `company_id`, so the scope only looked restrictive. The binding is now global (`company_id` null), and a scoped binding left by an older seed becomes the global one when the seeder runs again.
- Both found while porting ptah to Laravel for Rust (`laravel-ptah`), where the same defaults are now generated.

## [1.66.1] - 2026-12-02

### Fixed

- **A group-break subtotal used the column's sum whatever the totalizer asked.** With `{ "field": "id", "aggregate": "count" }` the subtotal of a group printed the sum of its ids (2 + 6 + 10… = 72 for a group of six rows); an `avg`, `min` or `max` printed the sum too.
  - Each subtotal now follows its totalizer's own aggregate (sum, count, avg, min, max), with the footer's rules: a NULL or empty value is ignored, and a count is never formatted as money.
  - Livewire (Tailwind and Bootstrap), React, Vue and the headless API (`breaks[].subtotals`), through one accumulator: `Ptah\Support\GroupSubtotal`.
  - New tests: `GroupSubtotalTest` and `CrudApiTest::each_break_subtotal_uses_its_totalizers_aggregate`.

### Documentation

- **"Grouping rows in the table"**, a section of its own in `docs/BaseCrud.md` (and in its table of contents): the two ways to group — `groupBreak` (every row under a group header, with subtotals and the grand total) and `groupBy` (one row per group with aggregates) — when to use each, an example, the editor fields, and what the print screen and the exports do. The README's BaseCrud line links to it.

## [1.66.0] - 2026-12-02

### Changed

- **The PDF export is now drawn by `setasign/fpdf` by default, and the look changes for every screen.** Reported from production: a ~1,200-page stock list could not be generated with dompdf, and FPDF produced it quickly.
  - **Why:** dompdf builds the whole HTML document and DOM in memory. Measured here (6 columns, queued export): 1,000 rows took ~290 MB and ~30 s, and 5,000 rows ran out of a 1 GB limit. FPDF draws each row as it reads it from the database, in chunks of 500: 20,000 rows (409 pages) took ~5 s and ~15 MB, and **59,000 rows (1,205 pages, 3.5 MB file) took ~25 s and ~40 MB**, in the synchronous download and in the queued job alike.
  - **What it shows** (same as the dompdf view): title, export date and record count, only the exported and authorised columns, cells formatted the same way (cents as currency, Sim/Não, long text cut), the header row on every page, "Page X of N", the screen's orientation and the totalizers box. The typography is Helvetica instead of DejaVu Sans and the table has no cell borders besides the row separators, so **the PDF looks different** from the previous version.
  - **Going back to the old PDF:** `PTAH_PDF_DRIVER=dompdf` in `.env` (config `ptah.export.pdf_driver`, values `fpdf` | `dompdf`; any other value is the default). A published `resources/views/vendor/ptah/exports/pdf.blade.php` is read only by the `dompdf` driver.
  - **Accents:** FPDF's built-in fonts are Windows-1252, so Portuguese and other Western European text prints correctly. Characters outside it (Cyrillic, Greek, CJK, emoji) are dropped or replaced by `?`; use the `dompdf` driver for those.
  - **Missing package:** with `fpdf` selected and `setasign/fpdf` not installed, the download fails with a translated message (`composer require setasign/fpdf`, or `PTAH_PDF_DRIVER=dompdf`) that is also logged; a queued export is marked *failed* with it.
  - **Deprecation:** `barryvdh/laravel-dompdf` stays in `require` in this version, so an app that calls it directly keeps working, but it is **deprecated** and a future version will stop requiring it. An app that uses dompdf itself should declare it in its own `composer.json`.
  - `setasign/fpdf` (`^1.9`) is now a `require`. A new `Ptah\Contracts\PdfRenderer` seam (`DompdfRenderer`, `FpdfRenderer`) is resolved from the config in both paths that render PDFs: `ExportController` and `GenerateCrudExportJob`.
- **Large queued PDFs are no longer cut at `exportConfig.maxRows`.** With the `fpdf` driver, the queued PDF follows `ptah.export.async_max_rows` (default `0`, unlimited), like the queued Excel, because it streams; the dompdf PDF keeps `maxRows`, since it builds everything in memory. The synchronous export is unchanged: it still stops at the screen's `exportConfig.maxRows` (a request has to finish), and so does anyone who runs `dompdf`. To get a thousand-page PDF, enable `exportConfig.asyncExport` with `pdf: true` (and an `asyncThreshold`) on the screen; the generator and the editor write `maxRows: 10000`, and changing it was not the safe way to lift the limit.
- **Integer ids of an export are inlined in the query** instead of bound one placeholder per id (`ExportIds`). A bound `whereIn` stops at the database's parameter limit (65,535 in MySQL, 2,100 in SQL Server), which a 60,000-row export is close to. Other keys (uuid) stay bound.

### Added

- **`ptah:upgrade-check` reports what the new default breaks in a host:**
  - a published `resources/views/vendor/ptah/exports/pdf.blade.php` while the driver is `fpdf` (the view is now ignored; set `PTAH_PDF_DRIVER=dompdf` or drop it);
  - app code that calls dompdf directly (`Barryvdh\DomPDF`, `Pdf::loadView`…) while its `composer.json` does not declare `barryvdh/laravel-dompdf`.
- Translations `export_page_of` and `export_pdf_fpdf_missing` (en and pt_BR).
- Config `export.pdf_driver` (`PTAH_PDF_DRIVER`), filled in a host that published `config/ptah.php` before it existed.

### Fixed

- **`ptah:upgrade-check` no longer reports keys the provider fills itself.** A host that published `config/ptah.php` before `export.pdf_driver`, `menu.personal`, `crud.form_draft` (and the other keys of `PtahServiceProvider::FILLED_NESTED_CONFIG`) existed was told to copy them, although the provider already fills them from the package defaults. The provider and the check now read the same list.

### Tests

- The tests that read what reaches the dompdf view (`ColumnPermissionExportTest`, `PdfExportLayoutTest`) now pin `ptah.export.pdf_driver` to `dompdf`, since the default changed.
- New `FpdfPdfDriverTest`, `UpgradeCheckCommandTest` cases.

## [1.65.4] - 2026-12-02

### Documentation

- **Docs and config comments that no longer matched the code.** Found by a full sweep of the package; each one was checked in the code.
  - `docs/HeadlessApi.md` listed import, kanban/calendar, history, attachments, form drafts, master/detail and advanced search as missing from the API. They all have endpoints; only the queued export is still Livewire-only.
  - `config/ptah.php`:
    - `notifications.broadcast` was called "reserved, not consumed yet", but it drives real-time delivery;
    - `notifications.retention_days` is the default window of `NotificationService::purgeRead()`. `docs/Notifications.md` said nothing read it;
    - the `company` block named `logo_path` and `address_fields` keys that do not exist (`logo_path` is a column);
    - `paths` pointed at the old `ptah:make` command instead of `ptah:forge`.
  - `README.md`:
    - `ptah:hooks` takes a class name (`ProductHooks`), not an entity;
    - the Installation Guide covers Laravel 11/12/13.
  - `docs/Commands.md` labelled removed commands with "V2.1/V2.2", a version scheme the package never had.
  - **Broken internal links:**
    - `MigrationGuide.md`, which does not exist, now points to the CHANGELOG and `ptah:upgrade-check`;
    - fixed anchors in README → InstallationGuide, BaseCrud (masks), Configuration (CLI command, lifecycle hooks), Modules (auth/menu configuration, e-mail OTP) and SearchDropdown.

## [1.65.3] - 2026-12-02

### Fixed

- **With SPA navigation on, the list stopped answering after opening a row and going Back.** Reported from production (PetPlace): after a click on a row and Back, no button of the list worked, not "clear filters", nothing. The sidebar still did.
  - **Cause:** since 1.59.1 a navigation makes the content of the page being left (`<main>`) inert, so a click there cannot be lost while the next page is on its way. Livewire stores the page being left for Back after that point, with the `inert` attribute. Back restored that copy. The code that lifts `inert` only knew the original element, not the restored copy.
  - **Fix:** the marked element also carries `data-ptah-leaving`, and every element with it is released when the navigation lands, the restored copy included.
  - Livewire with `PTAH_SPA_NAVIGATION=true` only. React and Vue do not use that lock.
  - **New Dusk tests in `SpaNavigationBrowserTest`:**
    - a row opened and Back, then "clear filters";
    - three trips to a record and back, then search, clear, sort, the filter panel and the row's Edit;
    - the same flow with SPA navigation off.

## [1.65.2] - 2026-12-01

### Fixed

- **Search and filters on a list sorted by a relation column.** Seen in production (PetPlace, Estoque de Produtos): sorted by Produto, a search for "masti" broke the screen with `SQLSTATE[23000]: 1052 Column 'is_active' in EXISTS subquery is ambiguous`.
  - **Cause:** sorting by a relation joins its table, while the search and the filters named the screen's own columns without a table (`LOWER(is_active) LIKE ...`). Any column both tables have broke the query: `name`, `is_active`, `status`, `created_at`.
  - **Fix:** a column of the screen's own table now always goes with its table (`product_stocks.is_active`). This covers the global search, the column filters with every operator, empty / not empty, the date ranges, the quick date filter, the group break and the sort.
  - **Left as they were:** a column from a joined table (`colsSource`), an already qualified name, and relation filters, which run inside their own `whereHas`. When the schema cannot be read, the name also stays as it was.
  - The same fix covers the config's `joins`, which had the same problem.
  - New `Ptah\Support\TableColumns`, which reads the table's columns once per request. New test `CrudAmbiguousColumnTest`.

## [1.65.1] - 2026-12-01

### Fixed

- **The personal menu's organize mode fits a deep menu with long labels.** Seen on a real ERP menu in Livewire:
  - A second-level label does not wrap, and it ran under the star and the grip, past the sidebar's edge. In the mode, every label now ends in "…" before the tools. React and Vue already did.
  - In a narrow sidebar the bar's **Concluir** was cut off. The bar's buttons now drop to their own line when the title does not leave room.
  - The footer arrow sat over the last menu item during the mode, where it does nothing. It now hides while organizing, in all three stacks. The **Concluir** button in the footer stays.
  - A new Dusk test, `with_long_labels_the_mode_fits_the_sidebar`, measures the label, the star and the bar.

## [1.65.0] - 2026-12-01

### Added

- **Each user organizes their own menu.** Livewire (Tailwind and Bootstrap), React and Vue. Off by default; turn it on with `PTAH_MENU_PERSONAL=true` in the project's `.env`. The switch also reaches a `config/ptah.php` published before it existed.
  - **Organize mode:** hold any sidebar item for half a second. A short click still navigates.
  - **Organize button:** the footer has a small arrow on its top border, above **Sair**. It shows the **Organizar menu** button, which stays hidden by default so the footer does not grow.
  - **Reordering:** in the mode, a grip drags an item among its siblings, and an item never leaves its group. With the keyboard it is Alt + ↑/↓.
  - **Favorites:** a star pins a link to Favorites at the top of the sidebar.
  - **Personal folders:** **+ Pasta** creates a folder inside Favorites. **Restaurar padrão** puts the shared menu back.
  - **Saved per user:** a layer in `user_preferences` (`menu.personal`) holds only the order, the favorites and the folders. It is checked against the menu the user sees:
    - an item that disappears is dropped;
    - an item the admin adds appears after the user's order;
    - the layer never shows an item the user cannot see.
  - **Cost:** one cached preference read per page. In React and Vue the organize-mode code is a separate chunk that loads only when the mode starts. In Livewire it comes inline with the sidebar and only runs when the mode starts.
  - **API:** new `PUT /ptah/menu/personal` route, `MenuResolver::personal()` and `Ptah\Support\PersonalMenu`. The React/Vue menu payload now carries `personal` (enabled, url, favorites, layer), and every node carries its `ptah_key`.

### Changed

- **The `RowActionsBrowserTest` focus checks wait for the focus instead of reading it after a fixed pause.** They were flaky under load. Opening the "⋯" menu is also retried up to three times: a Livewire response that lands right after the click redraws the table and takes the focus away. A real bug fails all three tries.

## [1.64.3] - 2026-12-01

### Fixed

- **In the BaseCrud form, every field follows the density.** forge-input already followed the profile's density, but the form's own fields stayed at 42px in every density. Those are the inline input (a masked value, a number), the searchdropdown and the select. In compacta and espacosa, fields side by side had different heights. They now use `--ptah-field-py` / `--ptah-field-fs` like forge-input, and keep one height in all three densities.
  - The fix is one CSS rule and covers every screen, Tailwind and Bootstrap. React and Vue already used the tokens.
  - A new Dusk test, `FormFieldDensityBrowserTest`, measures the fields side by side in each density.

## [1.64.2] - 2026-11-30

### Changed

- **The filter panel shows one block per filter, and a block lights up when it filters.** This is option D of the layout review and covers the modal and the accordion, in Livewire (Tailwind and Bootstrap), React and Vue.
  - The column's name is now the block's title, in semibold. It was a small grey caps line that blended into the fields.
  - The accordion keeps three filters per row.
  - A filtering block switches to the dialog's surface colour, with an accent border and an accent stripe on the left.
  - Each active block gets its own **clear** button. It empties the whole field: the value, its operator, a date's range and the label of a searchdropdown, along with the filters that depend on it.
  - The value select (forge-select) has the same height and font as the other controls. It was taller than them.
  - New Livewire methods: `filterFieldActive($field)` and `clearFilterField($field)`. React and Vue get the same two as helpers in `core/crud/filters.ts`.

## [1.64.1] - 2026-11-30

### Added

- **New operators in the BaseCrud filter panel**, in Livewire (Tailwind and Bootstrap), React and Vue:
  - **Text:**
    - **does not contain** (`NOT LIKE`): the search engine already supported it, but the panel did not offer it;
    - **does not start with** (`NOT_LIKE_START`) and **does not end with** (`NOT_LIKE_END`).
  - **Select: is / is not.** "Is not" excludes the chosen value. With several values (`colsFilterMultiple`) the operator reads as any of / none of.
  - **Number: between.** Two inputs, *from* and *to*, either one optional. On a money column in cents both are typed in reais. The chip reads `100 – 500`, `≥ 100` or `≤ 500`.
  - **Date: Filled — any / is empty / has a value.** It filters by the date column itself and turns its from/to range off while set.
- The operators API meta carries the new lists: `select` now offers `['=', '!=']`, `number` offers `BETWEEN`, and `text` offers the three new ones. See BaseCrud.md § The operators of the filter panel.

## [1.64.0] - 2026-11-30

### Added

- **The custom row actions sit in the fixed actions column** (`PTAH_CRUD_ROW_ACTIONS`, default `merged`), in Livewire (Tailwind and Bootstrap), React and Vue. Before, each custom action (`colsTipo: action`) was its own column in the middle of the table and scrolled away.
  - They now come before edit / duplicate / delete, with a thin divider, as the cards already showed them.
  - Each one is a 32×32 icon button named by its label.
  - Past 4 icons in the cell, or for an action without an icon, every custom action goes into a **"⋯" menu**. It works from the keyboard (arrows, Home/End, Enter/Space, Escape back to "⋯") and is drawn over the table.
  - `PTAH_CRUD_ROW_ACTIONS=columns` keeps the old layout. See BaseCrud.md § Row actions.
- **Fold the fixed actions column:** the column's header is now a button (in place of the "ACTIONS" title), and the **`a`** key does the same. The column folds to a narrow strip.
  - The choice is kept per user and screen.
  - The switch is instant: the server only stores it, without rendering again or reloading the rows.
  - The shortcut is listed under `?`.

### Fixed

- **Two-factor by e-mail: the code is now sent with the sign-in.** Before, nothing was sent until the user found "resend" on the code screen, and the screen did not say how the code would arrive.
  - At sign-in, an e-mail 2FA user receives the code, and the screen opens with "Code sent to …".
  - A mail failure does not block the sign-in: the screen says so and offers "resend".
  - The text depends on the method: e-mail or authenticator app.
  - **"Resend code via email" shows only to e-mail users.** An authenticator user who clicked it got an e-mail code that the screen then refused.
  - All stacks. The React/Vue API config now carries `two_factor_method` and, once, `two_factor_notice`.
- **Livewire: "Hide all columns" hid every custom action** in the table and the cards. Every action column is keyed `id`, so hiding the `id` column hid them all. The actions are now read from the config, not from the visible columns.
- **Single-letter shortcuts work with Caps Lock** (`f`, `v`, `r` did nothing).
- **Keyboard focus on a row's buttons:** they stayed at 35% opacity until the row was hovered (Livewire).

- **A dialog moved by just hovering over its header, after a drag (seen in React).** React delegates events, so the pointer capture landed on the app root instead of the header. The header's `pointerup` then never came, the drag never ended, and any later hover over the header kept moving the dialog. Pointer capture also proved unreliable on its own: a quick move off a short header stopped the drag.
  - While dragging, the window now follows the pointer and ends the drag on any release.
  - A move with no button held is never a drag.
  - This applies to React and Vue (`core/drag.ts`) and to Livewire, Tailwind and Bootstrap (`ptah::partials.drag-panel` / `drag-handle`).
  - Real-mouse browser tests cover forge-modal, the form and the filter dialog. A core test covers the release missed by delegation.

## [1.63.2] - 2026-11-27

The last differences between the stacks, after the 1.63.1 review.

### Added

- **Every dialog drags by its header, in every stack** (`PTAH_MODAL_DRAGGABLE`, config `ptah.crud.modal_draggable`, default `true`). A dragged dialog goes back to the centre on each opening.
  - **Livewire (Tailwind and Bootstrap):** `forge-modal` drags by default; until now only the form dialog asked for it. One modal can still pass `:draggable="false"`. The filter dialog and the shortcuts list drag too. The Alpine code lives in `ptah::partials.drag-panel` and `ptah::partials.drag-handle`.
  - **React and Vue:** the CRUD dialogs (history, attachments, import, filters, delete confirmation), the form, ForgeModal of the admin screens and the shortcuts list. The setting reaches them as `<html data-ptah-modal-drag>`, written by the layouts. The hooks are `react/drag.ts` and `vue/drag.ts`.
  - `false` turns it off everywhere. A published `config/ptah.php` without the key gets it from the package.
- **The React/Vue form dialog drags by its header**, as the Livewire one (`_modal-form`, forge-modal `draggable`) already did. The logic is framework-free, in `core/drag.ts`.
  - A press on a button or field of the header is not a drag.
  - The header never leaves the window.
  - The panel no longer clips (`overflow: hidden`). Once moved, its `translate` makes it the containing block of the floating lists, and a clip there would hide them again.

### Changed

- **The Livewire filter modal (`PTAH_CRUD_FILTER_PANEL=modal`) has the same shell as the React/Vue one.**
  - It is centred and uses forge-modal's header: title and ✕.
  - Only the body scrolls, and the footer holds a normal-size "Show results" button.
  - Inside the dialog the panel drops its own card (border, icon, title) and keeps the count and "Clear all".
  - The dialog is named by its title (`aria-labelledby`).
- **In the filter modal, one filter per row** (Livewire, React and Vue). Easier to read than the three-column grid; the dialog is narrower to match, 42rem instead of 56rem. The accordion keeps the grid.
- **Admin screens in React and Vue: classes instead of inline styles.** About 100 per stack became `pa-*` classes in `ptah-ui.css`, with the Livewire values in rem and with the tokens. Text of 10–12px is now .75rem.
  - The roles, users, access, company, menu, AI and crud-config screens are affected.
  - Only values computed at runtime stay inline: colours from the data, and the CSS that the user types for a preview.
- **React/Vue forge kit:**
  - ForgeAlert shows the icon of its colour (info, success, danger, warn), as forge-alert does.
  - ForgeEmpty shows the 64px circle with the icon.
  - ForgePageHeader's "back" is the 36px square of forge-page-header.
- **Admin toolbars:**
  - The ForgeButton ("+ New role") has the height of the search next to it.
  - A filter field (the role filter of the users screen) sits on the same row, with its label beside an 11rem control, as in Livewire.
- **The colour field (ForgeInput `type="color"`)** shows the swatch. It was squashed to a line.

### Fixed

- **React/Vue: Escape on a searchdropdown of the form, while its list was still loading, closed the whole form.** While the search was on its way the field did not handle the key, so it reached the form. Now the first Escape closes only the list and drops the pending search, as in Livewire.

## [1.63.1] - 2026-11-27

### Added

- **Show / hide password in React and Vue.** ForgeInput with `type="password"` shows the eye that the Livewire forge-input already had. It applies to login, reset, profile and 2FA. The labels are "Mostrar senha" / "Ocultar senha".

### Fixed

- **The open list of a select or searchdropdown no longer hides inside a modal.** It was `absolute` inside the modal body, which scrolls, so the body cut it and the options sat behind a scrollbar. This happened in the access modal of the permissions screen, the CRUD form and the filter modal. The list is now `fixed` under its field. It opens upwards when there is no room below, and follows scroll, resize and its own size.
  - Livewire: partial `ptah::partials.float` on forge-select, the form's select and searchdropdown, the filter searchdropdown and the search-dropdown component. The forge-modal panel no longer clips (`overflow-hidden`), since the `translate` of dragging makes it the containing block.
  - React/Vue: `core/float.ts` with `useFloating`, on ForgeSelect, the form lookup and the filter searchdropdown.
- **React/Vue forge kit and admin screens now use the Livewire scale.** A UX review and a frontend review found the CRUD matching across stacks, but the `pf-*` kit and the `pc-btn` / `pc-input` / `pc-toolbar` classes of the admin screens used their own fixed pixel sizes and ignored the density and font of /profile.
  - `.pf` reads the same tokens as the BaseCrud layer (`--ptah-control-*`, `--ptah-field-*`).
  - Button, field, select, switch, badge, card, stat card, alert, empty state, tabs, pagination and toast take the values of the forge-* Blade components.
  - ForgeModal:
    - takes the Livewire widths: sm 24rem, md 28rem, lg 32rem, xl 36rem, 2xl 42rem. xl was 960px;
    - is centred, and only its body scrolls;
    - keeps the focus inside;
    - closes with an icon and a translated label.
  - Button colours:
    - success and danger are AA;
    - light and dark follow the dark theme;
    - flat buttons are transparent at rest.
  - Admin screens:
    - the fields of the role and access dialogs were stuck together (`pa-section` was never defined);
    - the toolbar is separated from the table and the footer is loose;
    - edit and delete actions are coloured at rest;
    - the "New" button and the search have the same height.
  - The kit's fixed English labels (Close, Back, Select..., Previous page…) follow `<html lang>` (`core/forge-words.ts`).
  - Dead CSS removed: `pc-modal*`, `pc-filters`, `pc-bulk`, `pc-range`.
- **Livewire consistency:**
  - forge-input is `rounded-md` like select and textarea.
  - The textarea label is `text-xs`.
  - Module toolbars give the button and the search the control height. The sm button was 28px next to a 42px search.
  - The bulk confirmation no longer has a fixed `bg-white`.
  - A `text-[10px]` hint is now `text-xs`.

### Upgrading

Nothing to run. A host with a published copy of `ptah-ui.css` or of the forge-* views should republish them.

## [1.63.0] - 2026-11-26

### Added

- **A filter can take more than one value** (`colsFilterMultiple`, editor checkbox "Filtro aceita mais de um" / "Filter by more than one"). It applies to `select` and `searchdropdown` columns and is off by default.
  - **Searchdropdown:** each choice is added to the list, as a chip with its own ✕, instead of replacing the previous one. The last chip removed clears the filter, and its dependent filters with it.
  - **Select:** the options become toggle buttons (`aria-pressed`).
  - The listing filters with `IN`, or `NOT IN` when the operator is "diferente de" (`!=`). A nested relation column (`colsRelacao` with a dot) uses the same list through `whereHas`.
  - The toolbar chip shows every label, comma separated.
  - At most 100 values per filter. A column without the flag takes only the first value of a list, so a forged list never widens a single-value filter.
  - Livewire (Tailwind and Bootstrap), React and Vue. The filter meta of the API says `multiple`. The labels endpoint stores a `value => label` map for a multiple filter, and refuses a map for a single-value one.
  - CLI: modifier `filter_multiple` in `ptah:config --column`.
  - New Livewire methods: `removeFilterValue($field, $value)` and `toggleFilterValue($field, $value)`.

### Changed

Adjustments to the filter modal, found by opening it in PetPlace (Livewire) and in a React app.

- **The Livewire filter modal opens and closes in the browser**, without a round trip, as React and Vue already did. It took a server answer each time; now it opens in about 70 ms. The panel comes with the page, hidden. The accordion mode is unchanged.
- **The filter modal has a "Show results" ("Ver resultados") button in its footer** (`filters_show_results`). The ✕ alone felt odd as the way out, since the filters already apply as you type. This applies to Livewire, React and Vue.

### Fixed

- **Opening or closing the filters made the table flash its loading bar.** The table now ignores `toggleFilters`, and also the searches of a filter's searchdropdown, which do not change the rows.
- **After filtering, the toolbar dropped its labels and kept only the icons, even on a wide screen.** The redraw removed the class that the label measurement adds. The toolbar now measures again after each answer.
- **The filter modal no longer depends on the host rebuilding its CSS.** In a host whose CSS bundle predates 1.62.0, the dialog spread over the whole width and stuck to the top. Its width (56rem), height and top margin are now inline.
- **React/Vue:**
  - The filter dialog is as wide as the Livewire one (56rem, new modal size `4xl`).
  - The empty strip left by the panel's title is gone.
  - No focus ring appears around the whole dialog.

## [1.62.0] - 2026-11-26

### Added

- **Filters as a modal** (`PTAH_CRUD_FILTER_PANEL=modal`, config `ptah.crud.filter_panel`). The filter panel opens in a dialog over the screen instead of unfolding above the listing. It is the same panel: filters, date shortcuts, advanced search, saved filters and clear-all. Escape, the backdrop and the ✕ close it, and the focus stays inside. The default, `accordion`, is unchanged. It works in Livewire (Tailwind and Bootstrap), React and Vue; the API tells React/Vue through `features.filterModal`. A published `config/ptah.php` without the key gets it from the package.

### Fixed

- **A filter on a money column kept in cents now takes reais.** This applies to columns with `colsRenderer: money` and `colsRendererCents: true`. The filter compared what was typed straight with the stored cents: `2160` looked for R$ 21,60, and `2.160,00`, `1,50` and `R$ 1,50` did not even become a number.
  - The filter, the de/até range and the advanced search now read the amount in reais and compare cents.
  - `2.160,00`, `2160`, `2160.00` and `R$ 2.160,00` all find 216000; `1,50`, `1.50` and `R$ 1,50` find 150.
  - Rules: with a comma and a dot, the last one is the decimal mark. A lone comma is decimal. A dot followed by 1–2 digits is decimal, and groups of 3 are thousands. The cents are computed on the string, so 0,29 is 29.
  - Something that is not an amount drops the filter, instead of a LIKE on the column.
  - The filter input is text with a decimal keyboard, so it accepts the comma, in Livewire, React and Vue.
  - "Filter by this value" writes the value in reais, so it keeps finding the record and the chip shows reais.
  - Link filters `?f[...]` stay raw, in cents, for links built by code.
  - New helper: `Ptah\Support\MoneyInput::toCents()`.

### Upgrading

Nothing to run. To use the modal, set `PTAH_CRUD_FILTER_PANEL=modal` in `.env`.

## [1.61.1] - 2026-11-24

### Fixed

- **ptah could not be installed on PHP 8.5 or 8.6.** It required `maatwebsite/excel` ^3.1, which only works with `phpoffice/phpspreadsheet` 1.x, and 1.x declares `php <8.5.0`. Its `ezyang/htmlpurifier` stops at 8.5 too. ptah now accepts `maatwebsite/excel` ^3.1 or ^4.0, and Composer picks the series the host can run:
  - 4.x with `phpoffice/phpspreadsheet` 5.x, on PHP 8.3+ and Laravel 12/13. PhpSpreadsheet 5 no longer needs htmlpurifier, and nothing in the tree caps PHP 8.6.
  - 3.1 with PhpSpreadsheet 1.x, on Laravel 11 or PHP 8.2, as before.
- **xlsx import on maatwebsite/excel 4.** The import reader passed an anonymous object to `Excel::toArray()`, which 4.x types as `Concerns\Import`. It now implements `ToArray`, which exists in both series. Exports needed no change. Export and import tests pass on both series.

### Upgrading

- A host on PHP 8.5+ (or one that wants PhpSpreadsheet 5), on Laravel 12/13: run `composer update jonytonet/ptah maatwebsite/excel phpoffice/phpspreadsheet -W`.
- If the host requires `maatwebsite/excel` itself, widen that constraint to `^3.1|^4.0` as well.
- A host that calls PhpSpreadsheet or Laravel Excel directly should read their upgrade notes for 2.0–5.0 and 4.0.

## [1.61.0] - 2026-11-23

Usability pass on the BaseCrud screens, from a UX review of the form, the listing and the React/Vue stacks.

### Changed — form (Livewire, and React/Vue where noted)

- **Selects work from the keyboard.** The arrows move through the options, and the optional "empty" counts as one. Enter picks, Escape closes only the list, and the active option is announced to screen readers. Before, Enter only opened and closed the list. Moving the mouse picks the hovered option; a list that opens under a resting pointer no longer steals the keyboard choice.
- **The searchdropdown says what is happening.**
  - It shows "Searching…" while the answer is on its way, instead of the previous list.
  - A search without results shows "No results found." Before, the list did not open at all.
  - In React/Vue, a failed request says the search failed, instead of "No results".
  - Arrows and Enter work in the list.
  - Leaving the field without picking drops the typed text. It used to look chosen and was not.
  - An optional field has an ✕ that clears the choice.
- **Saving shows "Saving…"** and the buttons stay disabled until the answer arrives. Before, a second click on a slow network sent another save. In React/Vue, a save that takes more than 20 s gives the buttons back with a note.
- **After an error, the form takes you to it.** The first invalid field gets the focus and scrolls into view; a general error scrolls the banner into view. Livewire, React and Vue.
- **Ctrl+Enter (Cmd+Enter) saves.** It is listed in the keyboard shortcuts (`?`). Livewire, React and Vue.
- **The discard question works with Escape and Tab.** On Livewire, Escape used to close the question and reopen it in the same keystroke, and Tab could not reach its buttons. It now traps the focus, and opens on "Keep editing".
- **React/Vue modals keep the focus.** Tab stays inside the modal, and closing it gives the focus back to the button that opened it.
- **Draft.**
  - "Clear all" is now "Discard draft", sits on the left of the footer and asks first. It used to wipe the form in one click, right next to Cancel.
  - A restored draft shows a banner inside the modal, with "Discard draft" or "Revert to original", instead of a toast in the corner of the page.
- **Required fields.** A NOT NULL column without a DEFAULT shows the * too; validation still follows `colsRequired`. The subtitle reads "Fields with * are required" whenever there is one. Livewire, and the React/Vue schema.
- **Footer and labels.**
  - Attachments, History and the draft button are a group on the left.
  - The footer wraps on a phone.
  - Every label of the form has the same style.
  - Select and searchdropdown labels are tied to their control.
  - "Save Changes" is now "Save changes", and "Create" is now "Save", to match "Save and create another". The labels are the same in React/Vue.
- **Fix:** clicking "New" right after closing the form could close the new one, because the answer of the close arrived after the click. `prepareCreate()` now sets `showModal` too.

### Changed — listing

- **The delete question tells the truth.** When the model has SoftDeletes, it says the record goes to the deleted list and can be undone. Before, it said "This action cannot be undone" right before a toast offered Undo. The bulk delete says the same.
- **Undo lasts longer.** The Undo toast stays 10 s (it was 6), an error stays 7 s, and hovering or focusing a toast pauses it. The delete toast is a success, no longer a warning. Livewire, React and Vue.
- **The filter chips say the list is filtered.**
  - A "Filters applied:" label leads the chips, and "Clear all" appears when there are two or more.
  - A chip shows the option or record name: "Situação: Fechado", not "closed"; "Categoria: Vacinação", not "8".
  - Each ✕ is named "Remove filter X".
  - In React/Vue, the label and "Clear all" are new; they already showed names.
- **Select all results.** After ticking the header checkbox, the bulk bar offers "Select all N results": every page, same filters, up to 1,000.
- **Board.** A card's select starts on a disabled "Move to…" and lists only the other columns. The card in "Closed" used to show "Move to: Closed". "Other values" is now "No valid value". Livewire, React and Vue.
- **Calendar.** An empty month says so and offers "Go to <month>", the closest month with records (`calendarGoTo()`; the calendar API returns `empty` and `nearest`). Livewire, React and Vue.
- **Toolbar.**
  - "Filters" keeps its label at every width.
  - The density button has a rows icon instead of the loose characters ◈ ≡ ☰ ⊟.
  - An active toolbar button shows the keyboard focus ring.
- **Filter panel.** The date shortcuts name the column they apply to: "Date shortcuts (Created at)".
- **Cards.** The sort select has a visible "Sort by:" label. Livewire, React and Vue.
- **React/Vue, dark theme.**
  - "Save and create another" now passes AA contrast.
  - The native select and date picker of the form open dark.
  - The toast ✕ and the modal buttons have a visible focus.

### Upgrading

- Nothing to run.
- A host that published `lang/vendor/ptah/*/ui.php` keeps its own wording of the changed keys: `btn_create`, `btn_save_changes`, `btn_form_draft_clear`, `kanban_other`.
- A host that overrides `_modal-form.blade.php` or `_toolbar.blade.php` should compare them with the package's.

## [1.60.5] - 2026-11-23

Found by driving the BaseCrud forms in a browser, in the Livewire, Bootstrap, React and Vue stacks.

### Fixed

- **The edit form showed the wrong name in a searchdropdown.** In model mode without `colsRelacao` (what the config editor writes by default), nothing filled the label of the record being edited. The field then opened blank, or with the label of the record edited before. Those labels were also saved in the user's preferences and came back on the next page load. In PetPlace, ticket #1 showed the agent "Diego Fontes" over Ana Ribeiro's id. The label is now read from `colsSDModel` for the record's own value, the previous form's label is dropped, and form labels are no longer saved in preferences. An old preference row that carries them is ignored. Duplicate and the restored draft get the right label too.
- **Date fields opened blank in the edit form.** A `date`/`datetime` cast reached `<input type="date">` as ISO-8601 in UTC (`2026-03-15T00:00:00.000000Z`), which the input rejects. `date`, `datetime` and `time` fields now open in the format the native input reads, in the app's timezone. Saving untouched keeps the value.
- **A NOT NULL column the screen does not mark as required showed raw SQL.** With `APP_DEBUG` on, saving without it showed the SQL error. With it off, the person got "could not save" and no hint of which field was missing. The error now goes to that field ("O campo X é obrigatório."), on SQLite, MySQL and PostgreSQL. This applies to the React/Vue API too.
- **The filter panel's searchdropdown** kept the typed text next to the chosen chip, and its `x-data` changed on every render. That is the same cause as the form's loop fixed in 1.60.3. It is now static and the text clears on pick.
- **Typing a hex colour mangled it.** Typing `#3366cc` in a `color` field saved `#333366`. Each keystroke came back through the field's own watcher and was normalised, and `#336` is a valid short hex. The field now ignores its own echo. Leaving the field still expands `#abc` to `#aabbcc`. React and Vue were not affected.
- **pt_BR required message**: "Categoria é obrigatório." is now "O campo Categoria é obrigatório.", which works for any gender and matches Laravel's own message.

### Upgrading

Nothing to run. A host that published `lang/vendor/ptah/pt_BR/ui.php` keeps its own `validation_required` wording.

## [1.60.4] - 2026-11-22

### Fixed

- **`PTAH_CRUD_FORM_DRAFT=true` did nothing in a host with a published `config/ptah.php`** (yelll). `mergeConfigFrom` is shallow, so a `crud` block published before 1.60.3 replaced the package's and `crud.form_draft` never existed there. The provider now fills that key from the package default, as it already did for `forge.spa_navigation`; the host's own `crud` keys are untouched.

### Upgrading

Nothing to run. If you added `'form_draft'` to your published `config/ptah.php` by hand as a workaround, it keeps working.

## [1.60.3] - 2026-11-22

### Fixed

- **A chosen searchdropdown can be searched again.** After picking an item,
  erasing it and typing to look for another put the chosen item back in the
  field at every answer of the server, so nothing could be searched any more.
  The field's Alpine state was written from the render (`x-data` held the
  label and the open flag); each answer that changed them changed the
  attribute, and Livewire's morph restarted the field with the old label. The
  state now starts from `$wire`, and only a real change of the label touches
  the field.
- **Erasing a chosen searchdropdown's text clears the choice.** The field went
  blank while the form kept the old id, so saving stored the item just erased.
  Now the value, the label and the dependent dropdowns are cleared. Leaving the
  field with search text and no new pick shows the chosen item again.

### Added

- **`ptah.crud.form_draft` (`PTAH_CRUD_FORM_DRAFT`)**: the form draft for
  every screen that does not set `formDraft.enabled`. Default `false`, as
  before. A screen's own key always wins, and saving in the editor writes it
  only when the box differs from the host default. With the draft on, closing
  the modal keeps what was typed instead of asking "discard changes?".
- **The BaseCrud form modal can be dragged by its header.** `<x-forge-modal
  draggable>` enables it on any modal; the position survives the component's
  answers and resets when the modal opens again.
- **Clicking the filter panel's header closes it**, like the Filters button of
  the toolbar ("Clear all" in the header still only clears).

### Upgrading

- Nothing to run. To turn the draft on everywhere, set
  `PTAH_CRUD_FORM_DRAFT=true`. Republishing `ptah-assets` clears the
  `ptah:upgrade-check` notice (the compiled CSS gained `cursor-move`).

## [1.60.2] - 2026-11-22

### Fixed

- **Filling in the form no longer makes the table behind it flash.** The
  loading bar above the BaseCrud table and the dimmed table (and the cards)
  had no `wire:target`, so they lit up on every request of the component: with
  the form open, each focus on a searchdropdown and each select chosen showed
  the table loading behind the modal. They now ignore the requests that only
  concern the form and its modals (`formData`, the searchdropdown calls,
  opening/closing the form, draft, attachments, history, import); search,
  filters, paging, sorting, saving and deleting light them up as before. The
  list only names the actions the screen offers, so a method name in the HTML
  never suggests a button a permission removed.
- **Focusing a searchdropdown whose options are already loaded no longer goes
  to the server.** The server already returned early in that case, but the
  round trip still re-rendered the whole component — the table query included.

### Upgrading

- Nothing to run. The compiled `ptah.css` only changed its source hash;
  republishing `ptah-assets` clears the `ptah:upgrade-check` notice.

## [1.60.1] - 2026-11-21

### Fixed

- **A form select no longer keeps the screen sending requests.** With the
  BaseCrud "New" form open and a few selects chosen, the component sent an
  empty request every second, forever, and the chosen values changed on their
  own. The select sent back to the server the value the server's own answer had
  just brought; each answer caused the next request. It now sends only what the
  person chose. Found porting a large ERP to ptah; reproduced in ptah's own
  layout, with or without SPA navigation.
- **A select chosen while another request is in flight keeps its value.** The
  "New" form's `formData` went to the browser as an empty JSON array, and
  Livewire then replaced the whole object with the next answer instead of
  merging field by field — so a value picked during a searchdropdown pick (or
  any slow action) was wiped. The form now opens with one key per field.
  Fields nobody filled in are left out of the INSERT, so the column's DEFAULT
  still applies, as before.
- **The sidebar draws every level of the menu.** The database menu already
  nested up to `ptah.menu.max_depth` levels (4), and the sidebar search and
  the assistant's `find_menu` showed paths such as "Fiscal > Cadastro >
  Ncms", but the sidebar drew only two levels: a subgroup became a link to `#`
  and everything under it disappeared. A subgroup now opens and closes like a
  group; the whole path to the current page comes open; from the third level
  a long label is truncated, with the full text in its tooltip. A menu with two
  levels renders the same HTML as before.
- **SPA navigation keeps subgroups apart.** The open/closed state of a group
  is kept by its path ("Fiscal/Cadastro") rather than its label, so opening
  "Cadastro" under one group no longer opens a "Cadastro" under another.
- **Menu admin: the parent list shows the path and refuses a cycle.** Groups
  are listed as "Fiscal > Cadastro" instead of a bare, possibly repeated,
  label; when editing, the item itself and everything below it are not
  offered, and a request naming one is refused (choosing one made the whole
  branch vanish from the menu). The same list feeds the React and Vue menu
  admin.

### Upgrading

- Nothing to run: no migration, and the Bootstrap stylesheet has the same
  rules (`ptah:upgrade-check` may still report it as stale; republishing with
  `vendor:publish --tag=ptah-assets --force` clears the notice).
- A project that copied `forge-sidebar.blade.php` or `_modal-form.blade.php`
  into `resources/views/vendor/ptah` to work around these defects can delete
  the copy.

---

## [1.60.0] - 2026-11-20

### Added

- **Bootstrap projects: `ptah:install --css=bootstrap`** (`PTAH_CSS`,
  `ptah.css.framework`). A project on Bootstrap 5.3 uses ptah without
  installing Tailwind: the installer leaves `app.css`, `vite.config.js` and
  `package.json` alone and publishes a pre-compiled stylesheet,
  `public/vendor/ptah/ptah.css` (tag `ptah-assets`), which every ptah layout
  links before the project's own CSS (a project rule overriding a ptah token
  wins by source order, as in a Tailwind project). The whole Livewire front is covered —
  layout (sidebar, navbar, bell, company switcher, assistant, toasts), BaseCrud
  in every view, the config editor, administration screens, login/profile,
  error pages, the `<x-forge-*>` kit and the screens `ptah:forge` generates —
  with the same look as in a Tailwind project (identical pixels in ptah's
  layout apart from the stacking order, measured in Chrome).
  The stylesheet only applies inside ptah's own markup (CSS `@scope`), and
  neutralises Bootstrap's reboot and `!important` utilities there; the
  project's Bootstrap markup keeps Bootstrap's meaning everywhere else —
  including in the layout's slot and in the slots of an `<x-forge-*>` written
  in the project's views. ptah's modals, menus and toasts sit above
  Bootstrap's fixed navbar and modal. See [docs/Css.md](docs/Css.md).
- **`<x-ptah-assets />` / `@ptahAssets`**: a BaseCrud (or any ptah screen)
  inside a layout of the project's own. It brings what only ptah's layout gave
  a screen: the stylesheet (Bootstrap mode), the icon fonts, the brand colours,
  the dark/light boot and the toast host. In a Bootstrap layout the screen
  follows the project's theme — `--bs-primary`, the body/border/secondary
  colours, font and radius, and `data-bs-theme="dark"` — unless `PTAH_COLOR_*`
  or the project's own `:root { --ptah-… }` say otherwise.
- `npm run build:css` builds `resources/dist/ptah.css` from the package's
  views, stubs and renderers (Tailwind 4.3.5, Bootstrap 5.3.9 pinned as
  devDependencies); `PtahCssDistTest` fails when a source changed without the
  rebuild.

### Changed

- **The `ptah-assets` publish tag now publishes only
  `public/vendor/ptah/ptah.css`.** The Forge CSS sources it used to copy to
  `resources/css/vendor/ptah/` moved to the new tag `ptah-css-sources`
  (`php artisan vendor:publish --tag=ptah-css-sources`).
- Bootstrap mode, after review: one z-index lift (+1000) keeps Tailwind's
  order among ptah's layers (the busy veil stays under the navbar); the
  stylesheet link is versioned by the PUBLISHED file and a stale copy is
  logged; `dark:` answers only `:root[data-bs-theme=dark]`; nothing of
  ptah.css reaches the host page (`html` rules only on ptah's layouts, the
  reduced-motion reset scoped, the build refuses leaks); Bootstrap's smooth
  scroll is off on ptah's layouts; classes a custom Bootstrap build adds to the
  spacing/gap/radius/shadow/opacity/z-index families are neutralised too; the
  Blade compile step acts only in bootstrap mode, skips `@verbatim` and
  comments and only marks the package's `<x-forge-*>`; a host subclass of a
  Livewire component rendering its own view gets no scope; the pagination
  view and the dashboard widgets open their own scope when a host renders
  them; inline border colours moved to utilities (they were lost under
  Bootstrap's `.border !important`), guarded by
  `BootstrapImportantInlineStyleTest`; `ptah:upgrade-check` also lists
  published components, generated page headers and published translations
  that predate the mode; a `console.warn` in browsers without CSS `@scope`.
- The dashboard widget tone `primary` uses `--ptah-primary-strong` (AA on the
  dark surface) and `<x-forge-tab>` shows a focus ring to the keyboard.

## [1.59.2] - 2026-11-20

Reported by a production host (PetPlace) on 1.59.1.

### Fixed

- **The assistant's chat jumped back to its first message.** With the Livewire
  single-page navigation the chat stays open across screens, but Livewire takes
  a persisted block (`@persist`: the chat, the toasts) out of the document for
  the swap and puts it back, and an element out of the document forgets its
  scroll and its focus. The layout now notes them before the swap and gives
  them back; a half-typed message keeps the caret too. In every stack (Livewire,
  React, Vue) the chat also notes where the reader is in the list (this tab,
  `sessionStorage` `ptah:ai:scroll`, per conversation): reopening it or
  reloading the page puts the list there, at the end stays at the end, and
  sending a message goes to the end. A reload also reopens the conversation
  the person was reading (picked from the history), not the latest one
  (`ptah:ai:conversation`).
- **A switch on "New" ignored the column's DEFAULT.** A `boolean` NOT NULL
  column is a switch, and without `colsDefaultValue` it opened off and saved 0
  even on a `DEFAULT 1` column — a new category was born inactive and left
  every list filtered by `is_active = 1`. The column's own default now sets
  the switch on "New" (Livewire, and the blank form React and Vue receive); a
  declared `colsDefaultValue` still wins.
- **An emptied money field saved 0 where empty means "not informed".** With
  `colsMask: "money_brl"` + `colsMaskTransform: "money_to_float"` (and the
  `decimal` store rule) an empty value became `0.0`, and the input opened and
  cleared to `R$ 0,00` — even a record opened and saved untouched. On a
  "free delivery above" field that turned "never" into "always"; on a coupon's
  "max discount", into no discount. Now an emptied masked field on a
  **nullable** column saves `null` without going through the mask, and the
  money input stays empty (placeholder `R$ 0,00`) — in the Livewire modal and
  in the React and Vue forms (`emptyNull` in the form schema). A NOT NULL column
  keeps the old behaviour.

### Added

- **`colsMaskEmpty`** (`null` | `zero`; CLI `mask_empty=`): decides, field by
  field, what an emptied masked field saves, whatever the column.

### Docs

- `decimal` has no typing pattern: the form shows the plain input and the
  comma is read on save. Said in the masks section of BaseCrud.md.

### Upgrading

Review masked money fields on **nullable** columns: an emptied value now saves
`null` instead of `0`. To keep zero on a field, set `colsMaskEmpty: "zero"`.

## [1.59.1] - 2026-11-19

Reported by a production host (Livewire 4.4.8) after turning
`PTAH_SPA_NAVIGATION` on.

### Fixed

- **Livewire single-page navigation: a click on the page being left threw
  Alpine errors and its modal never opened.** While the next page is on its
  way, the page being left stays on screen — and was still clickable. A click
  there (the row's *Edit*, after choosing a menu item) started a request whose
  answer arrived after the swap, and Livewire morphed a component that had
  already left the document: `Illegal invocation` (`open` resolving to
  `window.open`), `moreOpen is not defined`, `_showShortcuts is not defined`,
  `_confirmDiscard is not defined` — and the modal did not open on the new
  page. Now the content of the page being left (`<main>`) is inert from the
  start of a navigation until the next page is in, and on the swap the
  Livewire messages still pending for its components are cancelled
  (`Livewire.interceptMessage`); the ones of persisted components (assistant,
  toasts) are kept.
- **Back/forward left Alpine effects without their element.** 1.59.0 removed
  the copies rendered by `x-for`/`x-if` before Livewire's snapshot, but did
  not release their effects. The layout now runs the same teardown Livewire
  runs on a link navigation (`Alpine.destroyTree`, skipping persisted blocks
  and teleport targets).
- **The docs named only Livewire 4.3.1** for the prefetch defect behind "do
  not use `wire:navigate` in this layout". It is still in 4.4.8, and the docs
  now say so. The package's suite runs on Livewire 4.4.8.

### Added

- **`ptah:spa-audit`** — before turning the navigation on: lists, with
  file:line, what in the project's `resources/views` and `resources/js`
  assumes a document load (`DOMContentLoaded`, `window.onload`,
  `wire:navigate`, a library's `startOnLoad`, `window`/`document` listeners
  and `setInterval` inside views). `--path`, `--strict`, `--json`. Each line
  is a place to look at, not a proven defect.
- **`ptah.full-load` route middleware** — marks a screen with a layout of its
  own (point of sale, TV panel) where its route is declared: the layout's
  links to it are printed without the navigate attribute, so it is one
  request instead of a fetch followed by a reload. `spa_navigation_except`
  keeps working.
- **`navigate` on `<x-forge-button href>`** — applies the rule of
  `@ptahNavigate` (which cannot be written inside a component tag) to the
  button's link.
- **`ptah:upgrade-check` says when `composer.json` pins an exact version**
  (`"jonytonet/ptah": "1.58.6"`): `composer update jonytonet/ptah` then runs
  clean and stays on that version. Informational.

### Upgrading

`composer update jonytonet/ptah`. If your `composer.json` has an exact
version, that command does not move it: `composer require
jonytonet/ptah:^1.59`, or edit the version. Nothing to migrate.

## [1.59.0] - 2026-11-19

### Added

- **Headless CRUD API** — the BaseCrud over JSON, for a React, Vue or any
  other client. Opt-in (`PTAH_CRUD_API=true`); nothing changes for a project that
  does not turn it on. It is the same engine as the Livewire screen
  (`Ptah\Crud\CrudRuntime` runs the BaseCrud without Livewire), so the query,
  the form, the hooks and every guard are the same code — no second
  implementation to keep in step.
  - Screens are registered on the server
    (`Ptah\Crud\CrudScreen::register('products', Product::class)`, with
    `lockedFilters`, `scope`, `whereHas`, `configRoute`, `authorize`): the
    client never names a model and holds no state to lock.
  - First increment: schema, listing (page, sort, search, filters, date
    ranges, trash, totals), show, create, update, delete, restore.
    Searchdropdown lookups, uploads, bulk and row actions, export and import
    come next.
  - Nothing of the Livewire screen's memory is lost: `?restore=1` reopens
    where the user left (search, filters, sort, page) and `?remember=1` saves
    it; column visibility, order and widths, density, view mode and named
    filters have their own endpoints. It is the same preferences record, so
    a user finds the same screen in Livewire and through the API.
  - Config key `ptah.crud_api` (`ptah.api` belongs to the REST API that
    `ptah:forge --api` generates).
- **A choice of stack: Livewire, React or Vue.**
  `php artisan ptah:install --stack=react|vue` (Livewire stays the default and
  nothing changes for it). The back end — models, services, screen configs,
  permissions, hooks, `ptah:config`, `ptah:check`, MCP — is the same in all
  three; what changes is what draws the screen.
  - `resources/js/react` and `resources/js/vue`: `<PtahCrud screen="…">`
    (listing, search, filters, sort, pages, totals, form with every field
    type, masks, searchdropdown, delete/restore, bulk and row actions, export,
    column choices, toasts) and `<PtahLayout>` (the server's menu and the
    signed-in user). Both draw the same `CrudController`
    (`resources/js/core`), so the behaviour is written once. `ptah-ui.css` is
    self-contained, follows ptah's colour tokens and has a dark theme.
  - The sources ship in the Composer package and are compiled by the app's
    Vite through the `@ptah` alias — one version, updated by
    `composer update`.
  - The installer turns the API on, writes the entry file
    (`resources/js/ptah-app.jsx|js`) and `routes/ptah-screens.php`, prepares
    `vite.config.js` (plugin, entry, alias, dedupe — only what is missing) and
    adds the npm packages.
  - **`ptah:forge` follows the stack** (`ptah.stack`): in React/Vue the page
    of the entity mounts the front end and the screen is registered in
    `routes/ptah-screens.php`; everything else it generates is unchanged.
  - Checked in a real Laravel 13 app, both stacks: build, page in Chrome,
    save over HTTP with CSRF (419 without the token, 401 signed out).
  - **The administration screens too**: companies, departments, roles (with
    the permission matrix), pages and objects, users and permissions, audit
    log, permission guide, menu management and settings — plus the company
    switcher, the notification bell and the exports panel. The URLs and
    route names are the ones of the Livewire stack (`/ptah-roles`,
    `ptah.acl.roles`…): in React/Vue they answer with the stack page, behind
    the same lock (`ptah.master`, `ptah_can_manage_structure()`), and the
    Livewire components stay the engine behind `ptah/api/admin/*`
    (`Ptah\Http\Headless\*`). The account menu of the layout lists the
    administration links this user may open; the top bar shows the company
    switcher and the bell when their modules are on.
  - Docs: [Stacks.md](docs/Stacks.md).
  - Measured on the same screen (25 rows of 5,000, in-process): a page change
    takes ~10 ms and ~11 KB through the API, ~70 ms and ~440 KB through
    Livewire. The queries are the same; what is skipped is the snapshot round
    trip, hydration and the HTML render.
  - Docs: [HeadlessApi.md](docs/HeadlessApi.md). Design:
    [docs/proposals/stacks-livewire-react-vue.md](docs/proposals/stacks-livewire-react-vue.md).
- **React and Vue: what the Livewire table and toasts already did.**
  - *Copy* and *Filter by this value* over a cell: the two small buttons that
    show when the mouse rests on a cell (`uiPreferences.copyCell` turns them
    off, as on Livewire).
  - *Undo* on the toast of a delete: a soft delete answers the record with its
    message (`messages[].undo`) and the toast offers to bring it back for 6 s.
  - *Realtime*: a screen with `broadcast` on reloads on its websocket event,
    and the bell on the user's private channel — the schema and the bell
    answer the listener the Livewire component registers
    (`BroadcastListener::describe()`); the app provides Laravel Echo on
    `window.Echo`. See [Stacks.md](docs/Stacks.md#realtime-websocket).
- **Editing answers the click at once, in every stack.**
  - Livewire: a loading covers the screen from the click on *Edit* or
    *Duplicate* (50 ms) until the modal opens — before, the click showed
    nothing until the server answered. The spinner of that overlay, and of
    the one of save/delete/export, centres itself: Livewire shows a
    `wire:loading` block as `inline-block`, so the old overlay dimmed the
    screen with its spinner in the corner, behind the navbar.
  - React and Vue: the same loading at the click, and the modal opens with
    the record in it (it used to open empty, loading inside). Resting the
    pointer on the edit button of a row, or focusing it, asks for the record
    ahead (`crud.intendEdit(id)`, after 80 ms, kept 8 s): the click that
    follows opens the form without waiting.
- **React and Vue: opening a screen is one request.** The page of a screen
  (`ptah::stack.app`) carries the screen's first API answers — schema, first
  listing, filter description, config button — in `data-answers`, keyed by
  API path; `PtahApi` answers the first GET of each path from there
  (`preloadAnswers`). Moving to a screen in place went from 3 requests before
  the rows (and 2 after) to the one of its page, as on Livewire; a document
  load (F5) from 5 to 1. Only on a page whose route has every middleware of
  `ptah.crud_api.middleware`, and without a query string; otherwise the
  client asks as before. `ptah.crud_api.embed` (`PTAH_CRUD_API_EMBED`)
  turns it off.
- **React and Vue stacks feel like a single-page app.**
  - Pages swap without a document load: `mountPtah` takes over the links
    inside `#ptah-app` (and back/forward); the navigator (`PtahNavigator`,
    `core/navigate.ts`) fetches the target as HTML, reads its `#ptah-app` and
    swaps only the content — the layout (sidebar scroll and open groups,
    collapsed state, bell, assistant, company switcher) stays mounted. Any
    answer that is not a stack page of the same kind (a host's Blade page, a
    file, an error, a redirect elsewhere, login ↔ signed in) is a normal
    load. Opt a link out with `data-ptah-reload`; a host router plugs in
    with `onNavigate`.
  - The old page stays on screen, with a thin progress bar, until the next
    one has its first data (a CRUD screen's schema and listing, at most 8 s);
    hovering or focusing a menu link fetches it ahead (`navigator.prefetch`).
  - No blank first paint: the shell page embeds the menu, the user and the
    company switcher (`data-boot`, built by `Ptah\Support\StackBoot`, the same
    code as `GET {api}/menu` and `{api}/me`), so the layout paints complete on
    F5 with no request; the bell is in the bar before its count arrives.
  - `ControllerOptions.instant` (on in `PtahApp`): a screen draws the last
    listing this tab saw at once (busy) and refreshes it — kept in
    `sessionStorage` per user and company, never over ~200 KB, forgotten on
    log out and company switch, dropped when the server refuses the screen.
  - A screen never seen yet draws a skeleton of its shape (`pc-skeleton*`),
    the dashboard placeholder cards, the administration screens a bar and
    rows — no bare "Loading…".
  - Docs: [Stacks.md](docs/Stacks.md#navigation).
- **Single-page navigation for the Livewire layout** — the same feeling in
  `<x-forge-dashboard-layout>`, as an opt-in: `PTAH_SPA_NAVIGATION=true`
  (`ptah.forge.spa_navigation`, off by default — with it off the layout's HTML
  is byte-identical to before). Livewire's own swap (`Livewire.navigate()`,
  from one delegated listener over links marked `data-ptah-navigate` — not
  `wire:navigate`, whose prefetch cache in Livewire 4.3.1 deletes a newer
  in-flight prefetch of the same URL with a stale 30 s timer: "Cannot set
  properties of undefined (setting 'html')" and a click that never lands),
  the progress bar in the accent token (no animation under reduced motion).
  - Every internal link the layout draws navigates in place: sidebar items and
    sub-items, brand, administration gear, profile, page-header back,
    breadcrumb, the "jump to a screen" results, the bell's "view all" and a
    notification's "open" (redirect with `navigate`), dashboard widgets, the
    permission guide and a BaseCrud row link. External, `target` other than
    `_self`, `javascript:`/`mailto:`, downloads/exports/print, logout and
    company switch stay full loads. One rule for all of it:
    `Ptah\Support\SpaNavigation` (`@ptahNavigate($url, $target)` in Blade).
  - Opting out: `'spa' => false` on a config-driver menu item, path patterns in
    `ptah.forge.spa_navigation_except` for anything else.
  - The frame does not blink: the assistant (an open conversation, a request in
    flight, the draft) and the toasts are `@persist`; the sidebar is re-rendered
    (active item and group follow the URL) with its scroll, the groups opened
    by hand and the hover-expanded state restored; the theme is re-applied
    before the new body paints and transitions are off while it settles.
  - A swap that lands on a page that is not this layout (login after the
    session expired, a host page with its own layout) or after a deploy changed
    the Vite build reloads the document instead (`<meta name="ptah-build">`:
    Livewire's `data-navigate-track` misses Vite's hashed file names).
  - Back/forward restore a page from Livewire's snapshot, which it takes
    without tearing Alpine down first: the copies rendered by `<template
    x-for>`/`x-if` came back initialised outside their loop ("option is not
    defined" on a CRUD screen). The layout drops those copies on
    `livewire:navigating`, before the snapshot; the templates render them again.
  - The env switch reaches a `config/ptah.php` published before the key existed
    (the provider fills the missing `forge.spa_navigation*` keys — the shallow
    merge never would).
  - Scripts made correct in both modes: the BaseCrud cell copy/filter group is
    re-attached to the new `<body>` instead of being lost; one `blur` listener
    for every table's drag-to-scroll instead of one per wrapper (they piled up
    on each morph); the search highlight, the typed-value keeper and the
    export/print listeners also start when the first CRUD screen arrives by
    navigation (they waited for a `livewire:init` that had already fired — the
    export never downloaded); the form modal's document listener and commit
    hook are removed when it is destroyed; the column editor's Sortable is
    loaded once and waits for it if needed.
  - Docs: [Configuration.md](docs/Configuration.md#single-page-navigation-of-the-livewire-layout-forgespa_navigation)
    (what a host must check in its own scripts before turning it on).

### Fixed

Defects of the Livewire screens found while they were being ported — fixed in
the engine, so the three stacks get them.

- **"Uncaught (in promise)" in the console after opening the notification
  bell** (and on the exports panel). A `wire:poll` tick that lands while the
  component has a request in flight is cancelled by Livewire, and with
  `wire:poll="$refresh"` (or a bare `wire:poll`) Livewire 4.3.1 leaves that
  cancellation as an unhandled rejection — `$refresh` is an async wrapper
  without the marker Livewire uses to swallow it. Both now poll a named no-op
  method (`refreshBadge`, `refreshPending`). Happened with or without the
  single-page navigation; a slow server made it frequent.

- **The chip of an "is empty" / "has value" filter did not go away.** Removing
  it cleared the value and left the operator, which is the whole filter: the
  chip came back and the listing stayed filtered.
- **Double click on a column's resize edge threw a TypeError**
  (`saveColumnWidth(field, null)` on an `int` parameter): the saved width
  could not be forgotten.
- **Dragging a column in the visual editor did nothing on a screen with row
  actions.** The dragged list does not show the actions, so its order never
  had "all the fields" and was discarded. The columns take the new order and
  each action keeps its slot.
- **The gear of the visual editor was hidden from who could use it.** The
  button asked for a `configCrud` grant nothing else knows, on top of the
  editor's gate (`ptah_can_manage_config()`: master, a `crud.config` grant, or
  `ptah.crud.config_editor`). The button follows the gate now.
- **The role filter of Users & Permissions answered 500** in an app whose
  User model has no `ptahUserRoles` relation — one ptah never defined or
  documented. It queries the package's own table.
- **A database error on save was shown with its SQL** ("Error saving:
  SQLSTATE…", table and column names, values). Outside `app.debug` the user
  reads a plain message and the exception goes to the log; a hook's own
  message is still shown as it is.
- **The date shortcuts of the filter panel did not show for a date column
  saved as filterable with `1` or `'1'`** (the panel compared loosely with
  `'S'`; the engine filtered by that column all along).
- **"Set as default" on an unknown AI model id left the system without a
  default model** (the flag was cleared before the lookup).

---

## [1.58.6] - 2026-11-18

From the PetPlace requests on 1.58.5 (a sweep of all its screens).

### Fixed

- **A Sim/Não select refused its own "Não" on save** ("Escolha uma opção da
  lista." — 49 PetPlace screens). Over a `boolean` cast the value arrives as
  `false`, and `(string) false` is `''`, which is not `'0'`. Compared as the
  option string now (`Scalar::text`: `true`/`false` → `'1'`/`'0'`), and edit
  opens such a select with `'1'`/`'0'`. The import had the same flaw for a
  spreadsheet FALSE cell. A forged option is still refused.
- **Search and filters broke on a column named like a SQL reserved word**
  (`trigger`, `order`, `key`…): the name went bare into `LOWER(...)`. The text
  and relation filter strategies, the relation aggregate filter and the
  searchdropdown search now wrap it with the grammar.
- **The `link` renderer showed the raw value** where the column has a mask.
  Without `colsRendererLinkLabel` the text is the value through `colsMask`;
  the URL keeps the raw value. `colsRendererLinkLabel` takes `%value%` and
  `%field%` too.
- **`confirmDelete()` opened the dialog on a screen without delete**
  (`showDeleteButton: false` or no permission) and then refused silently. It
  now refuses up front, with the reason, and `deleteRecord()`'s refusal shows
  it too.

---

## [1.58.5] - 2026-11-11

From the Engepeças B2B laudo (outbound connectors screen).

### Fixed

- **`<x-forge-switch wire:model="x">` was born OFF when `x` was true.** The paint
  came from the `checked` prop (default `false`) and an `x-model` on the input
  fought `wire:model`: the switch showed grey over a checked input, and the
  first click turned the model off while it stayed grey. With `wire:model` the
  switch now reads the Livewire property — one source of truth, and a change
  the server makes later repaints it. Without `wire:model` nothing changes. It
  hit the package too: editing a company opened "Ativa"/"Padrão" grey.
- **`<x-forge-textarea counter>` started at 0** over text already in the field
  (`wire:model` or the slot) and only moved on typing. It counts the field's
  text from the start, and follows the server with `wire:model`.
- Audited the other `forge-*` components for the same prop-vs-model split:
  checkbox/radio have no Alpine state, modal entangles, notification is
  `x-modelable`, select reads the model since 1.55.0 — none affected.

---

## [1.58.4] - 2026-11-10

### Fixed

- **AI chat on OpenAI: "No tool output found for function call call_..."** on a
  conversation that had used a tool before 1.58.3. Tools of past turns were
  replayed as `function_call` / `function_call_output` pairs; OpenAI resolves the
  `fc_...` item by what it stored (the original `call_id`), so the rebuilt output
  never matched. An expired stored item or a reasoning model (which requires the
  reasoning item next to the call) would break the same way. Past turns now hand
  their tool results back as a text note in the assistant turn: nothing to pair,
  same on every provider, and the model still sees the ids and previews it
  showed. Tool calls inside the current turn are unchanged.

---

## [1.58.3] - 2026-11-10

### Fixed

- **AI chat on OpenAI: the turn after a tool call was refused** with
  `Invalid type for 'input[4].call_id': expected a string, but got null`. The
  Responses API pairs a `function_call` with its `function_call_output` by
  `call_id`, which Prism keeps apart from the item id (`ToolCall::$resultId`,
  `ToolResult::$toolCallResultId`); the conversation history stored only the id,
  so every rebuilt tool call went with a null `call_id`. The history now keeps it
  (`result_id`), and a history saved before this version reuses the item id on
  both sides — the pair still matches and nothing is sent null. Other providers
  are unaffected (they pair by the id, unchanged).

---

## [1.58.2] - 2026-11-09

CI fully green: the Code Quality workflow had never passed, and the Laravel 11
jobs could not install.

### Fixed

- **PHPStan reports no errors** (it reported 20 locally and more on CI's newer
  larastan, and the run failed). Each finding fixed at its cause — no baseline
  entries added:
  - sort directions passed as `'asc'`/`'desc'` (BaseService, the queued export,
    the group-break sort);
  - `ptah:module` throws a `LogicException` for a module key with no activator
    instead of an unhandled `match`;
  - the error-id context is registered through a method typed by the
    `ExceptionHandler` contract;
  - PHPDoc corrected where data crosses a boundary (attachments from Livewire,
    menu nodes and mask definitions from config, the nullable `api_key`), and
    dead `??`/conditions removed where the type is guaranteed;
  - `switchableCompanies()` declares the `Support\Collection` it returns.
  - `reportUnmatchedIgnoredErrors: false`: baseline entries differ by installed
    Laravel version.
- **Pint 1.32** style (`FilterDTO`: `new self`).
- **CI, Laravel 11:** Composer 2.9+ refuses every Laravel 11 release (security
  advisories; 11 is out of security support). The package still supports 11,
  so only that job sets `audit.block-insecure false`. No effect on installs.
- **CI:** `actions/checkout@v5` (the Node 20 deprecation warnings).

---

## [1.58.1] - 2026-11-09

### Fixed

- **pt_BR validation on Laravel 13:** the two rules Laravel 13 added,
  `array_keys` and `base64`, came out in English. Translated.
- **CI:** the Laravel 11 and 13 jobs failed at `composer update` on every push
  since the Dusk suite arrived — `orchestra/testbench-dusk ^10.11` only exists
  for testbench 10 (Laravel 12). It now accepts `^9.0|^10.11|^11.0`
  (`require-dev`, no effect on installs). With the matrix running again, two
  tests were adjusted to Laravel 13's `Js::from`, which adds
  `JSON_UNESCAPED_UNICODE` (accents come out literal; quotes and tags are still
  escaped). Full suite green on Laravel 11, 12 and 13.

---

## [1.58.0] - 2026-11-09

From the Engepeças B2B laudo (a BaseCrud embedded in the "Integrações" screen).

### Fixed

- **A BaseCrud mounted after the page loaded lost its screen config.** It picked
  the config by `request()->path()`; mounted by a parent inside a Livewire update
  (a `key()` that changes, an `@if`, a tab), that path is the update endpoint, and
  the lookup fell back to the global config without a word — other columns, the
  create/edit/delete buttons back, no `permissionIdentifier`, no custom actions.
  The path is now the page's, read from the Livewire snapshot (checksummed). The
  config editor of that list saves to the same screen.

### Added

- **`configRoute`** mount param: the host names the screen whose config loads.
  `#[Locked]`, as before.
- **`Ptah\Contracts\CrudQueryScope`** with the `scope` / `scopeParams` mount
  params: any restriction `lockedFilters` (equality only) cannot express — a
  range, a composed `IN`. Applied wherever `lockedFilters` is: the listing,
  totals, print, both exports, and edit/save/delete/restore/bulk via
  `scopedQuery()` and `recordInScope()`. Wrapped in a `where` group, so an
  `orWhere` inside it cannot widen past the company scope and the locks. A class
  that does not implement the contract fails at mount. Replaces subclassing
  BaseCrud to override `buildBaseQuery()`, which never reached the single-record
  actions. Disagreed with the laudo on one point: no namespace allow-list — unlike
  hooks, a scope only comes from host code through `mount()`, never from an
  editable config.

---

## [1.57.1] - 2026-11-08

From the Engepeças B2B laudo.

### Fixed

- **A host with its own dashboard could not `route:cache`.** The menu's fixed
  "Dashboard" (database driver) always went to `ptah.dashboard`, so the host
  registered a second route with that name to steer it — and `route:cache`
  refuses duplicate names. New `ptah.auth.dashboard` (`PTAH_AUTH_DASHBOARD`): a
  route name or a URL of the host. Set, the package does not register its
  `/dashboard` and the menu goes there. Null (the default) changes nothing.
  Reading `ptah.auth.home` instead was not an option: its default `/dashboard`
  is a 404 for a host with `route_prefix`.

---

## [1.57.0] - 2026-11-06

From the Agência Cher laudo (Laravel 13, MariaDB, 27 screens, 7 over SQL views).

### Fixed

- **`ptah:check` failed every screen over a SQL view** ("table does not exist"):
  `hasTable()` is false for a view. A view is inspected like a table now — the
  command can gate a CI or a deploy again.
- **`ptah:config:doctor`'s "MASTER scoped by company_id" alert** is silent with
  `ptah.permissions.multi_company` off, where no binding's company scopes anything.
- **Docs:** `colsSelect` is a **label => value** map; the BaseCrud key table said
  the opposite.

### Added

- **`colsRendererCents`** for the `money` renderer: the column stores cents (an
  integer) and shows in currency units in the cell, the footer total, the group
  subtotals, print, the Excel export (a number) and the PDF (cells and totals).
  Editor checkbox and `--column … cents=true`. The form still edits the stored
  integer.
- **`groupByAggregates`**: with `groupBy`, `[{"field": "fee", "aggregate": "sum"}]`
  (`sum`/`count`/`avg`/`min`/`max`, `*` for count, optional `alias`) returns the
  aggregate per group under the column's name — a ranking or revenue per client
  without a SQL view. Unsafe names, unknown aggregates and columns the user may not
  read are ignored.

## [1.56.1] - 2026-11-04

### Fixed - the AI chat closed on every page

Changing screen or reloading closed an open chat — its open state lived only in
the page. It is kept in the tab's `sessionStorage` now, with the unsent draft, and
restored on load: open stays open, closed stays closed, a new tab starts closed.
Restored this way it scrolls to the last message without taking the focus from
the page.

### Fixed - an AI provider with a mistyped model sent the user to the endpoint

From a B2B laudo (production, first provider being set up):

- A 404 that names the model ("The model ` gpt-6-astra` does not exist") is
  classified as a **model** error; `404 => endpoint` ran first and caught every
  404, so the screen told the user to check the endpoint — the one field that was
  right. Only a 404 that does not mention a model is an endpoint error now (a
  wrong URL that says "does not exist" stays one).
- The **Model**, **API key** and **endpoint** of an AI provider are trimmed on
  save: a pasted `" gpt-6-astra"` was stored with its leading space.
- The provider's own sentence is appended to the chat's error for whoever may
  manage the AI providers (it was only in the log, or with `APP_DEBUG`).

### Fixed - the admin gear turned into a white square in dark mode

The navbar's admin menu trigger, open, was `bg-gray-100` — a near-white chip with
no dark counterpart. It uses the same themed tint as its hover now, with the accent
glyph (`--ptah-primary-lite` in dark).

## [1.56.0] - 2026-10-30

### Added - screen and column permissions through Laravel's Gate (Spatie & co.)

A screen's `permissionIdentifier` and a column's `colsPermission` only worked with
ptah's own ACL module on — a project on Spatie laravel-permission, Bouncer or plain
policies could not use them. `ptah.permissions.driver`:

- `ptah` (default) — unchanged: enforced only with `ptah.modules.permissions` on.
- `gate` — always enforced through Laravel's Gate, so whatever registers abilities
  answers (Spatie registers every permission as one). The screen's actions check
  `ptah.permissions.gate_ability`, default `{identifier}.{action}`
  (`products.read`, `products.update`…; Spatie style `{action} {identifier}`); a
  column's `colsPermission` is the ability itself.

It covers the listing (read gate, the 403), create/edit/delete/restore, export and
print, the column filter (list, form, filters, export) and dashboard widgets.

The agent tools say which driver checks a screen: `ptah:screen` / the `ptah-screen`
MCP tool end the permission line with `(Gate: products.read, products.update…)`,
`(ptah ACL)` or `(NOT enforced: permissions module off, driver ptah)`;
`ptah:check` no longer reports Gate abilities as unknown ACL keys; the `ptah` MCP
server's instructions mention the driver. Permissions.md opens with how to use
Spatie/Bouncer/policies, and the config, BaseCrud, Modules, installation and skill
docs (and the published JSON schema) no longer say a screen or column permission
needs the ptah module.

### Changed - screen preferences are kept per company, page included

With the company module on, a screen's preferences (page, filters, search, order,
columns) are saved per company (`crud.{Model}@company:{id}`): switching company used
to carry the other company's filters along and drop the page. Coming back to company
1 now reopens the page it was on. A company with nothing saved yet starts from the
earlier, shared preferences. The current page is saved (it was always 1) unless the
URL carries `?page=`, and a saved page past the last one opens the last page instead
of an empty list.

## [1.55.0] - 2026-10-29

From a host laudo (JTEM e-commerce: an `admin` guard, Fortify on `web`, 26
BaseCrud screens) — fifteen items, fourteen changed, one documented.

### BaseCrud — bulk actions

- **`bulkActions` were never drawn.** `executeBulkAction()` existed and no
  button reached it — hosts overrode `_pagination` to add a bar. The selection
  bar now draws one button per configured action, with optional `confirm`
  (`true` or the text) and `icon`.
- **Per-action permission.** An action may name a `permission` (a Gate
  ability); without one it needs the edit permission, as before. The row
  checkboxes appear when the user may delete **or** run any bulk action — an
  "activate in bulk" screen no longer has to allow deleting or editing. The
  server applies the same rule the button does.

### BaseCrud — hooks

- A `ValidationException` thrown by a save hook **shows in the modal**, on its
  field (a key that is not a form field goes to the general error). It went to
  Livewire's error bag, which the modal does not draw, and vanished.
- **`afterDelete`** (single, bulk and force delete; editor field included).
  The record is already gone, so a failure is a warning, never an undo.
- Hook classes are resolved **through the container** — constructor
  injection works (it was `new $class`).
- `ptah:check --write` skips, as information, a screen that cannot create
  (`showCreateButton` off) or creates through a class-based `beforeCreate`, and
  fills what an inline `beforeCreate` fills — six false negatives on the host.

### BaseCrud — columns, totals, order, grouping

- **`colsUploadDisk`**: an `image` column stores on that disk and the cell and
  the form preview show `Storage::disk(...)->url()`; an absolute value
  (`/upload/x.jpg`, a full URL) is shown as it is. It was always `public` and
  `storage/` (`--column … upload_disk=`).
- A `colsRenderer: money` column's footer total and group subtotals are
  formatted like its cells — only `colsHelper: currencyFormat` was.
- **`uiPreferences.defaultSort` / `defaultDirection`**: the screen's default
  order (it was always `id DESC`). A column the user may not sort by falls
  back to `id`.
- **`groupBreakPeriod`** (`day`/`month`/`year`): a date group break by period —
  one group per month of `created_at`, headed "October 2026" (editor field
  included).
- `lockedFilters` overriding the locked column on save is **kept, and now
  documented**: it is what stops a record from being moved out of its scope; a
  column the user may edit is not a scope (use `initialFilter`).

### Components

- `<x-forge-input>` / `<x-forge-select>` in a plain form (`name`, no
  `wire:model`) read `old(name)` and `$errors->first(name)` themselves;
  `items[0][qty]` reads `items.0.qty`. An explicit `error` still wins, and a
  password is never refilled. A multiple select starts from a given list
  (`selected`, `old()`) — it always started empty.
- `<x-forge-select>` takes options from outside: `forge-select-options` on
  window with `{target: name|id, options}` — from JS, or
  `$this->dispatch('forge-select-options', …)` in Livewire. A selected value
  missing from the new options is cleared. Cascading selects no longer need a
  native `<select>`.
- The navbar and the profile use the user model's own **`profile_photo_url`**
  when it has that accessor (Jetstream's, or the host's); otherwise
  `profile_photo_path` on the new `ptah.auth.profile_photo_disk` (default
  `public`), where the profile now also stores and deletes. Hosts can drop
  their overrides of both views.

### Tools

- `ptah:upgrade-check`: an intentional override can record the package view it
  was reviewed against — `{{-- ptah:intentional-override:<hash> --}}` in the
  file, or `'path' => '<hash>'` in `ptah.intentional_overrides`. Silent while
  that view is unchanged, a warning once it changes; the check prints the hash.

## [1.54.0] - 2026-10-29

### Added - Laravel's own messages in pt_BR

Laravel ships only `en`, so with `APP_LOCALE=pt_BR` every message of Laravel's
validator — ptah's login and profile, custom screens, the host's FormRequests
and forms — and the login/reset lines came out in English unless the project
installed a translation. ptah now ships pt_BR for `validation` (every rule of
the installed framework), `auth`, `passwords` and `pagination`.

They sit **below** the project's files: Laravel's loader reads its own `en`,
then ptah's directory, then the project's `lang/`, the later winning key by
key — so a `lang/pt_BR/validation.php` of the project (or from `laravel-lang`)
still wins, and whatever it lacks comes from ptah. Nothing to install;
`PTAH_LARAVEL_TRANSLATIONS=false` turns it off. A test keeps the files in step
with the installed framework's `en` (every key, every `:placeholder`).

The BaseCrud form was already in pt_BR — it uses ptah's own `ptah::ui`
messages, not the validator's.

## [1.53.0] - 2026-10-28

From a host laudo (seven items). **Two changes to check when upgrading**: the
reset page's route name, and the auth module now really using
`ptah.auth.guard` (see below).

### Security - the active-sessions tab mixed identities of different guards

The `sessions` table has no guard column, and the profile filtered it by
`user_id` alone: on a host with two identities, staff user 7 saw customer 7's
sessions (IP, browser) — and could revoke them, since the same filter was the
revoke's ownership check. A session now belongs to the user only when its
payload carries the ptah guard's login key with the user's id; a payload that
cannot be read belongs to no one (neither listed nor deleted). The same applies
to "sign out of other sessions" and to the sessions a password reset closes.

### Changed - the auth module uses `ptah.auth.guard` everywhere

Only the logout read it. The login signed into the default guard, the 2FA
challenge loaded `auth.providers.users.model` and signed into the default guard
(firing `Login` twice, always as `web`), the profile read the default guard,
"forgot password" and the reset used the default password broker, and the
protected routes used plain `auth`. All of them use the configured guard now:
its provider (so its model), the password broker of that provider, and
`auth:<guard>` on the protected routes. With `guard => 'web'` (the default)
nothing changes.

### Changed - the reset page is `ptah.auth.password.reset`

It was named `password.reset`, which Fortify/Jetstream register too. The links
ptah sends point at the ptah page; a reset link sent by other code keeps
Laravel's target (`password.reset`) when the host has one and falls back to the
ptah page otherwise. **Upgrade hosts** that call `route('password.reset')`
expecting the ptah page: use `ptah.auth.password.reset`.

### Fixed

- `forge-navbar` rendered `ptah-company-switcher` without the company module —
  the component is only registered with it, so the page broke.
- `<x-forge-input value="…">` never wrote the value (the prop was consumed and
  dropped); a plain form showed empty fields.
- `<x-forge-select name="…">` posted nothing in a plain form: its hidden input
  had no `name`. It posts `name` now, and `name[]` (one per value) with
  `multiple`.
- The `add_two_factor_columns_to_users_table` migration failed on a project
  that had used Fortify/Jetstream (the columns existed). It adds only what is
  missing, and its rollback no longer drops the columns Fortify owns when
  Fortify is installed.
- `boost:install --no-interaction` (and `ptah:install --boost`) left ptah's
  guidelines and skills out: Boost keeps only the packages already listed in
  `boost.json`. `ptah:install` lists `jonytonet/ptah` first, and
  `ptah:upgrade-check` reports a `boost.json` without it.

## [1.52.0] - 2026-10-28

Agent and editor support: more MCP tools, a server that works without Boost,
and the files the new ptah VS Code extension reads.

### Added

- `ptah:config:doctor --file=x.json` / `--config='{…}'` (with `--model`,
  `--route`): the doctor's full audit on a config that is NOT saved — for a
  config written by hand or by an agent, before it is imported. An export
  envelope (`{model, route, config}`) carries its own model. `--fix` is refused
  in this mode.
- `ptah:docs --search="column permission"`: the best-matching sections of the
  docs shipped with the installed version (accents and case ignored).
- MCP tools `ptah-doctor` (read-only, never `--fix`) and `ptah-validate-config`
  (the audit above, nothing saved); `ptah-docs` takes `search`.
- A `ptah` MCP server of its own for hosts without Laravel Boost
  (`php artisan mcp:start ptah`, needs `laravel/mcp`); with Boost the tools
  still ride on Boost's server. `PTAH_MCP_TOOLS=false` turns both off.
- `resources/ide/` — the JSON schemas of a config and of an export file, and a
  manifest of every `<x-forge-*>` component with its props, generated from the
  code and guarded by a drift test. The VS Code extension reads them from
  `vendor/`, so it always matches the installed version.

### Fixed - the published config schema described a config nobody writes

`JsonSchemaBuilder` listed 12 of the ~90 column keys (two of them not read by
anything), described joins as `colsTable`/`colsOn` and permissions as
`canCreate`/`canEdit` — neither is the runtime's shape — and presented
`actions`, `filters` and `general` as live sections. It now lists every column
key the runtime reads and flags an unknown `cols*` key, uses the runtime's
shapes for joins and permissions, describes `customFilters`, `uiPreferences`,
`exportConfig` and `bulkActions`, and marks the unread sections with a
`deprecationMessage` saying where their content belongs.

### Tests - four read-gate tests proved nothing

`CrudReadGateTest`'s export, bulk export, queued export and print tests mounted
the screen with `read` denied — but the render aborts 403 there, so the action
was never reached, and they passed or failed only by what earlier tests left
behind (they failed alone, and in the whole suite from today on). They now
mount with `read` granted, revoke it, and call the action on the live
component, asserting on the events it dispatched; removing the read check from
`export()` now fails the test, which it did not before.

## [1.51.0] - 2026-10-28

From a host laudo on the `forge-*` components.

### Added

- `forge-button` takes `href`: it renders an `<a>` with the same look
  (`wire:navigate`, `target` pass through). Disabled or loading, the link drops
  the `href` and gets `aria-disabled="true"` and `tabindex="-1"`.
- `forge-table` slot mode: without the `rows` prop, the rows come from the slot
  as server-rendered `<tr><td>`, so a cell can hold any Blade component. Search,
  sort and pagination belong to the Livewire screen in this mode; `headers`
  only labels the `<thead>`, and an empty `@foreach` shows `emptyMessage`.
  Passing `:rows` keeps the client-side Alpine table exactly as before.

### Fixed - fixed palette classes in two components

- `forge-stat-card` drew its border with `border-gray-200` (a light border on
  a dark card), its value with `text-dark` and its trend label with
  `text-gray-400`; all three use theme tokens now, and so does the hover border.
  The layout's two dark-mode repaints for those classes are gone with them.
- `forge-empty`'s default icon was `text-slate-400` (as were the BaseCrud
  empty-state icons), and its halo/hairline were hex literals; they follow the
  theme tone now. Byte-identical on the default tone.

## [1.50.1] - 2026-10-22

Closing what was still open after 1.50.0 — no known pending item left.

### Security - the TOTP setup could send the 2FA secret to a third party

Without the optional `bacon/bacon-qr-code`, the QR fallback built a
`chart.googleapis.com` URL carrying the `otpauth://` URI — which contains the
TOTP secret — so the secret left the server to Google (and the API is
retired). There is no external fallback now: without the library the setup
shows the key for manual entry, which every authenticator app supports.
Without `pragmarx/google2fa-laravel`, starting TOTP setup was a 500; it is an
error message now. **Upgrade hosts** that use 2FA by authenticator app without
`bacon/bacon-qr-code` installed.

### Fixed - found in the re-read of the smaller docs

- `--fields` with a label holding parentheses (`surname=Peso (kg)`) read
  "(kg)" as the type's params: `decimal(5,2)` became precision 0 and the label
  lost its suffix.
- `double` was silently turned into `float`.
- Two companies with the same name broke on the slug's unique constraint; the
  slug now gets `-2`, `-3`… (trashed rows included).
- `ptah:config:doctor`'s queue note ignored `ptah.notifications.queue_connection`
  and warned about a worker even with `sync`.
- `ptah.notifications.retention_days` was read by nothing; it is now the
  default of `NotificationService::purgeRead()`.
- The published JSON schema listed five `colsRenderer` values (three of which
  no renderer implements); it now uses the runtime's list.
- `ptah:docs join` still taught `where=`, refused since 1.50.0.
- `ptah.auth.middleware` was read by the routes but missing from the config;
  `ptah:module`'s description listed four of its six modules.
- `CommandInputValidator` (used by no command, with a vocabulary that
  disagrees with `CrudConfigEnums`) is `@deprecated`, to be removed in 2.0.

### Fixed - every screen read its config with two queries

`CrudConfigService::find()` queried by model/route, then asked the cache for
the id it had just found and queried again by that id: the cache saved
nothing. The cache is now read first — a hit is one query by primary key, a
miss is one query (found while re-running the landing benchmark). A row
deleted since falls back to the lookup; a route config created after the
global one is never hidden by the cache.

### Fixed - editor settings that nothing applied

- `uiPreferences.stickyHeader = false` now un-sticks the table header (the
  action column keeps its horizontal stickiness), and `highlightOnHover =
  false` stops the row hover highlight. Both default on, as before.
- `showTotalizador` is gone from the editor: the PDF export also required a
  `ui.showTotalizador` key that nothing wrote, so totals never printed.
  Configured `totalizadores` now print, as the listing shows them.

### Fixed - the interactive `ptah:config` wizard wrote keys nothing read

It now writes `colsValidations` (it wrote the singular, plus a custom
message nothing read), `colsRelacao` / `colsRelacaoExibe` (it wrote a
table/join-column block), `colsRendererLinkTemplate` /
`colsRendererLinkNewTab` (it wrote link/target), and the totalizer goes to
`totalizadores.columns`; the number prefix/suffix and totalizer format
questions, which nothing read, are gone. `WizardKeyReachabilityTest` keeps its
exemption list empty from now on.

### Docs

- The 18 smaller docs and the bundled agent skills re-read against the code,
  as the four large ones were in 1.50.0.
- `docs/Roadmap.md`: the road to 2.0 (a stable public API) and the plugin
  ecosystem planned after it.

## [1.50.0] - 2026-10-21

A full docs audit against the code (BaseCrud.md, Configuration.md,
Permissions.md, Commands.md — about 145 confirmed divergences), and the code
fixed where the docs described something reasonable the code did not do.
Hosts' AI agents follow the docs to the letter; the docs had drifted.

### Fixed - behaviour the docs promised and the code did not deliver

- **`ptah:permission:sync --role --grant`** wrote all four flags on every
  synced screen, so `--grant=read,update` REVOKED create/delete a role already
  had. It now only adds; `--key=` limits it to given screens.
- **`ptah:menu-sync --fresh`** deleted every menu row — editor-created items
  included — without asking. It asks now (`--force` for scripts); the forge
  hints and the docs no longer suggest it (plain sync, or `--prune`).
- **`ptah:config --only` / `--skip`** took `columns,actions` as one unknown
  name: nothing was processed and it still said "saved". Comma lists work;
  an unknown section is an error.
- **`unique:products,sku`** (a table, as the docs showed) was skipped in
  silence — the rule only took a model class. Both work now; a target that is
  neither is logged and `ptah:config:doctor` reports it.
- **`--join=`** stored `select=` as a string nothing read and dropped
  `distinct=true` and `where=`. It now stores the runtime shape
  (`select: [{column, alias}]`), honours `distinct=true`, and refuses `where=`.
  The interactive JOIN wizard wrote a dead format (`joinTable`…); fixed too.
- **`totalizer=`** on a `--column` wrote per-column keys the footer never
  read; it now goes to `totalizadores.columns`. The **visual editor's
  Totalizer sub-tab** had the same defect — a total set there never appeared.
  It now reads and writes `totalizadores.columns` (a total configured outside
  the editor on a field it does not list is kept); its Format and Label
  fields, which nothing read, are gone — the total uses the column's renderer.
- **Exports dropped columns from JOINs** — the file was rebuilt without the
  joins. `Ptah\Support\CrudJoins` is now shared by the listing and both
  exports.
- **`exportConfig.asyncThreshold`** and **`asyncExport.excel/pdf`** were
  written by the editor and read by nothing. Above the threshold the export
  now queues itself (when a real queue exists); PDF can be queued.
- **`%field%` in a row action's `actionValue`** — only `%id%` was replaced.
  A `link` action now fills `%field%`, URL-encoded (denied columns and
  `$hidden` attributes never); `livewire`/`javascript` keep `%id%` only, since
  a field value would land inside a JS expression.
- **Bulk actions on a screen mounted with a model key** (`Product`,
  `Catalog/Product`) died with "Class not found" (`new ($this->model)`).
- **`ptah.auth.two_factor` / `remember_me` / `session_protection`** were in
  the config and read by nothing. `two_factor=false` now hides and blocks 2FA
  SETUP (an account that already has 2FA is still challenged and can turn it
  off); `remember_me=false` hides "remember me"; `session_protection=false`
  hides the sessions tab. `crud.soft_deletes` is now `ptah:forge`'s default.
- **"Comfortable" density** chosen for a screen reverted to the profile's on
  the next load. Preferences blob `2.3.0`; older blobs migrate as before.
- **Boxicons without the base class** (`icon=bx-check`, as every example
  wrote it) never showed. The base `bx` is added when missing.
- **`syncPageBindings()` with a list** (the documented format) removed every
  binding of the role, then failed. A key that is not a page object id is now
  refused before any row is touched.
- **`ptah:config --force`** did nothing; it now says so. `--set
  exportFormats=excel,pdf` is stored as a list (it was refused).

### Added - `ptah:config:doctor` checks

A class-based hook outside `ptah.crud.hook_namespaces` (refused at save and
swallowed — the save ran without it) is an **error**; a `unique:` rule with no
model or table is a warning.

### Removed - config keys nothing read

`paths.actions`, `paths.livewire`, `api.docs`, `forge.prefix`,
`forge.tailwind`, `scaffold.layout`, `scaffold.auth_layout`,
`crud.confirm_delete`, `auth.register_enabled`, `company.logo_path`,
`company.address_fields`. A published `config/ptah.php` that still has them
is unaffected.

### Docs

Every finding of the audit, among them: `@endptahCan` (not `@endPtahCan`, a
compile error); `permissions.create|edit|delete|export` are Gate names (a
`false` there blocked nothing — `show*Button: false` does); BaseCrud has no
`canCreate`/`readOnly` mount parameters (they gated nothing); `allow_guest`
grants EVERYTHING to guests; the permission map keys are `create/read/…`;
`colsRendererBadges` is a list; `whereHas` + `colRelation` for relation
filters; `colsValidations` has no `required` and `min`/`max` are numeric;
`colsSDMode` is not a modal mode; the Facade's real signatures.

**Check:** `ptah:menu-sync --fresh` and `ptah:permission:sync --grant` in a
deploy script — the first now asks (add `--force`), the second no longer
revokes.

## [1.49.0] - 2026-10-21

### Security - upgrade every host: configuration no longer names what PHP runs

Two config-driven paths called `app($class)->{$method}(...)` for ANY class
and ANY public method, both named in the screen config — so whoever could
edit a config (the visual editor, `ptah:config`, an import) chose what code
ran:

- **service-mode searchdropdown** (`colsSDTipo: service`, `colsSDModel:
  "Class\method"`), with the term the user typed as the argument — e.g. a
  filesystem method fed a path typed in the search box;
- **bulk actions** (`bulkActions[].method: "Class@method"`), with the
  selected ids.

Found while adding the service-mode label in 1.48.0. Hooks were already
limited to allowed namespaces and `colsMetodoCustom` to `App\Services`;
these two had no guard.

Both now call ONE method of a class that opted in through a contract, and the
method part of the config is only a **key** handed to it, never invoked:

- `Ptah\Contracts\SearchDropdownSource::searchDropdown(string $query, string $key)`
- `Ptah\Contracts\BulkActionHandler::handleBulkAction(array $ids, string $model, string $key)`

A class without the contract is not called: the dropdown returns nothing,
the bulk action does not run, a warning is logged, and `ptah:config:doctor`
reports an **error** for each. The service-mode label resolution (1.48.0)
goes through the same contract.

**Breaking — action needed** where a screen uses service-mode searchdropdown
or `bulkActions[].method`: add the interface and a method that calls your
existing one, e.g. `return $this->searchActive($query);`. The config does not
change. Run `php artisan ptah:config:doctor` after upgrading to find them.
The standalone `<livewire:search-dropdown>` is unaffected: its service is set
in Blade (code), and its properties are `#[Locked]`.

## [1.48.0] - 2026-10-21

Engepecas B2B laudo against 1.46.5, items 4 and 7 (the form).

### Added - `colsTipo: password`

There was none: the B2B needed a hook so the edit form would not carry the
stored HASH into a text input and the Livewire payload. A `password` column:
- opens empty when editing — the hash never reaches the browser (nor a copied
  record, nor a draft);
- empty on save means keep the current one, so it is not required on edit;
- filled is hashed once: `Hash::make`, or Laravel's `hashed` cast when the
  model declares it (never a hash of a hash);
- shows `••••••` in the listing and is left out of the export.

### Changed - `colsTipo: boolean` is an on/off switch on a NOT NULL column

It was the same Yes/No select as `select`. A boolean column that is NOT NULL
in the database is now a switch (`x-forge-switch`); an untouched switch saves
off. A nullable boolean keeps the select, because a switch cannot say "not
informed". **Visible change:** every existing screen with a NOT NULL boolean
column shows the switch instead of the Yes/No select after the upgrade.

### Added - `colsReadonly`

`colsEditableForm: false` removes the field from the form; there was no way
to SHOW a value without letting it be edited (B2B: what the buyer wrote,
shown to whoever handles the request). `colsReadonly: true` renders the value
as text in the form — select/boolean/searchdropdown values as their labels —
and the column is never saved, even with a forged value. A checkbox in the
visual editor sets it.

### Fixed - service-mode searchdropdown opened empty when editing

The label of a saved value came only from an Eloquent relation, which a
service-mode dropdown (an ERP branch) does not have. ptah now asks the
service: `Ptah\Contracts\SearchDropdownLabelSource::searchDropdownLabel($value)`
when it implements it, otherwise its existing search method with the value
as the term, keeping only an exact `value` match. No new method name in the
config — nothing new is called from configuration.

## [1.47.0] - 2026-10-21

Engepecas B2B laudo against 1.46.5. Theme: say so when ptah does not
understand something, instead of degrading in silence.

### Changed - `ptah:forge` refuses an unknown field type

`--fields="timeout_seconds:unsignedSmallInteger"` became a `string` column, a
`string` cast and a `string` DTO property, without a word: an unknown type fell
to `string` everywhere. An unknown type now stops the command with the list of
valid ones (`FieldDefinition::TYPES`); case no longer matters. `ptah:field add`
does the same. **Check:** a host script that relied on the silent `string`
fallback now fails — fix the type it passes.

### Fixed - missing integer types in `ptah:forge`

`unsignedSmallInteger`, `unsignedTinyInteger`, `unsignedMediumInteger` and
`mediumInteger` are real types now — migration, `integer` cast, `int` DTO,
`integer` rule, numeric BaseCrud column. The five copies of the integer list
are one constant (`FieldDefinition::INTEGER_TYPES`), which also gives
`foreignId` the `integer` cast it lacked. `--db` maps tiny/small/medium/int,
signed or unsigned, to the matching type instead of always `integer`. `jsonb`,
documented for long, was never mapped (it became `string`); it is now an
alias of `json`.

### Fixed - a cleared optional field was saved as `''`

The form sent `''` for a field the person cleared, and a strict MySQL refuses
it for an integer or a timestamp column. On save, `''` becomes `null` when the
column is nullable in the database; a `NOT NULL` text column keeps `''`. The
`colsMaskEmptyValue` key the docs promised never existed; the row is gone,
replaced by this rule.

### Fixed - the form's select could not go back to empty

Once an option was chosen, an optional select had no way back. A select that
is not `colsRequired` now opens with the placeholder as its first option,
which clears it (and saves `null` per the rule above).

### Fixed - the form select's open ring was a fixed palette

`ring-red-200 dark:ring-red-300` on error, and the `border-primary` of the
open state never showed (`.ptah-c-form_sel`'s border won). Open state is now
`.ptah-c-form_sel_open[_err]`, from the accent tokens.

### Added - `ptah:config:doctor` warns on column keys ptah does not read

A `cols*` key outside the new `Ptah\Support\ColumnKeys::KNOWN` is reported,
with the closest known key ("did you mean colsHelpText?"). A `colsHelper` that
is not a formatting helper is reported too — it is the legacy formatter, not
help text. Keys without the `cols` prefix are left alone (a host's own).
`KNOWN` holds only keys the RUNTIME reads: legacy spellings (`colsVisivel`,
`colsRequerido`) and keys only the interactive wizard writes (`colsValidation`,
`colsTotal`, `colsRendererLink`…) are reported as unread, which is what they
are. A test keeps `KNOWN` equal to the runtime readers (same definition as
ConfigKeyReachabilityTest), and keeps every `cols*` key the docs name inside
it. **Expect warnings** on configs written by the interactive wizard.

### Docs

- Help text is `colsHelpText`; `colsHelper` is documented as the legacy
  formatter it is.
- `colsTipo` lists all 17 types the form accepts (was 10), checked by a test.
- Removed `colsUploadDisk` and `colsUploadMultiple` (never implemented) and
  `colsMaskEmptyValue`; `colsVisible` corrected to `colsVisibleList`.
- Renderer table: `colsRendererLink`/`colsRendererTarget` corrected to
  `colsRendererLinkTemplate`/`colsRendererLinkNewTab`; `colsRendererPrefix`,
  `colsRendererSuffix` and `colsValidationMessage` removed (no reader).
- The per-column Totalizer table (`colsTotal`, `totalizador*`) described keys
  the runtime does not read; it now points at `totalizadores.columns`.
- `ptah:forge` type list completed.

## [1.46.5] - 2026-10-19

Engepecas B2B laudo against 1.46.4.

### Added - `ptah:menu-sync --prune` and `--dry-run`

An item removed from `MenuRegistry.php` stayed in the sidebar forever; the only
way out was `--fresh`, which deletes the whole table. `--prune` sets
`is_active = 0` on every active link or group the registry no longer has, and
lists them; nothing is deleted. `--prune --dry-run` only lists. Items created in
the menu editor are not in the registry either, so `--prune` deactivates them
too — read the dry run first.

### Fixed - the sidebar kept the old menu until the cache expired

`ptah:menu-sync` writes through the query builder, so no model event cleared
`ptah_menu_tree`. Every sync now clears it; the `Menu` model clears it on
saved/deleted/restored (tinker, a seeder); and `php artisan ptah:menu-cache-clear`
covers a change made in raw SQL.

### Fixed - a guest of a host's second guard landed on the panel login

The auth module sent every guest to `ptah.auth.login`. On a host with a `portal`
guard for customers, a customer was sent to the staff login. The redirect now
follows the guard the route requires (`Ptah\Support\GuestRedirect`): the Ptah
guard (`ptah.auth.guard`) still goes to the Ptah login; another guard goes to
the new `ptah.auth.guest_redirect` (route name, URL or a map per guard) or, when
null, to Laravel's fallback (the `login` route).

### Fixed - `forge-tabs`, `forge-alert` and `forge-modal` ignored the dark tone

Their borders, dark grounds and the modal subtitle were fixed `gray-*`/`slate-*`
utilities, so a host tone never reached them. They now come from the neutral
tokens (`.ptah-c-tabs_rail`, `.ptah-c-modal_rule`, `.ptah-c-modal_sub`,
`.ptah-dark .ptah-alert*`). The modal subtitle was also `gray-400`, below AA in
light mode; it is now `--ptah-text-muted`.

### Changed - `--ptah-*-strong` follows the mode

In dark mode `--ptah-{primary,success,danger,warn}-strong` now resolves to the
matching `-lite`, so a host using `-strong` for text reads in both modes (it
was dark-on-dark). Solid fills under white text use the new invariant
`--ptah-primary-deep` (the bulk-action bar and the active quick-date button
moved to it). **Check:** a host that painted a solid background with
`-strong` under white text should switch to `--ptah-primary-deep`.
docs/CustomScreens.md says which pair to use per mode.

### Added - `ptah.forge.external_pointer_prefixes`

A `*_id` holding an id from another system (`yelll_contact_id`) made
`ptah:forge` generate a `belongsTo` to a model that will never exist (and
`constrained()` for `foreignId`). Columns whose name starts with a configured
prefix (e.g. `['yelll_']`) now get only a comment in the model, an indexed
integer column and a plain faker value.

### Fixed - `forge-select` broke on a label with invalid UTF-8

`options: {{ json_encode($options) }}` became `options: ,` when json_encode
failed, a syntax error that killed the whole select. Options and the initial
value now go through `Js::from(..., JSON_INVALID_UTF8_SUBSTITUTE)`; the bad byte
shows as U+FFFD. The rendered `selected:` changes from `"x"` to `'x'`, which is
the same value in Alpine.

### Fixed - saving the appearance with a misaligned preferences FK was a 500

With `user_preferences.user_id` still pointing at `users` while the identity is
another table, changing the theme on the profile died on the FK. It is now a
warning toast pointing at `php artisan ptah:preferences:realign` (the fix
`ptah:upgrade-check` already flags), and the theme still applies through its
cookie. Other database errors are not swallowed.

## [1.46.4] - 2026-10-19

### Fixed - a column cast to an enum made the listing a 500

Reported on Engepecas ("Pecas solicitadas"): with `'status' => SomeEnum::class`
on the model the value is an enum object, and the badge's `(string) $value` —
and every other `(string)` on the way — died with "Object of class … could not
be converted to string". Only once the screen had a row, so an empty screen hid
it. The value now goes through `Ptah\Support\Scalar::of()` (BackedEnum → its
value, pure UnitEnum → its name) in the cell renderer (badge, select label, any
renderer), conditional row styles, the export, "filter by this value", a kanban
move and the form's searchdropdown check. A `colsMetodoCustom` still receives
the enum itself.

### Fixed - `x-forge-card` cut every popover inside it

The card always had `overflow-hidden`, so an absolute popover inside it — a
forge-select's list — was cut at the card's edge (Engepecas B2B closing
screen: the payment methods trapped inside the card). The card no longer clips;
its background already follows the rounded corners, and the top `img` slot —
the one thing that needs clipping — clips itself (`overflow-hidden
rounded-t-md`). A browser test opens a select inside a card and checks its list
past the card's edge.

### Fixed - `forge-checkbox` had a fixed light border

It carried `border-gray-300`, light on a dark surface, plus the forms plugin's
white unchecked fill. Border and unchecked fill now come from tokens
(`.ptah-c-ctrl_check`: `--ptah-line-strong`, `--ptah-surface`); a checked box
keeps its colour.

---

## [1.46.3] - 2026-10-19

### Fixed - `ptah:config --import` stored an `export-all` file's envelope as the config

The files `ptah:config:export-all` writes (`database/ptah/crud-configs/`) are an
envelope `{model, route, config}`, which only `import-all` unwrapped.
`--import` stored the whole envelope as the config — no `cols`, no
`permissions` where they belong — and said "imported successfully";
`permission:sync` then skipped the screen as having no permissionIdentifier.
`--import` now unwraps it (taking its `route` when `--route` is not given),
refuses an export of another model, and warns when a config has no `cols`.

### Fixed - on row hover, what scrolled under the action column showed through it (dark)

The sticky action column's dark hover tint was `color-mix(surface-hover 30%,
transparent)` — 70% transparent — so a cell scrolling under it (a status badge)
showed behind the buttons. Same for a selected row (`--ptah-primary-soft-d`,
25% over transparent). Both now mix with the canvas instead: the same rendered
colour as the row, but opaque. A browser test pins it.

### Fixed - `ptah:config --list` read only the old config keys

`TableFormatter` read `formEditFields`, `btn*Visible`, `gate*`,
`cacheEnabled`/`cacheTtl`, `customRowStyles`, `leftJoins` — so `--list` of any
current screen showed zero columns, every button "Yes" and cache "No". It now
reads `cols` (actions are the `action` columns), `permissions.*` (gates,
`show*Button`, `permissionIdentifier`), `cacheStrategy`, `exportConfig`,
`contitionStyles` and `joins`, with the old keys as a fallback; columns also
show "In list" and "Form", and custom filters are listed.

---

## [1.46.2] - 2026-10-19

### Fixed - the sidebar logged out through the wrong guard on a second identity's screen

Reported from production (Engepecas: `web` for the panel, `portal` for
customers, each with its own login and logout). The customer portal reuses
`<x-forge-sidebar>`, whose "Sair" resolved its action internally to the ptah
auth module's logout — the panel's. A customer clicking it was logged out and
sent to `/admin/login`; the screen had two "Sair" buttons. Not a regression:
1.45.0's `route_prefix` only made the destination visible.

`forge-sidebar` and `forge-navbar` take `logoutAction`, and `forge-navbar`
`profileUrl` (its "Perfil" had the same problem); `forge-dashboard-layout`
passes both on. Without them nothing changes. CustomScreens.md: "Uma tela de
outra identidade".

---

## [1.46.1] - 2026-10-16

From PetPlace: an automated sweep of its 88 screens (global search + the filter
of every filterable column).

### Fixed - the global search broke on screens with a relation shown by an accessor

`buildGlobalSearchFilters()` searched every relation column in its
`colsRelacaoExibe` — and that is often an accessor (`full_name`), which works
on the listing but is no column: `LOWER(full_name) LIKE ...` failed and, being
an OR in the same WHERE, the whole search came back empty (20 screens). The
search and the column's text filter now use only **real columns**:
`colsRelacaoBusca` (new — a column or a list, dotted paths go deeper:
`["company_name", "user.name"]`) or else `colsRelacaoExibe` when it is a column
of the related table; an accessor is skipped. A plain column that is an
accessor is skipped too. `colsSearchable: false` is now honoured.

### Fixed - a masked column's filter did not apply the mask's transform

The CPF is stored as `52998224725` (`digits_only` on save), but the filter and
the search compared what was typed — `529.982.247-25` — and found nothing. The
column's `colsMaskTransform` (or its mask's store rule: digits, alnum, upper,
lower, trim) is now applied to the typed value.

### Fixed - a listing that failed to load said nothing

A query error became an empty list: the message went to a session flash that
no BaseCrud view shows. It is now a toast — "The search for "x" could not be
run…" when a search is active, the load error otherwise — and the exception is
`report()`ed to the host's handler (Sentry, Flare…), not only logged.

### Fixed - a number typed in a TEXT column was compared exactly

The operator was inferred from the VALUE: `529982` looked numeric, so a CPF
column got `cpf = '529982'`. A text column now always uses `LIKE` — part of a
CPF, a phone, a barcode, a numeric SKU.

---

## [1.46.0] - 2026-10-16

### Added - copy a cell, or filter by its value, from the listing

Resting the mouse on a cell (~300 ms) shows small buttons in its corner, over
the content (no layout or column-width change), outside the row — clicking them
never opens the record. Not on actions/checkbox columns, empty cells, the
footer, or in print. Per screen: `uiPreferences.copyCell` (editor → General),
on by default.

- **Copy** copies the text the user sees — the formatted value — and confirms
  with a toast ("Could not copy" when the browser refuses).
- **Filter by this value** (filterable columns): `filterByCell()` reads the
  RECORD's value through the listing's own query and applies that column's
  filter — "R$ 1.234,56" filters 1234.56, "Ativo" filters `active`, a date its
  whole day, an empty cell the empty ones.

### Added - filter the empty ones in selects and searchdropdowns

Selects get **(empty)** / **(filled)** at the end of their options, and
searchdropdown filters **is empty** / **has value** in their operator list —
before, a select could only filter by one of its values. Text and number
filters already had them; empty-operator filters now also show as a badge.

### Fixed - "is empty" missed text saved as ''

"is empty" checked NULL only, so a phone erased in the form (saved as `''`)
never showed up in "customers without a phone". On a **text** column (read
from the schema) it is now NULL or `''`; "has value" excludes both. On numbers
and dates it stays NULL only — there `''` would compare as 0 (MySQL).

### Fixed - picking "Ativo" in a select filter also brought "Inativo"

A value picked from a select was filtered with LIKE, so `active` matched
`inactive`. It is exact now. A one-day date range is matched with `whereDate`
(it missed `date` columns on SQLite).

### Fixed - the text of a cell could not be selected

Dragging to scroll a wide table (1.31.1) turned any 5 px drag into a scroll, so a
cell's text could not be selected. A drag that starts **on text** now selects
it; on the empty part of a cell it still scrolls.

### Fixed - a clickable row opened while copying

With `configLinkLinha`, selecting text in a row opened the record on mouse-up.
A click that ends a selection inside the row no longer navigates. A
double-click on a word still does (the copy button covers that case).

---

## [1.45.0] - 2026-10-13

From PetPlace: batch writes through the chat ("preview → yes → write") without
depending on the model obeying.

### Added - confirmable write tools (`AiConfirmableTool`)

`preview(array $arguments): AiPreview` + `commit(array $payload): array`. When
the model calls such a tool, ptah runs only `preview()`; the chat shows a card
with the summary, the rows and **Confirm** / **Cancel**, and the model is told
it is awaiting confirmation — it cannot write. The payload stays on the server
under a one-time token (`ptah.ai_agent.confirmation_ttl`, 30 min), bound to the
user, guard, company and conversation. **Confirm** runs `commit()` with exactly
that payload, once (Cache::pull — two clicks or two tabs write once; another
user's attempt does not spend the token), re-checking the tool's permission;
the outcome goes into the conversation with the result kept for the model.

### Added - `/commands` in the chat

`ptah.ai_agent.commands`: `'/name' => tool, arguments, description,
permission`. A command runs its tool directly — no dependence on the model
choosing it — and the model only words the answer; a confirmable tool shows its
preview card. Typing `/` lists the commands the user may run (permission and
the tool's own gate). Only `/name` alone on the line is a command.

### Fixed - tool results went to the browser

Since 1.44.3 the stored messages carry up to 8 KB of tool output each, and the
widget copied them whole into its public Livewire state — sent back and forth on
every request. The widget now drops them; they stay in the conversation for the
model.

---

## [1.44.3] - 2026-10-12

From PetPlace, building a "preview → yes → write" flow over dozens of products.

### Fixed - a write tool ran, and the user read "could not finish"

When the model ran tools and then wrote nothing, the turn ended with
`ai_empty_turn` — after the tool had written. The user said "yes" again and got
"no pending preview". Now ptah makes one more request **without tools**, handing
the model what the tools returned, only to word the answer — nothing can run
twice. If even that is empty, the user reads "The action was executed (tools),
but I could not write the answer", not "could not finish". An empty turn is now
logged as **error** (the warning vanished under `LOG_LEVEL=error`), with the
tools that ran.

### Fixed - what the tools returned was gone on the next turn

Only the user's message and the final text were stored, so on "yes" the model
no longer had the preview it had just shown (it asked for the product ids
again). Each tool result is now stored with the answer (up to
`ptah.ai_agent.tool_result_history_bytes`, default 8000, `0` = none) and sent
back on the next turns as the tool call + result it was — inside the stored
assistant message, so the `max_history` trim never splits a call from its
result. A tool opts out with `keepResultInHistory(): bool`. The widget does
not show them.

### Added - `AiChatService::complete()`

`complete(string $system, string $prompt, ?int $configId = null): string` — a
one-shot call to the configured model (no tools, no conversation), applying
and restoring the provider config like a chat turn, inside a turn or outside
one (job, command). For a tool that needs the model to generate content
server-side.

### Docs

AiAgent.md: tool results in the conversation, and "keep the model's part
small" for write tools — generate the content on the server, confirm with a
small argument.

---

## [1.44.2] - 2026-10-11

From PetPlace (xAI/Grok). Both silent — nothing in the log.

### Fixed - AI tool parameters of type `array`/`object` reached the model as `string`

`AiToolRegistry` knew only number, integer and boolean; everything else —
`array`, `object`, an `enum` — was declared to the provider as a string. The
model sent the list as text, `is_array()` was false, and a batch tool did
nothing ("sim" four times, nothing saved); a list of ids came through as its
first id. Those properties now go to Prism as their own JSON Schema
(`RawSchema`: `items`, `properties`, `required`, `enum` preserved), so the
tool receives a real PHP array. A provider that still sends text has it
JSON-decoded before `execute()`. Hosts that `json_decode` it themselves keep
working. AiAgent.md now lists the supported types.

### Fixed - a long AI conversation lost its beginning for good

The history is trimmed to `max_history` (20) for the model's context — and
that trimmed list was what got saved, so from the 11th exchange on every answer
erased the oldest messages from the database; the widget and the history (⏱)
could not bring them back. The trim now applies only to the context; the
conversation is stored whole, up to `ptah.ai_agent.max_stored_messages`
(`PTAH_AI_MAX_STORED_MESSAGES`, default 500, `0` = no limit). Messages already
lost before this version cannot be recovered.

---

## [1.44.1] - 2026-10-11

### Fixed - on a tablet the hamburger darkened the screen but did not open the menu

Between the phone and desktop widths (768-1023 px) the sidebar is the narrow
icon rail. The hamburger set `sidebarOpen`, which showed the backdrop, but the
rail stayed narrow — it only opened with the mouse over it, and the backdrop
stayed until the hamburger or a link was clicked again. On a phone the same
flag slides the whole sidebar in, so only the tablet width was affected.
`sidebarOpen` now opens the rail to full width there too (labels included),
and clicking the backdrop closes both. A browser test at 900 px pins it.

---

## [1.44.0] - 2026-10-11

### Changed - Swagger in PHP attributes, not docblock annotations

Everything the `api` module generates documented the API with `@OA\...`
docblock annotations. swagger-php 6 — what `composer require
darkaonline/l5-swagger` installs today (l5-swagger 11) — reads only PHP
attributes unless `doctrine/annotations` is installed, so
`l5-swagger:generate` found no `Info` and no paths (projeto Cher report).

Now generated as attributes (`use OpenApi\Attributes as OA;` +
`#[OA\...]`): `SwaggerInfo.php` (Info, SecurityScheme, Server), the API
controller (Get/Post/Put/Delete with their parameters, bodies and
responses), the Create/Update API requests (`OA\Schema`) and the model's
`OA\Schema` — also when `--api` is added to an existing model (inserted once;
an old `@OA\Schema` docblock still counts as "already there"). Validated by
generating a full entity and reading it with swagger-php 6.13: info, server,
bearer scheme, 3 schemas and the 5 paths come out.

The app name and contact now go into single-quoted PHP strings, so they are
escaped (`Joe's Shop` would have broken the file).

**Upgrading:** files already generated are not touched. They keep working
with swagger-php 3-5 (+ doctrine/annotations); on swagger-php 6, regenerate
them or convert by hand. Attributes need swagger-php 4 or newer — a host
pinned to l5-swagger 8 (swagger-php 3) should stay on 1.43.x for new API
scaffolds.

---

## [1.43.3] - 2026-10-10

The rest of the `ptah-melhorias.md` report (projeto Cher).

### Added - a logo from the config

`ptah.brand.logo` / `ptah.brand.logo_dark` (`PTAH_BRAND_LOGO`,
`PTAH_BRAND_LOGO_DARK`): a URL or a path under `public/`, shown on the login
screen, the sidebar and the navbar instead of the initial of `app.name`. The
dark variant shows under the dark theme (it starts hidden in the markup, so a
host whose CSS is not rebuilt sees only the light one, never both). A
`logoUrl` prop still wins. Only http(s) or relative URLs are accepted.

### Changed - the `ptah.can` JSON 403 carries the API envelope

With the `api` module on, the 403 also carries the `BaseResponse` envelope
(`success: false`, `message`, `data: null`, `errors.permission`). Added, not
replaced: `error`, `key` and `action` stay for clients that read them.

### Fixed - the `index` field modifier was ignored

`status:string:default(open):index` was documented in Commands.md but the
parser dropped `:index`; the migration had no index. It is now emitted
(skipped with `unique`, which indexes already). Commands.md also warns that
PowerShell splits an unquoted `--fields` at every comma (`decimal(5,2)` →
`decimal('x', 0, 2)`).

### Docs

- QuickStart: "One company or many" — `multi_company`, the session company in
  tests and API calls, and why there is no fallback to a default company.
- Permissions.md showed the wrong keys for the `ptah.can` JSON 403.

---

## [1.43.2] - 2026-10-10

From the `ptah-melhorias.md` report of a project in development.

### Fixed - the gear menu showed admin links to every user

Companies, Departments, Roles, Pages, ACL, Audit, Menu and AI models were
listed for any signed-in user; the screens answered 403. Each link now follows
the gate of the screen it opens (structure → `ptah_can_manage_structure()`,
ACL → master, AI → `ai.config` read or master). With the company module on the
menu still exists for everyone, holding only the company switcher on a phone.

### Fixed - the configured brand color never showed

The default accent ("azul") has a CSS rule that always beat the
`--color-primary` the layout injects from `ptah.theme.colors.primary`. A new
"Brand" accent has no CSS rule, so the configured color shows; it is the
default when the host set its own primary (anything but the package's
`#5b21b6`). A host that never set one keeps the blue it had, and a user who
picked an accent keeps it.

### Fixed - downloading an Excel/PDF opened a blank tab

The export opened its download URL in a new tab; the answer is an attachment,
so the file downloaded and the tab stayed open and empty. It now downloads in
place (a temporary `download` link). Only the print screen opens a tab — it
has something to show.

### Fixed - the PDF cut off columns

The PDF was always A4 portrait: `exportConfig.orientation` (editor → General,
default landscape) was saved and never read. It is now honoured, and a
portrait page (or no choice) with more than 6 columns turns to landscape. The
table takes the page width (`table-layout: fixed`, wrapping text) and the type
shrinks as columns grow, instead of running off the right edge. Same for the
queued PDF export.

### Fixed - `forge-select` placeholder in English

The default placeholder was a fixed `Select...`; it now follows the locale
(`Selecione...` in pt_BR).

### Docs

- InstallationGuide no longer says pt_BR is unmaintained (a test keeps
  en/pt_BR in parity).
- Configuration.md showed `colsOptions` for a select column — never read by
  ptah and rejected by the import validator. It is `colsSelect`
  (`{"Label": "value"}`).

---

## [1.43.1] - 2026-10-02

### Fixed - a streamed AI answer could end empty

Reported on PetPlace (xAI / Grok `grok-4`): on a conversation with history, a
question that needed a tool came back from `stream()` in ~3 s with no tool run
and no text — no exception, nothing in the log, an empty bubble. The same turn
through `send()` worked. Prism's xAI stream handler skips the rest of a chunk
that carries reasoning, so a tool call in that chunk was lost.

- On xAI the reasoning is no longer read from the stream (the widget never
  shows it; the request is unchanged).
- A stream that ends with no text and no tool run is logged (warning) and the
  turn is run once more without streaming. Never after a tool has run: that
  would repeat its effect.
- A turn that still has no text — streamed or not — stores and shows "I could
  not finish this answer. Please try again." and logs provider, model and
  steps, instead of an empty bubble.

### Added - `ptah.ai_agent.max_steps`

Tool rounds per turn, `PTAH_AI_MAX_STEPS` (default 5, 1-50) — it was a
private constant.

### Fixed - "Mark all as read" gave no feedback

The badge went away but the list barely changed (read notifications stay in
it), so the click looked like it did nothing. It now confirms with a toast:
"2 notifications marked as read", or "No unread notifications".

---

## [1.43.0] - 2026-09-30

From the PetPlace ERP reports on 1.42.1.

### Fixed - the config editor was a 500 for the admin

A `colsTipo: action` column written by hand (or imported) with only the
essential keys passes the validator and works on the listing, but the editor
read `actionIcon` / `actionPermission` without a default: "Undefined array
key", and since the editor is drawn on the page of whoever may configure, the
whole screen was a 500 for master/admin only. A new test opens the editor with
a minimal column of every type (and opens each one for editing).

### Fixed - two totals of one field: the last overwrote the others

`totalizadores` with sum AND avg of the same field — the docs' own example —
kept only the average, and the footer showed it under "Total" as if it were
the total. Every aggregate is now kept (`$totItems`); the footer and the print
screen show all of them under the column, each named when there is more than
one. `$totData` stays one value per field (now the FIRST declared). A `count`
is no longer formatted as money under a currency column.

### Fixed - `period` of a dashboard widget had only a start

`period('month')` was `>= first day` with no end, so a future date (an
appointment) counted "this month". Now closed at both ends.

### Added - `actionPermission` accepts a ptah ACL key

`"actionPermission": "agenda:update"` → `ptah_can('agenda', 'update')`, with
the Permissions module on — the same check the dashboard `permission` uses.
Any other value, or the module off, is a Gate as before.

### Added - dashboard: value trends, `breakdown`, groups

- `trend` takes `aggregate` (`count`/`sum`/`avg`), `field`, `format` and
  `group` (`day`/`week`/`month`); `days` is the window (`'group' => 'month',
  'days' => 365` = 12 bars). Grouped in the database (it fetched the date of
  every row of the window before); an average is sum ÷ count.
- New `breakdown` widget: totals per category (`group_by` a column or
  `relation.column` of a belongsTo), top `limit` plus one "Others" bar,
  optional `labels`, same `where`/`period`/`permission`/company as the rest.
- `widgets` may hold named groups next to the flat list (the default group,
  shown on /dashboard): `@include('ptah::dashboard.widgets', ['group' => 'financeiro'])`.

Points of `trend` keep `date` and `count`, and gain `label`, `value` and
`display`.

---

## [1.42.1] - 2026-09-29

### Fixed - the form opened editable before it was loaded

Reported on the first real use of 1.42.0: the "New" modal opens at once (in the
browser) and the server's answer arrives after, so the fields showed empty and
editable, and the draft appeared only later — anything typed in that gap was
overwritten when the answer (or the draft restore) arrived. The same gap
existed before drafts, on every screen: the answer to "New" reset what had
already been typed.

The fields now stay locked with a "Loading…" overlay (`inert`, `aria-busy`)
from the click until the form is ready — including the draft restore — and
then the first field gets the focus. A 10 s guard unlocks it if an answer never
comes.

### Changed - the draft comes back in the same round trip as the form

Restoring took two requests: open the form, then (once the key arrived)
restore the draft and redraw. The browser now builds the draft key itself —
the page carries the user/screen prefix — reads localStorage at the click, and
sends the draft WITH the request that opens the form (`formDraftIncoming`).
The server applies it in that same answer; on an edit it first checks the
record's fingerprint and, if the record changed, drops the draft and says so.
One round trip, as fast as opening the form without a draft. The old
two-request path stays as a fallback.

---

## [1.42.0] - 2026-09-29

### Added - form draft kept in the browser (`formDraft`)

Opt-in per screen (editor → General → Features, or `formDraft.enabled`): what
the user types in the create/edit modal survives closing it, in the browser's
`localStorage`. One draft per user + screen + mode + record, so "New" never
shows an edit's values and each record id keeps its own; an edit draft is
dropped, with a notice, when the record changed in the database since. "Clear
all" (New) and "Revert to original" (edit) appear when a field differs; a
successful save deletes the draft. Passwords, uploads, `$hidden` and denied
columns, audit fields and `formDraft.exclude` never go into it. Drafts are
cleared on logout through the package's forms, when another user's page loads
in the same browser, and after `formDraft.ttlDays` (7). See BaseCrud.md § Form
draft.

---

## [1.41.11] - 2026-09-28

**Security release.** The LOW findings of the 28/09/2026 surface audit — with
this, every finding of that audit is closed. Each behaviour fix has a test that
fails on 1.41.10.

### Security - listing and trash

- `perPage` is client-writable and had no ceiling: `set('perPage', 1000000)`
  dumped the table past the export gate. Clamped to `ptah.crud.max_per_page`
  (default 200).
- `showTrashed` showed the deleted rows to any reader; the trash now answers to
  `showTrashButton` / `permissions.restore`, and its counter stays inside the
  screen's scope (it counted every company's deleted rows).
- The calendar's `end` column was not checked against the denied columns — an
  event's length revealed the date.

### Security - form and import values

- A `select` value was checked against its options only with an explicit
  `in:` rule; it now must be one of `colsSelect` on save.
- A numeric searchdropdown id in a spreadsheet passed straight through; the
  import now applies the same in-scope check as the form (1.41.7).
- Bulk export ignores no limit any more: it honours `exportConfig.maxRows`.

### Security - auth, AI and settings

- The 2FA challenge had a per-user+IP limit only (multiplied by rotating IPs):
  there is now a per-user ceiling too, and an e-mail code dies after five
  wrong attempts (`TwoFactorService::forgetEmailCode()`).
- The AI config screen re-checks `ai.config` on every request, not only on
  mount.
- The chat caps the message length (`PTAH_AI_MAX_MESSAGE_CHARS`, 8000) in
  `send()` and in the public `processAiMessage()` listener, and re-checks the
  attachments' count, type and size when sending — a direct
  `$wire.uploadMultiple('attachments', …)` skipped the checks.
- A `secret` setting no longer reaches the browser (the screen only masked the
  input; the value was in the snapshot), and saving with it blank keeps it.
- A dashboard widget that throws shows its raw message only in debug — a
  `QueryException` exposed SQL, table and connection to every viewer. The
  package's own definition errors still show.

### Known, by design

`crudConfig` is `#[Locked]` but public, so the whole screen config (hook
expressions, gate names, joins) is in the Livewire snapshot. Since 1.41.6 no
public method dispatches on it and since 1.41.7 hooks cannot reach objects, so
it discloses configuration, not capability.

---

## [1.41.10] - 2026-09-28

**Security release.** The BaseCrud and permission MEDIUM findings of the
28/09/2026 surface audit. Each fix has a test that fails on 1.41.9.

### Security - "show all columns" listed attributes the model hides

`colsVisibleList: false` is a default the user can undo from the column
chooser, so a form-only `password` column showed its hash in the table, the
cards, the export and the print — the cell reads through `getAttribute()`,
which ignores `$hidden`. A `$hidden` attribute is now never a list column.

### Security - opening a record sent every attribute to the browser

`openEdit()` filled `formData` with `toArray()`: every non-`$hidden` attribute
reached the Livewire payload, including ones the screen never configured
(cost, credit limit). Only the configured fields (and the key) go now; a
relation column keeps its loaded relation, as before.

### Security - bulk force delete erased live records

It used `withTrashed()`, so a user allowed to send rows to the trash could
delete ACTIVE rows permanently, with no undo. It now deletes only what is
already in the trash.

### Security - custom bulk actions skipped the config gate

`executeBulkAction()` checked the RBAC but not `showEditButton` /
`permissions.edit`, and its `crud-bulk-action` event carried the client's
selection instead of the ids in scope. Both fixed.

### Security - the import limits could be skipped

A file refused for its size or row count stayed in `importFile`, and calling
`previewImport()` / `runImport()` directly imported it anyway — a million rows
in one transaction. A locked `importAccepted` flag, set only when the file
passes, now gates both.

### Security - exports were owned by a user id alone

On a host with two guards, user 7 of one listed and downloaded the exports of
user 7 of the other; every guest shared every guest's queued exports. An
export now records its guard in the payload (no schema change) and is owned by
the id ON that guard, in the download, the print, the file route and the
exports panel; a guest owns none. Exports written before 1.41.10 belong to the
default guard.

### Security - losing a role kept the company for an hour

The user's companies are cached for 3600 s and the `UserRole` observer cleared
only the permission cache, so a user who lost their role in company B could
still switch to it. Role changes now clear the companies cache too.

### Security - the users screen ignored `user_query_scope` in the role modal

`bindingUserId` was client-writable and `openUserModal()` / `addRole()`
accepted any id, so a master limited by the scope could grant roles (MASTER
included) outside it; `removeRole()` deleted any user's role by id. The modal
user is now locked, resolved through the scope, and roles are removed only
from that user.

---

## [1.41.9] - 2026-09-28

**Security release.** The XSS and link findings of the 28/09/2026 surface
audit. Each fix has a test that fails on 1.41.8.

### Security - menu children and the sidebar's quick jump ran `javascript:` URLs

Only the first-level sidebar item went through `SafeUrl`. A child item, and
the quick jump (which does `window.location.href = item.url`), rendered or
followed a stored `javascript:` URL — a row written before 1.34.8, when any
signed-in user could edit the menu, or by a seeder. Both now use `SafeUrl`.

### Security - notification links used the bypassable regex

`NotificationService::safeUrl()` still matched `^\s*javascript:`, which lets
`java<TAB>script:` and `\x01javascript:` through — the browser strips both.
It now uses `SafeUrl`, which reads the URL the way the browser does.

### Security - a searchdropdown value broke out of its JS string

The option's value went into `wire:click="selectDropdownOption('…', '{{ value }}', …)"`
unescaped for JavaScript: a text value column (a code, a SKU) holding a quote
ran script for whoever opened the dropdown. Every argument is now a JS literal
(`Js::from`), in the form and in the filter panel, and so are the saved-filter
names and the row link (`configLinkLinha`, which also goes through `SafeUrl`).

### Security - the colour renderer accepted CSS

`e()` keeps a value inside the attribute, not out of the declaration: a value
like `#000;position:fixed;inset:0;background:url(…)` in a `color` column
covered the whole page. Only a colour (`#hex`, `rgb()`/`hsl()`, a named colour)
reaches `style=""` now — anything else shows as text — and a badge's `#hex`
colour from the config is held to the same rule.

---

## [1.41.8] - 2026-09-28

**Security release.** The auth findings of the 28/09/2026 surface audit: with a
stolen session, each one turned a temporary theft into a permanent one. Each
fix has a test that fails on 1.41.7.

### Security - 2FA could be changed without the password

`disableTwoFactor()`, `initTotp()`, `enableEmailTwoFactor()`,
`loadRecoveryCodes()` and `regenerateRecoveryCodes()` ran on the session
alone. They now require the current password (`twofa_password`, a field at the
top of the 2FA tab).

### Security - setting up TOTP overwrote the working secret

`enableTotp()` wrote the new secret before any code was confirmed, so opening
the setup on an account that already had TOTP broke the owner's authenticator.
The profile now uses `TwoFactorService::startTotp()`, which writes nothing,
holds the secret in a locked property, and `confirmPendingTotp()` saves it only
when a code generated from it verifies.

### Security - a new password did not end the other sessions

Changing the password on the profile now deletes the other sessions and
rotates the remember-me token; resetting it through the e-mail link ends every
session of the account.

### Security - revoking a device left its remember-me cookie working

The revoked device signed itself back in on the next request. Revoking one
session, or all the others, now rotates the remember-me token.

### Security - "forgot password" told who has an account

It answered "We can't find a user with that email address" for an unknown
e-mail, and the broker's throttle (which only applies to real accounts) leaked
the same. The answer is now always "If an account exists for this e-mail, a
recovery link is on its way", and a per-IP limit (10 per 5 minutes) sits next
to the per-e-mail one.

---

## [1.41.7] - 2026-09-28

**Security release.** The HIGH findings of the 28/09/2026 surface audit. Each
fix has a test that fails on 1.41.6.

### Security - inline hook expressions could run SQL

`record` and `user` reached ExpressionLanguage as Eloquent models, and it calls
methods on objects: `record.newQuery().update({...})`,
`record.getConnection().select(...)` or `user.forceFill({...}).save()` in a
hook ran against the database. They are now fields in a method-less object —
`record.status` still reads, a method call has nothing to call — and `now()`
returns text instead of a Carbon object. **Behaviour change:** an inline
expression that called a method on `record`/`user` stops working; use a hook
class (`@App\CrudHooks\X::beforeSave`) for logic.

### Security - two queued exports in the same second shared a file

The file name was the model plus the second, so two owners exporting the same
screen in the same second wrote one file and one downloaded the other's data
(the download gate checks the export record, not the file). The name now
carries the export id and a random suffix.

### Security - a date range on any column was a search oracle

`dateRanges` is client-writable and was checked only against denied columns:
a forged range on `password` made a `whereBetween` over the hash (the date
strategy falls back to raw bounds when they do not parse), and counting rows
extracted it. Date ranges now go through the same gate as `filters` — a field
the screen offers, never a `$hidden` one — and `quickDateColumn` is limited to
the configured column or a filterable one.

### Security - a save could move a record to another company or parent

When the company column or the master-detail FK was also a form field,
`formData` could set it: an update moved the row to another company, a detail
row was attached to another parent. `save()` and the import's upsert now force
the active company and every locked filter onto the write.

### Security - the searchdropdown crossed companies

It listed the related table without the company scope (labels, `labelTwo`,
`labelThree` — a customer's CPF, for instance), and the chosen value was
accepted without a check. The list now keeps the active company (rows with no
company stay, as shared catalogues), and `save()` refuses a searchdropdown
value the dropdown could not have offered — an existing value on an update
still passes.

### Security - changing the profile e-mail did not ask for the password

With a stolen session, changing the e-mail and asking for a password reset
took the account for good (and moved the e-mail 2FA code to the attacker). The
e-mail now changes only with the current password, and must be unique.

---

## [1.41.6] - 2026-09-28

**Security release — upgrade now.** Found by the surface audit of 28/09/2026.

### Security - CRITICAL: two public Livewire methods executed code the browser chose

Livewire lets the client call every public method a component declares, with
arguments it picks, and returns the result. Two methods that are public only
so views can call them turned out to dispatch to code named in their
arguments. Any signed-in user on a screen that renders them could:

- **`SearchDropdown::formatValue($value, $mask)`** — a mask of `Class@method`
  resolved and called any class: `Illuminate\Filesystem\Filesystem@get` read
  `../.env` (APP_KEY, database credentials), `DatabaseManager@unprepared` ran
  arbitrary SQL, `Console\Kernel@call` ran artisan commands.
- **`BaseCrud::formatCell($col, $row)`** — a forged `colsMetodoCustom` called
  any method of any `App\Services` class with the caller's arguments —
  including `BaseService::all()`, `find()`, `delete()` and `truncate()` on every
  service `ptah:forge` generates.

Both stay public (views and hosts call them) and are now refused to the
browser: the new `#[Ptah\Support\ServerOnly]` attribute marks a method, and
PtahServiceProvider answers a client call to it as "method not found". The
same mark covers the other public methods that return data built from their
arguments or outside the read gate (`getRowStyle`, `buildExportPayload`,
`rowActionAllowed`, `kanbanColumns`, `calendarGrid`, `rows`,
`totalizadoresData`, …). `ServerOnlyMethodTest` fails when a public method that
returns data is left unmarked; with the hook disabled, the two exploit calls
succeed and the test fails.

**If you subclass BaseCrud:** every public method you add is callable from the
browser with forged arguments. Mark helpers `#[\Ptah\Support\ServerOnly]` or
make them protected (views can call protected methods through `$this`).

---

## [1.41.5] - 2026-09-28

### Fixed - the `searchdropdown` custom filter never worked, and is no longer offered

It came in as a draft and never ran: the panel called
`searchDropdown('cf_<field>')`, which looks for a COLUMN of that name and
returns nothing; a click would have written the choice into the edit form,
not the filter; and the wizard stored a table name, where the searchdropdown
only resolves a model or a service. `--filter="…:searchdropdown:sd_model=…"`,
documented with examples, dropped its `sd_*` options on normalisation.

- `searchdropdown` is no longer a custom-filter type: the editor, the filter
  wizard and `ptah:config --filter` no longer offer it (the CLI now refuses it
  as an invalid filter type), and the docs' examples are gone.
- A custom filter already saved with it renders as the text filter, which
  filters for real by the value typed (the runtime already treated the type as
  text).
- The searchdropdown filter that works is the column's: a filterable column of
  type `searchdropdown` gets one in the panel.

With this, the list of written-and-unread keys frozen by
`ConfigKeyReachabilityTest` in 1.41.2 is empty.

### Fixed - custom filters were hidden on a screen with no filterable column

The filter panel rendered its grid only when some column was filterable, and
the custom filters live in that grid — a screen whose only filters were custom
ones showed an empty panel.

---

## [1.41.4] - 2026-09-28

The rest of the keys `ConfigKeyReachabilityTest` froze in 1.41.2: settings a
writer stored and the screen ignored.

### Fixed - wired to the runtime

- **`colsRendererFormat`:** the wizard asked for a date format and the listing
  always used `d/m/Y`. The `date` and `datetime` renderers now use it (the
  output is escaped, since the format comes from the config); without it the
  defaults are unchanged.
- **The filter wizard** wrote `colsFilterOptions`, `colsFilterWhereHas`,
  `colsFilterRelationField` and `colsFilterAggregate`, which the normaliser
  dropped: a select filter built interactively had no options and a relation
  filter had no relation. It now writes the runtime's own keys (`field`,
  `label`, `operator`, `colsSelect` as label => value, `whereHas`,
  `field_relation`, `aggregate`).

### Removed - promises nothing implemented

- **`actionPosition`** (`row`/`bulk`/`both`): every action renders on the row.
  The wizard no longer asks, and the docs no longer offer it.
- **`colsMaskDecimalPlaces`:** the registered mask owns its decimals; the
  wizard's question was stored and dropped.
- **`colsMaskRegex` and the `custom_regex` mask option** in the editor: the
  mask was never registered, so the field was a plain input and the regex was
  ignored. `--column="…:mask_regex=…"` is now reported as an unknown option.
  Saved configs with `colsMask: custom_regex` still validate, and `ptah:check`
  already warns that the mask is not registered.
- **`configEsconderId`:** `ptah:forge` wrote it and nothing read it.

### Docs - the custom-filter reference taught keys the runtime never read

Configuration.md documented `filters[]` with `colsFilterField`/`colsFilterLabel`/
`colsFilterOperator`/`colsFilterOptions`/…; the runtime reads `customFilters[]`
with `field`/`label`/`operator`/`colsSelect`/`whereHas`/`field_relation`/
`aggregate`. The table and the examples now show what works.

### Known - a searchdropdown custom filter never returns results

Found while fixing the above: the panel calls `searchDropdown('cf_<field>')`,
which looks for a COLUMN of that name, finds none and returns nothing. Its
source keys (`colsFilterSd*`) are frozen in the guard and listed in
KnownLimitations.md; the fix is its own release.

---

## [1.41.3] - 2026-09-28

### Fixed - `colsPlaceholder` never reached the form

`--column="…:placeholder=…"` and the interactive wizard stored it, and the
docs taught it, but the form rendered every field without a placeholder. It
now reaches the regular input and the masked input; on a masked field with
no placeholder configured, the mask's own placeholder still shows. First of
the ten keys frozen by `ConfigKeyReachabilityTest` in 1.41.2.

---

## [1.41.2] - 2026-09-28

### Added - a guard for config that is written and never read

`actionPermission`, `actionConfirm` and the editor's `permissions` block (all
fixed in 1.41.1) share one defect: a writer stores a key the runtime ignores,
so the user configures something and nothing happens. `WizardKeyReachabilityTest`
did not catch them because it only scanned the column wizard and counted any
file under `src/` as a reader — including the parser, the wizard and the
editor, which only write the key.

`ConfigKeyReachabilityTest` scans every writer (the wizards, the CLI parsers,
the visual editor and `ptah:forge`'s config generator) for `cols*`, `action*`
and top-level keys, and accepts only runtime code as a reader. With the
1.41.1 fix reverted, it names `actionPermission` and the three files that
write it.

It found ten keys that are written and unread today. They are frozen in the
test (the list may only shrink) and listed in KnownLimitations.md § Settings
the screen does not apply, to be fixed one release at a time:
`colsPlaceholder`, `colsMaskRegex`, `actionPosition`, `colsMaskDecimalPlaces`,
`colsRendererFormat`, four `colsFilter*` keys from the filter wizard, and
`configEsconderId`.

No runtime behaviour changes in this release.

---

## [1.41.1] - 2026-09-28

Three published defects found while planning 1.42.

### Security - saving in the visual editor erased permissions it has no field for

`buildConfigArray()` rewrote the `permissions` block whole, so a save from the
editor dropped `permissions.history`, `.attachments`, `.import` and any other
gate set through `ptah:config --set` — the screen looked protected and was
not. The block is now merged with what is stored.

### Security - row actions ignored `actionPermission` and `actionConfirm`

Both were written by the CLI, the wizard and the editor (whose tooltip says
"Gate name required to see this action") and read by nothing: every custom
action showed to every user and ran without asking. Now:

- `actionPermission` hides the button from a user the gate refuses (checked
  with `Gate::forUser`, so it works for any Authenticatable). A `livewire`
  action still reaches the host's method, which must check on its own.
- `actionConfirm` asks before running: `wire:confirm` on livewire actions,
  `confirm()` on link and javascript ones, with `actionConfirmMessage` or
  "Are you sure?". Both are now in the editor's action form.

**Behaviour change:** an action that declares `actionPermission` disappears
for users without that gate — which is what the setting always claimed.

### Fixed - "Duplicate" was hidden from who can only create

The actions column rendered only for users who can edit or delete, so a
create-only role never saw the Duplicate button.

---

## [1.41.0] - 2026-09-28

### Added - a delete can be refused, with a reason

Found in an ERP on 1.40.0: a brand, category, unit or supplier could be
deleted while in use, leaving active products pointing at a deleted record.
BaseCrud had no way to say "this one cannot go". Now, for single, bulk and
force delete:

- `Ptah\Contracts\GuardsDeletion::deletionBlockedReason(): ?string` on the
  model — asked before the confirmation opens, and again on delete.
- `lifecycleHooks.beforeDelete` (editor → Hooks → "Before Delete", and in the
  `ptah:make-hooks` stub). Throw `CrudHookAbort` to give the reason. Unlike the
  save hooks, any failure of `beforeDelete` refuses the delete
  (`lifecycleHooksCritical.beforeDelete: false` opts out).
- Bulk delete skips the refused rows, keeps them selected and says how many
  were left out and why.

See BaseCrud.md § Refusing a delete.

### Fixed - "Deleted" was shown for a delete that did not happen

- A `deleting` event returning `false` cancelled the delete, but the toast said
  "Deleted", offered Undo and fired `crud-deleted`. Now it says it was not
  deleted.
- A `deleting` event that threw was a 500. Now it is an error toast.
- `deleted_by` was written before `delete()`, so a refused delete left an
  active row marked as deleted. It is now stamped only after the soft delete.
- The bulk toast and `crud-bulk-deleted` counted the selection, not what was
  deleted.
- Bulk delete no longer runs in a single transaction: one refused row used to
  roll back (or, with an exception, abort) the whole batch.

---

## [1.40.0] - 2026-09-26

Two more findings from the PetPlace circuit, run against 1.39.0.

### Security - AI tools declare who may use them (#14)

Every registered tool was offered to the model for every chat user, and ran
its query without knowing who asked — an attendant could read the whole
receivables ledger, summed across branches. New optional contracts:

- `Ptah\Contracts\AiToolAuthorizable::permission(): ?array` — `[key, action]`
  checked with `ptah_can()`. The registry does not offer the tool to a user
  without it, and checks again when the model calls it (`code: forbidden`).
  Static, so the decision is made before the tool is built. `null` declares a
  tool deliberately open; the three built-ins do.
- `Ptah\Contracts\AiToolContextAware::withContext(AiToolContext)` — the user and
  the active company, handed to the tool right before each `execute()`.
- `ptah:check` lists host tools that declare neither, and reports a declared
  key that is not a registered page object (`ungated_ai_tools` in `--json`).

Tools that implement neither keep working as before. See AiAgent.md § Who may
use a tool.

### Fixed - modal title took the label of a shared permission key (#13)

1.39.0's `humanTitle()` used the page object label of the screen's
`permissionIdentifier`. An area key shared by several screens (`financeiro`,
`clientes`) carries the label of whichever screen registered it first — often
a model path — so the Pets screen said "Novo Clients/Client". The label is now
used only when no other screen uses the key and it contains no `/`.

- `displayNameSingular` and the new `displayNameGender` (`m`|`f`, "Novo" /
  "Nova") are editable in the editor's General tab.
- `ptah:permission:sync` labels new pages and page objects with the class name
  in words instead of the model path. Existing labels are not rewritten.

---

## [1.39.0] - 2026-09-26

Twelve findings from the PetPlace test circuit, each reproduced and fixed with
a test that fails on 1.38.0. Security first.

### Security - realtime broadcast no longer defaults to a public channel (#12)

`broadcast.type` is `public` | `private` | `presence` (`private: true` still
works) and `broadcast.perCompany` suffixes the channel with `.{companyId}`. The
editor offers both, warns when the channel is public and previews the listener
key; `ptah:check` warns too. BaseCrud.md § Broadcast was rewritten: the event
should carry no payload, use a `PrivateChannel` and authorize it with
`Broadcast::channel` + `ptah_can` — the previous example leaked record data to
any visitor.

### Fixed - a masked field kept its value through a searchdropdown round trip (#1)

Typing into a masked or money field while another request was in flight lost
the value when that request's response morphed the form. The typed value is
now kept per component and field and re-applied after the morph.

### Fixed - an unknown permission key no longer denies in silence (#2)

A key that is not a registered page object logs a warning once per request in
debug. `ptah:check` lists every `@ptahCan`, `ptah_can()`, `ptah.can:` and
screen `permissionIdentifier` key that is not registered (`unknown_permission_keys`
in `--json`).

### Added - kanban `locked` columns and `transitions` (#3)

`kanbanConfig.locked` columns accept no drop and let no card out;
`kanbanConfig.transitions` lists origin → allowed destinations; `lockedMessage`
is the toast and column hint. The board offers only allowed destinations and
`moveCard()` checks the rule again on the server. See BaseCrud.md § Workflow
statuses.

### Fixed - `colsDefaultValue` fills the "New" form (#4)

It was stored and ignored. Also reachable as `--column="...:default=x"` and in
the editor ("Default value on New").

### Fixed - `ptah:check` NOT NULL false positives (#5)

Skipped when the screen has no "New" button; columns filled by a
`merge(data, {...})` beforeCreate formula count as filled; a class hook
(`@Class::method`) turns the warning into `info`.

### Fixed - `ptah:upgrade-check` no longer asks to remove keys the code reads (#6)

`auth.route_prefix` is back in the shipped config, and a key is reported as
unused only when nothing in `src`, `routes` or the views reads it.

### Added - intentional view overrides (#7)

`ptah.intentional_overrides` (or a `ptah:intentional-override` comment in the
view) marks a published view as deliberately diverged; upgrade-check counts it
as info instead of flagging it on every release.

### Fixed - modal title showed the model path (#8)

The modal uses `displayNameSingular`, then the page object's label, then the
headline of the class name — never `Inventory/ProductStock`.

### Added - English aliases in the br mask preset (#9)

`phone`, `zipcode`, `zip`, `postal_code`, `document`, `plate` resolve to the br
masks; a host definition under the same name still wins. `ptah:check` warns on
a `colsMask` that is not registered.

### Added - board `with` and accessor titles documented (#10)

`kanbanConfig.title` / `calendarConfig.title` may name an accessor;
`kanbanConfig.with` / `calendarConfig.with` eager-load the relations it reads
(names that are not relationships are ignored).

### Fixed - `forge-page-header` on a phone (#11)

Title and actions stack below `sm` and the actions wrap, instead of scrolling
the whole page sideways.

---

## [1.38.0] - 2026-09-25

Four ready-made pieces every business app asks for, and the switches for them
(and for 1.37.0's import and history) in the visual editor.

### Added - Features section in the visual config editor

Import (mode and key), history, attachments, the board field and the calendar
dates are now switched on from the gear icon → General → Features. Import and
history were reachable only through `ptah:config --set`, and users could not
find them.

### Added - board (kanban) and calendar views

`kanbanConfig {field}` groups the listing into one column per option of a
select field; `calendarConfig {start, end}` lays it on a month grid. Both are
built on the table's own query, so search, filters, the company scope and
locked filters apply unchanged. Moving a card — by drag and drop or the
keyboard "Move to" select — is an update held to an update's rules: the same
gates as the form, the value checked against the options, the record re-read
through the screen's scope, hooks and audit stamp. See BaseCrud.md § Board
and Calendar.

Records whose value is not one of the options (found running it on a real
screen: statuses the select never declared) land in an "Other values"
column instead of vanishing; from there a card moves to a real column.

### Added - attachments per record

`php artisan ptah:attachments:install` + `use HasAttachments;` adds an
Attachments button to the edit modal. Files go to a private disk
(`PTAH_ATTACHMENTS_DISK`, default `local`) under a random name, with a type
allowlist and size limit, and never get a public URL: downloads stream through
the screen, which re-reads the record through its scope and looks the file up
under it, so another record's or company's file is never served. Read to list
and download (optional `permissions.attachments` gate), update to upload and
delete; delete is soft and keeps the file.

### Added - configurable dashboard

Widgets in `config/ptah-dashboard.php` — `stat` (count, sum, avg over a
period), `trend` (per day, bar chart) and `latest` — from any model, inside
the active company and the model's global scopes, each optionally behind a
page object `read`. Columns and operators are guarded; a bad definition fails
as that widget. Cached per company and user. `/dashboard` shows them when
configured; `@include('ptah::dashboard.widgets')` puts them anywhere. See
docs/Dashboard.md.

### Added - system settings

Declared in `config/ptah-settings.php` (type, label, group, default, rules),
stored by `ptah:settings:install`'s table, resolved company → global →
default, typed, cached, read with `ptah_setting('key')`, edited at
`/ptah-settings` (the structure screens' access rule). Undeclared keys cannot
be written. See docs/Settings.md.

---

## [1.37.0] - 2026-09-24

### Added - spreadsheet import on any BaseCrud screen

The counterpart of export, off by default:
`--set="importConfig.enabled=true"` (optionally `importConfig.mode=upsert`
with `importConfig.key=sku`, `maxRows`, `maxKb`). The user uploads a CSV or
XLSX, matches its columns to the form's fields — pre-matched by name or label,
accents and case ignored — reviews the rows and imports.

Built for the files people actually send: a CSV saved by Excel in Brazil
(`;`, Windows-1252, BOM), labels where the form sends keys (`Ativo` in a
select, `sim`/`não` in a boolean), names where the form sends ids
(`Parafusos` in a searchdropdown becomes the category id), `1.234,56` in a
number column, Excel date serials.

And held to the screen's own rules:

- only the form's savable fields can be filled — the mapping is client state
  and is re-checked on import, so a forged mapping cannot write `company_id`
  or any column outside the form;
- every row runs through the same validation rules, mask transforms,
  lifecycle hooks and audit stamps as a save; created rows land in the active
  company and the screen's locked filters;
- a relation looked up by name stays inside the active company — "Porcas" in
  company 1 never resolves to company 2's "Porcas";
- all or nothing: while any row has a problem the review lists it by line and
  field and there is nothing to confirm; the import runs in one transaction,
  and a row the database refuses rolls the whole file back, named by line;
- the same gates as **New**, plus the optional `permissions.import`; upsert
  also needs update, and matches only records inside the screen's scope.

Synchronous, capped by `maxRows` (default 2000); a queued import for very
large files is listed in KnownLimitations. `ptah:screen` shows whether a
screen imports.

### Added - create and edit users on the users screen

`/ptah-users-acl` (master-only) could only bind roles; every project wrote its
own users CRUD. It now has **New user**, **Edit** and **Send password link**:
name, unique e-mail, optional password (hashed). A user created without one
gets an unknown random password and the same reset e-mail "forgot password"
sends — nobody but the person knows the password. Name, e-mail and password
are written with `forceFill`, so the host's `$fillable` does not block it.
Every action goes through the list's query, `user_query_scope` included. No
"deactivate" yet: the login does not read an active flag, and a switch that
changes nothing would mislead. A failed link is reported and its cause logged.

### Added - record history, with a History button in the edit modal

`php artisan ptah:history:install` writes the migration into the app (the
package does not ship it: package migrations run on the host's next
`migrate` unasked), then `use Ptah\Traits\RecordsHistory;` on a model. Every
create, update, delete and restore records the fields that changed as
`[old, new]`, the user, the guard (two guards reuse ids — a portal user 5 is
not staff user 5, and names are resolved through each guard's own model) and
the active company. It hooks the model, so imports, API calls and jobs are
recorded like the form.

`$hidden` attributes, timestamps, audit stamps and `$historyExcept` are never
recorded. A missing table or a failed insert never breaks the save — history
is auxiliary — and `ptah:check` reports a model using the trait without the
table.

The History button shows only what the screen may show: the record is loaded
through the screen's scope, so another company's record is unreachable; only
the screen's configured fields are listed (select labels, yes/no), minus the
columns the user's permissions deny; other changed fields are counted, not
shown. An optional `permissions.history` gate restricts it.

---

## [1.36.0] - 2026-09-24

More of the agent toolkit, and a class of CLI configuration that "saved
successfully" and changed nothing on the screen.

### Added - the agent tools as MCP tools in Laravel Boost

When the host has `laravel/boost` (it brings `laravel/mcp`), ptah appends its
read-only tools to Boost's MCP server: `ptah-map`, `ptah-screen`,
`ptah-check`, `ptah-docs`, `ptah-why-empty`, `ptah-last-error`,
`ptah-upgrade-check`. An agent connected to Boost sees and calls them directly
— no shell, and no skill needed to tell it they exist. Each answers with the
command's own text, so tool and CLI cannot drift; `ptah-check` never writes.
Registration appends to `boost.mcp.tools.include` and keeps the host's own
entries; `PTAH_MCP_TOOLS=false` turns it off; without Boost nothing happens
(the package does not require `laravel/mcp`). Verified in a host with Boost:
its ToolRegistry lists the tools and its ToolExecutor runs them in its
subprocess.

### Added - `ptah:screen`: one screen in about twenty lines

Columns (type, label, form/required/filter/hidden, renderer, mask, relation,
searchdropdown, rules, column permission), filters, row actions, styles,
joins, non-empty hooks, permission, gates, hidden buttons and the settings the
runtime reads — instead of the JSON, where every column carries thirty keys of
defaults. Finds a screen by key, FQCN or a unique short name (an ambiguous one
is refused); `--route`, `--json`. Tested to cost under half the JSON.

### Added - `ptah:why-empty`: why a screen lists no rows for a user

Mounts the real BaseCrud as the user — their saved preferences, their active
company, the same config — and counts the rows after each layer the listing
applies (table, global scopes, locked/whereHas/custom, trash view, company,
search, column filters, date ranges, quick date), by switching the
component's own state back on one layer at a time through its own
`buildBaseQuery()`. The layer where the count drops to zero is marked, and the
final SQL is printed with bindings. It also says when the user cannot read the
screen, and when the listing query fails — BaseCrud turns that into an empty
page and clears the user's preferences, leaving only a log line.

### Fixed - `ptah:config --action` never reached the screen

The command appended actions to a top-level `actions` section; the table
reads row actions as columns of type `action` inside `cols`, which is where
the visual editor writes them. "Actions: 1", "saved successfully", and no
button. Actions now go into `cols` in the editor's shape
(`ActionParser::asColumn()`), upserted by label.

Fixing it surfaced that the validator rejected `colsTipo: action` inside
`cols` as an invalid column type — so any validated save (`ptah:config`,
`ptah:field`) of a screen that had a button failed. It now validates an
action column as an action.

### Fixed - `ptah:config --set` wrote settings BaseCrud never reads

The documented keys — `itemsPerPage`, `exportEnabled`, `cacheEnabled`,
`cacheTime`, `paginationEnabled` — were written to the top of the config. The
screen reads its page size from `uiPreferences.perPage` and its export switch
from `exportConfig.enabled`; nothing reads the rest. The same was true of the
interactive general-settings wizard, which asked fifteen questions (cache,
pagination and search on/off, striped, hover, row numbers, soft deletes…) and
stored every answer where no code looks.

- `--set` translates the old names to the real paths
  (`itemsPerPage`/`perPage` → `uiPreferences.perPage`, `compactMode`,
  `exportEnabled`/`exportMaxRows`/`exportFormats`/`pdfOrientation` →
  `exportConfig.*`, `broadcastEnabled`/`Channel`/`Event` → `broadcast.*`),
  accepts any dotted path, and refuses with a warning the keys no code reads.
- The wizard asks only what the runtime reads; the permissions wizard only the
  five keys `getEffectivePermissions()` checks (it also asked `list`, `view`,
  `import`, `forceDelete`).
- `ptah:config:doctor` reports configs saved before this version with a dead
  `actions` section or the old top-level settings, and `--fix` moves them.
- `docs/Configuration.md`'s settings and permissions reference is rewritten
  to the real paths, dead `--set` examples are gone, and
  `DocumentedSetKeyTest` keeps them out. KnownLimitations lists what is stored
  and still not applied (`cacheStrategy`, some `uiPreferences` flags).

### Fixed - `ptah:config` killed the process on a validation error

`saveConfiguration()` called `exit(1)`. From a shell that is an exit code;
from `Artisan::call()` — `ptah:blueprint`, a queued job, a test runner — it
ended the whole PHP process silently, with nothing saved. It returns a
failure now.

### Changed - `ptah:map` omits the package's own relations

`createdBy`/`updatedBy`/`deletedBy` from `HasAuditFields` were listed on every
entity; methods coming from ptah's own traits are skipped.

---

## [1.35.0] - 2026-09-24

A release about **what it costs an agent to build with ptah** — fewer tokens
read, fewer tool calls, fewer attempts that fail.

### Added - `ptah:docs <topic>`: the option reference, from the parser itself

The question asked most while configuring a screen is "what is the option for
X?", and the answer lived in `docs/BaseCrud.md` (~29k tokens) and
`docs/Configuration.md` (~30k). One lookup could cost as much as the screen.

```
php artisan ptah:docs            # topics: column, filter, style, action, join, mask
php artisan ptah:docs column     # ~760 tokens
php artisan ptah:docs filter     # ~120 tokens
php artisan ptah:docs join --json
```

Everything that can come from a constant does — column types, renderers,
modifiers, the option → config-key map, operators, action and join types — and
the `mask` topic reads the runtime registry, so it lists the masks the HOST
registered, which no document can. The one hand-written part, each topic's
format line, is guarded: every topic's example runs through the real parser in
`CliReferenceTest`, and a token budget test fails if a topic grows past ~1,000
tokens — a reference that costs as much as the document it replaces has failed.

### Added - `ptah:forge` resolves foreign-key imports itself

Every `belongsTo(Category::class)` used to come with
`// TODO: use App\Models\Category;`, and the package's skill made fixing them a
MANDATORY step after every scaffold: open each model, find where each related
class lives, write the import — a read and an edit per foreign key, for every
entity of a module.

The TODO was deliberate, because an import guessed from a convention looks right
and fails at runtime, and that rule stays: `Ptah\Support\ModelLocator` resolves
only when exactly ONE class of that name exists under the models directory,
reading the namespace from the file's own declaration rather than its path.
None yet, or more than one, keeps the TODO — now saying which. And the command
says what it did:

```
Relationship imports:
   ✔ category_id → App\Models\Catalog\Category
   ⚠ supplier_id → Supplier not found in app/Models yet — generate it, then fix the TODO in the model
```

Scaffold related entities in dependency order and there is nothing left to fix.
Both skills now describe the step as conditional instead of mandatory.

### Fixed - documented `--filter` examples that meant something else

The filter parser reads `field:type` and then `key=value` only. A positional
operator — `name:text:LIKE:…`, `score:number:>=:…` — was silently dropped and
the filter fell back to equality, and `docs/Configuration.md` documented the
format as `field:type:operator:…` while the skill said "no positional operator".
`boolean` is not a type the filter panel handles: it falls back to a text box.
Eight examples fixed — the scaffold skill's among them — and
`DocumentedFilterDefinitionTest` now runs every documented `--filter` through the
parser's rule, the way `DocumentedColumnDefinitionTest` does for columns.

### Added - the agent toolkit: ask the project instead of reading it

Seven commands for the moments an agent would otherwise read files to find
something out. Each prints a short answer and what is still left to do, takes
`--json` where it reports, and is read-only unless its name says otherwise.
Full reference with sample output: `docs/AgentTools.md`.

| Command | Replaces |
|---|---|
| `ptah:map` | opening every model, migration and config at the start of a session |
| `ptah:check` | opening each screen in a browser after a change |
| `ptah:field Entity add field` | five hand edits to add a column |
| `ptah:forge --factory` | writing a factory and a seeder by hand |
| `ptah:blueprint spec.json` | a dozen commands, in the right order, for a module |
| `ptah:last-error` | `tail -300 storage/logs/laravel.log` |
| `ptah:upgrade-check` | reading the CHANGELOG to guess what an update needs here |

- **`ptah:map`** — entities (table, typed fields, FK targets, relations),
  configured screens (route, permission, columns, filters), the database menu
  and the `TODO:` lines the generators left. A relation is listed only when its
  method declares a Relation return type: calling an undeclared method to see
  what it returns is a side effect the map refuses to cause. `--write` saves
  `.ptah/map.md`.
- **`ptah:check`** — renders every configured BaseCrud screen through Livewire
  as a page mounts it, and compares its config with the model and the table.
  It reports what renders without error and still does not work: a column
  that is not in the table (empty cell), a form field outside `$fillable`
  (silently not saved), a NOT NULL column without default that the form never
  fills (every "New" fails), relations, sort and filter columns that do not
  exist. `--write` adds a create → update → delete round-trip inside a
  transaction that is always rolled back, with model events muted; refused in
  production without `--force`. Exit 1 when a screen fails.
- **`ptah:field Catalog/Product add discount:decimal(5,2) nullable`** — the
  migration, `$fillable` and `$casts`, the Store/Update rules (web and API),
  the DTO property and `fromArray()`, and a column in every crud_config of the
  entity. Idempotent and `--dry-run`. A hand-edited file is reported with ⚠
  and left alone — it never guesses where a line goes. Only `add`: renaming or
  dropping a column destroys data and stays a hand-written migration; the
  generated `down()` says it drops the column.
- **`ptah:forge --factory`** — a model factory where `HasFactory` looks for it
  and a demo seeder. Values fit the column (declared length, enum, decimal
  precision) and the name (email, phone, cpf, cnpj, cep, url, code…); a foreign
  key takes an existing row of the related model or creates one through its
  factory. Proved by a test that forges two related entities, runs the
  migrations the forge wrote and creates records through `Model::factory()`.
- **`ptah:blueprint`** — a module from one JSON spec: forge each entity
  parents-first (sorted by foreign keys whatever the spec order; a cycle is an
  error naming its members), migrate, `ptah:config` with the spec's columns,
  filters, actions, styles and settings, menu-sync, `permission:sync
  --role/--grant`, seed. `--dry-run` prints the exact commands. Each step's
  output is captured: one line per step, and only a failing step's tail; the
  first failure stops the run and lists what did not run.
- **`ptah:last-error`** — the last ERROR-or-worse entry, compact: exception and
  code, message, the SQL separated from it (Laravel 11 and 12+ formats), where
  it was thrown, the application's frames only (the framework pipeline is
  counted, not printed) and the `ptahErrorId` the 500 page showed. Reads the
  last 1 MB, so a multi-GB log costs the same as a small one.
- **`ptah:upgrade-check`** — what an update needs in THIS project: nested keys
  missing from a published `config/ptah.php` (`mergeConfigFrom` is shallow, so
  they are not defaulted), keys this version no longer reads, published views
  that shadow the package (differ), only freeze it (identical) or are dead,
  published stubs that differ, the `user_preferences` FK vs the configured
  identity, pending migrations, the structure editor closed since 1.34.8.
  `--strict` exits 1 for CI.

### Fixed - `ptah:config --filter` warns about tokens it discards

The parser reads `field:type` and then `key=value` only; a positional operator
(`name:text:LIKE:…`) was dropped without a word and the filter fell back to
equality. The command now names every discarded token and points at
`ptah:docs filter`. The rule lives in `FilterParser::discardedTokens()`, and
`DocumentedFilterDefinitionTest` uses the same one instead of a copy.

### Fixed - documentation that contradicted `ptah:docs`

`README.md` said "there is no standalone `ptah:docs` command" and
`docs/Commands.md` still listed a Swagger `ptah:docs {Entity}` removed in V2.2.
Both now describe the option reference. The skills, `AGENTS.md` and the
README point at the agent tools.

---

## [1.34.9] - 2026-09-23

**Security release. Upgrade every host**, in particular any that has a BaseCrud
screen over its users table.

### Security - HIGH: a filter read the value of any column out of the database

`$filters` is public and client-writable, and `buildActiveFilters()` accepted
ANY key in it — the only barrier was `deniedColumns`. On a screen over the users
table, a forged

```
filters[password] = '$2y$10$a'
```

filtered the listing by the password hash, and whether a row survived said
whether the hash began that way. One character at a time: the whole hash. The
same for `remember_token` and `two_factor_secret` — and with the TOTP secret,
the second factor stops protecting anything. Reproduced against 1.34.8: two
users, one prefix, one of them left on screen. Anyone with read access to such
a screen could do it.

It had four doors, all closed:

- the filter panel's plain-column branch;
- the `IS NULL` / `IS NOT NULL` branch, which ran without a configured column
  and gave a boolean oracle (`two_factor_secret IS NOT NULL` — who has 2FA on);
- the advanced search, which took its field name straight from the client;
- the global search box, whose `LIKE %x%` included a configured text column
  even when the model hid it.

**The rule now:** the client may filter by a column the config declares, or by
a field the HOST named in `initialFilter` — its own code, recorded at mount in
the `#[Locked]` `$hostFilterFields`. And nobody may filter, search or sort by an
attribute in the model's `$hidden`: that list is the application's own
statement that the value never leaves the server, and a filter leaks it through
the row count. That holds even for a host's `initialFilter`, because once
mounted the client can change a filter's value. The URL filters (`?f[...]`)
follow the same `$hidden` rule.

### Changed - what a host may notice

- **A filter on a column outside the config is ignored** when it comes from the
  client. A filter the host sets with `initialFilter` still applies, config or
  not.
- **An attribute in the model's `$hidden` can no longer be filtered, searched
  or sorted**, even when the config declares it as a column — for example a
  password field configured for the form.

---

## [1.34.8] - 2026-09-23

**Security release. Upgrade every host.** Found by a read-only audit of the
package; every item below was reproduced against 1.34.7 before it was fixed, and
each fix ships with tests that fail on 1.34.7.

### Security - CRITICAL: one forged request emptied the CRUD's table

`whereHasFilter` and `whereHasCondition` were public and **not** `#[Locked]`,
and `buildBaseQuery()` handed the name straight to `whereHas()`. Laravel
resolves a relation by calling it — `$this->getModel()->{$relation}()` — with no
validation, and a name that is not a real method falls through `Model::__call`
to the query builder. So a single forged Livewire update:

```
whereHasFilter    = 'truncate'
whereHasCondition = ['id', '=', 1]
```

ran `TRUNCATE` on the table behind the screen. The render then failed with a
500 — after the rows were gone. **Anyone with read access to any BaseCrud
screen could do it.** Reproduced: three rows, one request, zero rows.

Both properties are now `#[Locked]` (they are only ever set in `mount()`, from
the host's own arguments), and the name is checked at mount against the model's
real relations by `Ptah\Support\RelationPath`: a method that really exists, is
not part of Eloquent's own surface (`delete`, `save`…) or of a framework trait
(`forceDelete`, `restore`…), takes no required argument and returns a
`Relation`. Dotted paths are walked segment by segment. An invalid name throws
at mount; at query time the pre-filter fails CLOSED, never open.

Two related gaps closed in the same place: an empty `whereHasFilter` sent by the
client dropped the host's pre-filter outright; and `scopedQuery()` — which edit,
save, delete and restore run on — never applied the pre-filter, so a detail
screen filtered by its parent let you edit or delete a record of another parent
by id.

### Security - the config's own access control was enforced by the interface only

The `show*Button` flags and the Gate names in `permissions.create/edit/delete`
hid the button; the actions consulted `ptah_can()` alone, which allows when
there is no `permissionIdentifier` or the module is off. A host that configured
`permissions.delete = 'delete-products'` or `showDeleteButton = false`
believed deletion was protected, and a forged `deleteRecord()` or
`bulkForceDelete()` went through. `permissions.export` and `.restore` were
written by the config editor and read by nothing.

One function, `crudConfigAllows()`, now decides that part, and BOTH the
interface and every action call it — create, update, duplicate, delete, bulk
delete, force delete, restore, bulk restore and all four export entry points. A
source-level test fails if an action consults the RBAC without it. It is a new
method rather than a parameter on `authorizeCrudAction()`, because adding a
parameter to a protected method is a fatal error for any host subclass that
overrides it.

### Security - switching company did not check that the user belonged to it

`CompanySwitcher::switchTo(7)` put any user in company 7, and `BaseCrud` takes
the session company as its tenant scope — listing and export of another
customer. `initSession()` did the same by another road, landing a user in the
DEFAULT company whether or not they had a role there. And the switcher listed
every company in a public property, so the whole tenant list went to every
user's browser in the snapshot — including an **anonymous** visitor's: the
component rendered the full list without anyone logged in.

`CompanyService::switchableCompanies()` now answers who may go where: masters
and holders of a GLOBAL role (`company_id` NULL) everywhere, everybody else the
companies of their own roles; with the permissions module off, every active
company as before. A session already pointing at a foreign company is moved to
one of the user's own. A user with no company at all keeps the previous default
rather than getting an empty session — in `BaseCrud`, `companyFilter = 0` means
NO tenant scope, and clearing it would have widened that user to every company.

### Security - the menu and the companies were administered by anyone logged in

`/ptah-menu` and `/ptah-companies` were behind `['web', 'auth']` only, and the
components checked nothing. Any authenticated user could create, edit and
delete companies and menu items — and a menu item's URL was validated only as
`string|max:2048` and rendered as `href="{{ $itemUrl }}"`. Escaping does not
neutralise a scheme: an ordinary user could store `javascript:…` and wait for a
master to click it in the sidebar.

Both screens now check `ptah_can_manage_structure()` in `boot()`, which covers
every action and not only the page. The URL is rejected on save AND neutralised
on output in the sidebar, so a malicious item stored before this release is
defused too.

### Security - one URL normaliser instead of a bypassable regex

The `link` renderer and link row actions blocked schemes with
`/^\s*(javascript|data|vbscript):/i`, which does not read a URL the way a
browser does: the WHATWG parser removes tab and newline from ANYWHERE and C0
controls from the ends, so `java\tscript:` and `\x01javascript:` both passed.
`Ptah\Support\SafeUrl` normalises the browser's way and ALLOWS a short list
(`http`, `https`, `mailto`, `tel`, relative) instead of denying one. The menu,
the sidebar, the `link` renderer and row actions all use it.

### Security - smaller

- **`configRoute` is `#[Locked]`**, in `BaseCrud` and in the config editor.
  Writable, it pointed `boot()` at another screen's config — its columns,
  actions and export — or at a missing one, falling back to the global config
  and dropping a `permissionIdentifier` only the screen config carried.
- **`sortBy()` goes through the same allowlist as `updatedSort()`.** The hook
  only runs when the property is updated by the client, so `sortBy('password')`
  ordered by a column outside the config — an oracle for its value.
- **The date helpers escape what they cannot parse.** Their output reaches
  `{!! formatCell() !!}`, and a text column rendered as a date returned the raw
  value on a failed parse: `<img src=x onerror=…>` came out as HTML.

### Changed - what a host may notice

- **Without the permissions module, `/ptah-menu` and `/ptah-companies` are now
  denied** unless `PTAH_STRUCTURE_EDITOR=true`. Without RBAC the package cannot
  tell an administrator from anyone else, and "every logged-in user may delete
  companies" is not a default a package should choose for a host. This mirrors
  `PTAH_CONFIG_EDITOR`, the flag for the analogous config editor.
- **A `show*Button` flag stored as the string `"false"` now reads as off**, in
  the interface and in the actions. `ptah:config --permission` wrote strings
  before 1.34.2, and `(bool) "false"` is true in PHP — those buttons were never
  actually hidden.
- **`permissions.export` and `permissions.restore` are now enforced**, and the
  export button hides when the export gate denies. A gate name set there that
  the host never defined now denies, as a gate name does everywhere else.
- **An invalid `whereHasFilter` throws at mount** instead of being attempted.

### Added

- `tests/Support/ActsAsPtahUser` — deterministic `ptah_is_master()` /
  `ptah_can()` for tests. Two screens' behaviour tests had been exercising them
  as an ordinary user: the vulnerability, recorded as a passing test.

---

## [1.34.7] - 2026-09-17

### Fixed - `$user->preferences` guessed its column from the model's class name

`HasUserPreferences::preferences()` was `hasMany(UserPreference::class)` with no
foreign key, so Eloquent built one from the parent model:
`Str::snake(class_basename($this)).'_'.$this->getKeyName()`. On a host whose
identity is `PortalStaffUser`, that is `portal_staff_user_id`:

```
SQLSTATE[42S22]: Unknown column 'user_preferences.portal_staff_user_id'
```

Same shape as the foreign key 1.34.6 fixed in the schema — something inferred
from a name instead of stated — and it survived that release because
`UserPreference::user()` was corrected and this was not. With a model whose key
is not `id` it was worse still: `portal_staff_user_codigo`.

Now `hasMany(UserPreference::class, 'user_id')`. Only the foreign column needs
naming; `hasMany`'s local key already defaults to `getKeyName()`, which is right
for any key type.

**Why nothing caught it:** no test used the trait at all, and neither does the
package — `setPreference()`, `getPreference()`, `getPreferenceGroup()` and
`removePreference()` all go through `UserPreference`'s statics with an explicit
`user_id`, and those worked. The broken member was the one part of a public
trait nobody exercised. It now has a test file of its own, which also covers the
delete cleanup added in 1.34.6 — that had shipped untested.

### Added - a second owner of `user_preferences` is said out loud

The table cannot tell two identities apart: its unique is `['user_id', 'key']`,
so user 1 of one identity and user 1 of another compete for the same row — **the
last write wins, with no error** — and the cleanup on delete matches `user_id`
alone, so removing one identity's user takes the other's preferences with it.

The way a host gets there is ordinary rather than exotic: it switches identity
and leaves the trait on the `App\Models\User` that came with the scaffold,
beside the model it actually uses. Nothing collides while `users` is empty, and
one row in it is enough to start.

`Ptah\Support\PreferenceOwners` now logs a warning the first time a second
model registers — unless `ptah.preferences.foreign_key` is `false`, which is the
host DECLARING it runs more than one identity and is taken to know its id spaces
are disjoint. The limitation is also written beside the option in `config/ptah.php`
and in `Configuration.md`, and the installer's hint now says "your IDENTITY
model (one only)" instead of "your User model".

The complete answer is a polymorphic owner (`user_id` + `user_type`, unique
becoming `['user_type', 'user_id', 'key']`) — a schema change too large for a
patch, recorded rather than done.

**The registry is a class, not a static in the trait**, and that is the whole
reason it works: a static property declared in a TRAIT is per using-class, so
every model gets its own copy and a counter kept there would always read 1. The
first version did exactly that and could never have fired; a test now pins the
arrangement and not only the effect.

---

## [1.34.6] - 2026-09-17

### Fixed - `user_preferences` assumed the host keeps its users in `users`

The one foreign key in the package that did not name its target:

```php
$table->foreignId('user_id')->constrained();   // Laravel infers `users`
```

Every other `user_id` column in the package — `ptah_user_roles`,
`ptah_permission_audits`, `ptah_exports`, `ptah_ai_conversations` — is an
unconstrained `unsignedBigInteger` with an index, and every INTERNAL foreign key
names its table (`constrained('ptah_roles')`). The bare `constrained()` appeared
exactly once in the whole package, and it contradicted a promise the config file
makes out loud next to `user_model`: *"host application's User model (no
hard-coded FK)"*.

So a host pointing `PTAH_USER_MODEL` at its own identity model could not save a
preference. Changing theme, accent, density or font size failed with
`SQLSTATE[23000] … 1452` against a `users` table the application does not use.
The PHP side was already agnostic — `UserPreference::user()` resolves the model
from config — so only the schema had been left behind.

**The identity is now resolved, not assumed** (`Ptah\Support\UserIdentity`):
the table and key come from `ptah.permissions.user_model`, then
`auth.providers.users.model`, then the historical default, and the column takes
that model's key type — `bigint`, `uuid`, `ulid`, or `string` for a key scheme
of the host's own. `ptah.permissions.user_id_field` wins when it is set to
anything but the default, because that is the column `ResolvesUser` actually
writes.

| Host | Before | Now |
|---|---|---|
| Laravel's `users` | FK to `users` | **identical** |
| Own identity model | broken | FK to the right table |
| UUID or ULID key | broken | right column type, and the FK |
| Two or more identities | impossible | index, no FK (`PTAH_PREFERENCES_FK=false`) |
| Identity on another connection | broken | index, no FK (declined automatically) |

Nothing that worked before changes. `PTAH_PREFERENCES_FK` accepts `auto` (the
default — constrain when the table is reachable), `true` (demand it, and fail
the migration loudly) and `false` (never).

**Existing databases** get a command, `ptah:preferences:realign` (with
`--dry-run`), which moves the constraint to the resolved identity.

It is deliberately **not** an upgrade migration, and `SchemaIsFrozenTest` is
what made that clear: `loadMigrationsFrom()` makes a package migration
auto-discovered, so it runs on the consumer's next `php artisan migrate`,
executed for their own unrelated reasons. That matters more than usual here,
because this operation can legitimately REFUSE — a database with preferences
whose user no longer exists needs a person to look at it. As a migration, that
refusal would fail somebody's deploy for a change they never asked for; as a
command, it runs when the operator is ready and reading the output.

It deletes nothing: orphans stop the run with a count and the query to inspect
them. It leaves the column type alone for the same reason — moving a populated
`bigint` to `uuid` is a data migration, not a schema tweak. And it asks before
touching the schema, unless `--force` says a deploy script owns the decision.

**Deleting a user still clears their preferences.** That used to be the foreign
key's `ON DELETE CASCADE`, which a host without a constraint no longer has, so
`HasUserPreferences` now does it on the model's `deleted` event — and skips a
SOFT delete, because the row is coming back and so should the theme the person
chose. It is also strictly better than the engine doing it: a database cascade
passes underneath Eloquent, firing no events and leaving nothing for an observer
or an audit trail to see.

`UserPreference::user()` was reading `auth.providers.users.model` alone, so a
host that set only the Ptah key had the schema pointing at one identity and the
relationship at another. It now uses the same chain.

### Removed - three `preferences.*` keys that nothing ever read

`driver`, `cache` and `ttl` announced "Supported drivers: database" and a cache
with a TTL; a grep of the package finds no reader for any of them —
`UserPreference` goes straight to the database, always. Configuration nobody
reads is worse than configuration absent: it promises a way out that does not
exist and costs the time of whoever goes looking for it. Removed rather than
left standing, so that the block the new `foreign_key` joins tells the truth. If
preference caching is built one day, the keys come back with the code that reads
them.

### Fixed - the themed 500 swallowed the login redirect and the validation errors

**Every host running 1.34.5 with `APP_DEBUG=false` had this**, which is the only
condition it appears in.

The 500 is registered on its own `renderable` because it is not an
`HttpException` — it is whatever broke. But the callback is typed `Throwable`,
so Laravel offers it *every* exception, and its only exclusion by type was
`HttpException`. The handler's own `render()` special-cases three more classes
**after** the render callbacks have run:

```php
$e = $this->prepareException($e);
if ($response = $this->renderViaCallbacks($request, $e)) { return … }
return match (true) {
    $e instanceof HttpResponseException   => $e->getResponse(),
    $e instanceof AuthenticationException => $this->unauthenticated($request, $e),
    $e instanceof ValidationException     => $this->convertValidationExceptionToResponse($e, $request),
    default => $this->renderExceptionResponse($request, $e),
};
```

So the package got there first and answered 500:

| Exception | Should have | Did |
|---|---|---|
| `AuthenticationException` | redirect to the login screen | themed 500 |
| `ValidationException` | redirect back with the errors in session | themed 500 |

A logged-out visitor got an error page instead of the login form, and a wrong
password got one instead of "invalid credentials".

**Why it stayed hidden, twice over.** The callback steps aside while
`APP_DEBUG=true` — so turning debug on to investigate made the defect vanish,
and development was always clean. And both classes are in Laravel's
`dontReport` list, so the 500 went out **with nothing in the log**: the symptom
a support team would see is "clients report errors on the site" with no trace
to follow.

The exclusion list is now `PtahServiceProvider::FRAMEWORK_RENDERED_EXCEPTIONS`,
covering `HttpException`, `HttpResponseException`, `AuthenticationException` and
`ValidationException`.

**Two things the report named that were already safe**, both verified rather
than assumed. `AuthorizationException` never reached the callback:
`prepareException()` runs BEFORE `renderViaCallbacks()` and converts it to
`AccessDeniedHttpException` — as it does `ModelNotFoundException` and
`TokenMismatchException` — all of which the original `HttpException` guard
already excluded. And `HttpResponseException` never reaches the exception
handler at all, because `Illuminate\Routing\Pipeline` returns the response it
carries first; it is in the list anyway, for the paths outside that pipeline.

**Hosts working around this with `PTAH_ERROR_PAGES=false` can turn it back on.**
That switch also disabled the themed 404, 405, 419, 429 and 503; none of that
trade is needed any more. Publishing `resources/views/errors/500.blade.php`
still works as an escape hatch, and is no longer a workaround for anything.

### Added - the exclusion list is checked against the framework, not trusted

The report's closing objection was that a hand-written list of exception classes
"goes stale as Laravel evolves". It is right, so the list is not trusted:
`ExceptionRenderableScopeTest` reads the arms of the `match (true)` that follows
`renderViaCallbacks()` in the **installed** framework, resolves each short name
through that file's own `use` statements, and fails naming any class the list
does not cover. An arm added upstream breaks the suite instead of production.

Alongside it, six tests through real requests with `APP_DEBUG=false`: the login
redirect, the validation redirect with its session errors, the response an
`HttpResponseException` carries, the themed 403 for an authorization denial, the
themed 500 for a genuine unhandled exception (the counterpart — narrowing the
scope too far would have deleted the page this whole feature exists for), and a
JSON request answered 422 rather than HTML.

---

## [1.34.5] - 2026-09-11

### Fixed - the jump-to-page field took the whole screen down past two pages

`_pagination.blade.php` watched `$wire.page`, and there is no `page`:
`WithPagination` keeps its state in `public $paginators = []`
(`HandlesPagination.php:10`) and declares neither a `page` property nor a
`page()` method. Three mechanisms then line up:

1. the `$wire` proxy answers an unknown name through `getFallback()`, which
   returns a **function** that calls that method on the server;
2. Alpine's evaluator invokes any function an expression produces
   (`runIfTypeOfFunction`);
3. `HandleComponents` rejects the call.

So the `$watch` fired a request for a method that does not exist and the whole
Livewire update died with `MethodNotFoundException` — HTTP 500 on the first
update of the screen, whatever triggered it. Not the field: the listing.

The block renders only when `lastPage() > 2`, so a screen worked on day one and
broke when its table grew. It now watches `$wire.paginators.<page name>`, which
is real public state, guarded for the first render before the key exists.

**Two related fixes in the same block.** The field called `gotoPage(pg)` without
a page name, so on a listing with a custom `pageName` it moved the wrong
paginator — the same defect `forge-pagination` was fixed for in 1.32.0. And the
label and input carried a fixed palette (`text-gray-400`, `border-slate-200`,
`bg-white`, `dark:bg-slate-700`), which on a host that switches the six
appearance axes at runtime left a white field on a paper ground; both now ride
`--ptah-text-muted` / `--ptah-field` / `--ptah-text-field` / `--ptah-line-field`
through `.ptah-c-pag_jump_lbl` and `.ptah-c-pag_jump_in`, and the file's entry
in the hardcoded-palette ratchet went from 7 to 0.

### Added - the guard that should have caught it, generalised

`PaginationClickTest` was written for a defect **identical in cause** — the page
buttons used `$set('page', N)` — and its header spells out that
`WithPagination` "declares no public `page` property". But it covers
`forge-pagination` (the buttons), while the broken `$watch` was in
`_pagination` (the field), one file away. Same root, next door, no coverage.

So this closes the general case rather than the one line:

- `WireExpressionParityTest` follows `@include` from each root view to learn
  which component renders which partial, then checks every `$wire.name` in the
  package's views against that component's real public properties, read by
  reflection. A name that resolves to a public **method** is reported with its
  own message, because that is precisely the trap: without parentheses it
  evaluates to a function and Alpine calls it. It also names the two literals
  that have now broken a screen twice (`$wire.page`, `$set('page'`), so the
  failure message says what happened.
- `PaginationJumpTest` covers what a static scan cannot: it seeds three pages,
  takes the expressions off the **shipped** html, checks the watched name
  against the real component, and calls the field's action on it. One test pins
  that the block is absent with two pages — the reason a test that seeded less
  would have passed without touching the broken code at all.

---

## [1.34.4] - 2026-09-09

### Added - `ptah:config --column=` reports an option it does not recognise

An unknown `key=` was written into the config verbatim and read by nobody,
while the command printed "✓ Configuration saved". That is how a set of
invented options survived in documented examples for releases:

| Written | Reality |
|---|---|
| `sortable=true` | the switch is the **bare** modifier `:sortable` |
| `searchable=true` | there is no searchable flag at all — `getSearchableFields()` infers it from `colsTipo === 'text'` |
| `width=80` | the option is `min_width=80px` |
| `badgeMap=…` | the option is `badges=`, with `|` inside each entry |
| `uploadPath=`, `uploadMaxSize=`, `uploadAllowedTypes=`, `rendererImageWidth=` | the vocabulary is snake_case: `upload_path=`, `upload_max_size=`, `upload_allowed_types=`, `image_width=` |

```
  unknown option 'sortable' on column 'name' — it is stored but nothing reads it; did you mean `:sortable`?
```

The suggestion is the useful half, and it took three rules to get right: a
modifier written as a value is named as one; the key is scored in both its
literal and snake_case forms, so `uploadPath` finds `upload_path` instead of a
neighbour; and a tie goes to the candidate of the closest LENGTH, because
`rendererImageWidth` contains both `renderer` and `image_width` while `width`
must still find `min_width` and not `image_width`. An option with no plausible
match — `searchable` corresponds to nothing — is reported with no guess rather
than with an invented one.

**Nothing was taken away.** The key is still stored and the definition still
applies: a host may keep a private key in the config and read it from a hook,
and breaking that to fix a message would be the wrong trade. Writing a real
config key out in full (`colsMinWidth=120px`, `totalizadorLabel=Total`) is a
deliberate escape hatch and is never reported.

### Fixed - documented `--column=` definitions that used options that do not exist

`docs/Configuration.md` (`uploadPath=`, `uploadMaxSize=`,
`uploadAllowedTypes=`), `docs/BaseCrud.md` (`rendererImageWidth=`) and
`docs/Validation-System.md` (`sortable=true`). Found by the guard below rather
than by reading.

### Fixed - the interactive wizard discarded the column width you typed

It asked "Column width (e.g., 120px, 20%, auto)" and stored the answer in
`colsWidth`, which nothing reads — the table renders `colsMinWidth`
(`_table.blade.php:198`), which is also where the CLI's `min_width=` goes. The
answer now reaches that key; an existing `colsWidth` value is still read as the
prompt's default so it is not lost, and `auto` (the old default answer) becomes
empty instead of `min-width: auto`.

### Added - two guards that close the family

- `DocumentedColumnDefinitionTest` gained the option-name check, reading the
  vocabulary from `ColumnParser::knowsKey()` — never restated in the test. It
  found four more invented options immediately. Where the tokenizer decides
  whether a fragment is an option or part of a value (`options=open:Aberto`),
  the guard asks the parser instead of guessing.
- `WizardKeyReachabilityTest` asserts that every `cols*` key the interactive
  wizard writes is read by something outside it. It froze eleven that are not,
  each with its reason, as a ratchet that may only shrink — **the relationship
  block is the one that matters**: answering "Related table name", "Join
  column" and "Display column" writes `colsRelationTable`,
  `colsRelationJoinColumn` and `colsRelationDisplayColumn`, while the runtime
  reads `colsRelacao` and `colsRelacaoExibe`, so the wizard's relationship
  configuration does nothing end to end. Also frozen: the default value (no
  default-value mechanism exists anywhere), `colsValidation` (the runtime key is
  PLURAL), and four renderer options that were never implemented. `--column=`
  is unaffected — it goes through `KEY_MAP`.

### Changed - `ColumnParser`'s option map is a constant

`KEY_MAP`, `SPECIAL_KEYS` and `MODIFIERS` were a local array and two implicit
lists inside methods. They are now public constants, because the unknown-key
check, the tokenizer's modifier disambiguation and two guard tests all need to
read the same vocabulary — and the previous arrangement had
`ColumnParserDocsParityTest` mining the map out of a method body with a regex.

---

## [1.34.3] - 2026-09-09

### Added - a lifecycle hook can now refuse the save

`executeDynamicHook()` caught `\Throwable`, logged it, and let the save
continue. That is right for a hook that sends a notification or writes an audit
line — one flaky side effect must not take the form down. It is wrong for a
hook that is a **barrier**, and there the silence *is* the defect:

- a `beforeUpdate` that stops a password hash from being re-hashed fails, and
  the row is written without its guard;
- a `beforeCreate` that generates a temporary password fails, and the row is
  written with an **empty password**.

Both reported success, with nothing but a line in the log. Not a bug — a
decision, stated in the code. What was missing was a way to say *not this one*.
There are now three, and the default is unchanged:

1. **the hook throws `Ptah\Exceptions\CrudHookAbort`** — never swallowed, no
   configuration, and its message reaches the user rather than only the log;
2. **the hook throws a `ValidationException`** (see *Changed* below);
3. **the config declares the hook critical**, for a hook whose code you cannot
   change: `"lifecycleHooksCritical": {"beforeCreate": true}`, or the list form
   `["beforeCreate"]`. A sibling key rather than `{"handler": …, "critical":
   true}` inside the hook, because the visual editor rebuilds `lifecycleHooks`
   as plain strings on every save and would drop a nested flag — a top-level
   key it does not build survives untouched. The object form is still accepted
   for the hook value, and the editor no longer dies with a `TypeError` when it
   meets one.

**`before*` and `after*` abort differently.** A `before*` hook runs before
anything is written, so aborting leaves nothing behind. An `after*` hook runs
after the row is committed and there is no transaction around the save, so the
record **stays** — the user-facing message says so (`crud_hook_after_failed`
instead of `crud_hook_aborted`), because "error saving" would be a lie about a
record that exists. Anything that must be able to refuse the write belongs in a
`before*` hook.

Every failure is still logged, aborting or not, with the hook name, the model
and the hook source.

### Changed - a `ValidationException` from a hook is no longer swallowed

It propagates untouched, so Livewire renders it as a **field** error like any
other rule. This is the one behavioural change in this release: a hook that
validates and is ignored lets the save proceed with the data it refused, which
cannot be what anybody configured. A hook that relied on the old silence can
restore it by catching its own exception.

### Fixed - `colsTipo: select` with `renderer: badge` worked through no documented path

The most common column in any CRUD, and it had two outcomes, neither of them
the intended one:

| Path | Result |
|---|---|
| `select` + `badges=` (as the docs show) | `ConfigValidationException` — nothing saved |
| `select` + `badges=` + `options=` | saves, validates, badge never coloured |

The second was the dangerous one. `HasCrudRenderers` mapped the value to its
`colsSelect` label *before* calling the renderer, so `renderBadge()` received
`"Ativo"` and looked for `"active"`; nothing matched, and the fallback drew a
GREY badge carrying the right text. No error, no log, and a column that is
visibly present — so nobody investigates it.

The cure was already written eleven lines above, for `boolean`, with the
reasoning spelled out; it had simply never been extended to the two renderers
that decide their own label the same way. `$rendererOwnsLabel` now covers
`badge` and `pill`.

**Configurations written against the old behaviour keep working.** Hosts keyed
their badges by the LABEL, because that was the only thing that coloured, and a
test had written that down as the contract. So `findBadgeEntry()` tries the raw
value first and the `colsSelect` label second: the documented configuration is
now primary, and the workaround still paints. Narrowing the match instead would
have turned their badges grey with no error — the same silent failure in the
opposite direction.

`renderBadge()` and `renderPill()` were two copies of the same twenty lines, and
carried the defect twice; they now share one body with two shape classes.

### Fixed - `select` + `badges=` without `options=` was refused outright

`ConfigSchemaValidator` requires `colsSelect` for every `colsTipo: select`, and
`badges=` does not create it — so the definition every document teaches
(`ptah-development/SKILL.md:431`, `KnownLimitations.md:219`, the latter
presented as *CORRECT*) died with "requires colsSelect to be configured".

Badge entries already are `value|color|label` triples, which is exactly the
shape of `colsSelect`, so the parser now derives one from the other. An
explicit `options=` still wins, for when the form's options must differ from
the listing's colours.

### Fixed - a bare modifier after an option was swallowed into its value

`price:number:label=Price:renderer=money:sortable` — written that way in
`ptah-development/SKILL.md:430` — produced `colsRenderer = "money:sortable"`,
an invalid renderer, and the column was refused. The tokenizer treats a
fragment without `=` as the continuation of the open value, which is what makes
`options=open:Aberto` work; the list of modifiers is closed, so a fragment that
IS one now closes the value instead of joining it. A trailing `required` after
`options=` never applied either, and now does.

### Fixed - documentation that contradicted the code

- `ptah-data-layer/SKILL.md:41` taught `return $this->findBy('sku', $sku) !== null;`
  as the canonical repository example. `findBy()` returns a `Builder`, which is
  never null, so `existsBySku()` answered **true for every SKU** and the
  duplicate guard three blocks below refused every creation. It reads
  correctly, passes review, and is only wrong at runtime — and it is the first
  code block of the skill, the one an agent copies before reading anything
  else. Now `->exists()`, with the two reference-table rows corrected.
- `docs/Permissions.md:720` documented `getWithPermissions(Role $role)`; the
  method takes `int $roleId`.
- `resources/boost/skills/ptah-scaffold/SKILL.md` taught syntax that never
  existed — `badge` and `money` and `relation` as `colsTipo` values (all three
  are refused by the validator; `badge` and `money` are RENDERERS), `badgeMap=`
  (the option is `badges=`, with `|` inside each entry), `sortable=true` (the
  modifier is bare `sortable`; with `=true` it wrote a dead key nothing reads)
  and `searchable=true` (not configurable anywhere — search covers every text
  column automatically). `KnownLimitations.md:212` documents that exact badge
  pattern as WRONG, and the scaffold skill is the one an agent reads FIRST.
- `docs/BaseCrud.md` and `docs/Commands.md` configured `renderer=badge` with no
  `badges=`, which the validator refuses, and `sdSelectColumn=` on a
  searchdropdown, which is not an option (and left it without `sd_model`).

### Added - two guards for the class of defect these four reports share

Four consecutive reports had one shape: a document asserting something the code
contradicts. Both guards read the code by reflection and never restate the
expectation, because a guard that hardcodes it is a second source of truth —
the very thing it exists to prevent.

- `DocumentedColumnDefinitionTest` parses every `--column="…"` in `docs/**` and
  `resources/boost/**` and puts it through the real parser and validator.
  Definitions introduced as counter-examples are skipped, on a three-line
  window. This gap existed because tests configure columns as PHP arrays while
  documents write CLI strings; the string a reader copies is now the string a
  test parses.
- `DocSignatureParityTest` gained the return type and the first parameter type
  written in reference TABLES, attributed to the class the section declares
  (`**Namespace:**`) rather than matched by method name — indexing by name
  reported `create(array $data): Role` on `RoleService`, which is correct, only
  because `BaseService::create()` returns `Model`. It reports only what it can
  prove: a builtin against a class, or two classes it can resolve that are
  unrelated. Ten rows of `enableTotp(User $user)` against the real
  `Authenticatable` are the document simplifying, not lying.

---

## [1.34.2] - 2026-09-09

### Fixed - `--permission="showCreateButton=false"` reported success and changed nothing

`ptah:config --permission=` wrote the RAW string. Nine lines above, in the same
method, `--set` runs its value through `castValue()`, which turns `'false'` into
`false`; `--permission` skipped it. So the config stored the string `"false"`,
and every consumer treats the key as a boolean:

```php
CrudConfig.php:431   (bool) ($perms['showCreateButton'] ?? true)
BaseCrud.php:493     ($p['showCreateButton'] ?? true) && …
```

`(bool) "false"` is `true` in PHP, and a non-empty string is truthy in an `&&`.
The command printed "✓ Configuration saved", the screen kept the button, and
nothing appeared in any log. `showEditButton`, `showDeleteButton` and
`showTrashButton` were unreachable the same way — all four, from the CLI.

**Why it survived:** the same flag writes nine keys, and five of them —
`create`, `edit`, `delete`, `export`, `restore` — hold a gate NAME, a string,
and worked perfectly through the same broken line. A flag that works in five of
nine cases looks like a flag that works. That is how `--filter` survived several
releases documented as functional while every call failed (see
`ConfigFilterCliTest`, and §5 of KnownLimitations).

The fix is one line: `--permission` now goes through `castValue()` too.
`castValue()` returns anything that is not `true`/`false`/`null`/numeric
unchanged, so the five gate names keep their exact behaviour — and there is now a
test for that half as well, because "should be unaffected" is a claim.

`--import` was the only path that worked, since `json_decode($json, true)`
delivers a typed boolean. It keeps working, and is pinned.

`ConfigPermissionCliTest` asserts the stored type for all four flags in both
directions, that the five gate names are still strings, that both paths use the
same caster, and — the part that matters — that the button actually leaves the
rendered screen. 12 of its 18 cases fail without the fix.

### Notes on the tests

Three faults in the test arrangement, all mine, all found by running it:

- A helper named `run()` collided with PHPUnit's `final TestCase::run()` and
  killed the file before any test executed. **Second time in this codebase.**
- The screen assertion had no config with a column, and the toolbar does not
  render for a model with none — so "the button disappeared" would have passed
  on a screen that never had a button. It now asserts the button is present
  first.
- It mounted the component with the FQCN while `ModelKey::canonical()` swaps the
  backslashes, so the lookup missed a row that had just been written. Not a
  product bug: a real route mounts BaseCrud with the KEY
  (`Catalog/Product`), which is what the command writes under. The arrangement
  now does the same.

### Tests

2415 -> 2433.

---

## [1.34.1] - 2026-09-09

Two doc-versus-code divergences, reported from a consumer app. Neither is a
runtime bug; both are documentation that leads the reader into the error — and
in a package whose stated differentiator is "built for AI agents", guidance that
points the wrong way is a product defect, not a typo.

### Fixed - the Boost guideline taught what the build forbids

`resources/boost/guidelines/core.md` said:

> All CSS (including dark overrides) lives in `forge-dashboard-layout.blade.php`
> Dark variant pattern: `.ptah-dark .my-component { background: #1e293b; }`

Both are the opposite of what this repository enforces. `LayoutStyleBaselineTest`
is a golden master over that inline block precisely because it retrofits dark
mode onto the chrome with no tokens, so the user-selectable theme cannot reach
any of it — the guideline was pointing consumers at the debt the package is
paying off. `HardcodedPaletteCeilingTest` is a per-file ratchet that only goes
down. And the hex in the example contradicted core.md's OWN anti-pattern table
forty-six lines below, which lists a hex in Blade/CSS as a thing not to do.

The precedence made it worse: core.md is published to Boost and is in an agent's
context on **every** request, while `SKILL.md` — which had the right answer,
naming the guard — is loaded on demand. The wrong advice outranked the right one.

There was a scope fault underneath it too. The advice was written for someone
editing ptah; core.md's audience is someone consuming it, and in a consumer app
that layout is inside `vendor/`. Following it meant either editing a vendored
file, lost on the next `composer update`, or publishing the view and never
receiving an update to it again. `CustomScreens.md` distinguishes the two
audiences; core.md did not.

Rewritten as a table that says which side you are on: host → `var(--ptah-*)` on
the element or in `resources/css/app.css`; package → a `.ptah-c-*` class in
`resources/css/ptah-components.css`. Never the layout. The example now shows the
token, and the wrong way is marked as wrong. It also states that a component does
not branch on `.ptah-dark` at all — the preset redefines the token, which is what
the token is for.

### Fixed - a documented call had its arguments the wrong way round

`SKILL.md` shipped `$this->service->update($request->validated(), $id)` while
`BaseService::update()` is `update(int|string $id, array $data)`. The generator's
stubs had it right, and so did `BaseLayer.md`; the document that was wrong is the
one an agent reads in order to write code.

**The cause is the API, not the typo.** The same class exposes both orders:

```php
public function update(int|string $id, array $data): Model
public function updateQuietly(array $data, int|string $id): bool
```

Two conventions for one operation in one class is a permanent trap: every doc,
example and wrapper written against it has a coin-flip chance of picking the
wrong one, and one of them did. It fails loudly — a TypeError on the first run,
nothing corrupted — so the cost is time and the trust in everything else the
document says.

`updateQuietly()` and `createQuietly()` now carry an explicit warning in their
docblocks saying the order is reversed and why it has not been changed:
realigning it silently would break every existing caller. It goes on the list
for the next major, where `update()`'s order wins and the old signature stays one
release as `@deprecated`.

### Fixed - the installer wrote a colour the config contradicts

`ptah:install` wrote `--color-primary: #1e40af` (blue) into a host's `app.css`
while `config/ptah.php` defaults to `#5b21b6` (violet), which is also what
core.md documents. Success, danger and warn all matched, which is what makes the
odd one out a slip.

Not a functional bug: the layout includes `@vite` and then the `theme-colors`
partial, so the `:root` built from `ptah.colors` comes later and wins by order.
Arguably worse than a bug — the value was unreachable, sitting in the `app.css`
of every new project, and anyone opening that file would conclude the brand
colour is blue.

### Added - three guards, because prose has already failed here once

The fixes above are the smaller half. A written rule on its own did not hold:
`HardcodedPaletteCeilingTest` exists because `KnownLimitations.md` forbade new
fixed-palette utilities from 1.15.0 and the count grew from 999 to 1019 anyway.

- **`GuidelinesCssParityTest`** — fails if either document names the layout as a
  destination for CSS, or teaches a hex as a component colour.
- **`DocSignatureParityTest`** — reads the real parameter list of every public
  `BaseService`/`BaseRepository` method by reflection, then checks every
  `->method(...)` call in `docs/**` and `resources/boost/**` for an array where
  an id belongs, or an id where an array belongs. It catches the whole class,
  wherever it is written, including in a document nobody has thought of yet.
- **`InstallStubColorParityTest`** — matches what the installer writes against
  the `env(..., '#hex')` defaults in the config source, for all four accents.

`DocSignatureParityTest` was verified by putting the shipped bug back: it fails,
naming the file, the line and the offending argument, and passes once removed.

Three of the guards' own heuristics were wrong first and got caught the same way.
The CSS guard read one line at a time and reported correct text three times over
— a sentence about the legacy block wraps, so its negation lands on the previous
line, and a deliberate counter-example carries its marker on the comment above.
It reads a three-line window now. And it flagged the hexes in `contitionStyles`
examples, which was a class the first version had not anticipated: that feature
TAKES a CSS string, so a hex there is the documented contract rather than advice.
Exempted, with the note that those examples would still read better with
`var(--ptah-*)` — a row highlight in a fixed hex ignores the chosen tone just as
much, but that is an improvement to the examples, not a contradiction between
documents.

### Tests

2400 -> 2415.

---

## [1.34.0] - 2026-09-08

Three BaseCrud requests from live use, with one idea in common: the host extends,
and the package stops embedding rules that change by country and by law.

### Added - masks are a registry the host owns, not a list the package ships

`CrudConfigEnums::MASKS` had shipped `cpf`, `cnpj`, `rg`, `pis`, `ncm`, `ean13`,
`cep`, `plate`, `credit_card` and more since long before this release. All
Brazilian, all accepted by the validator, all documented in a nineteen-row table
in `BaseCrud.md` — and **only two of them ever did anything**. The form
implemented `money_brl` and `uppercase`; every other name rendered a plain text
input and stored whatever was typed, punctuation included. So the package carried
a country's document formats as a maintenance liability while delivering none of
the behaviour, and the documentation promised what did not exist.

And those formats move. Brazil's CNPJ became alphanumeric in 2026, which would
have been a breaking change inside a package used outside Brazil, on a release
cadence that has nothing to do with the law that moved.

The package now ships two masks, and they are the two that are nobody's law:
`digits` and `decimal`. Everything else is declared, three ways that compose:

```php
// config/ptah-masks.php — a new, separate file
'presets' => ['br'],                       // shipped as DATA, activated by you
'cpf' => ['pattern' => '000.000.000-00', 'store' => 'digits'],

// or from a provider, where a closure store rule also works
PtahMask::define('sku', ['pattern' => 'AAA-0000', 'store' => fn ($v) => …]);
```

`colsMask` still refers to a mask by name, so nothing in a `crud_config`
changes — and a host that enables the `br` preset gets the behaviour its live
configs were always promised, with nothing else to change. A name nobody defined
falls back to a plain input and stores the value untouched, exactly as before, so
a host that has not declared its masks sees no difference. The CLI validator, on
the other hand, now *says* the name is unknown instead of accepting it silently.

**Presets are not activated by the locale, and that is a decision.** A locale is
an interface language, not a jurisdiction: a Brazilian company running its ERP in
English still needs CPF, and a Portuguese company running `pt_BR` has NIF. A
locale also changes per request, so a user switching language would lose the mask
mid-session and a stored document would stop being formatted on the edit screen.
Which masks exist is a property of the application, not of who is looking at it.
A host that wants the language to decide writes that condition itself, with its
own criteria — one line, and the criterion belongs to whoever is affected by it.

The pattern language is `0` a digit, `A` a letter, `*` either, everything else a
literal. A literal only appears once something follows it, so a half-typed CPF
reads `055` and not `055.`; characters that cannot fill a slot are skipped
rather than consuming it, so pasting `(11) 98765-4321` into `(00) 00000-0000`
keeps the digits. A mask may carry several shapes and the **smallest that still
fits** wins, which is the only way a phone field works in a country with both
eight- and nine-digit numbers.

The `store` rule runs on the SERVER, in `save()`. The client-side mask is
convenience; what lands in the column cannot depend on it. `colsMaskTransform`
still wins when set, because live configs use it and changing what they store
would alter production data on a package upgrade — but `colsMask` alone now
normalises, which is what makes the mask declarative.

`config/ptah-masks.php` is a separate file rather than a key inside `ptah.php`
for two reasons that reinforce each other: `mergeConfigFrom` is shallow, so a
nested key added later never reaches a host that published `ptah.php` — a trap
this package fell into twice in the previous release — and masks are the part of
ptah most likely to change from outside it.

### Added - a conditional style can read a value from the row

```json
{ "field": "color", "condition": "always", "style": "background-color: {{color}}1a; color: {{color}}" }
```

One rule, every colour. The case is a Tags table where each tag carries its own
hex and the badge has to be that hex; the old model needed one rule per known
colour, which does not scale past a handful. The workaround was
`colsMetodoCustom` + `colsMetodoRaw` returning pre-coloured HTML from a
presenter — it works, and it pushes presentation out of the declarative config
into host code for something the config should be able to say.

The same placeholders work in `colsCellStyle`, which is usually what is actually
wanted: the colour belongs to the badge, not to the whole row.

`condition: "*"` (aliases `always`, `any`) is new and exists for the same reason.
"Paint each tag in its own colour" is not a condition, and expressing it with the
old vocabulary meant `!=` against a value the column never holds — a lie that
happens to work.

**What a placeholder may resolve to is deliberately narrow.** The value comes
from a database column, which in a CRUD means a user typed it, and it lands
inside a `style` attribute. Blade escapes the attribute so quotes cannot break
out, but that is not the whole risk: a CSS value is its own language, and
`url(https://tracker/x)` inside a `background-color` is a request to a third
party made from an authenticated page. So a placeholder resolves only to a hex
colour or to **letters only** (2–24), which covers the CSS colour keywords and
cannot contain `:`, `;`, `(`, `)`, `/` or a space — the characters you would need
to say anything else. Anything else drops the **whole** style, because a
half-substituted declaration is a rule the author never wrote. A dropped rule
falls through to the next one, so a tag with no colour still gets whatever plain
rule follows.

### Added - `color` in the form, and the rest of the HTML5 types

The listing has had a `color` renderer for a long time — it draws the swatch —
and the form had no way to enter one, so a Tags screen made the user type the hex
by hand.

`colsTipo: "color"` renders the native picker **and** an editable hex field, not
just the picker: `<input type="color">` is a small square that does not say which
colour is in it, and in a Tags screen the hex is the data. It accepts `#abc`,
`abc` and `#AABBCC` and normalises on blur; while typing, the raw value is kept,
because normalising every keystroke makes the third character of `#abc`
unreachable. An empty field shows a neutral grey in the picker rather than black
— black looks like a choice — and that grey is not stored. An optional colour
gets a clear button; a required one does not.

`time`, `datetime-local`, `range`, `email`, `url` and `tel` come with it, since
they are the same `type=` dispatch.

**`datetime` was in `CrudConfigEnums::TYPES` all along and fell through to a
plain text input**, so a column configured as datetime never had the native
control either. Fixed by the same change.

### Known rough edge

The CrudConfig editor's style preview prints the style exactly as configured, so
a templated one previews as `border-left: 3px solid {{color}}` — inert, and not
what a row will look like. The preview has no row to read a value from, so the
literal is the honest option until it grows a sample. Verified on real data that
the listing itself substitutes correctly, for hex, for a keyword and for an empty
column.

### Notes on the tests

Four defects in this release were found by its own tests rather than in a
browser, and three of them were in code I had just written:

- `PtahMask::format()` counted every character of the input, punctuation
  included, so a pasted `(11) 3322-4455` looked like fifteen characters and
  overflowed a ten-slot pattern; and it returned the FIRST fit while the pattern
  list is ordered largest-first, so it always chose the longest shape. A
  ten-digit phone came out as `(11) 33224-455`.
- The browser twin had a hand-written token extractor with a condition I wrote
  confused. It lost the last digit when pasting an already-formatted value and
  mixed letters with digits. The two sides were supposed to be twins and were
  not; the JS probe caught all three cases at once. The client now mirrors
  `applyPattern` line for line.
- A CSS insertion landed inside an existing comment and truncated it, orphaning
  the `.ptah-c-form_in` rule from its dark counterpart. `ThemeChromeOrphanTokenGuardTest`
  named the orphan immediately.

And two test-harness lessons worth keeping:

- Asserting the absence of a value across a whole rendered page is unsound when
  the value is legitimately displayed. Two data sets proved it: the colour column
  is a visible column, so `url(https://tracker/x)` appears as the cell's text —
  escaped, inert, correct. The assertion now inspects `style` attributes only,
  with an anchor so an empty result cannot pass as a success.
- `@js` emits `JSON.parse` with `"` escapes, not HTML entities. Two versions
  of one regex miscounted the backslashes while the rendered order was right; it
  asserts by position now, which says what it means without depending on how
  Blade escaped.

### Tests

2291 -> 2400. Plus a Node probe covering 38 behaviours of the mask and colour
inputs, run against the shipped `_modal-form.blade.php` rather than retyped.

---

## [1.33.0] - 2026-09-08

Driven almost entirely by live use: the chat widget end to end, the themed 500,
and a jump box for long menus that the AI can read too.

### Fixed - the draft was server state, and an arriving answer erased it

Reported as "às vezes estou digitando e o texto se apaga sozinho, talvez seja por
conta de uma resposta sendo recebida". The diagnosis was right.

The textarea carried `wire:model.live="userInput"`, so its value was **server**
state — and `send()` set that property to `''`. `processAiMessage` runs as a
separate request, a slow one because it waits on the model, so anything typed
during that wait existed only in the browser. When the slow response landed,
Livewire morphed the component from a snapshot whose `userInput` was empty, and
the text vanished mid-sentence.

No amount of care inside `send()` fixes that. The bug is that a value the user is
actively editing was being round-tripped through a server that had already
decided it was empty. So the draft stopped being server state: it lives in
Alpine, `send()` takes the text as an argument, the property is gone, and the
node carries `wire:ignore`. It also stops costing one request per burst of
typing, each re-rendering the whole message list.

The textarea is now deliberately **never disabled while the model answers** —
typing the next question while the answer streams is what people do, and it is
how this bug was found. Only the send waits.

### Fixed - the input box grew into a hidden gutter

The ceiling was `max-h-32 overflow-hidden`, so text past 128px was invisible
**and** unreachable. The overflow now flips with the height, the ceiling rises to
220px in full screen, and the box returns to its natural size after sending.

Shift+Enter stopped preventing every Enter and then appending `\n` to the END of
the value, which ignored where the caret was; the browser now inserts the newline
where the person actually is.

### Added - full screen, always on a phone

A 320px panel in the corner of a 360px screen left the conversation in a narrow
column with the virtual keyboard over it. There is no "corner" worth keeping
there, so the panel takes the screen and the toggle that would switch between the
two does not render — a control with one reachable state is worse than no
control.

On the desktop there is a button in the header, **double-clicking the header**
does it too (the gesture people try first), and the choice is remembered in
`localStorage`: a per-device preference that CSS resolves, where putting it in
the component would buy a request and a round trip for a class toggle. `Esc`
closes the panel, and opening it puts the caret in the box.

The geometry is Tailwind `max-sm:` utilities in the view rather than a media
query in `ptah-components.css`, deliberately: this project's golden-fixture CSS
parser is not media-query aware and has already recorded a wrong value because of
one.

### Added - attachments: the paperclip, Ctrl+V, drag and drop

Three ways in, one destination. **Ctrl+V pastes a file from the clipboard,
including a screenshot**, which arrives as a nameless `image/png`. Dropping works
anywhere on the panel, not only over the input — people aim at "the chat".
Pasting plain text is untouched; the paste is only intercepted when the clipboard
actually carries a file.

One `$wire.upload` per file, because pasting and dropping happen one file at a
time and `uploadMultiple` replaces the whole array — the second screenshot would
erase the first. The server accumulates the list and **the server's list is the
authority**: the chips are drawn from it, so a chip can never promise a file that
is not going to be sent. Extension, size and count are validated server-side; the
client filter saves bandwidth and tells you early, and `$wire.upload` is a public
call that does not have to go through it.

A message with an attachment and no text is a valid message.

### Added - the attachment allowlist is narrowed by the selected provider

**The part worth reading.** Prism's providers do not all understand the same
message parts, and the mismatch is silent: a part a provider's message map does
not handle is simply not serialised. The request succeeds, the model answers
about a document it never received, and nothing anywhere says so. A confidently
wrong answer is the worst thing this feature could produce.

Measured against the installed Prism rather than assumed — `Image` is mapped by
every text provider, xAI included; `Document` only by anthropic, gemini, mistral,
openai, openrouter, perplexity and z. **Not** xai, groq, deepseek or ollama.

So nothing is offered that would be dropped in transit. On a document-blind
provider the file picker does not offer a PDF, a dropped PDF is refused, and the
refusal names the provider — which is actionable, because the provider is chosen
in the picker at the top of the same panel.

One exception, and it is not a compromise: a `.txt`, `.md`, `.csv`, `.tsv`,
`.json` or `.log` **is** text, so sending it as text loses nothing — no layout,
no page image, no embedded object to lose. Those travel inline on every provider.
A PDF or a DOCX is not text, and converting one would lose the thing that makes
it a document, so those go native or not at all. Which is why there is **no PDF
parser dependency**: extracting text from a PDF to fake support where it does not
exist would be exactly the silent degradation the refusal prevents.

Truncation of inlined text is **marked in the prompt**, because a model handed a
fragment with no sign that it is a fragment summarises it as the whole document.
A file that could not be delivered produces a **note**, never silence.

`AiAttachmentCapabilityTest` checks the provider list against Prism's own source
in both directions, so it fails whether the list gains a provider that cannot
take documents or misses one that can.

### Fixed - the attachment UI was invisible on every host with a published config

Reported as "não achei como enviar documentos, nem o print com Ctrl+V
funcionou". It was not the provider.

`mergeConfigFrom` is **shallow**. A host that published `config/ptah.php` owns
the whole `ptah.ai_agent` array from that moment on, so a nested key a later
version adds never reaches it — `ptah.ai_agent.attachments` simply is not there.
Reading `allowed_extensions` with `[]` as the fallback made "the key is absent"
indistinguishable from "allow nothing", and the paperclip, the paste handler and
the drop target all sit behind that one condition. The entire feature was
invisible.

This is a trap this project has documented and walked into again. The package's
defaults now live in `AiAttachmentService`, where a stale published config cannot
erase them, with one accessor for the block so the widget and the view cannot
disagree with the service. An explicit `[]` still means "allow nothing": the fix
is about an absent key, not about ignoring the host. The test forces the harshest
shape — the block removed entirely.

### Added - a manifest of what was actually sent

An image was attached, the chip appeared, and Grok answered "não consigo ver
imagens anexadas". A model that receives an image it cannot read normally errors;
a model that receives none answers exactly like that.

The image did reach the request. `AiAttachmentWirePayloadTest` intercepts the
HTTP client and asserts on the bytes Prism puts in the body: base64, in the same
message as the question, on xai, openrouter and anthropic. The package's side was
correct — the model was one without vision.

But that case was indistinguishable, for whoever read the answer, from an
attachment lost on the way, and the two causes call for opposite actions. So a
turn with attachments now carries a short manifest in the prompt naming what was
sent. A vision model gains the filename it is looking at; a model without vision
answers about the file it knows it received, which is a diagnosable answer.

**Three green tests could not settle that question**, because each stopped one
layer short of the wire. The missing layers now exist: the HTTP body, and the
hand-off between `send()` and `processAiMessage()` in both the streaming and
non-streaming branches — where an empty list would mean no note either.

### Added - assistant answers are rendered as Markdown

Tables, lists, headings, code blocks, links. Models answer in Markdown whether or
not the client renders it, and an assistant that lists records answers in tables
most of the time — before this, `| Cliente | Total |` reached the screen as
literal characters. No new dependency: `laravel/framework` requires
`league/commonmark`.

The text comes from a remote model, steered by whatever the user typed and
whatever a tool returned, and it is printed with `{!! !!}`. So HTML is escaped
rather than executed — escaped, not stripped, so you see what the model actually
said — and `javascript:`, `data:` and `vbscript:` link schemes are refused, which
escaping does **not** close because the scheme sits inside an attribute value. A
rendering failure degrades to escaped plain text.

**The user's own bubble is not rendered as Markdown.** What a person typed must
not become HTML because it looked like markup, and their message is the one input
an attacker controls directly. The streamed answer uses the same renderer, so the
text does not change appearance the instant streaming ends.

One of this suite's own tests caught a regression introduced with the feature:
CommonMark's GFM does not turn a single newline into `<br>`, and models answer in
short lines separated by one newline constantly.

### Added - the floating button can be put away

A 56px circle in the bottom-right corner sits exactly over a listing's
pagination and its last column. Hovering the launcher reveals a small **×**;
hiding it does not remove it — it becomes a thin handle flush against the right
edge, one element in two states rather than two elements, because a launcher that
vanishes entirely leaves the chat with no way back for someone who does not
remember hiding it. Clicking the handle restores the launcher **and** opens the
chat.

The reserved space at the end of a BaseCrud listing goes away with the button, or
it would be a gap with nothing in it. The dismiss control is reachable by
keyboard — `focus-within` on the wrapper, since a control that only exists on
hover does not exist for everyone.

### Fixed - the themed 500 could not be seen in development

Reported as "a página de erro 500 não está pegando o tema do ptah". The code was
right, and that is exactly why the test had to exist: the claim could not be
settled either way from the suite.

`ErrorPageRealRequestTest` walks 403, 404, 405, 419 and 429 — every status that
arrives as an `HttpException` — and the 500 is not one of them: it is registered
on a separate `renderable` because it is not an HttpException, it is whatever
broke. So there were two tests about the 500's **guards** and none about the
page. Nobody had ever asserted that a real 500 renders the themed shell and
follows the theme. Now one does, through a request that really blew up.

Doing that uncovered a design fault next door. With `APP_DEBUG` on the themed 500
steps aside on purpose — when something has just blown up the trace is worth more
than the design — but the consequence was that there was no way to **see** your
own error page in development without turning `APP_DEBUG` off and a dozen other
behaviours with it. A deliberate behaviour that looks exactly like a bug, with
nothing saying why. `ptah.errors.themed_500_in_debug`
(`PTAH_ERROR_500_IN_DEBUG`) is the explicit way out, off by default, and a test
pins that it is opt-in.

It applies to the 500 alone. The other statuses never depended on `APP_DEBUG`:
they are HttpExceptions — "this request cannot have that" rather than "the
application broke" — so there is no trace to preserve. Pinned too, because
extending the debug gate to the shared renderable would silently unstyle five
pages in development.

### Fixed - two contrast and consistency items in the chat

The keyboard hint was `text-gray-300 dark:text-slate-600` — about 1.5:1 on white
in light mode. A hint that cannot be read is not a hint.

The four header buttons repeated `text-white/70 hover:text-white
hover:bg-white/10`. One class (`.ptah-c-chat_hdr_btn`, ink from
`--ptah-text-on-accent`, which is white invariant and is the correct ink on an
accent background) makes the four identical by construction and drops this file's
fixed-palette ratchet from 33 to 20.

### Added - a jump box in the sidebar, and the AI knows where every screen is

Two halves of the same problem: a menu with a few hundred entries is faster to
type than to scan, and "where is X?" is the most common question anyone asks
about a system they did not build.

**The jump box** sits at the top of the sidebar, between the logo and the
navigation. Type part of a screen's name and the trail appears — leaf first, then
its ancestors, because you typed the leaf and that is what the eye is looking
for. Enter opens the first result, the arrows move, Escape clears. It appears
for either of two reasons — see below — and when the sidebar is collapsed to
icons it becomes a magnifier that expands the bar and focuses the field.

Two decisions in it diverge from what was asked for, and both were deliberate:

*Top, not bottom.* The reference implementation this came from puts it in a page
footer, but this sidebar's bottom already belongs to **Sign out** — a rare,
careful action that a frequent one must not sit on top of. And the whole point is
a menu long enough to scroll, so a control inside the scrolling area would
disappear exactly when it is needed. A control that filters a list belongs before
the list.

*Client-side, not `SearchDropdown`.* The package's own SearchDropdown queries
Eloquent per keystroke — for data that is already on the page, because the
sidebar just rendered it. A round trip per keystroke to search the browser's own
memory is slower and costs more with nothing in return.

*Not driven by the scrollbar.* Scroll depends on window height, so a
scroll-driven control would appear and disappear as you resize the window.

But the first rule chosen instead of it — twelve links — was arbitrary AND
silent, and that was found the only way it could be: by someone shrinking the
window waiting for the field, on an app with eight links, with nothing anywhere
saying why it never came. It now appears for either of two reasons, and
**nesting is the stronger one**: a screen inside a closed group is not visible to
someone scanning the menu, however few entries there are, and that is exactly
where typing wins — it does not depend on a count at all. The other reason is the
link total reaching `forge.sidebar_jump_min_items`, now 8. Below three links it
never appears.

**`find_menu`** is a new built-in tool. It answers where a screen lives, with the
trail to click and the URL. Accents and case are ignored and the words match in
any order, so "compras cotacao" finds `Compras > Cotação`. Groups are never
returned — a `menuGroup` has no URL in ptah, so it is not somewhere to be sent —
and neither is anything switched off in the menu admin, because the sidebar does
not render those either. A miss returns `found: 0` plus an instruction to say so
rather than guess, since a model handed an empty list tends to fill it in, and a
capped browse says `truncated: true` with the real total rather than letting the
model conclude a screen does not exist. It answers only for a signed-in user: the
chat can be opened to guests, and a guest never sees the sidebar.

The tool implements `AiToolSchemaInterface` — not for its own sake, it has no
dependencies, but because a built-in that skipped the package's own interface
would leave that path untested by the package's use of it.

**The reason both halves work is `Ptah\Support\MenuResolver`.** The menu's
resolution chain — an explicit `items` prop, then MenuService on the database
driver, then `forge.sidebar_items`, plus the fixed Dashboard and the empty-menu
fallback — used to live in a `@php` block inside the sidebar view. It moved to a
class because it gained a second and a third consumer, and they must not be able
to disagree: an assistant that answers "Cotação is under Compras" while the
sidebar says otherwise is worse than one that cannot answer, and a second
implementation of "what is the menu" is exactly how that happens.

### Notes on the tests

Several of this wave's findings came from tests being wrong rather than the code:

- A `assertDontSee` of a literal the test file itself contains is unsound
  whenever the response can echo source — and an error page is exactly such a
  response. Two versions of one assertion failed against correct code, the second
  finding its own literal in the comment explaining the first. It asserts
  structurally now, on the `<html>` tag alone.
- A JS probe passed with `$wire` used bare inside an `x-data` method, where
  Alpine's magic only exists as `this.$wire` — because the probe itself declared
  a global `$wire`. Fixed in the code and the probe hardened so the error
  surfaces.
- An HTTP fake that mixed every provider's response keys into one body made three
  cases blow up in Prism's parser rather than measure the product.
- Two assertions compared `base64_encode('%PDF')` against the base64 of a whole
  file, which is not a prefix of it because of 3-byte alignment: the positive
  failed against a correct body and the negative passed vacuously.

### Tests

2126 -> 2287. Plus two Node probes — 29 behaviours of the chat widget's
JavaScript and 29 of the sidebar jump box's — both run against the shipped
files rather than retyped.

---

## [1.32.0] - 2026-09-04

### Fixed - clicking a page number returned 500 on every listing

Reported as a bug on the menu screen. It was not one: `forge-pagination` is the
package's only pagination, shared by eleven screens, and it wired its buttons to
`$set('page', N)`. `Livewire\WithPagination` declares no public `page` property —
it keeps the state in `public $paginators = []` and exposes `gotoPage()`,
`nextPage()` and `previousPage()`. So the update landed in
`HandleComponents::updateProperty()`, which rejects any property absent from
`getPublicPropertiesDefinedOnSubclass()`, and the Livewire request died with
`PublicPropertyNotFoundException`.

The menu is simply the first listing a fresh install pushes past twenty rows,
because `ptah:menu-sync` fills the table. Everything else paginated was equally
broken on page two and nobody had got there.

`base-crud.blade.php` had been declaring
`wire:target="...,gotoPage,nextPage,previousPage,..."` on its loading indicator
all along — the rest of the package always assumed those names, and the
pagination view was the piece outside the contract.

The view now also reads the page name off the paginator. The permissions
pages/objects screen has two paginated listings and both used the default
`page`, so moving one moved the other; invisible while every click returned 500.

**Nothing in the suite clicked a page button.** The existing pagination tests all
assert markup, and two of them pinned the defective `$set` itself — one asserting
the absence of `aria-current` on an expression that no longer exists in any
form, which would have passed vacuously; it got an anchor. The new test does not
hardcode an expression at all: it reads whatever `wire:click` the shipped view
emits and CALLS it on a real component. Without the fix, four of its five cases
fail.

### Added - the installed ptah version, discreetly

At the foot of the ACL guide (`/ptah-permission-guide`), outside the tabs so it
answers on any of them. It comes from Composer's lock data via
`Ptah\Support\PtahVersion::current()`, not from a constant in the package: a
constant is a second source of truth that goes stale exactly when it matters,
in the commit right after a release. A released install reports the tag
(`1.32.0`); inside this repo, where ptah is the root package, it reports the
branch. Both answer "which ptah is this?", so neither is hidden.

If Composer cannot answer — Composer 1 with no `InstalledVersions`, a package
required by path and absent from the lock — it degrades to `unknown`. A version
label is decoration; it must never be what breaks a page. `PtahVersion::for()`
exists so that branch is reachable from a test rather than asserted by reading
the source.

`current()` is public, for a host that wants the number somewhere else.

### Changed - AI tools are resolved when a message is sent, one at a time, isolated

The registry was handed ready-made objects, assembled inside the container
closure. That closure runs when `AiChatService` is resolved, and `AiChatService`
is resolved in `AiChatWidget::boot()` — a widget that lives in the authenticated
layout, so it is constructed on every page of the application. Two consequences,
both reported from an ERP running twenty-six domain tools:

**Cost.** Every screen built twenty-six objects and their whole dependency
graphs to serve a chat nobody had opened.

**Blast radius.** That construction happened inside the page's render, so one
tool with a DI cycle or a heavy constructor did not break the chat — it returned
500 for the entire application. A tool is host code the package cannot vet; it
must not be able to take the page down.

`registerClass()` now stores the string and nothing else — not even
`class_exists()`, which would trigger the autoloader. Resolution happens in
`getPrismTools()`, at send time, one tool at a time inside its own try/catch: a
class that no longer exists, a class that does not implement the interface, a
constructor that throws, a dependency that cannot be built — each ends as a log
line carrying THE CLASS NAME and one missing capability for that turn. Without
the name in the log, a broken chat in an app with twenty-six tools has
twenty-six suspects. The resolved list is memoised per request.

An `execute()` that throws stops there too: the model receives
`{"error": true, ...}` and can say that one capability is down, instead of the
whole turn dying over a tool it chose to try.

New optional contract `Ptah\Contracts\AiToolSchemaInterface` closes the rest. A
tool that implements it is described from a static `toolSchema()` and constructed
only if the model actually calls it — describing a tool through the instance
methods requires building it, and every turn sends the full schema list to call
at most one or two. Tools without the interface behave exactly as before.

The two built-in tools go in by class name as well: a privileged eager path for
them would be a path the laziness tests do not cover.

The assembly moved from a closure in the provider to
`AiToolRegistry::fromConfig()`, for a reason worth recording. Under Testbench,
`getEnvironmentSetUp()` runs AFTER the package provider's `register()`, so the
module gate reads false, `AiToolRegistry::class` is never bound, and the
container hands back a bare autowired instance with no tools in it. The first
version of these tests passed green while proving nothing; the sanity assertion
is what caught it. A named factory gives the test the exact code the application
runs.

### Tests

2099 -> 2126.

---

## [1.31.1] - 2026-09-04

### Fixed - the AI config panel and the `primary` alert had no colour in dark

Reported as "no contrast in dark mode" on the AI config screen. It was not poor
contrast: it was **no colour at all**.

The panel painted its header, intro and footer with `dark:text-primary-300` /
`dark:text-primary-200`, and its border with `dark:border-primary-400`. Those are
numeric shades of the brand colour, and the package's own `forge.css` declares
that scale while the `app.css` a host gets from `ptah:install` declares only
three names per family — `--color-primary`, `--color-primary-light`,
`--color-primary-dark`. In a host build those utilities generate no rule at all
(grep of the test app's compiled bundle: zero occurrences), so the text fell back
to inheriting its ancestor's colour, which on a dark panel is dark ink.

`forge-alert` had the identical defect in its `primary` variant — which is also
where `info` maps. The other three variants had already been migrated to
`.ptah-c-alert_title` / `_text` and this one was missed, leaving it as the only
one of four depending on a colour the host does not supply. Four alerts in the
package were affected, three of them in the permissions guide.

Both now paint through a class backed by `var(--ptah-*)`, which ships with the
package. Measured afterwards in a browser with the real background stacking: the
corrected variant reads **identically to the already-proven `success`** one —
19.83:1 title and 13.36:1 body in dark, 5.72:1 in light.

An existing guard was pinning the defective state, and its name said so:
`..._to_success_warn_and_danger_only`, with a docblock asserting that "primary
already passes AA". The ratio was right and the conclusion wrong — it had been
computed for `text-primary-300` as declared in `forge.css`, a colour that never
reaches a host's screen. Updated to require all four variants.

`HostThemeScaleDependencyTest` now forbids the whole class of dependency: no
package view may use a numeric shade of a brand family, because the failure mode
is invisible from inside the package, where the scale does exist. Second instance
of this shape, after the error page calling `@vite` on an entry a host need not
have.

### Added - drag the table sideways to scroll it

A wide listing is genuinely hard to scroll horizontally with a mouse: most have
no horizontal wheel and shift+wheel is folklore. Grabbing the table fixes it, and
a grab cursor appears only when the table actually overflows — offering the
affordance on one that fits would promise a gesture that does nothing.

The work was not the scrolling. The table wrapper is already contested: the
`<th>` owns HTML5 drag for column reorder, the resize handle owns `mousedown`,
and the row may own a click for navigation. So the pan arms only for a mouse
(touch and pen scroll natively, and hijacking that would break the page's own
scrolling on a phone), never on an element that already reacts, only after 5 px
of movement — under that it stays a text selection, because copying a value out
of a cell is something people do — and it swallows exactly one click afterwards,
in the capture phase, or dragging a table with `configLinkLinha` would navigate
to whichever record ended up under the cursor.

Verified in a browser with the code extracted from the shipped file rather than
retyped: 3 px does not scroll and keeps the selection, 80 px scrolls exactly
80 px, and `pointerdown` on a `<th>`, on a button, or by touch arms nothing.

**Vertical dragging is deliberately not included.** The wrapper only has
`overflow-x-auto`, so dragging upward would move the window rather than the
table — which fights the page's own scrollbar and, more importantly, is the
gesture people use to select several rows of text. Making it work would mean
giving the listing its own height, which is a product decision rather than an
addition.

Two tooling corrections came out of it. The new rules first used `:is(a, b, c)`,
which this project's golden-fixture parser does not understand — it splits on
commas and recorded meaningless baseline keys (`a|light|cursor`,
`select)|light|cursor`), one of which could later collide with a real selector
and mask a colour change. Rewritten as selector lists. And a `@media (hover:
none)` block made the baseline record `auto` where the correct value is `grab`,
since that parser is not media-aware; removed, because the JS already refuses to
arm for touch and on a touch-only device there is no cursor to correct.

### Tests

2078 -> 2099.

---

## [1.31.0] - 2026-09-04

The backlog of items left open from real ERP use. Four of the five turned out to
be different — or larger — than reported, because each was measured before being
fixed rather than after.

### Fixed - `ptah:config` could not produce a working select, and duplicated columns

Three defects of one family: several writers, one reader, no shared normaliser.
The fifth instance of this shape after `--style=` and `--filter=`.

- `--column="…:select:options=…"` stored the RAW STRING under `colsSelect`, which
  has to be a `label => value` MAP — both the modal form and both branches of the
  filter panel build their `<option>` list from `array_keys()`/`array_values()`
  of it. `collect()` on a scalar yields `[0 => "…"]`, so a CLI-configured select
  rendered exactly ONE option, labelled `0`, whose value was the whole unparsed
  definition. The command reported success.
- `--filter="…:options=…"` stored its options under `options` — a key the filter
  panel never reads — so every custom select filter rendered empty. Found while
  fixing the first.
- `--column=` APPENDED unconditionally, so re-running it for a field that already
  had a column produced two entries for the same field, with iteration order
  deciding which won.

`Ptah\Support\SelectOptions` is now the single normaliser both parsers funnel
through. It ratifies the two forms the docs already promised rather than
inventing a third: `value:Label` pairs and a bare list (label humanised). `|` is
deliberately not accepted — `badges=` already owns it with the opposite order.

The upsert has a subtlety: merging the whole parsed array let the parser's own
DEFAULTS win, most visibly the humanised `colsNomeLogico`, which silently
overwrote a label set in the visual editor on every CLI call that changed
something else. `ColumnParser` now reports which keys the definition actually
named, and an update merges only those.

`ptah:config:doctor` gains two `--fix` migrations for configs already saved in
the broken shapes. Run against the test app it found three, including one nobody
had planted.

### Fixed - the fallback text scale failed AA against every tinted tone

The reported item was "mod_subttl/phdr_sub at 4.16-4.18:1 in papel/nevoa". **That
is not a defect:** both read `--ptah-text-muted`, every package layout stamps
`data-ptah-text`, and all three scales override it with darker values. The worst
ratio that actually renders is 5.54:1.

Measuring it exposed a real hole one level down. The 4.11:1 figure comes from the
`:root` FALLBACK, used when no text scale is stamped, and those two tokens were
never calibrated against a tinted background: **34 failing pairs in light** (worst
3.62:1) and **12 in dark** (4.04:1). Invisible from inside the package; reachable
from outside it, because a host writing its own layout can stamp a tone without a
scale.

Light now takes the `suave` scale's own values, dark `#a3b0c0`. Zero failing
pairs, worst case 4.61:1. `AppearancePresetContrastTest` gains the case that was
missing — tone stamped WITHOUT a scale — and its dark half found the dark half of
the hole on its first run.

### Fixed - the ratchet did not scan borders, and forge-select had no error state

The reported item was "12 borders in _modal-form and 9 in forge-select". The
guard counted only `bg-` and `text-`, and the real total is **235 fixed-palette
border utilities across 31 views** — the earlier figure was the two files that
had been opened. The ratchet now scans borders, directional forms included, with
existing counts frozen per its own contract for a scope widening.

Taking the two reported files down surfaced a defect: **forge-select had no
visible error state at all.** It set `border-red-400` on a validation error and
that utility never applied — an unlayered rule beats a layered one whatever the
specificity. Measured: an errored trigger and a valid one rendered the same
border. No `aria-invalid` either. forge-input had the identical defect, got fixed,
and the fix was never mirrored. Now 6.10:1 in light and 3.96:1 in dark, and the
two states are distinguishable.

Every border removed was proven inert first — computed colour measured identical
with and without each class, in both scopes and both states.

### Fixed - configured actions were unreachable in the card view

`_cards` never handled `colsTipo === 'action'`. A gap while cards were opt-in; a
real hole since 1.25.0 made them the DEFAULT on a phone, where every custom
action an integrator had configured was simply unreachable.

The block moved into a shared partial rather than being copied — copying would
have meant copying the `javascript:`/`data:`/`vbscript:` href guard, and the
value comes from `crud_configs`, which the visual modal edits.

Extracting it surfaced a defect the original carried: `$col['actionIcon'] ?: …`
guarded against the key being EMPTY but not ABSENT, so an action configured with
no icon raised "Undefined array key" — an ErrorException, i.e. **a 500 on the
whole listing**.

### Added - the toolbar fits two rows on a phone

It was FOUR rows plus the sort bar: the search is `w-full` below `sm` and took one
alone, the New button came before it and took another, and the twelve remaining
controls wrapped into two or three. The first record started halfway down the
screen.

Nothing is permanently hidden and nothing is duplicated. A mobile-only visual
reorder (`order-2 sm:order-1`) puts the search alone on row one and New with the
actions on row two; above `sm` the original order returns and the desktop is
byte-identical. A new `⋯` reveals the secondary controls, which are the SAME DOM
elements — three of them are dropdowns with their own panels, and a menu that
reimplemented those would diverge from them exactly as the table and cards
diverged over actions.

Marked by class rather than a wrapper for a concrete reason: a wrapper would need
`display: contents` on desktop to keep the flex row intact, and such an element
has no `offsetParent` — hiding its children from the Alpine that measures
wrapping to collapse the labels, in the same file.

### Added - space reserved for the AI chat launcher

The launcher is `fixed bottom-6 right-6` with `w-14 h-14`: 56 px of button 24 px
from the edge, 80 px permanently in the corner at `z-50`. The listing reserved
nothing, and since a card's action row is right-aligned, edit/duplicate/delete on
the LAST card always fell underneath it. Invisible on desktop, where the list is
wide; on a phone the button sits over the only column there is.

`.ptah-crud-list-end` reserves it, gated on `.ptah-has-ai-launcher` — reserving
80 px of footer on every host that never enabled the module would trade old debt
for new. The condition became one variable used by BOTH consumers, since separate
copies could leave a host with dead footer and no button, or a button and no
space. Includes `env(safe-area-inset-bottom)` for the iPhone gesture bar.

### Tests

2062 -> 2078, and three existing guards earned their keep rather than being
worked around: `LayoutMigrationLedgerTest` caught 13 sites whose colour changed
under a regenerated baseline, `ThemeChromeOrphanTokenGuardTest` demanded an
obsolete exception be deleted, and `ToolbarControlUniformityTest` failed on a
class it should never have been asserting.

---

## [1.30.1] - 2026-09-04

Documentation only. 1.30.0 shipped the providers and the error handling without
the instructions for either, which is half a feature.

### Docs - `AiAgent.md` covers everything 1.30.0 added

- **The provider table** now lists all twelve options the admin screen offers
  (it had six), with a **streaming** column — because streaming is a provider
  capability, not a setting, and `z.ai` is the one that lacks it.
- **A new section on OpenAI-compatible platforms**, with the endpoint for each
  of Together, Fireworks, Cerebras, SambaNova, vLLM, LM Studio, llama.cpp and
  LocalAI, and an explanation of why `openai` with a custom endpoint does not
  work for them (it targets the Responses API).
- **Per-provider setup blocks** for xAI/Grok, DeepSeek, OpenRouter, Perplexity,
  z.ai and the OpenAI-compatible option — including "select xAI, not OpenAI",
  which is the mistake that made Grok look unsupportable.
- **Troubleshooting rewritten around the new messages**: a table mapping what
  the chat says to what to change, plus how to read the `reason`/`status`/
  `response_body` now in the log, and a dedicated entry for the
  "Unknown error / 400 / 422 from an OpenAI-compatible provider" case.
- **The provider picker** is documented: when it appears, that it starts on the
  default, and that the choice is validated server-side.
- `PTAH_AI_STREAM` and `PTAH_AI_NORMALIZE_TOOL_SCHEMA` added to the `.env` table
  and the config block.
- **Ollama:** an explicit warning not to add `/api` to the endpoint. Prism
  appends `api/chat` itself, so `…:11434/api` becomes `…/api/api/chat` — the
  defect fixed in 1.30.0, now documented so nobody re-creates it by hand.

### Docs - one claim removed for being wrong

The first draft listed **Azure OpenAI** among the platforms the
`openai_compatible` option covers. It does not: the carrier provider
authenticates with `Authorization: Bearer` (verified in Prism's source), while
Azure requires an `api-key` header and an `api-version` query parameter. Azure
is now named explicitly as *not* supported, with the reason — more useful than
silence, since someone would otherwise spend an afternoon on it.

### Tests

2044 -> 2048. `AiAgentDocTest` pins the provider table against
`AiModelConfigList::PROVIDERS` in both directions, requires the non-streaming
provider to be marked as such, and fails when the docs name a `PTAH_*` variable
the config never reads. The provider key map inside the code had already drifted
six providers behind Prism's roster once — a documentation table is at least as
prone to it.

---

## [1.30.0] - 2026-09-04

The AI agent could not be made to talk to Grok (x.ai) at all. Five defects, four
reported from the integration and one found while fixing them — each masking the
next, which is why the whole thing looked unsupportable rather than broken.

Every claim below was checked against Prism's shipped source before any code
changed.

### Fixed - the endpoint a user typed was written to a key nothing reads

`applyConfig()` set `prism.providers.openai.base_url`. **Prism reads `.url`** —
every provider block in its config uses that key, with no `base_url` anywhere.
So the `api_endpoint` saved in `/ptah-ai/models` was silently discarded for
`openai` and `anthropic`, and the request still went to api.openai.com. The 401
that came back even named platform.openai.com, which sent the investigation the
wrong way. Only `ollama` worked, because it happened to be spelled `.url`.

Both hardcoded maps are gone. The paths are derived from the provider name, so a
provider added to Prism upstream works here with no change — which is how the
key map had drifted behind the roster in the first place.

### Fixed - xai was routed through the OpenAI provider

`resolveProvider()` sent every unknown slug to `Provider::OpenAI`, whose handler
posts to `responses` — the Responses API, which x.ai does not implement. The
answer was a bare 422. Prism has had a dedicated `Provider::XAI` posting to
`chat/completions` all along.

The `match` is replaced by `Provider::tryFrom()`, which resolves the whole
roster including the six the list had fallen behind (xai, deepseek, openrouter,
perplexity, z, voyageai) and anything Prism adds later. OpenAI stays the fallback
only for a slug Prism does not know at all. The UI provider list gains xAI,
DeepSeek, OpenRouter and Perplexity, and a test asserts every slug it offers is a
real `Provider` value — a label added without one would silently reintroduce this
exact bug for a new provider.

### Fixed - tools with no arguments broke strict providers

A no-argument tool serialises its empty parameter list as `"properties": []` — a
JSON *array* where JSON Schema requires an *object*. Strict providers reject the
whole request:

    Schema validation failed: /properties: [] is not of type "object"

Both of ptah's built-in tools (`getSystemInfo`, `getCurrentDateTime`) take no
arguments, so every install talking to a strict provider failed on the package's
own tools. This is a Prism bug, and Prism has already fixed it for **two** of its
providers (Anthropic and OpenRouter emit `new stdClass` when empty) while OpenAI,
XAI, Groq, Mistral and DeepSeek still pass the raw array.

`Ptah\Support\AI\ToolSchemaNormalizer` rewrites the shape on the way out. It
deliberately does **not** sniff the destination host: that would miss every other
strict endpoint (OpenAI's structured mode, a self-hosted vLLM, Together) and need
a list maintained forever. `"properties": []` is invalid for any provider, so the
trigger is the malformed shape itself and a well-formed payload comes back
byte-identical. Gated on the AI module, and disableable with
`ptah.ai_agent.normalize_tool_schema`.

### Fixed - the provider's real complaint was being thrown away

`OpenAI Error [422]: Unknown error`. Prism formats its message from
`error.message` in the body, so a provider that reports the problem anywhere else
yields the literal "Unknown error" — and the schema message above, the entire
diagnosis of the previous item, took hours to find by tapping the HTTP client by
hand.

Nothing needed intercepting: Prism passes the original `RequestException` as
`previous`, so the body was always reachable. It now goes to the log
unconditionally, and is appended to the user-facing message only while
`APP_DEBUG` is on — that message reaches the chat widget, and a body can carry
internal detail an end user has no business seeing. No debug flag was needed.

### Fixed - Ollama's default base url had one path segment too many

Not in the report; found while generalising the maps. Prism's Ollama handlers
post to the **relative** path `api/chat`, and Prism's own default base url has no
`/api`. ptah forced `http://localhost:11434/api`, producing `…/api/api/chat`, so
a default Ollama install failed until the host set `OLLAMA_URL` by hand.

### Added - two platform gaps closed, found by auditing the roster

A sweep of Prism's providers against what the UI offered turned up exactly two
holes:

**`z.ai` (GLM)** was the only text-capable provider not offered — and the only
one with **no Stream handler**. Since `ptah.ai_agent.stream` defaults to true and
Prism's base provider throws `unsupportedProviderAction` from `stream()`,
offering it as-is would have shipped a provider that breaks the chat outright.
So `AiChatService::supportsStreaming()` now asks the resolved provider class
whether it declares its own `stream()`, and the widget consults that before
choosing a path. Detection rather than a hardcoded list, so a provider that
gains or loses streaming in a Prism release is handled with no change here.

**Every OpenAI-compatible platform without a dedicated Prism provider** had no
working option at all — Together, Fireworks, Cerebras, SambaNova, Azure OpenAI,
vLLM, LM Studio, llama.cpp, LocalAI. Prism's `openai` provider posts to
`responses`, which none of them implement, so pointing it at a custom endpoint
produced the same unexplained 422 that made Grok look unsupportable.

The new **OpenAI-compatible (custom endpoint)** option is a ptah alias resolved
onto a Prism provider whose handler speaks plain `chat/completions` with the
vanilla payload. `api_endpoint` is required for it, because there is no sensible
default for somebody else's server. Stated plainly: this rides on another
provider's config block for the duration of a turn, which is less clean than the
rest of this release — the proper fix is upstream (a
`Provider::OpenAICompatible`, or a flag on the OpenAI provider), and the alias
should be deleted when that lands.

A test now walks Prism's roster and fails when a provider ships a Text handler
the UI does not offer, so the next gap is a decision rather than a discovery.

### Changed - provider errors say what to do about them

Every failure used to surface as the translated sentence plus Prism's raw string,
typically `OpenAI Error [422]: Unknown error`. That leaves both audiences stuck: a
user cannot tell whether to retry, and an administrator cannot tell whether to
fix a key, an endpoint, a model name, or nothing at all.

`Ptah\Support\AI\ProviderFailure` classifies the failure once and each class
carries an actionable sentence:

| Cause | What the user is told |
|---|---|
| 401/403 | the credential was rejected — check the API key |
| 404 | the address was not found — check the endpoint |
| DNS/refused/timeout | could not reach the provider — check the endpoint and whether it is running |
| 429 | the provider is throttling — wait and retry |
| model not found | the provider does not serve this model — check the name |
| schema/tool rejection | the request format was refused; **not your fault**, details in the log |
| 5xx | the provider is unavailable — retry shortly |

The raw body never reaches that sentence (it can carry internal detail, and it is
already in the log, which now also records the classified reason and the status);
it is appended to the message only while `APP_DEBUG` is on.

### Added - a provider picker in the chat widget

With more than one active provider configured, the chat panel offers a choice;
the default is pre-selected, so a user who never touches it sees no change. The
control does not render at all for a single provider.

The picker's value is client-writable — that is the feature — so the validation
is on the read side: `AiProviderConfigService::resolveForTurn()` accepts an id
only when it names an **active** config and otherwise falls back to the default.
An administrator switching a provider off is a deliberate act (a rotated key,
stopped billing), and a client still holding the id must not be able to spend
against it; a stale picker in a long-open tab degrades instead of failing. The
list never carries `api_key`, which is an encrypted attribute with no business
being decrypted for a dropdown label.

The `<select>` follows the same resting-field recipe as every other field surface
in the package and is pinned by `FieldSurfaceParityTest` — giving a new control
its own colour pair is exactly how the BaseCrud selects drifted in 1.29.1.

### Tests

1951 -> 2044, including an end-to-end assertion on the real request Prism builds
for x.ai: it goes to `chat/completions`, not `responses`, and the no-argument
tool carries `"properties": {}`. Each fix was also verified by reintroducing it
and watching the right tests fail.

---

## [1.29.2] - 2026-09-03

Documentation only, plus the tests that hold it. Reported from PetPlace while
moving a "my attendances" screen (appointments scoped to the logged-in
professional) from a custom Livewire component to BaseCrud.

### Fixed - the logout label disappeared on hover in dark

Reported from the ERP. Two things went wrong together, which is why neither
looked like a bug on its own:

1. `.ptah-dark … .ptah-user-dropdown a, … button` painted the button
   `var(--ptah-text)` - a LIGHT ink - overriding its `text-danger`.
2. `hover:bg-danger-light` is `#fee2e2`, a near-white wash in **every** scope.

Light ink on a near-white background measured **1.21:1**, so the label simply
vanished. The `button` in that selector was a known quirk, described in the
stylesheet as "left as-is"; it is now removed and that comment corrected.

The sidebar footer logout already had the right recipe (`--ptah-danger-strong` /
`--ptah-danger-lite` plus a per-scope hover wash) - the two are the same
affordance in two places and had drifted. They now share one rule. Measured in
the built stylesheet, both places, both scopes:

| | at rest | on hover |
|---|---|---|
| light | 6.10:1 | 5.35:1 |
| dark | 7.98:1 | 6.72:1 |

The sidebar's light hover moved off the `hover:bg-danger-light` utility onto the
same token-derived wash, so no scope keeps a fixed light tint any more. Three
guards had to be updated rather than worked around, each earning its keep:
`ContrastGuardTest` (now covers both selectors, and refuses to let `button`
declare a colour there again), `ThemeChromeOrphanTokenGuardTest` (the exception
for that selector is obsolete and was deleted, per its own contract), and
`LayoutMigrationLedgerTest` (the site moved from *migrated* to *deleted* with a
reason).

### Fixed - the error pages could throw while explaining an error

The shell called `@vite(['resources/css/app.css'])` behind a check that
`build/manifest.json` **exists**. That is not sufficient: `@vite` throws
`ViteException` when the *entry* is missing, and a host whose stylesheet is
named anything else - renamed, split per area, a different bundler layout - has
a perfectly valid manifest without that key.

The throw then happened while rendering the page that exists to explain a
failure, turning a tidy 500 into Laravel's bare handler: the one outcome this
shell is built to prevent. The manifest entry is now confirmed before Vite is
asked for it, and the page degrades to its own literal fallbacks instead.
Reverting the guard makes the new test fail with the real `ViteException`.

### Docs - `lockedFilters` was undocumented, and it is the security-relevant one

`mount()` has accepted `lockedFilters` for a long time and the docs never
mentioned it, so the natural path was `initialFilter` - which the user can
simply clear. The two look identical on screen right up to the moment someone
presses "clear filters" and sees every row in the table.

`docs/BaseCrud.md` now documents it in the parameter table and in a new section,
**Locking rows to a fixed scope**, with the comparison that actually matters:

| Parameter | Can the user change/clear it? |
|---|---|
| `initialFilter` | **Yes** - it writes into `$filters`, a client-writable property |
| `companyFilter` | No (server-set), `company_id` only |
| `lockedFilters` | **No** - re-applied on every query, `#[Locked]` |

The section also states where the lock is enforced, verified against the code
rather than assumed: `buildBaseQuery()` covers the listing, the totalizadores
and export/print; `scopedQuery()` / `recordInScope()` cover bulk actions, edit,
delete and restore.

### Docs - three corrections found while auditing the parameter table 1:1

- **Every Blade example used `@livewire('ptah::base-crud', ...)`** - 7
  occurrences in `BaseCrud.md` and 2 in `Permissions.md`. The registered alias
  is `ptah-base-crud`; the namespaced form throws
  `ComponentNotFoundException`, confirmed by probing both. Every copy-pasted
  example from the docs failed.
- **`companyFilter`'s documented default named the wrong session key.** The docs
  said `session('company_id', 0)`; `ptah_company_id()` reads the key from
  `config('ptah.permissions.company_session_key')`, whose default is
  `ptah_company_id`. Anyone following the doc and setting `company_id` got
  nothing.
- **`initialFilter` silently discards the operator.** Each triple is read as
  `[$field, , $value]`; the operator applied comes from that column's own filter
  config. `['price', '>', 100]` does not produce `price > 100`.

A dead table-of-contents entry ("Simplified Internal Flow", a section that does
not exist) was removed and the list renumbered. All 40 internal anchors now
resolve.

### Docs - three flows that were only obvious to whoever wrote them

- **Deploying a screen:** a `crud_configs` row is data, not a file, so deploying
  code does not carry it. Documents the export-all -> commit -> import-all
  cycle, and the safe single-config pattern: `ptah:config:import-all {path?}`
  imports every `*.json` in the given directory with an upsert per file and
  never truncates, so a directory holding only the new config ships it without
  reverting anything edited through the visual modal in production.
- **Menu:** `database/seeders/MenuRegistry.php` is canonical and a new screen
  stays invisible until it is synced. Documented with plain `ptah:menu-sync`,
  **not** `--fresh`: the command's own help marks `--fresh` destructive (it
  clears the `menus` table), which is right for a rebuild and wrong for adding
  one screen to a live system, where it discards every row created or reordered
  through the UI.
- **Testing a BaseCrud screen:** the render is data-driven, so a component
  mounted against an empty `crud_configs` renders almost nothing. Documents both
  approaches - seed the config, or assert on the returned rows instead of the
  markup.

### Tests - the scope is inescapable, proven rather than promised

`CrudLockedFiltersScopeTest` covers the four escape routes a client can actually
attempt: filtering the locked column to another owner, clearing every filter,
writing `lockedFilters` over the wire, and asking for an out-of-scope record by
id (IDOR). The totalizador is asserted separately and deliberately - it runs its
own aggregate query, so a lock enforced only on the listing would show a
filtered table above the true total of every row, which is a disclosure of its
own.

Removing the enforcement fails 5 of the 8 tests, checked.

1942 -> 1951. The shared `items` stub table gains a nullable `owner_id`,
additive per that migration's existing convention.

---

## [1.29.1] - 2026-08-31

Three defects in the error pages 1.29.0 had just shipped, all reported from the
ERP within a day, plus the status that was missing from the set.

### Fixed - the error pages ignored a deliberate dark choice

With dark selected in `/profile`, the 403 still rendered white.

The tokens were never the problem: `--ptah-canvas` resolved correctly. Nothing
ever put `.ptah-dark` on `<html>`. The dashboard and auth layouts paint that
class from `ptah::partials.appearance-boot`, a blocking script in `<head>`, and
the error shell has no JS by design, so it inherited none of that and every page
fell to the `:root` light tokens no matter what the user had chosen.

The shell now resolves the appearance itself and stamps the class plus all six
`data-ptah-*` attributes server-side, in the tag. For these pages that beats the
script: nothing is left to resolve after first paint, so a flash is structurally
impossible.

### Fixed - and then the 403 followed the theme while the 404 did not

The first fix read `auth()` and `request()->cookie()` the way every other layout
does. That works only from inside the `web` middleware group, and an error page
cannot assume it is:

| status | path | before |
|---|---|---|
| 403 | thrown by middleware/component inside the group | session + decrypted cookie → themed |
| 404 | an unmatched URI never enters the group | no session, cookie still **encrypted** → white |

`request()->cookie()` returned the raw encrypted payload, `json_decode` failed,
the preference looked absent. The same applies to 503 (maintenance runs before
the group) and to any 500 thrown early in the stack.

Resolution moved to `AppearancePresets::resolveForStandalonePage()`, which does
the decryption `EncryptCookies` would have done — prefix validation included, so
a cookie encrypted under a rotated or foreign key is rejected rather than
half-trusted. Every step is individually guarded: a 500 may be rendering
*because* the database, session store or encrypter is unreachable, and an error
page that throws while explaining an error leaves the user with Laravel's bare
handler.

**The test that was missing is the lesson.** Every appearance test rendered the
view directly, which quietly supplies a fully booted request — session started,
cookies already decrypted. They all passed while the real 404 was broken.
`ErrorPageRealRequestTest` now walks each status through an actual request, in
the harsher environment (no session, encrypted cookie): if it works there it
works inside the group too.

### Fixed - selects and searchdropdowns clashed with the inputs beside them in dark

In the BaseCrud form modal the selects rendered on a different surface than the
text inputs next to them. Measured in the built stylesheet:

| palette | text input | select / searchdropdown |
|---|---|---|
| `meianoite` | `rgb(17,28,51)` | `rgb(8,14,28)` |
| `carvao` | `rgb(39,39,42)` | `rgb(24,24,27)` |
| `grafite` | `rgb(30,41,59)` | `rgb(15,23,42)` |

Light hid it completely, which is why it survived: `--ptah-field` is `#ffffff`
and `--ptah-field-muted` `#f8fafc`, indistinguishable there and ~12 RGB steps
apart in dark. The tokens' own definitions say which is correct - `--ptah-field`
is documented "active/focused input bg", `--ptah-field-muted` "resting
(unfocused) input bg" - and a select sitting untouched is resting. `forge-input`
had it right; `.ptah-c-form_in` and `.ptah-c-form_sel` used the focus token at
rest.

All three now share one recipe. The border is aligned for the same reason plus a
contrast one: `--ptah-line-control` against a white field is ~1.3:1, under the
3:1 floor this stylesheet applies to component boundaries elsewhere.

`FieldSurfaceParityTest` pins the *equality* of the three, which is what no
existing guard could see - both sides used valid tokens, contrast passed, the
palette ceiling passed, nothing was hardcoded. Only their agreement was wrong.

### Added - a themed 405 page

Found by sweeping every status live rather than trusting the list: 403, 404, 419,
429 and 503 had a page and 405 fell through to Laravel's default. It is
reachable with no developer mistake at all - an old form re-submitted after a
route changed verb, or a bookmarked POST - so it is now in the set, in both
languages. No "reload" action on it, deliberately: retrying the same verb on the
same URL produces the same 405.

### Docs

`Configuration.md`'s error-pages section gains the appearance precedence, why the
resolution is server-side here and script-based everywhere else, and what happens
outside the `web` group.

### Tests

1917 -> 1942.

---

## [1.29.0] - 2026-08-29

Three defects reported from the ERP running in production, plus the screens
that were missing behind them.

### Fixed - every plain `<select>` in a BaseCrud form threw HTTP 419, and only in production

`updatedFormData()` declared `string $key`. Livewire passes the changed sub-key
for `formData.status`, but passes **null** when the whole `formData` array is
replaced at once - which is exactly what a plain select's `wire:model` does.
The non-nullable signature turned that into a `TypeError`, and Livewire renders
an unhandled `TypeError` during an update as a bare `419 This page has expired`
once `APP_DEBUG` is off. With debug on it surfaced as a `TypeError` that looked
unrelated to the select, which is how it reached a production host.

Searchdropdowns were never affected: they write through
`selectDropdownOption()`, which always passes an explicit string field. That
asymmetry is what made the report hard to read, and it is now pinned by a test
of its own.

The signature is asserted directly through reflection, because the signature
*is* the bug - the test keeps failing for the real reason even if a later
refactor changes what the method body does with the key.

### Fixed - the BaseCrud form modal ignored the chosen theme

`_modal-form.blade.php` carried **41** fixed-palette Tailwind utilities
(slate/gray/red neutrals, several with no `dark:` counterpart at all) across its
selects, searchdropdown, image field, help text and unsaved-changes dialog. So
changing the tone or accent in `/profile` never reached the form modal - which
is most of what a user actually types into.

All 41 are gone, replaced by `.ptah-c-*` classes backed by `var(--ptah-*)`. No
new colour was introduced; every new class reuses an already-verified token.
The per-file ceiling in `HardcodedPaletteCeilingTest` dropped 41 -> 0 and the
entry was removed from the fixture, so the sweep now fails on the first
hardcoded utility that comes back.

One class the view had been referencing, `.ptah-c-form_hint`, turned out never
to have existed in the CSS at all.

### Added - themed error pages for 403, 404, 419, 429, 500 and 503

The old 403 was a standalone document with its own Tailwind CDN fallback and
~13 hardcoded hex values, so it ignored the theme entirely - the report that
started this. It also carried a per-page `.auto-dark-*` mechanism that would
have had to be copied into every new error page.

All six now share one shell, `ptah::errors.layout`, whose colours chain
`var(--ptah-token, literal-fallback)`. That chain is the whole design: the
token wins when `ptah-components.css` is loaded, so the page follows all six
appearance axes like any other screen; the literal takes over when it is not,
because an error page has to survive the failure that produced it. For the same
reason the shell inlines its own CSS and uses the system font stack - no JS, no
CDN, no webfont, nothing that can fail while the site is already failing.

Each page steps aside when the host has its own
`resources/views/errors/{code}.blade.php`, and when the request expects JSON.
500 additionally steps aside while `APP_DEBUG` is on, so a developer keeps the
stack trace instead of a pretty page hiding it. 403 stays gated behind
`modules.permissions`; the other five are controlled by the new top-level
`errors.enabled` (`PTAH_ERROR_PAGES`), top-level because `mergeConfigFrom` is
shallow and a nested key would never reach a host that already published
`config/ptah.php`.

**The reference id on the 500 page is stamped into the log.** The first version
of this minted it in the renderable - which Laravel runs *after* `report()`, so
the user was handed a code that appeared in no log line anywhere. A reference
support cannot grep is worse than no reference, because it promises a lookup
that cannot succeed. It is now minted inside `buildContextUsing()`, which runs
during `report()`, and merely read back at render time; a test asserts the
string on the page is the same string in the log context. It is deliberately
not the exception message, which can leak a query, a path or a credential to
whoever triggered the error. When an exception is not reported at all, the page
omits the line rather than inventing an id.

Publish them with `php artisan vendor:publish --tag=ptah-errors`.

### Docs

- `Configuration.md` gains an **Error pages (`errors.*`)** section: the key, the
  three non-configurable step-aside rules and why each would be a bug otherwise,
  and how the 500 reference correlates with the log.
- `Permissions.md` said a denied web request got "Laravel's default error page".
  It has not for some time; the row now names Ptah's themed 403 and the host
  override that beats it.

### Tests

1893 -> 1917. The new `ErrorPagesTest` asserts the things that make an error
page dangerous rather than ugly: that every `var(--ptah-*)` usage has a
fallback, that no page pulls a webfont, CDN or script, that 500 never prints
the exception message, and that the reference matches the log.

---

## [1.28.0] - 2026-08-28

Closes the two defects 1.27.0 shipped as *known, not fixed*. Both were found by
**using** the package rather than reading it: setting out to measure what it
costs to configure a screen, the command failed four times - three were my own
syntax, the fourth was the package.

### Fixed - `ptah:config --filter=` had never worked, and the docs said it had

**Four** layers disagreed about what a custom filter looks like (1.27.0's
changelog said three; the interactive wizard was the fourth, found while
fixing):

- `FilterParser` (`--filter=`) emitted `field` / `colsFilterType` /
  `defaultOperator` - which the runtime does accept;
- `FilterWizard` (interactive) emitted `colsFilterField` / `colsFilterLabel` /
  `colsFilterOperator` - which the runtime reads as nothing, so **every filter
  added interactively was inert too**, silently;
- `ConfigSchemaValidator` required `colsNomeFisico`, a key neither writer
  produced, so the command failed validation on **every single call**;
- and `ConfigCommand` wrote all of it to `config['filters']`, a section no
  runtime code reads - the runtime reads `customFilters` - so even a filter
  that had somehow passed validation would never have been applied.

`Ptah\Support\FilterRule` is now the single normaliser every writer funnels
through, in the shape `StyleRule` took for the identical defect in 1.24.0. The
canonical vocabulary is the **runtime's**, not the prettiest one: whatever
`FilterService::processCustomFilters()` reads is what a filter has to look like.

Two smaller things went with it:

- the empty `'filters' => []` seeded into every new config is gone - the same
  trap `'styles' => []` was, a key existing only to be migrated later, inviting
  whoever opens the JSON to write rules that never apply;
- the legacy section is no longer validated. Its rules required
  `colsNomeFisico` while the command that wrote the section produced `field`,
  so validation only ever reported "malformed" against configs the package
  itself had created, on top of the doctor error that already says to migrate.

`ptah:config:doctor` gains **check 8b**: `filters` to `customFilters`,
normalised, under `--fix`.

### Fixed - `advancedSearch()` re-introspected the schema on every call

`getData(search)` emitted 4 queries where plain Eloquent emits 2. The two
extras were schema introspection, repeated per call because `advancedSearch()`
called `Schema::getColumnListing()` directly while a cached `getTableColumns()`
sat in the same class. The relation-search path did the same - under a comment
that **claimed** a per-table cache it did not implement.

Both now go through `columnsForTable()`, static so a relation search caches the
*related* table too. Measured after the fix: call 1 pays 4 queries (the
introspection, once per process), calls 2 and 3 pay **2** - the same as
hand-written Eloquent. On MySQL those two hit `information_schema`, slow on a
database with many tables.

### Added - two guards, both of a kind a green suite cannot produce

- **`ConfigFilterCliTest`** asserts the entire chain rather than a JSON blob:
  the command writes, the section is the one the runtime reads, the legacy
  section is absent, and `FilterService` produces a filter DTO from what was
  stored. It executes the **literal examples** from `Commands.md` and
  `KnownLimitations.md` - a doc example that merely looks right is exactly how
  this went unnoticed for releases.
- **`BaseRepositorySchemaCacheTest`** is a *source* guard, not a runtime one:
  wasted queries succeed, so no assertion about behaviour can see them. It
  fails if `Schema::getColumnListing()` is called anywhere but inside the
  cache. Verified by reintroducing the direct call.

### Upgrade note

**If a screen has a `filters` section, those filters were never applied.**
Running `ptah:config:doctor --fix` moves them to `customFilters` and they
**start filtering** - a listing that shows everything today may show less
tomorrow. Read the doctor's output before running it against production.

The docs that claimed the flag worked are corrected, and `KnownLimitations.md`
now states plainly that `--filter` only began working in this release.

**Suite:** 1889 passing (+8 since 1.27.0), 11378 assertions. PHPStan clean -
it caught a redundant `is_array()` the parameter's own type already guaranteed,
removed rather than suppressed. No migrations.

---

## [1.27.0] - 2026-08-27

The screen that teaches permissions stops teaching code that does not run, and
the verb it teaches starts working. Plus two UI bugs reported from production,
a leaner agent skill, and the first measurements this package has ever
published about its own cost.


### Changed — `read` is now a real gate on BaseCrud, MASTER ratified as global

- **`can_read` now closes the screen.** `BaseCrud::render()` aborts 403 before
  the listing query runs when the CRUD's `permissionIdentifier` is denied
  `read`; export/bulk-export/queued-export/print follow the same rule. Before
  this, `can_read = false` never actually hid anything — the docs and the
  in-app guide taught it as if it did. `can_read` defaults to `true` (schema
  and `RoleService::bindPageObject()`), so no existing grant is affected; only
  a host that explicitly unchecked `read` starts being denied. A CRUD with no
  `permissionIdentifier` configured is unaffected either way.
- **MASTER is ratified as GLOBAL by definition.** `company_id` on a MASTER
  binding was already silently ignored by `PermissionService::queryIsMaster()`
  (never filtered by company); this is now documented as intentional rather
  than fixed, since scoping it would revoke access for every existing MASTER
  binding created under the opposite assumption. New/updated MASTER bindings
  now have `company_id` normalised to `null` at write time (logged), and
  `ptah:config:doctor` flags any pre-existing MASTER binding that still
  carries one, as a security alert.
- **Docs stop promising a `Str::slug()` role-name match** that
  `PermissionService::roleNamesMatch()` dropped five releases ago (identity
  match is case-insensitive/trimmed only — separators are not collapsed).

### Fixed — `/ptah-permission-guide` taught APIs that don't exist

The in-app manual (`Ptah\Livewire\Permission\PermissionGuide`) is a text
screen with no logic of its own, and had drifted out of sync with the code it
documents — four of its code samples would fatal-error if copied verbatim:
`Ptah\Traits\HasPermission` (never existed), `PermissionServiceContract::
can(userId:, key:, action:)` (the real method is `check(mixed $user, string
$objectKey, string $action, ?int $companyId = null)`), `Ptah\Models\Page`
(the class is `Ptah\Models\PtahPage`), and `PTAH_AUDIT_MAX_RECORDS` (does not
exist anywhere in the repository — the real knobs are `audit`/
`audit_denied`/`audit_master`/`audit_retention_days` plus `ptah:audit-prune`).
The screen also never mentioned the qualified-key syntax (`page::obj_key`,
v1.19) or column-level permissions (`colsPermission`, v1.20), taught the
decision flow as a 3-node tree that ended in "redirects to login" (the guest
branch actually resolves `allow_guest`, and the redirect belongs to the
`auth` middleware, not this check), and the FAQ tab was hardcoded in
Portuguese in the view while translated `guide_faq_*` keys existed in both
locales and were never consulted — an `en`-locale user always read
Portuguese.

All of the above is corrected, plus: MASTER's company-blindness (see above),
the real 3-way company-scope resolution, generation-based (instant) cache
invalidation, the 4 real audit conditions, and two new FAQ entries pointing
at `ptah:permission:why` (diagnostics) and explaining the new `read` gate.

### Changed — `/ptah-permission-guide` theming (279 → 0 hardcoded utilities)

The screen also carried 279 fixed-palette utilities with zero `dark:` pairs
(tracked in `docs/KnownLimitations.md` §6 as "scheduled for its own wave" —
this is that wave). It now reuses `<x-forge-page-header>`, `<x-forge-tabs>`,
`<x-forge-card>`, `<x-forge-alert>` and existing `.ptah-c-*` classes, plus 8
new token-driven classes with no new `--ptah-*` token:
`.ptah-c-code`/`.ptah-c-code_cap` (the code-examples tab, which also drops
~130 lines of hand-rolled per-token syntax-highlight spans in favour of a
plain escaped code block), `.ptah-c-step_num` (setup-tab step badges) and
`.ptah-c-guide_node`/`_q`/`_ok`/`_no`/`.ptah-c-guide_conn` (the architecture
and decision-flow diagrams). Its hardcoded-palette-ceiling fixture entry is
removed (count reached 0). A companion sweep fixed 23 fixed-palette
utilities baked directly into the `guide_*` lang strings themselves (`bg-
slate-100` code chips, `text-indigo-600`/`text-purple-700`/`text-blue-700`/
`text-slate-400` spans) — invisible to the view-level ratchet, which never
reads lang files.

### Added

- `tests/Unit/Support/GuidePaletteFreeLangTest.php` — zero-tolerance guard for
  raw Tailwind palette utilities in any `guide_*` lang key, in both locales.
- `tests/Unit/Support/PermissionGuideClaimsTest.php` — pins the 5 corrected
  falsehoods and the 4 newly-taught terms against ever drifting back.
- `tests/Feature/Permission/PermissionGuideContentTest.php` — renders all 4
  tabs in `pt_BR` and `en` for a MASTER user, asserting no raw
  `ptah::ui.`-prefixed key leaks into the output.
- `ConfigDoctorCommand` check 10 — MASTER bindings scoped by `company_id`.

**Compatibility:** no PHP API changes. A host that published/overrode the
guide's view keeps its own copy and does not receive these corrections.

### Fixed — two defects found by a rendered-DOM contrast audit (all 6 tones)

- **Invisible architecture-diagram arrows.** `.ptah-c-guide_conn` declared
  `color` and `background-color` with the same token
  (`--ptah-line-field`) — 1.00:1 in every tone, because the class served two
  jobs (a filled connector `<div>` in the decision-flow diagram, and a text
  arrow glyph `→`/`↔`/`←` in the architecture diagram) with one declaration
  each. `AppearancePresetContrastTest`'s pair helpers could not catch this:
  they prove a token against ANOTHER selector/token or an ambient
  background, never a rule against its own color/background-color pair. The
  4 arrow glyphs are now plain filled connectors (`aria-hidden`, no text
  content), matching the flow diagram's existing idiom; `.ptah-c-guide_conn`
  declares `background-color` only. New guard:
  `tests/Unit/Support/CssNoSelfPairedTokenTest.php` — fails any `.ptah-c-*`
  rule that pairs `color`/`background-color` on the identical token; a
  one-off repo-wide scan confirmed this was the only rule affected.
- **`HardcodedPaletteCeilingTest` was blind to chromatic colors.** Its two
  regexes only ever matched the neutral Tailwind families (gray/slate/zinc/
  neutral/stone); `bg-indigo-50`/`bg-red-50`/`bg-green-100`/`bg-amber-50` and
  188 more chromatic sites across the package's views passed it silently —
  none in the guide this wave fixed, one of them measured at 1.17:1 by the
  same audit. Both patterns now cover the full chromatic palette too; the 45
  affected files' ceilings were raised in the same commit to their
  already-existing (now fully counted) totals — per the ratchet's own
  contract, existing debt is frozen, not silently reduced to zero. See
  `docs/KnownLimitations.md` §6 for the corrected, wider-scope total (1010
  across 45 files, up from 818 — a scope widening, not a regression).

### Fixed - two UI bugs reported from production

- **The menu editor's icon field** was the only one of eight not using
  `<x-forge-input>`, so it reimplemented border and focus by hand with fixed
  blue - visibly wrong beside its siblings on a host whose accent is teal.
- **The AI models screen's modal would not reopen** after being closed, with
  nothing in the console. It kept two sources of truth for the open state
  (`@if($showModal)` plus a literal Alpine `x-data="{ open: true }"`) and
  Livewire's morph preserved the stale one - the modal existed in the DOM and
  stayed invisible. Aligned to the `@entangle` pattern the other three module
  screens already used, with a structural guard against the combination. That
  screen also moved onto `forge-page-header`, `.ptah-module-toolbar` and
  `.ptah-module-table` (fixed palette 9 to 2).

### Changed - the agent skill lost a third of its weight

The skill is loaded on **every** task in a host project, and performance
guidance (caching, queues, indexes, N+1, chunking) was 34% of it while being
needed in a minority of tasks. It moved to `references/performance.md`, read on
demand. **12.2k to 8.2k tokens, nothing deleted.** A size ceiling in
`SkillGuidanceTest` keeps it from re-absorbing the weight, and also asserts the
pointer resolves - a broken pointer is worse than inline text.

### Measured - two claims that were only ever adjectives

**Token economy.** One entity with full CRUD + API, run for real and measured
file by file: **~250 tokens with ptah against ~10,460 without**. The 14
generated files are ~5,071 tokens; a hand-written CRUD screen averages ~5,391,
measured across four of this package's own module screens, which *are*
hand-written CRUDs. **~42x, and the skill's fixed cost pays for itself on the
first entity.** Caveats so nobody over-claims: those module screens may be more
complete than what an agent writes in a hurry, and exploration tokens are
counted on neither side. Halve it and it is still ~20x.

**Runtime cost.** sqlite in memory, 5,000 rows, 20 repetitions, warm-up
discarded:

| operation | queries | time |
|---|---|---|
| plain Eloquent `where+like+order+paginate` | 2 | 7.63 ms |
| `BaseService::getData()` AND + order + paginate | **2** | 6.70 ms |
| `getData()` searchLike | 1 | 12.05 ms |
| `getData()` search (OR across `$fillable`) | 4 | 20.01 ms |
| reading a screen's CrudConfig | 1 | 0.49 ms |

**The abstraction charges no toll** - the main listing path emits the same
queries as hand-written Eloquent, and being config-driven costs one query and
half a millisecond per screen. These numbers now open
`references/performance.md`, so an agent does not optimise the base layer on
suspicion.

### Known, not fixed (found while measuring, scheduled)

- **`ptah:config --filter=` is inoperative**, and the docs say it works. Three
  layers disagree: `FilterParser` emits `field`, `ConfigSchemaValidator`
  requires `colsNomeFisico`, and the runtime reads `customFilters` while the
  command writes `filters`. The literal examples in `Commands.md` and
  `KnownLimitations.md` all fail. Same shape as the `--style=` debt closed in
  1.24.0.
- **`BaseRepository::advancedSearch()` re-introspects the schema on every
  call** - `Schema::getColumnListing()` direct, ignoring the cached
  `getTableColumns()` in the same file, which is why `getData(search)` shows 4
  queries above instead of 2. A sibling method's comment claims a cache it does
  not implement.

**Suite:** 1881 passing (+36 since 1.26.0), 11358 assertions. PHPStan clean.
No migrations.

---

## [1.26.0] — 2026-08-26

The theming wave. The package starts obeying its own rule — *every color
through a token* — after its author switched a production host to the **papel**
light tone and watched parts of the UI stay white. No migrations, no schema
change; two upgrade warnings below deserve reading before `composer update`.

### Changed — 291 fixed-palette utilities migrated to `--ptah-*` tokens

Across the BaseCrud partials (cards, modal form, pagination, print), 17
`forge-*` components and 13 module/admin screens, `bg-white` / `bg-slate-*` /
`text-gray-*` / `dark:` pairs became named `ptah-c-*` classes backed by token
rules in `resources/css/ptah-components.css`. Every surface now follows all 6
appearance axes — the card view under *papel* paints `#fffaf0` instead of
staying white, measured in a real browser across every tone preset.

The migration ran through the full pipeline: an engineering plan (which also
disproved two of our own beliefs — see Fixed below), 18 implementation commits,
two adversarial reviews that found **14 real defects behind a green suite**,
and 6 fix commits each born from a failing test.

### Added — two guards for the two failure classes this wave exposed

- **`HardcodedPaletteCeilingTest`** — a per-file ratchet on fixed-palette
  utilities that may only ever go down, fixture tightened in the same commit
  that reduces a count. It exists because the count **grew** 999 → 1019
  between 1.15.0 and 1.25.0 while the prose rule already forbade it.
- **`AppearancePresetContrastTest` extension** — reads the token *actually
  declared* in each migrated rule and proves the resulting text/background
  pairs across all 6 tone presets. This is the gap that let a 1.00:1 chart
  title and a 1.9:1 switch track ship green.

### Fixed — found by the reviews, invisible to the suite

- **Three migrations were inert in dark mode**: the dashboard layout's legacy
  `<style>` block still overrode them — `!important` on the light/secondary
  buttons, higher-specificity rules on pagination and the page-header back
  link. The legacy rules are deleted (the layout block shrinks to 20 literals
  / 28 rules, from 36/39).
- **Contrast regressions in dark tones**: chart-card title at 1.00:1
  (`text-dark` on a now-dark surface), switch OFF track at ~1.9:1 with the
  knob darker than the track, progress/stepper/avatar-badge tracks at ~1.4:1.
  Root cause was semantic: `--ptah-line-strong` is a *decorative separator*
  token; information-bearing elements now use `--ptah-line-field`, calibrated
  at 3:1.
- **Wrong-value token picks**: badge `light` used the hover token in light
  mode; three status/loading dots darkened in both modes; `relief` buttons
  were byte-identical to solid in dark. Pagination text now maps
  `text-gray-600` → `--ptah-text-secondary` (the closest value), not
  `--ptah-text`.
- **`focus:bg-white` on the audit screen's filter field** beat the tokenized
  toolbar rule by specificity — focusing the field painted it white under
  *papel*, with the whole suite green. The literal reported symptom.
- **The menu editor's icon field** (and its preview chip and example chips)
  ignored the theme, and two of its strings were hardcoded pt-BR — now
  tokenized and translated (`menu_form_icon_*` keys in both languages).
- `forge-textarea` regained its `:disabled` background, lost in migration.

### Deliberate visual changes (declared, not regressions)

- Light/secondary buttons in dark mode now follow the dark **tone** (zinc
  under *carvão*, navy under *meia-noite*) instead of pinned slate, gain the
  same shadow as the other variants, and `flat` is finally transparent there.
- Pagination: enabled text `#94a3b8 → #cbd5e1` in dark; border moves to
  `--ptah-line-field-hover`, fixing an inherited sub-3:1 failure the old
  `border-gray-200` always had.
- Status/loading dots are lighter in both modes (back to their pre-wave
  visibility, now token-driven).

### Docs — agent-first routing, and the skill stops teaching the bug

- The shipped `ptah-development` skill is now **entirely in English**, opens
  with a *configure-before-you-code* decision map (including the row that was
  missing: a complete Swagger-annotated REST API is one flag,
  `ptah:forge Name --api`), and its Design Tokens section teaches the token
  contract instead of the fixed-hex table that caused the papel bug in the
  first place. `SkillGuidanceTest` keeps the poison rows from returning.
- **`AGENTS.md`** at the package root: a one-page router for AI agents and
  busy humans — which document answers which question, and the two rules that
  prevent the most wasted work.
- `KnownLimitations.md` §6 rewritten from fresh measurements, **correcting a
  five-release-old false claim of ours**: `crud-config` has been fully
  theme-aware since 1.21 via scoped repaint rules — a raw grep of palette
  utilities counts both the debt and the keys of the mechanism that fixes it.
  Honest decomposition of the 1097 remaining occurrences (439 are not debt,
  279 are `permission-guide` — the real worst offender, scheduled for its own
  wave, ~112 await a missing faint-glyph token tier, ~70 are correct forever).

### Upgrade warnings

- **Hosts without a guaranteed Vite build**: the CDN fallback gets stricter on
  purpose. Surfaces that used to paint via `bg-white` now delegate to the
  package stylesheet, which the CDN fallback never loads — they render with
  **no background at all**. Do not upgrade past 1.25.0 without a build.
- **Hosts that wrote CSS over package-view utilities** (selectors targeting
  `bg-white`/`text-gray-*` inside package views) lose those anchors on this
  release, as the docs always warned.

### Deferred, documented

`permission-guide` (279 occurrences, zero `dark:`), the faint-glyph token tier
decision, `forge-alert` (its AA proof composites literals — tokenising it
invalidates the proof), `forge-demo` (standalone showcase, never loads the
package stylesheet).

**Suite:** 1831 passing (+29 since 1.25.0), 11049 assertions. PHPStan clean,
no new baseline entries. No migrations.

---

## [1.25.0] — 2026-08-25

The mobile round. Every item here came from a production ERP's first day on a
phone — none of it from the test suite.

### Changed — cards are the default on a narrow screen

`viewMode` gained a third state, **`auto`**, and it is the new default: the
table at `≥ md`, cards below.

The third state is not decoration. `viewMode` is a *persisted per-user*
preference while the layout question is *per-device* — writing `cards` because
someone opened a screen on their phone would hand their desktop session a card
grid the next morning. `auto` persists nothing device-specific and lets CSS
decide at render time, which also means no viewport round-trip, no wrong-layout
flash on first paint, and none on rotation either.

**Existing installations get it.** Every preference blob written before this
release stored `viewMode: 'table'` because that was the default, not a choice;
reading them literally would mean the responsive layout never arrives for a
single existing user — exactly the people who reported the problem. The
preference schema version (`2.2.0`) separates the two cases: pre-2.2.0 blobs
storing `table` are read as `auto`, a `table` pin chosen *after* upgrading is
respected, and a legacy `cards` was always deliberate and is never touched.
Same mechanism the density axis used in 1.18.0.

Rendering both layouts under `auto` costs, measured rather than assumed: on a
real 4-row listing **+11,826 bytes raw, +984 after gzip (2.1%)**. No extra
database or formatting work — both layouts consume the same rows through the
same `formatCell()`, and the hidden half sits in `display:none`, which the
browser does not lay out. An explicit `table`/`cards` pin renders only that
layout.

Set `ptah.crud.responsive_cards` to `false` for the previous behaviour. **If
you published `config/ptah.php` before this release, that key is absent from
your copy** — Laravel merges package config shallowly, so a new *nested* key
never reaches an existing published file. Absence reads as `true`, which is the
intended default; disabling it means adding the key to your own config, and the
`PTAH_CRUD_RESPONSIVE_CARDS` env var alone will not reach you.

### Added — the card view can be sorted

It could not be, at all. The order came from whatever the **table** view had
last chosen, so on a phone — where the table is never opened — every listing
was frozen on `id DESC`.

A table header folds two gestures into one (pick the column, click again to
reverse), which does not survive a touch screen. The new `_sort-bar` splits
them: a `<select>` for the column, a button for the direction. Both are built
from the new `sortableColumns()`, the same method that decides which table
headers are clickable, so the select and the headers cannot drift apart. It
renders nothing on a screen with no sortable column.

`sortBy()` still serves the headers. The select goes through `updatedSort()`,
which **keeps** the direction — toggling on re-pick would silently reverse the
listing — resets the page, saves preferences, and re-validates the incoming
value against the allowlist: a column the user may not read must not be
namable, or ordering becomes an oracle for it.

### Fixed — a tampered sort direction could 500 the screen

`$direction` is bound in the view and interpolated into `ORDER BY`. Laravel's
`orderBy()` throws on anything but asc/desc, so a single `$wire.set` was enough
to take a listing down. `updatedDirection()` now normalises it.

### Changed — the navbar collapses into one menu on a phone

The company switcher's inline bar (active company name plus one tab per
company) fought the bell, the avatar and the settings gear for the same ~60px,
and the companies came out overlapping and unreadable.

Below `md` the inline bar is hidden and the switcher reappears as a vertical
section at the top of the admin menu — the switcher's new `stacked` layout. It
is a second instance of the same Livewire component, not copied markup, so
switching company stays owned by `CompanySwitcher` and there is no duplicated
logic to fall out of sync. The active row is marked by an icon and
`aria-current`, not by colour alone (WCAG 1.4.1, and the dark panel does not
give two text colours enough separation anyway).

If no admin menu exists — every module that generates it is off — the inline bar
stays visible on mobile instead. Cramped beats absent: hiding it there would
leave a phone user with no way to change company at all.

### Fixed — three regressions from this very release, caught by looking

Recorded because each is a class of bug a green suite cannot see:

- **The descending sort icon was clipped.** Its path drew to `y=28` inside a
  24-unit `viewBox`. `DESC` is the default direction, so it was the icon every
  user would have seen first.
- **`min-height: 2.75rem` on the sort controls broke the density axis.** Added
  "for the 44px touch target", it lifted exactly two controls off
  `--ptah-control-h`: 44px against the toolbar's 36px (comfortable) or 28px
  (compact) — `min-height` beats `height`. Removed, because the lever already
  existed: the profile's **spacious** density *is* 44px and raises every
  control together. Measured after the fix: 28 / 36 / 44 px across all four
  controls.
- **Hiding the navbar's middle grid child moved the actions to the middle.** A
  `display:none` item occupies no grid column, so auto-placement pulled the
  actions from column 3 into the `auto` column 2 and they rendered mid-bar
  instead of against the right edge. Fixed with an explicit `col-start-3`;
  measured 16px from the right edge (the navbar's own `px-4`) at 390 / 767 /
  768 / 1440.

All three now have guards. A note on the verification, since it cost time:
Chrome on Windows clamps `--window-size` to roughly 504px, so only device
emulation gives a true phone viewport — the "overflow" first visible in a
screenshot was the image being cropped at 390 while the page was laid out at
504.

**Suite:** 1802 passing (+26). PHPStan clean, no new baseline entries. No
migrations.

---

## [1.24.0] — 2026-08-24

Closes the `--style=` design debt by deciding the question underneath it: the
misspelled `contitionStyles` **is** the canonical key, ratified rather than
renamed. Nothing to migrate, no behaviour change for any existing `--style=`
call.

### Changed — `contitionStyles` is official

Every writer (CLI, visual editor, generator, doctor) and the only render-time
reader (`HasCrudRenderers::getRowStyle`) already agreed on it. Renaming to the
correct spelling would touch every exported config in every installation — and
this package is on Packagist, so "every installation" is not a number anyone
knows — to buy nothing but orthography. The correctly-spelled
`conditionStyles` stays a read-only alias, as before.

### Fixed — the published JSON schema rejected every working config

`JsonSchemaBuilder` documented a `styles` section, which nothing reads at
render time, and carried `additionalProperties: false` over 7 declared keys
while real configurations carry 24+ (`cacheStrategy`, `configLinkLinha`,
`crud`, `customFilters`, `uiPreferences`, `notifications`…). Anyone who wired
it up to validate a real config would have seen everything fail at once.

It now names `contitionStyles`, accepts **both** item shapes via `anyOf` (the
legacy shape still renders, so rejecting it would report a problem that does
not exist), takes its condition enum straight from `StyleRule::CONDITIONS` so
the two cannot drift, and leaves the root open. A documentation schema that
enumerates a growing key set becomes a lie the moment a key is added; the
authority on validity is, and remains, `ConfigSchemaValidator`.

### Fixed — a colon in the style VALUE corrupted the rule in silence

```bash
--style="start_at:==:12:30:background:#eee;"
# value "12", style "30:background:#eee;" — never matches, emits garbage CSS
```

The style segment is colon-rich by nature, so the positional form cannot also
let the value hold a colon. There is now an explicit end-of-value marker, in
the same `key=value` idiom `--column`/`--filter`/`--action` already use:

```bash
--style="start_at:==:12:30:style=background:#eee;"
# value "12:30", style "background:#eee;"
```

**The short form is byte-for-byte unchanged**, which means the bad case above
is still mis-parsed when the marker is omitted. That is deliberate: nothing
distinguishes `30:background:#eee;` from a legitimate style string, so
auto-detection would be a heuristic that mis-parses valid input instead. The
constraint is documented in `docs/KnownLimitations.md`, and both behaviours
are pinned by tests.

`FilterParser` and `ColumnParser` fixed this same class of bug for their
`options=` lists back in 1.17.0; `--style=` was the one left out.

### Changed — new configs no longer sprout an unread key

`getDefaultConfiguration()` stopped seeding `'styles' => []`. A key that
exists only so `ptah:config:doctor --fix` can migrate it later is an
invitation: whoever opens the JSON — person or agent — writes rules where the
name makes sense, and those rules silently never apply. Rows that already
carry it are still migrated.

### Deprecated

`Ptah\Commands\Config\Validators\ConfigValidator` is marked
`@deprecated`, superseded by `ConfigSchemaValidator` (what `ConfigCommand`
actually runs). It has had no production caller for several releases. **It is
not removed**: it is a public class on a published 1.x package, so deleting it
would be a semver break for anyone calling it, dead or not. Removal is
scheduled for 2.0.

The harmful half is fixed now — a docblock in `CrudConfigEnums` pointed
readers at `ConfigValidator::validateStyle()` as the authority on style
conditions, when the authority is `StyleRule::normalize()`.

### Added — the guard for schema-vs-runtime drift

`PublishedSchemaMatchesRuntimeTest` runs `ptah:config --style=` and asserts
that the package's own published schema accepts the package's own output.
Verified against the pre-fix schema: 5 of its 6 tests fail there.

Every finding behind this release has the same shape — *an artifact that
describes the system drifted from the system, and nothing broke*. The schema,
the orphan class, the key that is born empty, the docblock pointing at the
wrong validator: all green the whole time, because nothing tested the
coherence between what the package says about itself and what it does. This
package already guards doc↔keyMap, enum↔renderer↔schema and tooltip↔field;
schema↔runtime was the missing axis.

**Suite:** 1776 passing (+10). PHPStan clean, no new baseline entries. No
migrations.

---

## [1.23.0] — 2026-08-24

Notifications stop being something you write code for. A CRUD screen now
declares — in the visual editor, in the ninth tab — which lifecycle events
notify whom, and one trait on the model makes it happen. Optional realtime
through Reverb. No schema change on upgrade.

### Added — config-driven CRUD notifications

The dev picks the event (`created` / `updated` / `deleted`), the audience
(a specific user, a role, or every active staff member), and the message.
The model gets one trait:

```php
use Ptah\Traits\SendsCrudNotifications;

class Order extends Model
{
    use SendsCrudNotifications;
}
```

That is the whole integration. The rules live in the `config` JSON of the
screen's `crud_configs` row, under `notifications.rules`, alongside the
columns and filters they already describe — so exporting a screen's config
carries its notifications with it.

Titles, bodies and URLs accept `%column%` placeholders, resolved from the
saved record: `Nova venda: %customer_name%`, `/orders/%id%`.

**Placeholders honour column permissions.** A column tagged with
`colsPermission` is not substitutable — a notification cannot become the
side channel that leaks a value the recipient is not allowed to see on the
grid. The primary key is normally substitutable even without a column entry
(so `/orders/%id%` works out of the box), *unless* the config explicitly
restricts it, in which case the restriction wins. Both halves of that
contract are pinned by tests.

Delivery is a queued job (`SendCrudNotificationJob`) marked
`afterCommit` — a rolled-back save sends nothing, and the `sync` driver
honours that too. A delivery failure is logged, never raised: a
notification must not be able to break the save that triggered it. A
reentrancy latch means a cascading save inside a lifecycle hook does not
fire a second round of notifications.

### Added — optional realtime (Reverb)

Off by default and inert: three early returns (dispatch, channel
registration, the bell's listener) mean a host that never sets
`PTAH_NOTIFICATIONS_BROADCAST=true` does not execute a line of this code,
and the existing poll keeps working unchanged.

When enabled, `PtahNotificationCreated` broadcasts on the private channel
`ptah.notifications.{userId}`, authorized to its owner only — registered by
the package, so no edit to `routes/channels.php`. **The event carries the
notification id and nothing else** — never the title or body. The payload
transits the websocket server, and a notification's text can quote a
record's data; the id is a pure "go refresh" trigger, and the content still
arrives over the authenticated path.

The channel registration is wrapped in `try/catch` on purpose:
`Broadcast::channel()` resolves the default connection the first time it
runs, so a host whose `BROADCAST_CONNECTION` points at a driver with no SDK
installed would otherwise have this package breaking the boot of *every*
request. A test asserts the boot survives exactly that.

### Added — a tooltip on every field of the config editor

All 147 form fields in the CrudConfig editor carry a `title` explaining what
the field does, in English and pt-BR. A test fails the build when a field
lacks one — and when it uses the `:title="__()"` form, which on a plain HTML
tag is an Alpine expression, not a Blade binding (the bug this codebase has
now shipped twice).

Two tooltips written for this release described behaviour the code does not
have and were corrected against the implementation before merge.

### Added — `ptah:config:doctor` check 9: notification delivery

Found by using the feature: a correctly configured rule delivered nothing, and
nothing anywhere said why. The queue connection was `database` with no worker
running, so the job sat in the queue looking exactly like a broken feature.

The doctor now reports, per screen carrying `notifications.rules` and all
warning-only:

- the model does not use `SendsCrudNotifications` — the rules are inert, since
  nothing hooks the Eloquent events;
- an audience naming a role or user that does not exist, or left empty;
- a rule whose title is empty (the runtime drops it).

And once per run, when any screen has rules and the connection is not `sync`:
the note that delivery only happens while a worker runs.

New `ptah.notifications.queue_connection` (default `null` = the application's
own connection) forces notification jobs onto a specific connection — set it to
`sync` to deliver inline without moving the whole application off its queue.
It is a nested config key, which is normally unsafe under Laravel's shallow
package merge; it is safe here only because its absence *is* its default.

The role match uses the same identity rule as `ptah_has_role`: case-insensitive
and trimmed, never slugged.

### Changed

- **"Tema Visual" removed from the general settings tab.** Appearance has
  been global for several releases (the six `data-ptah-*` axes on `<html>`);
  the per-screen `theme` key was read by nothing but the editor that wrote
  it. Existing values are ignored, not migrated — nothing to do.
- `docs/Configuration.md` said the editor had 7 tabs. It has 9, and the
  `notifications.rules` schema was documented nowhere. Both fixed, plus the
  full 11-field rule shape, config precedence when a model has two config
  rows, and where each audience legitimately resolves to zero recipients.
- The bell's dropdown list scrolls (`max-h-[min(24rem,60vh)]`), with "mark
  all as read" pinned outside the scroll area. At `dropdown_limit` 20 the
  panel passed 1800px and pushed its own footer off-screen, and the navbar
  is fixed, so the page behind it did not scroll to the rescue.

### Fixed

- `AiChatService` called `set_time_limit(300)` unconditionally. Under CLI the
  limit is 0 (unlimited), so the call *imposed* a five-minute ceiling on the
  process — this was the cause of test runs dying around 95% for days. Now
  guarded by SAPI.

### Still not implemented (documented as such)

The notification history page and `ptah:notification-prune` remain absent;
`purgeRead()` exists on the service for anyone scheduling their own cleanup.

**Suite:** 1766 passing (+257 since 1.22.0). PHPStan clean, no new baseline
entries. No migrations.

---

## [1.22.0] — 2026-08-23

A reusable notification centre, a contrast audit that measures the rendered
DOM instead of the source, and the root cause of test runs dying mid-suite.
No schema change on upgrade — the notification table is publishable and
opt-in.

### Added — notification centre

The navbar bell stops being a decorative dead control. ptah provides the
plumbing; your application provides the generators. Full guide:
[docs/Notifications.md](docs/Notifications.md).

- **Navbar slot with three states** (`ptah.navbar.notifications`): unset keeps
  today's static bell byte-identical; `none` (also `off`/`hidden`/`false`/`0`)
  **removes the bell from the DOM**; any other value mounts that Livewire
  alias. A typo'd alias falls back to the static bell instead of throwing
  `ComponentNotFoundException` from inside the layout, which would take down
  every page.
- **`ptah_notify()` / `ptah_notify_role()` / `ptah_notify_all()`** plus
  `NotificationService` — idempotent pushes by `dedupe_key`, audience
  targeting that reuses the roles and company scoping from 1.19.0, and
  `unreadCount`/`list`/`markRead`/`dismiss`/`purgeRead`.
- **`ptah-notification-bell`** — unread badge (hidden at zero), dropdown with
  colour and icon per type, click marks read and deep-links to the record,
  empty state, Esc/click-away, `aria-expanded`/`aria-haspopup`, dark mode
  through the existing tokens (zero new CSS). The list query runs only while
  the dropdown is open, so a closed bell polls one indexed `count()`;
  `PTAH_NOTIFICATIONS_POLL=none` turns polling off entirely.
- **Opt-in by construction**: the migration lives in a publishable
  `database/migrations/`, the module is off by default, and every read
  degrades to a neutral value when the table is absent — no exception, no
  logged SQL error. A test proves the table does not appear from the
  package's own migrations even with the module enabled.

> **Upgrading changes nothing** unless you opt in:
> `vendor:publish --tag=ptah-notifications` + `migrate`, then
> `PTAH_MODULE_NOTIFICATIONS=true`. Human-executed, per environment.

Not implemented yet, and marked as such in the docs: the "view all" history
page and the `ptah:notification-prune` command (the service's `purgeRead()`
can be scheduled from your app meanwhile). Broadcasting, email and per-user
preferences are not planned.

### Fixed — contrast, measured in the browser

Two previous releases "fixed" dark-mode contrast in the CRUD config modal by
measuring pairs picked by hand from the source. That method missed whole
categories, so the modal was still wrong. A browser auditor that walks every
visible text node, composes the effective background up the tree and computes
the real WCAG ratio found **67 failing pairs**, including:

- a title at **1.00:1** — text the exact colour of its background — because
  the form-preview overlay is a *sibling* of the config panel, so no theming
  rule ever reached it;
- the emerald tint box introduced by 1.21.0's own SearchDropdown wave
  (1.40:1);
- the DISTINCT badge painting `text-primary` on `bg-primary` — 1.00:1 in
  **both** themes;
- bare `text-primary`/`text-red-600` that never received the `-lite` swap
  their neighbours had, and rail labels at 2.36:1.

Mirroring the sweep to **light mode** found 15 more, which is the point of
mirroring: `--ptah-line-control` never reached 3:1 against white, and two
row-style presets ("Cancelled"/"Urgent") failed in *every* theme — a
pre-existing bug no dark-mode audit could have caught. Genuinely inert
elements are exempted, as WCAG 2.1 exempts inactive components.

The auditor stays as a permanent browser guard: reintroducing a light box
with light text now fails the suite by element name and ratio.

### Fixed — `set_time_limit` was capping the whole process

`AiChatService` called `set_time_limit(300)` to give slow local AI providers
more room. In CLI that did the opposite: `artisan`, queue workers and PHPUnit
run with `max_execution_time = 0` (unlimited), so the call **imposed** a 300s
ceiling on the entire process — the timer started in the AI service and
expired minutes later inside an unrelated docblock parser or query grammar.
That is what had been killing full test runs at ~95% for days, and in a queue
worker it would have cut a long conversation in half. Now guarded on SAPI,
and it never lowers a limit the host already granted.

### Notes

- Two browser tests are skipped with full diagnoses recorded in the tests and
  in `docs/Testing.md`: DOM-driven Livewire bindings (`wire:click` inside a
  teleport, `wire:model.live` on the search input) never reach the server in
  the Dusk harness, while `$wire.set()` does a complete round-trip. A
  page-authored native `input` event fails identically, which rules out
  "synthetic events are not trusted". Root cause unidentified; the behaviour
  those tests covered is pinned server-side in the Feature suite.
- `NotificationsDocTest` fails when the documentation and the code disagree:
  every documented service method must exist, every `PTAH_*` env must be in
  the config, and every value that hides the bell must appear in the doc.

## [1.21.0] — 2026-08-22

Config-editor polish and the full SearchDropdown configuration surface.
No schema change — as in every release since 1.13.2.

### ⚠️ Behavior change — read before upgrading

Three searchdropdown column keys — `colsSDFilters`, `colsSDLabelTwo` and
`colsSDPlaceholder` — were **editable in the visual editor but dead at
runtime** for months. From this release they are honored: a config that
carries them will start filtering, showing a second label line, or using its
own placeholder on the next deploy, with no one touching the config. To audit
which screens are affected before upgrading, run against your database:

```php
// php artisan tinker — human execution, read-only
Ptah\Models\CrudConfig::all()->flatMap(fn ($c) => collect($c->config['cols'] ?? [])
    ->filter(fn ($col) => ($col['colsTipo'] ?? '') === 'searchdropdown'
        && (!empty($col['colsSDFilters']) || !empty($col['colsSDLabelTwo']) || !empty($col['colsSDPlaceholder'])))
    ->map(fn ($col) => $c->model.' :: '.$col['colsNomeFisico']))->values();
```

This is deliberately **not** a permanent `doctor` warning — it would flag
every legitimate future use of these keys forever.

### Added

- **The BaseCrud inline searchdropdown gains the component's full surface.**
  Background: BaseCrud never used the standalone SearchDropdown component —
  it has its own inline widget, and *three divergent `colsSD*` dialects*
  coexisted with eleven dead keys. The editor wrote keys the runtime never
  read, so configuring a searchdropdown's value/label/ordering/service mode
  through the editor was silently impossible. Now:
  - `sdSettings()` resolves all three dialects (canonical → editor → wizard)
    so every config ever written by any producer works, zero data migration;
  - `colsSDInitWithData` — open the dropdown without querying until the user
    types (the headline request);
  - `colsSDLabelTwo`/`colsSDLabelThree` item lines; builtin masks
    (`cnpj|cpf|money|phone|date`) via the new `Ptah\Support\SearchDropdownMask`
    (shared with the component by delegation, parity-pinned; the dynamic
    `Class::method` mask branches deliberately did NOT become
    config-editable); extra LIKE columns and fixed filters (identifiers
    guarded by `SqlIdentifier`, operators whitelisted, values always bound);
    `colsSDPlaceholder`; panel position;
  - the editor's SD tab appears only for searchdropdown columns and writes
    the canonical keys; CLI gains `sd_init_with_data`, `sd_label_three`,
    `sd_mask_one/two/three`, `sd_array_search`, `sd_start_list`,
    `sd_depends_on`, `sd_filter_column`; the wizard writes canonical keys and
    its free-form "WHERE filter" question was replaced by the validated JSON
    filter shape (a raw SQL fragment has no safe translation);
  - `ptah:config:doctor` gains seven searchdropdown checks with an idempotent
    `--fix` migrating legacy-dialect keys.
- **`forge-select` is optionally searchable** (`searchable` prop): filter
  input focused on open, diacritics-insensitive matching ("permissao" finds
  "Permissão"), arrows walk only visible options, double-Escape, empty-value
  options never filtered out, `aria-live` on the filtered list. The column
  permission select in the config editor uses it. Opt-in proven: no
  searchable artifact leaks into a non-searchable render.

### Fixed

- **Eight dark-mode contrast failures in the Configurar CRUD modal**, each
  measured with WCAG math before and after (worst: hover surfaces at 1.36:1,
  now 6.97:1) — light hover literals, the permission badge, text over the
  theme-invariant hint boxes, explicit placeholders. `hover:border-slate-300`
  was audited and deliberately kept (the token would regress it).
- Real-Chrome tests for the searchable select caught a real bug the
  structural tests could not: clicking the trigger bypassed `openList()`, so
  the filter never focused nor reset on the most common open path.

### Notes

- One browser test (modal save via synthetic WebDriver click) is skipped with
  a full diagnosis: under Chrome 151.0.7922.173 the synthetic click on the
  teleported save button delivers every DOM event but Livewire's binding does
  not fire. Human clicks and keyboard-driven `wire:model` work; server-side
  validation coverage lives in the Feature suite. See `docs/Testing.md`.
- Internal API: `HasCrudSearchDropdown::resolveSearchDropdownResults()`
  (protected) changed signature; `sdSettings()` is protected by design —
  public would be needless wire-callable surface.

## [1.20.0] — 2026-08-22

Column-level permissions for the BaseCrud, plus a full documentation audit.
No schema change — as in every release since 1.13.2.

### Added — column-level permissions

A `colsPermission` tag on any column in `crud_configs` restricts that column
to users granted the referenced `page_object` key (qualified
`page::section::obj_key` accepted, resolved literal-first). **No tag = public
= byte-identical behavior**, pinned by test; permissions module off = the tag
is ignored, like every other gate in the package.

- **The cut happens at the source**: `crudConfig` is `#[Locked]` and rebuilt
  from the DB on every request, so filtering it there is the per-request
  re-intersection for every derived reader — table, cards, quick search,
  filter/URL whitelists, form fields, export payload, print. What does not
  derive from it gets an explicit guard: a forged sort falls back to `id`,
  filters probing a denied column are dropped, `openEdit` unsets denied keys
  from the public payload, `renderLink`/custom renderers skip denied
  attributes, and totalizers / conditional row styles / custom filters /
  `groupBy`/`groupBreak` leave the config with the column (a group header
  renders the grouping value; a row color reveals the range).
- **File paths re-authorize at generation time** — a grant revoked between
  dispatching an export and the worker running still excludes the column.
  The synchronous PDF's totalizer recomputation now runs behind the gate,
  and the pre-existing fail-open (an empty column list made the exporter
  dump every attribute) is closed at both consumers: all columns denied
  means 403 (sync) or a failed export (queued), before any file is written.
- **Authoring**: the visual editor offers a select over the real, active
  `page_objects` (never free text — a typo'd key would mean "nobody sees
  it" silently), defaulting to "None (everyone sees it)", auto-emitting the
  qualified form on cross-page collisions, with a closed-by-default warning
  and a lock badge on the column list. CLI:
  `--column="cost:number:permission=page::viewCost"`. `ptah:config:doctor`
  warns on a tag pointing at a key no `page_object` has.
- **Cost**: the gate resolves every key on a screen in one pass over the
  memoized permission map — zero extra queries, zero audit rows (deliberate:
  N columns × N renders would flood the audit table; documented).
- Proven in real Chrome (Dusk): the denied user's page contains neither the
  column's header nor the value anywhere in the source.

### Fixed — documentation audit (the docs stop lying)

An audit of every doc claim against the code found 11 direct lies, 10 stale
mentions and 7 gaps — all corrected, the code being the only source of
truth. Highlights: the bundled skill's CLI section taught an almost entirely
fictional `--column`/`--filter`/`--action` syntax; two option tables were
invented in camelCase for keys the parser never knew; `ptah:docs` was
documented but does not exist; the README undercounted components and
appearance axes. New drift guards make the worst class unrepeatable:
`docs/Commands.md`'s option table is parsed and compared against the real
parser `$keyMap` in both directions, and the action-type enum is compared
against both the renderer and the JSON schema.

### Fixed — validator vs runtime (the house's oldest footgun, twice more)

- The schema validator accepted action types `wire/route/url/modal` while
  the runtime only executes `link|livewire|javascript` — aligned to the enum
  the renderer honors (no legacy configs used the dead types).
- The `sd_value`/`sd_label`/`sd_order_by` CLI shortcuts wrote keys the
  SearchDropdown runtime never reads — an accepted option that silently did
  nothing. They now write the keys the runtime actually consumes.

### Operational notes (human execution, per environment)

Seeding the permission keys (`ptah_page_objects`) and granting them per role
is done by a human through ptah's own permission screens — an example
snippet lives in `docs/Permissions.md`. Marking a currently-public column
hides it from everyone except masters until the grant is made: the default
is closed, by design.

## [1.19.0] — 2026-08-21

Fase 2.5: the four debts the August audit made non-deferrable, closed in one
release. No schema change — as in every release since 1.13.2.

### Security

- **`BaseCrud::$crudConfig` is `#[Locked]`** — the last query-governing public
  property still client-writable (an aging follow-up known since July). It
  governs cols, permission mapping, export limits, hooks and bulkActions; a
  forged `$wire.set` could override all of it. Every legitimate write is
  server-side and the editor's event→reload flow is regression-tested.

### Fixed

- The AI chat panel scrolls the conversation to the bottom when OPENED —
  `scrollToBottom()` only fired on send, so the widget opened showing the top
  of the history.

- **`ptah:config --style=` works for the first time.** Four row-style formats
  coexisted and only the runtime's worked: the CLI wrote to a key nothing
  reads, its validator demanded a shape its own parser never produced (every
  save aborted since introduction), the wizard emitted a third shape, and the
  docs described a fourth — including a claim it was "fixed" in March. One
  canonical shape now — `{field, condition (==,!=,>,<,>=,<=), value, style}`
  under `contitionStyles` (the typo stays: it is the de-facto contract of the
  editor, generator, model accessor and docs; `conditionStyles` is accepted as
  a read alias) — normalized by the new `Ptah\Support\StyleRule` at every
  boundary. Legacy `cols*`/`eq` entries keep working via on-read
  normalization; `ptah:config:doctor --fix` migrates them idempotently
  (**human execution, per environment**); a rule with empty CSS no longer
  shadows the rules after it.

### Added

- **Permission wave 5**, the prerequisites for running a large ERP on ptah's
  ACL:
  - `ptah_has_role()` / `PermissionService::hasRole()/getRoleNames()` — role
    as *identity*, never a gate (use `ptah_can()` to authorize). Master does
    NOT satisfy another role's name. Matching is lowercase+trim exact;
    separators are significant ("Vendas-SP" ≠ "vendas sp").
  - **Qualified permission keys** `page::obj_key` / `page::section::obj_key`
    disambiguate an `obj_key` that collides across pages — as plain strings
    that traverse the middleware, config identifiers and helpers with zero
    signature changes. Bare keys behave exactly as before (literal match wins
    first, everywhere); the bare permission map is byte-identical.
  - **`ptah:permission:why {user} {objKey}`** — prints the whole chain (roles,
    every page object with that key, the crossing binds) and the exact missing
    piece, with the verdict taken from the real `check()`. Auditing is
    disabled in memory during diagnosis; the company context is printed
    explicitly.
  - **`ptah:audit-prune`** — batched, truncate-free retention pruning for
    `ptah_permission_audits` (`--days`, `--chunk`, `--dry-run`; refuses
    `--days<1`; inline default 90 so older published configs stay safe).
    **Destructive; human execution, always `--dry-run` first.**
  - **Per-request memoization**: a warm permission gate drops from 9 cache
    reads to 0; flushed by the same version bumps every in-process mutation
    already fires, so immediate revocation semantics are unchanged.
- **A real-browser test suite** (`orchestra/testbench-dusk` + Chrome, its own
  `phpunit.dusk.xml`, excluded from the default run): twelve tests aimed at
  the bug class no file-reading test can see — hotkeys via real KeyboardEvents,
  modal Esc/aria-invalid, sidebar collapse/active pill, global density
  changing computed heights, toolbar label collapse, dark-theme computed
  backgrounds, and search-then-back persistence. Setup lessons (fixed
  `app.key` or `livewire.js` 404s; file session driver or "Page Expired";
  migrations inside `$app->booted()`) are recorded in `docs/Testing.md`.
- Quick-search persistence contract pinned end-to-end by tests (typed search
  survives a full remount and actually filters; clearing persists; guest
  session fallback holds).

## [1.18.0] — 2026-08-21

UX waves A–D, driven by screenshots and live testing from a real consumer
project. No schema change — as in every release since 1.13.2.

### Added

- **Global density and font size** as the 5th and 6th appearance axes in
  `/profile` (`data-ptah-density`: `compacta`/`confortavel`/`espacosa`;
  `data-ptah-fontsize`: `pequena`/`normal`/`grande`), riding the same
  whitelist/cookie/reset infrastructure as the other four. Each component
  family has its own density tokens (`--ptah-field-fs/-py`, `--ptah-bar-py`)
  whose *comfortable* value is that family's pre-density value — zero visual
  regression for users who never open the picker, pinned by a parity test.
- **Per-screen density can now follow the profile**: the BaseCrud toolbar's
  density dropdown gained "Padrão do perfil" (the new default). A persisted
  legacy `comfortable` migrates to it on load (it was the never-chosen
  default); persisted `compact`/`spacious` were deliberate and stay pinned.
- **Keyboard shortcuts**, discoverable via a `?` overlay: `/` focus search,
  `n` new record, `f` toggle filters, `v` table/cards, `r` reload, and
  `Ctrl+B`/`Cmd+B` collapses the sidebar (VSCode convention).
- **"Gerenciar Permissões" modal**: client-side filter over pages/objects and
  a per-page accordion (always opens collapsed; each header shows a live
  checked/total summary).
- **`<x-forge-empty>` and `<x-forge-skeleton>`** so custom screens get
  native-looking empty and loading states; the BaseCrud table's own empty
  state now uses the former.
- **`docs/CustomScreens.md`**: the token contract, the six axes, the
  `forge-*` catalog with real props, a full page recipe, the house traps
  (each with the guard that catches it) and a PR checklist. A doc guard
  fails when a published component is missing from it.

### Fixed

- **The ACL/module modals are legible in dark mode** — the v1.17.0 migration
  missed them; light slate bands under theme-following text measured as low
  as 1.13:1. Systematic sweep, semantic chip tokens
  (`--ptah-success/danger/warn-soft`), and the modal repaint scoped so it
  cannot leak into the BaseCrud's own modals.
- **Collapsed sidebar is genuinely icon-only**: labels leave the flow, icons
  center, group rail no longer renders squeezed, tooltips only while
  collapsed, and a group whose child is the active page wears the active
  pill. On tablet, tapping a group icon peeks the rail open (the old formula
  ignored user intent between 768 and 1024px).
- **Keyboard shortcuts actually work**: the "is a dialog open?" guard tested
  the `aria-modal` element's own computed display, which never changes when
  an ancestor is the hidden one — so every BaseCrud page reported a phantom
  open dialog and silently swallowed every key. `checkVisibility()` (with a
  `getClientRects()` fallback) tests rendered visibility through the chain.
- The six module screens report success/error through the global toast
  (pausing on hover/focus, WCAG 2.2.1) instead of an inline alert that
  scrolls out of view.
- `prefers-reduced-motion` keeps spinners spinning (slowly) instead of
  freezing them — a stopped spinner reads as a hung screen.

### Notes for the curious

- Bare `$wire`/`$el` inside `x-data` methods **work** — Alpine evaluates
  `x-data` under `with(scope)`, so closures resolve magics at call time. A
  reviewer and the maintainers both got this wrong in the same week; the
  codebase uses `this.$` as an explicitness convention, not a correctness
  fix. Recorded here so nobody "fixes" a healthy component again.

## [1.17.0] — 2026-08-21

Waves 2–4 of the full v1.15.2 audit (four independent reviewers: backend,
frontend, UX, security). No schema change — as in every release since 1.13.2.

### Fixed — functional

- **Bound `:title` / `:placeholder` / `:aria-label` with `__()` on plain HTML
  tags** emitted the raw string into the DOM; the page-level Alpine root then
  evaluated `__('…')` as JavaScript and threw a silent `ReferenceError`.
  Tooltips never rendered, the audit screen's search had no placeholder, and
  icon-only buttons had no accessible name. Fixed across the module screens
  (roles, companies, menu, audit, departments, pages, company-switcher) — the
  correct form is `title="{{ __('…') }}"`. Guarded by
  `BladeBoundAttributeOnPlainTagTest`, which flags a bare `__(` anywhere in a
  bound value on a non-`<x-…>` tag (ternaries included; `{{ }}` / `@js()` are
  exempt as server-compiled).
- **`forge-select` regenerated its root id with `uniqid()` on every render**,
  so Livewire's morph treated it as a new node — an open dropdown closed
  whenever any neighbouring field triggered a round-trip. Now a deterministic
  md5 id, the same cure `forge-input` already had.
- **PDF export totalizers never worked**: the lookup queried a column that does
  not exist (`model_name`) and the `QueryException` was swallowed, so the
  feature silently returned nothing since its introduction. The lookup now uses
  the real column and resolves like `ExportAuthorizer` (exact match, then
  canonical `ModelKey`), covering nested identifiers. **Behavioral change:**
  configs with `totalizadores.enabled` will see a totals row appear in PDF
  exports for the first time.
- **Excel formula-injection guard scoped to `=` only.** PhpSpreadsheet's
  writer only reinterprets values starting with `=` in a programmatic `.xlsx`;
  prefixing `+` / `-` / `@` (the broader OWASP CSV list) left a *visible*
  apostrophe in the cell, corrupting formatted phones (`+55 11 …`) and handles
  (`@user`) for zero security gain.
- **CLI parsers stopped truncating values at `:`** — `FilterParser`
  (`options=active:Active,inactive:Inactive` silently became `active`) and
  `JoinParser` (its own docblock example lost every `select=` column past the
  first alias) now use the tokenizer `ColumnParser` always had.
- `ptah:config-doctor` warns when two configs share a `permissionIdentifier`
  or two pages share an `obj_key` — permission resolution is global by key, so
  a collision grants cross-access. Diagnosis only; resolution unchanged.
- Bulk actions and `toggleSelectAll` use the model's real primary key
  (`getKeyName()`); with a custom PK, "select all" used to fill the selection
  with `null`s.
- 2FA **email-code sending is rate-limited** (3/min per user+IP, distinct
  limiter family from verification, so the buckets cannot collide).

### Fixed — theme & accessibility

- **`forge-alert` passes WCAG AA in light mode** (the old pairs measured
  1.9–3.1:1). New `--ptah-success-strong` / `--ptah-warn-strong` tokens join
  `danger-strong`; `AlertContrastTest` computes real luminance for all twelve
  pairs in both modes.
- **A field with a validation error is visibly different again.** The wrapper's
  unlayered border rule was flattening `border-red-400`; an
  `[aria-invalid="true"]` rule now outranks it, `forge-input` and the five
  inline modal field types expose `aria-invalid` / `aria-describedby`, and the
  message color passes 4.5:1.
- **`forge-modal` closes on Esc, traps focus** (`x-trap` ships inside
  Livewire 4's bundle — verified in the dist) and keys its title id off md5
  instead of `Str::random`.
- **`search-dropdown` is keyboard-operable** (combobox/listbox/option roles,
  arrows, Enter, Escape, `aria-activedescendant` cleared on collapse) and its
  panel/clear button follow the theme tokens.
- **The module screens (roles, companies, menu, audit, departments, pages,
  user×permission) follow the appearance presets in BOTH modes.** Their ~24
  chrome rules left the frozen layout `<style>` for tokenized CSS — the frozen
  block's ceilings dropped 57 literals/56 rules → 36/39, every site accounted
  for in the migration ledger.
- **The CrudConfig editor (2,830 lines) follows the theme, dark mode and the
  user's accent.** Its two in-view `<style>` blocks moved to tokenized CSS
  (`.ptah-cfg` / `.ptah-cfg-content` scopes; the always-dark nav rail is
  deliberately excluded); the indigo focus ring now derives from the accent.
- Pagination (`<nav aria-label>`, arrow labels, `aria-current="page"`),
  toolbar dropdowns (Esc + `aria-expanded`), sidebar (`aria-expanded`,
  `aria-current`, tokenized rail hairline).

### Added

- ~200 new behavioral tests (suite: 953 → 1177), including first-ever coverage
  for the CLI parsers, `ConfigValidator`, `CrudConfigEnums`, the CLI/flash
  error formatters and `GetSystemInfoTool` (asserting it does NOT expose
  framework/PHP versions unless `ptah.ai_agent.expose_system_details` is
  explicitly enabled).

### Known limitation (recorded, deliberately deferred)

- `ptah:config --style=` is inoperative end-to-end (pre-existing): the parser,
  the schema validator and the runtime disagree on keys and operator
  vocabulary. Unifying them is a design decision — tracked, not patched here.

## [1.16.0] — 2026-08-20

Wave 1 of the audit: the confirmed security criticals. Every fix replicates a
pattern that already existed in the package — the holes were omissions, not
missing infrastructure. No schema change.

### Security

- **Bulk actions enforce authorization and tenant scope.** `bulkDelete` /
  `bulkRestore` / `bulkForceDelete` / `executeBulkAction` ran on the raw
  client-writable selection with no `authorizeCrudAction()` and no
  `scopedQuery()` — any authenticated user could delete (or permanently
  force-delete) another company's records from the console. All four now gate
  and re-resolve ids through the scoped query; `executeBulkAction`
  re-resolves BEFORE handing ids to the configured service.
- **`bulkExport` no longer exfiltrates cross-tenant data** — the selection is
  intersected with `buildBaseQuery()` (same scope as the listing) before the
  export token is issued.
- **The six ACL screens re-assert master access on every Livewire request**
  (new `RequiresMasterAccess` trait called in `boot()`). Livewire 4 does not
  re-apply custom route middleware on subsequent component requests, so a user
  whose MASTER role was revoked mid-session could previously keep granting
  permissions on an open screen. `PtahMaster` is also registered as persistent
  middleware as reinforcement.
- **PDF export escapes every value it echoes** — the cell renderers used raw
  `echo` inside `@php`, so free-text fields reached DomPDF unescaped.
- **`SessionService::revokeSession()` requires the owning user** and filters
  by `user_id`. **BREAKING** for direct callers: the signature is now
  `revokeSession(string $sessionId, Authenticatable $user)`. Previously any
  authenticated user could terminate any other user's session by id.
- **`BaseCrud::$lockedFilters` is `#[Locked]`** — it is the master-detail
  security scope and was the only scope property still client-writable.
- **Dependencies patched** (dompdf 3.1.6, guzzle 7.15.3, commonmark 2.10,
  phpspreadsheet 1.30.6): `composer audit` is clean — was 21 advisories.

### Added

- 23 regression tests, each proven to fail without its fix (suite: 930 → 953).
  Two new test-only migrations live in `tests/migrations/` and are loaded
  exclusively by the test `TestCase` — never by the ServiceProvider.

## [1.15.2] — 2026-08-18

### Fixed

- **BaseCrud follows the theme and the density.** The appearance picker shipped
  in 1.15.0 reached the chrome but stopped at the working surface: the modal
  panel, filter panel and config form still carried hardcoded slate/white
  utilities. All three now paint from `--ptah-*` tokens, so every preset
  reaches them (the modal's transparency went with it).
- Toolbar controls share one height, padding and font size, driven by the
  density variables — search and buttons stop disagreeing.
- The search magnifier no longer overlaps the placeholder (`.ptah-c-control`
  skips `padding-inline` on inputs, which was clobbering `pl-9`).
- **Toolbar button labels collapse to icon-only ONLY when the row genuinely
  wraps**, measured on the rendered layout (vertical-centre comparison — with
  `items-center`, items of different heights sit at different `offsetTop` on
  the same line, which defeated naive detection) instead of guessed from a
  breakpoint.

## [1.15.1] — 2026-08-18

### Added

- **The theme survives logout.** The four appearance axes are mirrored into a
  sanitized, `httpOnly`, `SameSite=Lax` cookie, so the login screen renders in
  the user's chosen theme before authentication; on login the server-side
  preference wins over the cookie.
- **The auth screens follow the theme** — inputs and labels included.
- **"Voltar ao original"** reset button on the Aparência tab restores the
  four axes to the package defaults.

### Fixed

- Preferences load correctly at login (previously the defaults flashed until
  the first interaction re-applied the stored choice).

## [1.15.0] — 2026-08-17

> **Tagging note:** `1.13.3` and `1.14.0` below were never published as their own
> Composer tag — `main` was still at `1.13.2` when this release was cut. Both
> entries are kept exactly as written (they document distinct, independently
> completed pieces of work) and ship for the first time inside `1.15.0`. If you
> install via Composer you go straight from `1.13.2` to `1.15.0`; nothing in
> either entry was skipped, both are simply bundled here.

### Added — per-user Appearance (`/profile`, 6th tab)

Four independent axes, chosen per user and persisted server-side:

| Axis | Options (slugs) |
|---|---|
| Light tone | `puro`, `papel`, `nevoa` |
| Dark tone | `carvao`, `grafite`, `meianoite` |
| Accent | `azul`, `violeta`, `ciano`, `verde`, `teal`, `ambar`, `vermelho`, `rosa`, `cinza` (9) |
| Font colour | `suave`, `neutra`, `forte` |

Slugs are plain ASCII on purpose (`nevoa`, `carvao`, `meianoite` — no accents), since
they round-trip through a `data-ptah-*` HTML attribute and a JSON-cast preference
column. Persisted in `UserPreference` under key `theme`, group `appearance`, sanitised
against a server-side whitelist (`Ptah\Support\AppearancePresets`) before ever being
written back or rendered — an un-whitelisted value would leave every `var(--ptah-*)`
that depends on it invalid at computed-value time.

The four resulting values are rendered as `data-ptah-light|dark|accent|text` attributes
directly on `<html>` by the server (`forge-dashboard-layout`), so an authenticated
user's choice never flashes the default on load. Each pill in the Aparência tab previews
the option it represents (its own tone/scale/colour), not the currently active theme —
literal CSS per option, verified by a dedicated test (see Tests).

Building this surfaced and fixed several defects of its own before and shortly after
shipping, all in the same feature: the dark presets were inert because `.ptah-dark` was
also applied to `<body>` and the layout's root `<div>` (custom properties resolve per
element, so the bare `.ptah-dark` block on `body` won and inherited everywhere); the
accent only changed half the UI because a `theme-colors` partial pinned
`--ptah-primary` to a literal instead of deriving from `--color-primary`; the three
light tones were visually the same tone (`--ptah-surface`/`--ptah-canvas` were `#ffffff`
in all three, so only pill buttons moved); the font-colour axis was inert in light mode
because the token rule covering inherited text existed only under `.ptah-dark`; and
light mode in general had never been tokenised for the four biggest surfaces
(`main`, `forge-card`, `forge-sidebar`, `forge-navbar`) — a tone changed the buttons and
nothing else. All are fixed in this release (see Changed/Fixed below for the resulting
breaking/visual changes).

### Added — global toast host

The toast stack moved out of `base-crud` and into the layout (`<x-forge-toast-host>`),
listening on `window` for a `ptah-toast` event — any component can raise one now, not
just a BaseCrud screen. Undo changed from a direct `$wire.restoreRecord()` call to a
`ptah-toast-undo` window event that BaseCrud listens for.

> **Compatibility note:** if your host app overrode
> `resources/views/vendor/ptah/components/base-crud.blade.php` (or otherwise dropped
> the layout's toast host), it stops receiving toasts until `<x-forge-toast-host />` is
> re-included — re-publish or manually add it to your copy of the layout.

### Changed — behavioural breaking changes (no API changes)

1. **`.ptah-dark` (and the plain `.dark` marker) now live only on `<html>`.** They were
   also applied to `<body>` and the layout's root `<div>`; a host stylesheet that styled
   `body.dark …` or `.dark > div …` directly stops matching.
2. **`ptah:install` now injects `@import '.../ptah-components.css'` into the host's
   `app.css`** (documented in the `1.14.0` entry below) — installs from before that fix
   need to re-run `ptah:install` or add the import line by hand.
3. **`--ptah-primary-lite` moved from a 55% to a 45% white mix** (also `1.14.0`, an AA
   fix for the pair it inks four BaseCrud components with).
4. **The `ambar` accent changed from `#b45309` to `#92400e`.** The old value measured
   4.32:1 as ink against the package's new light backgrounds — under the 4.5:1 floor;
   the new value clears it at 6.10:1. The other 8 accents were unaffected.
5. **Sidebar and navbar borders now use `--ptah-line-strong` instead of `--ptah-line`**
   (17/255 more visible) — the value the surfaces' own dark-mode rules already used, so
   one token now backs the border in both scopes instead of two.
6. **Inherited text in light mode no longer resolves to the browser's pure black
   (`#000000`)** — a root rule now sets `color: var(--ptah-text-strong)` for light mode
   too (it previously existed only under `.ptah-dark`), so any element that declares no
   colour of its own (most BaseCrud table cells, among others) now follows the chosen
   font-colour preset instead of the browser default.
7. **`forge-card` (`default` variant), `forge-sidebar`, `forge-navbar`,
   `forge-page-header` and `forge-tab` stopped hardcoding Tailwind color utilities**
   (`bg-white`, `border-gray-100`, `text-gray-900`, `text-gray-500`, …) in favour of the
   `--ptah-*` tokens. A host that overrode these components by targeting those utility
   classes must now override the underlying tokens instead.

### Fixed — accessibility (WCAG AA / non-text 3:1, measured before and after)

| Element | Before | After |
|---|---|---|
| Row action icon "editar" (dark) | 2.05:1 | 7.40:1 |
| Row action icon "duplicar" (light) | 2.56:1 | 4.76:1 |
| Breadcrumb current item (no dark variant) | 2.05:1 | token-driven, both scopes |
| Breadcrumb link (no dark variant) | 3.69:1 | token-driven, both scopes |
| Navbar user chip — name | 1.35:1 | 6.97:1 |
| Navbar user chip — avatar initial (on hover) | 1.40:1 | 5.63:1 |
| Navbar user chip — chevron | 2.31:1 | 4.08:1 |
| Logout button label (light / dark) | 3.08:1 / 4.29:1 (never passed) | 6.11:1 (5.00:1 hover) / 6.87:1 (5.79:1 hover) |
| Admin dropdown icon | 2.54:1 | 4.76:1 |
| Sidebar menu item, child | 4.83:1 | 8.21:1 |
| Sidebar menu item, parent | 7.56:1 | 8.21:1 |
| Inactive tab, dark (no dark variant) | 3.03:1 | 5.71:1 |
| Active tab as text, dark | 1.68:1 | 5.06:1 |

Also: native form controls (`input[type=date]`, native `select`, scrollbars, autofill)
rendered with the OS **light** colour scheme outside BaseCrud screens, because
`color-scheme` was declared only inside a BaseCrud-scoped selector — now declared on
both `:root` and `.ptah-dark`, fixing every non-BaseCrud screen at once. The sticky
action column in dark mode used `--ptah-surface` while its row is transparent over a
darker page background, showing a visible seam; it now uses `--ptah-canvas` to match.

### Fixed — BaseCrud UI

- **Three different control heights in the same toolbar row** (buttons ~30px, per-page
  select ~34px, search box ~42px) unified through a density token
  (`--ptah-control-h/-px/-fs`) instead of matching paddings by hand.
- **"Espaçoso" (spacious) density rendered identical row padding to "Confortável"**
  (comfortable) — only font size changed. All three densities now differ in row
  padding as well.
- **The sticky action column** had a translucent header that let scrolling content show
  through, and no left edge to read as a pinned column — now opaque with a left
  border/shadow.
- **The four row-action icons used `p-2 -m-1`**, whose negative margin pushed each
  icon's hit area into its neighbour's; removed in favour of `gap`-based spacing.

### Fixed — authorisation: three defects where the admin acted and nothing happened

Found by auditing this package's permission system against the ERP it descends from,
ahead of rebuilding that ERP on top of ptah. All three share a shape: the administrator
performs an action, the screen confirms it, and the gate behaves as if nothing had
changed. That is worse than a loud failure — nobody goes looking for it.

- **Revoking a permission and then granting it again never took effect.**
  `RoleService::bindPageObject()` passed `['deleted_at' => null]` through
  `updateOrCreate()`, and `deleted_at` is not fillable, so `fill()` dropped it silently.
  Measured: grant → allowed, revoke → denied, **re-grant → still denied**, with the row
  stored as `can_read = true` *and* `deleted_at` set. The UI reported "Permissions
  updated." with the box ticked. Now uses the SoftDeletes API (`firstOrNew` + `restore`),
  the same technique `PermissionService::syncRole()` already used for `UserRole` — whose
  docblock documents this exact trap. No test had ever covered the cycle back.

- **The "Active" toggle on page objects and pages did nothing for authorisation.**
  `buildPermissionMap()` never filtered `page_objects.is_active`, and nothing read
  `ptah_pages.is_active` at all, so deactivating an object or a whole page revoked
  nothing. Worse, `buildMasterPermissionMap()` *did* filter, so the MASTER map excluded
  an inactive object while the ordinary map included it — `ptah_can()` and
  `ptah_permissions()` disagreed with each other for the same user. Both maps now apply
  the rule, an inactive page deactivates its objects, and `getCompaniesForResource()`
  follows the same rule (it feeds company selectors, and would otherwise offer branches
  for a resource the gate then refuses).
  **Behavioural change:** if you have deactivated objects or pages expecting them to stay
  reachable, they now deny. That is the intended meaning of the toggle.

- **Every queued export was refused.** `GenerateCrudExportJob` ran the gate inside a
  worker — no session, no `auth()` — so the user resolved to `null`, `allow_guest`
  defaults to `false`, and the job failed the export with "You are not allowed to export
  this data." For anyone, always. The authoriser now takes an explicit user and company,
  and the job passes the export's own `user_id` and `company_id`. Passing the user alone
  would not have been enough: with no session the company also resolves to `null`, and
  `null` here means `whereNull('company_id')` strictly, not "any company", so a user
  bound per branch would still have been refused.

Also: cache is now invalidated when a page object or page changes (observers existed for
roles, grants and assignments but not for these two, so a deleted object stayed permitted
until the 1h TTL expired), and a dead `Cache::forget()` in `CompanyService::setActive()`
naming keys from a superseded scheme was replaced with a real invalidation call.

### Changed — the CRUD config editor and AI config can finally be delegated

`ptah_can_manage_config()` and the AI model screen called `ptah_can(..., 'manage')`, but
`manage` was not in the action whitelist — so both were *always* `false` and the
capability was MASTER-only by construction, while the docs promised a `crud.config`
grant. The capability is now expressed as the **object**: `crud.config` and `ai.config`
are page objects, and holding `read` on one means you may configure it. A non-MASTER user
with that grant can now open the editor.

A `can_manage` column was implemented first and reverted. **The package's schema is
frozen: an update must never require a migration.** Installing ptah runs migrations and
that is fine; shipping a new one in an update is not, because existing installations will
not run `migrate` again — and because `loadMigrationsFrom()` makes package migrations
auto-discovered, so a new file executes on the consumer's next unrelated `php artisan
migrate` rather than waiting to be asked for. `SchemaIsFrozenTest` now pins the 17
migrations the package ships and fails on any addition or removal, with the alternatives
spelled out in its failure message. **This release adds no migrations.**

### Tests

Suite grew from ~695 (pre-`1.13.3`) to **907** (6204 assertions). The additions worth
calling out guard *classes* of defect, not one-off values:

- **Golden fixture + frozen origin + ledger** (`LayoutStyleBaselineTest`,
  `css-layout-origin.json`, `LayoutMigrationLedgerTest`) — makes a rule moving between
  the layout's inline `<style>` and `ptah-components.css` fail if its colour changes
  during the move, a case a diff alone cannot catch (both fixtures would otherwise
  regenerate together and both stay green).
- **Light/dark token parity** (`ThemeChromeOrphanTokenGuardTest`) — fails whenever a
  `.ptah-dark` rule declares a `--ptah-*` token with no light counterpart, with a
  documented, closed allowlist of legitimate exceptions.
- **Perceptible separation between tones and font scales**
  (`AppearancePresetContrastTest` additions) — a tone or scale that merely *passes
  contrast* without visibly differing from its neighbours now fails explicitly
  (consecutive font scales must separate by ≥ 12/255 per role; tone pairs by ≥ 10/255
  on canvas or surface).
- **Previews must be literal** (`AppearancePreviewLiteralTest`) — every pill option must
  have a rule, no such rule may reference a `var(--ptah-*)` token (which would make
  every option render identically), and tone previews specifically must not be scoped
  to `.ptah-dark`.
- **Double quotes inside an Alpine `x-data` attribute** (`LayoutXDataQuotingTest`) — a
  quote inside a comment or an attribute selector used to close the `x-data` string
  early and dump the entire Alpine object as visible text; now scanned across every
  view carrying `x-data`/`x-init`.
- **Single carrier of the theme** (`ThemeCarrierTest`) — pins `.ptah-dark`/the appearance
  `data-ptah-*` attributes to `<html>` only, so a regression that reintroduces them on
  `<body>` or a wrapper `<div>` (which would silently make dark presets inert) is
  caught immediately.

### Docs

- `docs/Configuration.md` — new "Per-user Appearance" section under
  `resources/css/ptah-components.css`: the four axes, the slug values, where the tab
  lives, how it persists, and that a user-chosen preset overrides the `:root`/
  `.ptah-dark` host override described earlier in that same section.
- `docs/KnownLimitations.md` — new section documenting the partial coverage of the
  theming work (measured, not estimated): how many color literals/rules remain in the
  layout's inline `<style>`, how many hardcoded text-color utilities remain across the
  views (and which two screens concentrate most of them), and that the whole Appearance
  axis has no effect at all under the Tailwind CDN fallback (no Vite build).
- `README.md` — one line in "Theming & customizing views" pointing at the new
  per-user Appearance tab.

## [1.14.0] — 2026-08-17

### Fixed — `ptah:install` never wired the host's `app.css` to Ptah's component stylesheet

`updateAppCss()` injected `@source`, `@custom-variant dark` and the brand `@theme` tokens into the
host's `resources/css/app.css`, but never the `@import` of `ptah-components.css` — the file that
defines every `.ptah-c-*` BaseCrud class and the 24 neutral `--ptah-*` tokens (`--ptah-surface`,
`--ptah-line`, `--ptah-text-*`, etc.). Since Tailwind v4 only compiles classes it can see from an
`@import`/`@source` chain, a fresh install shipped a host app with a **completely unstyled BaseCrud
UI** — tables, filters, modals — while the command reported every step, including `npm run build`,
as successful.

`updateAppCss()` now also injects:

```css
@import '../../vendor/jonytonet/ptah/resources/css/ptah-components.css';
```

right after `@import 'tailwindcss';` and before any `@theme` block, idempotently (safe to
re-run, never duplicates an existing import). `ptah-components.css` was chosen over the also
unused `resources/css/forge.css`: the latter re-declares `@import "tailwindcss"` internally, which
would double-import Tailwind in the host.

> **Upgrade note:** if you installed ptah before 1.14.0, your `app.css` is missing this import.
> Either re-run `php artisan ptah:install` (it will only add what's missing) or add the line above
> manually — see the "BaseCrud renders unstyled" entry in the Troubleshooting section of
> [docs/InstallationGuide.md](docs/InstallationGuide.md).

### Fixed — two defects in the same method, both surfaced by the import above

- **The `@source` for the package's views stopped being injected.** Its guard was
  `str_contains($content, 'vendor/jonytonet/ptah')`, and the new import line contains that exact
  substring — so from the moment the import existed, the guard was always true and the `@source`
  was never written again. Tailwind would then not scan Ptah's Blade files, and every utility class
  used *only* inside the package would be tree-shaken out of the host's bundle: a fresh install
  would still look broken, for a different reason than before. The guard now matches the views
  path specifically.
- **A host installed before this release gained nothing by re-running the command.** The method
  returns early when the brand tokens are already present, and that path never wrote to disk — so
  the import was computed in memory and discarded. This is the upgrade path for every existing
  installation, i.e. the case that decides whether the fix reaches anyone; it now persists before
  returning.

### Fixed — an AA failure that only the default configuration had

`--ptah-primary-lite` is the ink on a `--ptah-primary-soft-d` pill in four shipped components:
`.ptah-c-dd_item_sel` (selected dropdown row), `.ptah-c-btn_on` (active toggle),
`.ptah-c-active_badge` and `.ptah-c-saved_filter_btn`. At its original 55% white mix that pair
measured **4.47:1** against the `config/ptah.php` default primary (`#5b21b6`) — under the 4.5:1
floor for text.

It survived the 1.13.3 contrast sweep because `forge.css` defaults to a different primary
(`#1e40af`) which lands at 4.55:1: **the demo app passed while a stock install did not.** Both
sides of the pair derive from `--color-primary`, so neither ever appears as a hex in the CSS and no
amount of reading the stylesheet reveals the ratio — it has to be computed, which is why it went
unseen.

The mix is now 45%, giving 5.63:1 on the config default and 5.67:1 on the `forge.css` one. Contrast
is monotonic in that direction (the token is only ever ink or border on a dark ground), so no other
call site can regress; 25 resolved sites shift, all of them the same substitution. 50% would also
clear AA but leaves ~0.5 of margin, and `--color-primary` is host-configurable.

### Changed — the chrome's dark mode starts moving onto the theme tokens

The dashboard layout carried a 330-line inline `<style>` block that retrofitted dark mode onto the
chrome with 153 colour literals and no tokens, so a user-selected theme could never reach it. The
company switcher, the page root and `main` now take their colours from the `--ptah-*` neutrals
instead (`ptah-components.css`), and five orphan rules were deleted — nothing in the package carries
`.ptah-sidebar-toggle` or `.ptah-navbar-search`. The block is down to 127 literals / 107 rules.

Visible change: the switcher's active tab and hover were a frozen navy (`#1e40af`) that ignored
`PTAH_COLOR_PRIMARY` entirely. They now follow the configured brand, so a host on the default
config sees violet where it used to see blue. That is the fix, not a side effect.

Sidebar and navbar are next; the 21 rules that repaint Tailwind utility classes from a distance stay
put for now, because an inline `<style>` is unlayered and beats `@layer utilities` — moving those
without moving their views would change which rule wins.

### Tests
- New `InstallCommandUpdateAppCssTest` (7 cases) exercises `updateAppCss()` directly against a
  temp `app.css`: fresh file gets the import in the right position, a realistic fixture with
  pre-existing `@source` lines gets it immediately after `@import 'tailwindcss';`, running the
  command twice never duplicates it, an `app.css` that already has it is left byte-for-byte
  untouched, and a missing `app.css` still only warns. Two of the cases guard the defects above by
  their observable effect — both were verified to fail when the corresponding fix is reverted,
  rather than assumed to be covered.
- New `ContrastGuardTest::primary_lite_ink_on_a_primary_soft_pill_passes_aa_for_both_default_primaries`
  computes the pair for **both** default primaries over both dark grounds, reading the mix
  percentages out of the CSS so tuning either token re-runs the measurement instead of invalidating
  it. Verified to fail at the old 55%, reporting 4.4766:1 and naming the four affected components.
- New golden-fixture harness for the layout teardown: `LayoutStyleBaselineTest` (184 declaration
  sites plus a ceiling that only ever shrinks) and `LayoutMigrationLedgerTest`, which partitions a
  frozen pre-migration snapshot — every site that leaves the `<style>` block must be recorded as
  migrated verbatim, deliberately changed (with from/to/reason) or deleted (with a reason). Without
  the frozen snapshot, a rule moving between the two stylesheets regenerates both fixtures at once,
  so a colour change during the move would be indistinguishable from a faithful move; that scenario
  was reproduced deliberately and the ledger caught it while both fixtures were green.

## [1.13.3] — 2026-07-29

### Fixed — 12 contrast failures, some of which made controls invisible

A dedicated UI/UX audit (ahead of the upcoming theming work) found elements shipping below
WCAG AA — a few badly enough to be unusable. All ratios below were calculated, not estimated,
and a new test recomputes them from the source files so a revert breaks the suite.

| Element | Before | After | Minimum |
|---|---|---|---|
| Sort-direction arrow, idle (light / dark) | **1.41** / 1.94 | 4.55 / 5.71 | 3.0 (icon) |
| `forge-button color="warn"` | **2.15** | 6.81 | 4.5 |
| Search placeholder (light / dark) | 2.50 / 3.35 | 4.63 / 6.23 | 4.5 |
| Modal subtitle | 2.56 | 4.76 | 4.5 |
| Clear-filter icon, dropdown chevron, clear-search | 2.54 | 4.76 | 3.0 |
| Filter-panel muted text / cancel button | 2.54 | 4.76 | 4.5 |
| `forge-button color="success"` | 2.54 | 5.48 | 4.5 |
| Toast `success` / `danger` | 2.54 / 3.76 | 5.48 / 4.83 | 4.5 |
| Bulk-delete and discard buttons | 3.76 | 4.83 | 4.5 |
| `forge-button color="danger"` | 3.76 | 4.83 | 4.5 |
| "Columns" button, active | 3.07 | 4.84 | 4.5 |
| Delete-saved-filter (also moved off `rose` onto the `danger` role) | 3.34 | 5.91 | 4.5 |
| "Trash" button, active | 4.41 | 5.91 | 4.5 |

The **idle sort arrow at 1.41:1** meant the affordance telling you a column is sortable was
effectively invisible. `forge-button color="warn"` was white on amber at **2.15:1** — the same
mistake `forge-badge` already avoided by using dark text.

### Fixed — the solid button scales now darken coherently
`success` and `danger` had a resting colour that was *darker* than their own hover (or identical
to it), so hovering gave no feedback or moved the wrong way. Both now darken monotonically
(`success` 5.48 → 7.68 → 9.72; `danger` 4.83 → 6.47 → 8.31), and the `relief` variant stopped
hard-coding `text-white` for every colour — it follows each family, which also fixed amber
(3.19 → 4.59) and the light/secondary variant (**1.47** → 7.00).

> `warn` keeps hover and relief on the same amber: a third, darker step would push the contrast
> with its dark text back below 4.5 (darkening amber approaches the text's own luminance). Noted
> in the component.

### Tests
- New `ContrastGuardTest` (30 cases): extracts the colours from the CSS/Blade **by regex** and
  recomputes every ratio, plus two tests that compare relative luminance to pin that each button
  scale keeps darkening. Verified failing before the fix.

## [1.13.2] — 2026-07-28

### Changed — the generated controller no longer ships unreachable CRUD actions

`ptah:forge` emitted `create()`, `show()` and `edit()` returning
`view('{entity}.create'|'.show'|'.edit')`, but the generator only ever writes the
**index** view (BaseCrud handles create/edit/delete in a Livewire modal) and only
registers the **index** route — so those three actions could only ever throw
`View [{entity}.create] not found` if someone routed them. 1.13.0 silenced the
resulting static-analysis noise with a `@var view-string` annotation, which hid the
defect instead of removing it; they are now simply not generated.

The generated controller keeps `index`, `store`, `update` and `destroy`. If you need a
non-BaseCrud screen, add the action together with its view and route — the stub says so.

Affects newly generated controllers only; existing files are untouched (and are only
rewritten with `--force`). A test now pins that the controller references **only** views
the generator actually creates.

## [1.13.1] — 2026-07-28

Follow-ups found while scaffolding 14 real entities on 1.13.0.

### Fixed — the generated API routes were mounted under a doubled prefix

`Route::prefix()` was built from `ptah.api.prefix` **plus** `v1`, but the group is
written into `routes/api.php`, which Laravel already mounts under the app's api prefix
(`withRouting(apiPrefix:)`). The result was `api/api/v1/{resource}` — a 404 for every
documented URL. The group now adds **only** the version segment; `ptah.api.prefix`
describes the app's mount point for the Swagger URLs and the CLI messages, and is no
longer re-applied to the route.

### Fixed — the generated Swagger documented URLs that 404

Two independent defects stacked: `@OA\Server` carried `{APP_URL}/api/v1` **and** every
path carried `/api/v1/…`, and OpenAPI concatenates the two — documenting
`/api/v1/api/v1/{resource}`. The server URL is now the host only, and the paths honour
`ptah.api.prefix` instead of hard-coding `api`.

### Fixed — `string(60)` / `char(2)` had their length silently discarded

The field parser read the length and then threw it away, so every text column became
`varchar(255)` — while `decimal(p,s)` and `enum(a|b)` honoured their parentheses, making
the inconsistency invisible until you inspected the schema. `char` wasn't a supported type
at all (it fell through to `string`). Both now emit the declared width
(`$table->string('code', 20)`, `$table->char('uf', 2)`), the generated validation rule
follows it (`max:20` instead of a blanket `max:255`), and `--db` keeps the real column
width when reading an existing table.

> This mattered beyond disk: under InnoDB/utf8mb4 an indexed `varchar(255)` costs 1020
> bytes against a 3072-byte per-index limit, so a composite index over three such columns
> overflowed — blocking exactly the composite indexes the post-forge checklist asks you to
> add by hand.

### Fixed — the embedded skill taught a method that doesn't exist

`ptah-development` documented `$this->service->getDados($request)` in five places (the
name was renamed to `getData` long ago) and described the generated routes as
`routes/web/{folder}/…` + `routes/api/{folder}/…`, paths that never existed. An agent
reading the skill would reintroduce the bug the 1.13.0 stub fix had just removed.
Re-publish with `--tag=ptah-skills` to pick this up.

## [1.13.0] — 2026-07-28

> **🔒 Security — if you generated API scaffolding with `ptah:forge --api` before this
> release, audit `routes/web.php` now.** Look for `Route::prefix('v1')->group(...)` blocks with
> `Route::apiResource(...)`: those endpoints (including `DELETE`) were registered **without any
> authentication middleware**. Move them to `routes/api.php` under
> `->middleware(config('ptah.api.middleware'))`, or delete and re-generate with this version.

### Fixed — `ptah:forge --api` generated unauthenticated API routes (CRITICAL)

The API route generator wrote `Route::apiResource(...)` inside a bare `Route::prefix('v1')`
group with **no middleware at all**, so all five endpoints — `index`, `store`, `show`, `update`
and **`destroy`** — were publicly reachable. Three defects compounded:

- **No authentication.** The web route generated in the same run *does* get
  `->middleware('auth')`; the API route got nothing. A `DELETE /v1/{resource}/{id}` with no
  credentials would have deleted the record.
- **Written to `routes/web.php`.** `routes/api.php` doesn't exist in a fresh Laravel 11+ app
  (it comes from `php artisan install:api`), and the generator silently fell back to `web.php`.
  Even with auth added, those routes inherit the **`web`** group: session + CSRF (so a real API
  client gets **419** on any write) and no `api` group (no `throttle:api`, and a 500 renders an
  HTML error page instead of JSON).
- **`config('ptah.api.prefix')` and `config('ptah.api.middleware')` were dead config** —
  declared, documented, and consumed nowhere in the package. Worse than absent: it looked like
  the routes were protected.

Now: the generated group applies **`config('ptah.api.middleware')`** (default
`['api', 'auth:sanctum']`) and **`config('ptah.api.prefix')`** (so the URL is `api/v1/…`, which
finally matches both `docs/BaseLayer.md` and the `@OA\Server` of the published `SwaggerInfo` —
previously the Swagger UI documented a URL that 404'd). An empty/misconfigured middleware value
falls back to the safe default rather than emitting an open route.

**The `web.php` fallback was removed.** If `routes/api.php` is missing, `--api` now **fails with
an actionable error** (`run "php artisan install:api" first`) and generates no routes, instead of
quietly shipping unauthenticated endpoints. This also resolves the `auth:sanctum` /
`laravel/sanctum` mismatch: `install:api` installs Sanctum, so the default guard exists by the
time API routes can be generated. If the `sanctum` guard is later removed, the generated file
carries an inline warning while staying protected.

### Fixed — every `--api` entity 500'd on `index`

`controller.api.stub` called `$this->service->getDados($request)`; the method on `BaseService`
is **`getData()`** (a leftover from the pt→en rename — the docs already said `getData`). This
broke the `index` of 100% of entities generated with `--api`. Swept the remaining stubs for
other pt-named service/repository calls: none left.

### Fixed — typing of generated code (PHPStan/Larastan noise)

Running Larastan level 5 over a project whose `app/` was entirely generated produced 331 errors
that the developer never wrote and can't fix without editing generated files. Fixed at the stubs:

- `resource.stub` now carries `@mixin \App\Models\{Entity}` (respects sub-folders) — clears 261
  errors at once and improves IDE autocomplete.
- `controller.stub` annotates the view name as `view-string` (42 errors).
- `dto.stub` documents `$request` as a `FormRequest` before calling `validated()` (14 errors) and
  marks the class `@final` for the `new static()` diagnostic (14 errors).
  > The obvious fix — type-hinting `fromRequest(FormRequest $request)` — was **rejected**: PHP
  > requires parameter contravariance, and `BaseDTO::fromRequest()` is declared with `Request`,
  > so narrowing it raises a **fatal error when the generated class loads** — strictly worse than
  > the original issue, which only surfaced when calling it with a non-`FormRequest`.

> **Stubs already published** (`stubs/ptah/`) are not updated automatically — re-publish with
> `php artisan vendor:publish --tag=ptah-stubs --force` to pick up the stub fixes above.

### Tests
- The API route generator: middleware + prefix applied, custom prefix honoured, **no route
  written and an error returned when `routes/api.php` is absent** (proving no open endpoint and
  no `web.php` pollution), and the sanctum-guard warning in both directions. Plus stub-content
  guards (`getData` not `getDados`, `@mixin` in resources incl. sub-folders, the DTO annotation).

## [1.12.0] — 2026-07-28

Eight issues found while bootstrapping a brand-new project from scratch
(`create-project` → `ptah:install` → modules → `ptah:forge` → the published Docker setup).
Three of them completely blocked the path they document.

> **⬆️ Upgrade action — only if you published the Docker stubs:**
> `docker compose down` (the old containers become orphans), then
> `php artisan vendor:publish --tag=ptah-docker --force`.
> **Container names change** from `${APP_NAME}_app` to `<directory>-app-1` — use
> `docker compose exec app …` (which is what the docs already use). No action needed if you
> never published `ptah-docker`.

### Fixed — the published Docker environment could not build or start

- **`pecl install redis` failed, so the image never built.** `php:8.3-fpm-alpine` ships no
  build toolchain and the stub's `apk add` didn't include one, so `phpize` aborted
  (`docker-php-ext-install` was fine — it manages its own toolchain; only the PECL step was
  affected). The `redis` step now installs `$PHPIZE_DEPS` as a virtual package and removes it
  afterwards, keeping the final image slim.
- **`container_name: ${APP_NAME:-ptah}_app` produced invalid names.** `APP_NAME` is free text
  ("B2B Engepeças"), while Docker only allows `[a-zA-Z0-9][a-zA-Z0-9_.-]` — and the failure
  only surfaced *after* the whole build, when creating the containers. `container_name` was
  removed from all five services; Compose now derives (and sanitises) the names from the
  project name. A dedicated `APP_SLUG` was considered and rejected: it doesn't remove the
  failure mode (a slug can also contain spaces) and a fixed default would collide between two
  Ptah projects on the same machine.

### Fixed — `ptah:module api` / `ai-agent` left the module half-installed

`activateApi()` (and `activateAiAgent()`) ran `composer require` with a hard-coded 300 s
timeout and no idempotency check. On slow I/O the `ProcessTimedOutException` propagated out of
the task, so the **remaining steps never ran** (the two `vendor:publish` calls and the
placeholder substitution in `SwaggerInfo.php`) and `PTAH_MODULE_API=true` was never written —
leaving the module inactive even when the package was already there. Now: the require is
skipped when the vendor directory already exists (re-running is safe), the timeout is
configurable via **`ptah.process_timeout`** (`PTAH_PROCESS_TIMEOUT`, default 300 — also applied
to `npm install`/`npm run build` in `ptah:install`), failures are contained so the publishing
steps always run, and a failed install ends with an actionable warning instead of silence.

### Fixed — `<x-forge-tabs>` array mode crashed the component showcase

The component read `$tab['id']` while `/ptah-forge-demo` passed `key`, so the demo page — the
reference used to build screens — returned **HTTP 500** (`Undefined array key "id"`). Each tab
now accepts `id` (canonical) **or** `key`, falling back to `tab-{index}`, so copying either
shape works. The demo itself was also fixed: besides the wrong key it used named
`<x-slot:*>` blocks that array mode never renders (it expects `$tab['slot']`), so the panels
would have been empty. Two more latent demo bugs surfaced while making it render and were
fixed as well: `<x-forge-list>` expects `badge` as an array (`['label' => …, 'color' => …]`),
and `<x-forge-table>` expects `headers` — the demo passed `columns`, which is not a declared
prop and was silently ignored, rendering a table with no header row.

### Fixed — `ptah:module permissions` printed an admin password that didn't work

Re-running the module (e.g. after `ptah:install`, which the "Next steps" recommend) generated
and printed a fresh password under the banner *"Admin created successfully!"*, but the existing
user's password was preserved — so the credential shown was invalid, and a strong password was
leaked into terminals and CI logs for nothing. The password is now only shown after
`Hash::check` confirms it actually applies; otherwise the command says the admin already exists
and its password was preserved. (The seeder itself was correct — it only printed on creation;
the banner in the command was unconditional.)

### Fixed — `storage:link` failure reported as success

On filesystems without symlink/junction support (network shares, some mounted volumes) the OS
error was printed but the task still reported success and `public/storage` didn't exist —
uploads then 404'd far from the cause. The install now verifies the link and, when missing,
prints an actionable warning (run from a local disk, or point the `public` disk at
`public_path('storage')`). It does not fail the install.

### Changed — opcache is enabled by default in the Docker stub

The stub shipped `PHP_OPCACHE_ENABLE: 0` plus `opcache.revalidate_freq = 0`, which on a Docker
Desktop bind mount meant recompiling every request (measured: 8.5 s vs 2.5-4 s per request on
the same route). Now opcache is on with `revalidate_freq` defaulting to **2 s**
(`validate_timestamps` stays on, so hot reload still works — changes appear within 2 s). Both
are overridable: `PHP_OPCACHE_ENABLE=0` / `PHP_OPCACHE_REVALIDATE_FREQ=0` in `.env`.

### Docs
- Removed `--soft-delete` from `AI_Guide.md` — the flag never existed (soft deletes are the
  default; `--no-soft-deletes` opts out). It was the only non-existent flag in the docs.
- `Configuration.md` now documents **`config/ptah.php`** (key → env → default → reference), which
  was previously undocumented — every `PTAH_*` variable in one table.
- Corrected the documented default of `PTAH_MENU_DRIVER` (`database`, not `config`) — in the
  docs **and** in the command output that the docs mirror.
- The `HasUserPreferences` trait is now presented as **optional** (it's a convenience API on
  your model — BaseCrud persists preferences without it; it has no call sites in the package).
- `ptah:forge --fields` help now warns that a bare `decimal` silently becomes `decimal(10,2)`.
- `darkaonline/l5-swagger` added to `composer.json` `suggest`.

### Tests
- New: Docker stub guards (toolchain in the PECL step, no `container_name`, opcache defaults),
  `forge-tabs` array mode (`id`, `key`, index fallback, `defaultTab`), the whole forge-demo view
  rendering without throwing, and a seeder test pinning that a re-run **never** overwrites an
  existing admin's password.

## [1.11.2] — 2026-07-25

### Fixed — `<x-forge-select>` fell back to the placeholder after a re-render

A select bound with `wire:model` but **without** `:selected` showed its placeholder again
after any Livewire re-render, even though the value was still applied (display-only — the
filter kept filtering, the form kept the value). `$initialSelected` was seeded **only** from
the `:selected` prop, while the Alpine↔Livewire bridge is one-way (Alpine → Livewire), so
every re-evaluation of `x-data` reset the label to nothing.

It now seeds from the bound Livewire property (server-side, dot-paths supported) when
`:selected` is omitted. `:selected` keeps absolute precedence, so existing usage is unchanged.

This affected **10 of the 13 built-in call sites** — not just the BaseCrud filter panel, but
also **edit modals** that showed "Select…" instead of the stored value (company `tax_type`,
page-object `obj_type`, role `department_id`, and the user-permission role/company selects).

> Two obvious-looking fixes were **rejected** on purpose, and are worth knowing if you plan
> to touch this component:
> - **`@entangle`** would break the BaseCrud filters: `Alpine.entangle` bails out entirely
>   when the Livewire property is `undefined`, and `$filters` starts as `[]` with no
>   pre-seeded keys — the select would stop working altogether, not just look wrong.
> - **A stable `id` + `wire:key`** would freeze the three call sites that rely on `:selected`:
>   the node swap caused by the random `id` is currently the *only* path that re-populates
>   Alpine from the server, which is exactly why `:selected` works when an edit modal opens.
>   The `uniqid()` therefore stays intentionally — replacing it requires substituting that
>   repopulation path first.

`multiple` + `wire:model` remains unsupported (the bridge sends a JSON string, not an array);
no call site combines them. Documented in the component.

> **If you published Ptah views**, re-publish to get this fix:
> `php artisan vendor:publish --tag=ptah-views-components --force`

## [1.11.1] — 2026-07-25

### Fixed — boolean columns and the visual config editor

Six bugs found in real use (a 90-screen ERP), all in shared paths. Four of them below,
plus the focus-loss and mojibake fixes further down:

- **A boolean column always rendered "Não" in the listing.** `formatCell()` applied the
  `colsSelect` value→label map (`1` → "Sim") **before** the renderer, and `renderBoolean()`
  matches the raw value strictly (`1`, `'1'`, `true`, …) — so the mapped label never matched
  and every row fell through to the false badge. The map is now skipped when the effective
  renderer is `boolean` (explicit `colsRenderer: "boolean"` or the legacy
  `colsHelper: "yesOrNot"` that `ptah:forge` generates), so the renderer sees the raw value.
  This affected **every boolean column scaffolded by `ptah:forge`**, plus cards, print and
  export (all go through `formatCell`). Columns **without** a boolean renderer keep mapping
  labels exactly as before (`badge`/`pill`/`money`/… unchanged).
  > If you had a boolean column with custom `colsSelect` labels, it now shows
  > `colsRendererBoolTrue`/`colsRendererBoolFalse` (or `ptah::ui.bool_yes`/`bool_no`).
  > Set those keys — or drop the boolean renderer — to keep custom wording.
- **A boolean field had no control in the create/edit modal** (it fell through to a free-text
  input, so editing it appeared to do nothing). `colsTipo: "boolean"` now renders the Yes/No
  select — the same control the config preview already promised — and persists `1`/`0` both
  ways. (`ptah:config` generates `colsTipo: "boolean"`; `ptah:forge` generates
  `colsTipo: "select"` — both work now.)
- **The visual config editor could not save at all.** `ConfigSchemaValidator` used
  `isset($col['colsRenderer'])`, which is `true` for `""` — and the editor writes `""` as the
  default for a new column (and for the "None" renderer option). Any column added through the
  editor therefore threw `ConfigValidationException: Invalid column type ""`. Empty
  `colsTipo`/`colsRenderer` are now treated as absent, matching what the runtime already did.
  The error message also names the right key now (`renderer` vs `column type`).
- **Saving a config with a JOIN also threw.** The validator required `colsTipo`/`colsTable`/
  `colsOn`, but both the runtime (`applyJoins`) and the editor (`addJoin`) use
  `type`/`table`/`first`/`second`. The validator now follows the runtime (and still accepts the
  legacy shape), so a config the runtime can execute is never rejected. Invalid joins
  (unknown type, duplicate table, missing table) are still rejected.

### Fixed — a live-search input lost focus while typing

`<x-forge-input>` generated its `id` with `uniqid()`, i.e. a **different id on every render**.
Livewire's DOM-diff uses `el.id` as the morph key when there is no `wire:id`/`wire:key`, so a
changing id made the morph **remove and re-create the input** — the focused element vanished
mid-typing on any `wire:model.live` field. The id is now derived from the field's identity
(stable across renders), and an input **without** a label emits no `id` at all (nothing to key
on → the node is patched in place).

This affected **9 built-in screens** — the menu, company, role and user-permission searches,
the BaseCrud toolbar search, three filter-panel inputs and the calculated-field input — and any
consuming app using `<x-forge-input wire:model.live>`. Fixed at the root, so no call site
changed.

> Known related issue, deliberately not changed here: `<x-forge-select>` has the same random-id
> pattern, but its re-initialisation is load-bearing (it's what populates the select when an
> edit modal opens). Fixing it needs a per-call-site review and is tracked separately.

### Fixed — mojibake (`â€"`) in shipped sources

A formatting pass back in March re-encoded three files as if they were CP1252, leaving 2,576
double-encoded byte sequences (`—`, `─`, `═`, `→`, accented letters…) plus one UTF-8 BOM. The
user-visible symptom was `â€"` instead of `—` in the config editor's column table. Bytes are
repaired (pure substitution — not a single line added or removed) and a **regression guard test**
now fails the suite if double-encoded sequences or a BOM reappear in `.php`/`.blade.php` sources.

### Tests
- Regression tests for all six (each verified failing before its fix): boolean renderer vs the
  select map (explicit renderer and legacy helper), a guard that `badge` on a select column still
  uses the mapped label, the boolean form control + persistence both ways, empty/invalid
  `colsTipo`/`colsRenderer`, the editor's `addField → save` round trip, JOIN validation in both
  shapes, source-encoding/BOM guards, and `<x-forge-input>` id stability across renders.

> **If you published Ptah views**, re-publish to get these fixes:
> `php artisan vendor:publish --tag=ptah-views-components --force` (for `<x-forge-input>`) and/or
> `--tag=ptah-views-base-crud --force` (for the config editor and the boolean form control).

## [1.11.0] — 2026-07-20

> **⬆️ Upgrade action required:** run `php artisan migrate` to create the new
> `ptah_exports` table (ships with the package). Without it, the queued export
> transparently degrades to the synchronous download — nothing breaks, but the
> background/panel mode stays off until you migrate. Needs a real queue
> (`QUEUE_CONNECTION` ≠ `sync`) + a running worker to process in the background.

### Added — BaseCrud large-volume export (queued) + "Exportações" panel

A background export mode for large datasets, alongside the existing synchronous
export. The file is generated on the queue and downloaded from a per-user panel —
so a big Excel no longer blocks the request or times out.

- **`queueExport($format)`** on BaseCrud (opt-in via `exportConfig.asyncExport.enabled`).
  It resolves the filtered/ordered **ids** through the same `buildBaseQuery()` as the
  listing (so it respects exactly the active filters/search/company scope), snapshots
  them into a `ptah_exports` row, and dispatches `GenerateCrudExportJob`. The job only
  generates the file from those ids — the query is **never** rebuilt outside Livewire.
- **Auto-degrade.** With `queue.default=sync` or no `ptah_exports` table, `queueExport`
  falls back to the synchronous download (with a toast); the toolbar shows a "needs a
  queue" hint. A package never assumes a worker is running.
- **`ExportsPanel`** Livewire component (`<livewire:ptah-exports-panel />`): lists the
  user's exports with status badges, download and remove; polls only while something is
  queued/processing.
- **`ptah:export-prune`** removes expired exports (and stale queued/processing/failed
  rows past the TTL) plus their files.
- **Config** `ptah.export` (`disk`, `path`, `ttl_hours`, `async_max_rows`) and a new
  `exportConfig.asyncExport` block (`enabled`/`excel`/`pdf`, default off).
- **`exportConfig` is now validated** by `ConfigSchemaValidator` when present (absent
  section = valid, non-breaking).

### Security
- The queued export enforces the **same allowlist + read-permission gate** as the
  synchronous download, extracted to `Ptah\Services\Export\ExportAuthorizer` and applied
  **inside the job before any file is generated**. The export always records the
  **resolved** model class (the one that collected the ids), never a client-supplied
  value, and `BaseCrud::$model` / `$companyFilter` are now `#[Locked]` — closing a
  cross-model / cross-tenant leak where a forged request could pair one screen's scoped
  ids with another model's data. Download re-checks ownership **and** the active company.

### Database
- New migration `create_ptah_exports_table` (**prepared, not run** — execute
  `php artisan migrate` in each environment). Consistent with the other `ptah_*` tables.

### Tests
- 40+ tests across `tests/Feature/Export/`: queue dispatch, auto-degrade (sync / no
  table), job file generation + failure, **cross-model/allowlist refusal (no file
  written)**, `#[Locked]` client-mutation guards, multi-tenant id scoping, gated download
  (owner / permission / expiry / **active-company**), panel, prune, schema validation.

## [1.10.1] — 2026-07-18

### Fixed
- **`ptah:forge` — humanised index title.** The generated `index.blade.php` used the
  raw StudlyCase entity name for the page title, `<h1>` and breadcrumb (e.g.
  `ProductStock`). It now runs through `LabelHumanizer` (the same engine used for
  column labels — camelCase split + pt-BR dictionary/accents), so the title reads
  `Product Stock` / `Usuário` etc. The Livewire `model` identifier is unchanged
  (stays canonical). Affects newly generated views only.

> If you published `stubs/ptah/view.index.stub`, re-sync it (it now uses the new
> `{{ entity_title }}` placeholder) to pick up the humanised title.

## [1.10.0] — 2026-07-18

### Added — `<x-forge-modal>` native `wire:model` support (dual-mode)

`<x-forge-modal>` now accepts `wire:model` (and modifiers, e.g. `wire:model.live`)
and manages its own open/close state via `@entangle`, so it no longer requires a
parent `<div x-data="{ open: @entangle('prop') }">` wrapper:

```blade
<x-forge-button wire:click="$set('showX', true)">Open</x-forge-button>
<x-forge-modal wire:model="showX" title="…"> … </x-forge-modal>
```

- **Backward-compatible.** Without `wire:model`, the component behaves exactly as
  before — it reads `open` from the parent Alpine scope; no `x-data` is emitted, so
  the existing wrapper pattern (used by every built-in Ptah modal) is unchanged.
- The two modes are mutually exclusive (don't wrap the `wire:model` form in a parent
  `x-data` — the modal's own scope would shadow the parent's `open`); documented in
  the component.
- `wire:model` is kept off the root element's attribute spread; `wire:modelable` does
  **not** trigger the self-contained mode.

> **Clarification re v1.5.0:** the v1.5.0 accessibility pass did **not** remove
> `wire:model` from `<x-forge-modal>` — git history shows the component never read
> `wire:model`; it always required `open` from the parent scope, and the a11y pass
> only added `role`/`aria-*`/`focus-visible` without touching the open mechanism.
> Projects that used `<x-forge-modal wire:model="…">` were relying on unsupported
> behavior; this release adds that support natively.

### Tests
- `ForgeModalDualModeTest`: parent-scope mode emits no `x-data`; `wire:model` mode
  emits `@entangle` and drops `wire:model` from the root; `.live` modifier passes
  through; `wire:modelable` does not trigger self-contained mode.

## [1.9.1] — 2026-07-17

### Changed — standalone SearchDropdown internals

Refinement of the v1.9.0 relation-label feature.

- The `_raw` row returned by `search()` is now clean — the internal
  `_ptahLabel*` helper keys (used to carry a relation label resolved off the Model
  past `toArray()`'s relation-key snake-casing) are no longer mixed into it; they
  ride as siblings of `_raw`.
- `selectedItem()` reads the full result item and is **backward-compatible**: it
  accepts either the full item or a bare `_raw` row (`$item['_raw'] ?? $item`, type-
  guarded), so a stale published view never dispatches null — at worst a camelCase
  relation label degrades to an empty string for that stale-view case (value and
  plain labels always resolve). The dispatched `label` remains the **raw**
  (unmasked) value — now locked by a test.

> **Upgrade note:** if you published the standalone dropdown view
> (`resources/views/vendor/ptah/livewire/search-dropdown/search-dropdown.blade.php`),
> re-publish it (`--tag=ptah-views --force`) so it passes the full item to
> `selectedItem`. Not required if you didn't publish that view.

### Tests
- `selectedItem` now covered for plain labels, the raw-vs-masked dispatch contract,
  camelCase relations, labelTwo/labelThree, and stale-blade backward-compat.

## [1.9.0] — 2026-07-17

### Added — SearchDropdown (standalone) label from a relation column

The standalone `<x-ptah-search-dropdown>` component now accepts dot-notation for a
relation column in `label` / `labelTwo` / `labelThree` (model-mode), matching the
inline BaseCrud dropdown shipped in v1.8.0 — for entities whose display value lives
on a related model (e.g. `Client → user.name`).

- Label resolved via `data_get` **on the Model** (before `toArray()`), so relations
  named in camelCase (`ownerCompany`) resolve correctly — reading from the array
  would fail because `toArray()` snake-cases relation keys.
- Search filters via `orWhereHas` (relation column guarded by `SqlIdentifier::isSafe`).
- Relation is eager-loaded (`with`) to avoid N+1.
- **Limitation:** the standalone orders by a raw `orderByRaw` independent of the
  label, so there's no auto-fallback for a relation-column order (unlike the inline
  one) — order by a base-model column or use service-mode. Documented.

Additive/non-breaking: a plain `label` (no dot) keeps the column-limited `select`
and behaves exactly as before.

### Removed

- **`Ptah\Commands\Config\ConfigAssembler`** and **`Ptah\Models\CrudConfig::permissions()`**
  — dead code with no callers anywhere in the package (verified). `ConfigAssembler`
  additionally emitted a flat permissions structure incompatible with the runtime
  (which reads the nested `config['permissions']`). Neither was wired, documented, or
  functional; no external consumers. If you referenced either directly, drop the
  reference (the runtime never used them).

### Tests
- Standalone relation label + search, a **camelCase relation** (regression guard for
  the `toArray()` snake-case pitfall), plain-label regression, no-match, and a
  malicious-relation-column security case.

## [1.8.0] — 2026-07-17

### Added — SearchDropdown label from a relation column (model-mode)

`colsSDLabel` now accepts dot-notation for a relation column (e.g. `"user.name"`,
nested `"a.b.name"` supported) in model-mode — for entities whose display name
lives on a related model (a common "profile" pattern, e.g. `Client → user.name`).
Previously this silently produced an empty dropdown: model-mode read
`$item->{'user.name'}` (which doesn't traverse the relation) and searched/ordered
on a non-existent column, and the resulting SQL error was swallowed.

- Label resolved via `data_get` (traverses the relation; identical for plain labels).
- Search filters via `whereHas` (`LOWER(column) LIKE ?`, case-insensitive) — the
  relation column is guarded by `SqlIdentifier::isSafe` before interpolation and the
  term is bound; the relation path is resolved by Eloquent, never raw SQL.
- The relation is eager-loaded (`with`) to avoid N+1.
- **Limitation:** ordering by a relation column isn't supported (would need a JOIN);
  it falls back to `colsSDValor`. Use service-mode for relation ordering / complex
  JOINs. Documented in `docs/SearchDropdown.md`.

Additive and non-breaking: a plain `colsSDLabel` (no dot) behaves exactly as before.
The standalone `SearchDropdown` component is unchanged (separate surface).

### Tests
- Relation label + search, listing, no-match, plain-label regression, a
  table-qualified base-model order column preserved, and a security case (a
  malicious relation column is rejected by the guard, no error).

## [1.7.0] — 2026-07-17

### ⚠️ Security — config-driven RBAC gate was silently open by default

The runtime reads the per-screen RBAC gate from `permissions.permissionIdentifier`
(`authorizeCrudAction`, `getEffectivePermissions`, `ExportController`), but both
config producers — `ptah:forge` and the visual config editor — wrote the key under
`permissions.identifier`. Because `authorizeCrudAction` is **fail-open** when the key
is absent, **every screen generated or edited before this release ran without a gate**
whenever the permissions module was enabled. (The module is off by default, so only
installs that turned it on were affected — e.g. real ERPs relying on the gate.)

- **Producers canonicalised on `permissionIdentifier`.** `CrudConfigGenerator` and the
  visual editor now write the canonical key; the editor reads `permissionIdentifier ??
  identifier ?? default`, so opening and saving a legacy screen migrates it without
  losing the value. Model default aligned. **The runtime read side did not change** —
  no breaking change there.
- **`ptah:config:doctor` detects the legacy key** (config with `identifier` set but
  `permissionIdentifier` empty → error, non-zero exit) and **`--fix` migrates it**.

> **Upgrade (permissions module users), in order, staging first:** `ptah:config:doctor`
> → `ptah:config:doctor --fix` → `ptah:permission:sync --role=… --grant=…`. Step 2 flips
> the affected screens from fail-open to fail-closed, so non-master users lose access
> **until** step 3 grants it. Master users are unaffected. See `docs/Commands.md`.

### Added — ACL & config lifecycle tooling

- **`ptah:permission:sync`** — registers the RBAC objects (`PtahPage` + `PageObject`)
  the engine matches against, derived from the existing `crud_configs`, so delegating
  access to non-master roles no longer needs hand-seeding screen by screen. `--role`/
  `--grant` (`create,read,update,delete` or `all`) grants in one step via
  `RoleService::bindPageObject`; `--dry-run` previews. Idempotent, single transaction.
- **`ptah:config:relabel`** — re-humanises existing column labels through
  `LabelHumanizer` (fixes unaccented pt-BR labels like `Situacao` → `Situação`). Guard
  only relabels the unaccented form of the humanised label, so **custom labels are never
  overwritten** (`--all` bypasses the guard); `--dry-run` default, confirmation before
  writing, single transaction.
- **`ptah:config:doctor`** route-ambiguity message rewritten to explain the
  global-vs-route-specific fallback model.

### Tests
- Legacy-RBAC-key detection + `--fix`; editor round-trip migration (mount+save on a
  legacy config); `permission:sync` (creation, grant, idempotency, dry-run, mid-batch
  rollback); `relabel` (accent heuristic, custom-label preservation, rollback).

## [1.6.0] — 2026-07-16

### BaseCrud — URL filters (`?f[...]`) + export "Limite" badge

Ported from the ERP that ptah grew out of. Additive, non-breaking.

- **Filters via URL (`?f[field]=value`).** Open a BaseCrud screen already
  filtered from a link — for cross-screen navigation carrying context. Supports
  multiple filters, explicit operators (`?f[name][op]=LIKE&f[name][val]=ACME`),
  lists/`IN` (`?f[status][]=1&f[status][]=2`) and `BETWEEN`. Operators:
  `=,!=,>,>=,<,<=,LIKE,NOT LIKE,IN,NOT IN,BETWEEN`.
  - URL filters **override** saved preferences while active, are **never
    persisted**, and are dropped the moment the user touches the filter panel.
  - A yellow **"Filtros do link"** banner (`role="status"`) lists the active
    link filters with a **Clear** button.
  - **Whitelist:** only `colsIsFilterable` columns + custom-filter fields are
    accepted; any other name is ignored.
  - **Security:** the `urlFilters` property is `#[Locked]` (the client cannot
    rewrite it via a Livewire payload to bypass the whitelist); the
    company/branch scope and locked filters are applied independently, so a
    forged `?f[company_id]=…` can only narrow within scope, never escape it.
    Non-scalar smuggled values (`?f[x][val][][y]=1`) are discarded; `BETWEEN` on
    a non-numeric/date column is discarded rather than silently mismatched.
- **Export "Limite" badge.** The Export button shows a warning badge when the
  filtered total exceeds `exportConfig.maxRows` (suppressed on grouped
  listings, where `total()` counts groups).

### Fixed
- `ArrayFilterStrategy` / `RelationFilterStrategy` (direct-FK branch) now guard
  the field identifier with `SqlIdentifier::isSafe()`, matching the text/numeric
  strategies — hardening now that URL filters expose these paths to GET requests.
- `forge-alert` gained dark-mode variants (`dark:`) for every colour scheme; the
  warn alert is now legible on a dark background.

### Tests
- `CrudUrlFiltersTest` (19 tests: formats, whitelist, precedence, `#[Locked]`
  client-mutation guard, non-scalar smuggling, `BETWEEN` type resolution) and
  `CrudExportLimitBadgeTest`; `FilterStrategySecurityTest` extended.

### Docs
- `BaseCrud.md` documents URL filters (formats, behaviour, security, link
  generation) and the export "Limite" badge.

## [1.5.0] — 2026-07-16

### Config lifecycle — export / import / doctor + canonical keys

First-class tooling for versioning and auditing BaseCrud configs (they live only
in the DB), addressing the operational gaps hit while building a real ERP on ptah.

- **`ptah:config:export-all [path]`** / **`ptah:config:import-all [path]`** — dump
  every `crud_configs` row to a versionable directory (one pretty JSON per
  model/route, default `database/ptah/crud-configs`) and rebuild them on a fresh
  DB. `model`/`route` are read from file content, so the folder is git-diffable and
  the import is idempotent (doubles as a seeding step).
- **`ptah:config:doctor [--fix]`** — audits all configs and surfaces the silent
  failures the per-model tooling can't: **orphan (non-canonical) keys**, **malformed
  configs** (via `ConfigSchemaValidator`), **empty screens** (0 columns), and
  **route ambiguity** (a model with both a global and a route-specific config).
  Non-zero exit on errors (CI-friendly); `--fix` rewrites orphan keys.
- **Canonical model key (fixes the FQCN×slash footgun).** `ptah:config` now accepts
  either the FQCN (`App\Models\Catalog\Product`) or the runtime key
  (`Catalog/Product`) and always stores under the canonical key BaseCrud actually
  reads — so it no longer writes orphan rows the runtime never loads. New
  `Ptah\Support\ModelKey::canonical()` is the single source of truth (shared by
  forge, config and doctor).
- **Unified pt-BR label generation.** `ptah:forge` and `ptah:config` now derive
  column labels through one `Ptah\Support\LabelHumanizer` — it strips the `_id`
  marker consistently (no more "Category Id"), applies a built-in pt-BR dictionary
  (accented `Usuário`, `Observações`, `CNPJ`, …) and is extensible via
  `config('ptah.crud.label_dictionary')`.
- **Translation overrides without freezing.** New `ptah-lang-overrides` publish tag
  drops a minimal starter at `lang/vendor/ptah/{locale}/ui.php` where you list only
  the `ptah::ui.*` keys you change; Laravel merges the rest (and future keys) from
  the package. Publishing the full `ptah-lang` file (which freezes all keys) is no
  longer the only way to customise strings.

### UX/UI & accessibility (full interface review — sidebar → BaseCrud)

A dedicated UX pass covering the Forge components, the BaseCrud screens
(toolbar, table, cards, modal/form, filters) and the layout CSS.

- **Keyboard + screen-reader support across the Forge components.**
  `<x-forge-select>` is now a real combobox (`role`, `aria-expanded`,
  `aria-controls`, arrow/enter/space/escape navigation, active-option highlight);
  `<x-forge-modal>` exposes `role="dialog"` + `aria-modal` + `aria-labelledby`;
  `<x-forge-tabs>` (array mode) implements the tablist/tab/tabpanel pattern with
  roving `tabindex` and arrow-key navigation. Every interactive control gained a
  visible `focus-visible` ring.
- **Everything runs on the theme tokens.** Hardcoded blue focus states (inputs,
  select, filter panel) now derive from the configured primary via `color-mix()`
  tints — re-theming actually re-themes the whole UI. A `@custom-variant dark`
  makes `dark:` follow the `.ptah-dark` toggle instead of only the OS preference.
- **Contrast (WCAG AA).** Muted text (empty-state subtitle, card id, date-range
  labels) darkened in light mode; warn toasts, badges and avatars switched to dark
  text on amber (white failed); filter and count badges recolored to semantic
  tokens (`bg-primary`/`bg-warn`) instead of raw blue/amber utilities.
- **Focus & structure fixes.** Modal form fields no longer use a positive
  `tabindex` (which jumped focus ahead of the footer); the sticky action column now
  tracks row hover/selected state so the brand tint runs edge-to-edge instead of
  leaving a seam; grid cards use a dedicated `.ptah-c-card` surface rather than the
  table-wrapper class; `prefers-reduced-motion` disables animations.
- **Translatable microcopy.** Component close/aria labels (alert, modal,
  notification, spinner, password toggle) are now `ptah::ui.*` keys (pt-BR + en).
- **Back-compat `<x-forge-alert>` aliases.** Accepts `type="warning|info|error"`
  and `:dismissible` (mapped to `color`/`closable`), matching how the ERP screens
  already call it — covered by a new test.

### Tests
- ModelKey, LabelHumanizer, ConfigDoctor, and export-all/import-all covered;
  ConfigCommand tests assert the canonical-key storage. New forge-alert alias test.

### Docs
- `Commands.md` documents the three new commands + the canonical-key behaviour;
  `Configuration.md` replaces the hand-rolled export/import bash scripts with the
  native bulk commands; the README command table now lists `ptah:config` and the
  config-lifecycle commands.

## [1.4.1] — 2026-07-09

### Fixed — permission engine (found while expanding test coverage)
- **Deactivating a role now revokes access.** `buildPermissionMap()` — the source
  of truth for `check()` — did not filter `role.is_active`, so an inactive role
  kept granting permissions (inconsistent with `isMaster()`/`queryPermission()`,
  which already filtered it). Now only active roles grant.
- **Audit logging matched its documented intent.** `check()` had the condition
  inverted (`! $result || audit_denied`): granted accesses were logged only when
  `audit_denied` was on, and denials were logged even when it was off. Now `audit`
  logs granted accesses and `audit_denied` additionally logs denials, as the
  config documents.
- **Re-granting a removed role works again.** `syncRole()` tried to restore a
  soft-deleted assignment via a mass-assigned `deleted_at => null`, which Eloquent
  silently drops (not fillable), leaving the row trashed. It now restores through
  the SoftDeletes API.

### Tests
- 21 new permission tests across three files: engine state (inactive/soft-deleted
  assignments, `allow_guest`, `getPermissions()` shape, `getCompaniesForResource()`,
  `syncRole`/`detachRole`, cache scope), audit trail, and the `ptah.can` middleware.

### Docs
- `docs/Permissions.md` synced with reality: corrected the `PermissionServiceContract`
  signatures (`$user`-first `check`, `syncRole(array $companyIds)`, `detachRole`), the
  audit semantics (audit is the master switch; `audit_denied` adds denials), the
  generation-based `clearCache` (not cache tags), the `ptah.master` middleware and the
  master-gated ACL routes, and the real defaults (`cache_ttl=3600`, `multi_company=true`).

## [1.4.0] — 2026-07-03

### Security — audit batch 3 (medium/low)
- **Class-based lifecycle hooks are namespace-restricted.** A `@Class::method`
  hook in CrudConfig may now only instantiate classes under an allowed prefix
  (`ptah.crud.hook_namespaces`, default `App\CrudHooks`) — a crafted config can no
  longer instantiate an arbitrary class as a gadget. Short hook names resolve
  under the first allowed namespace.
- **Image uploads validate the real MIME type.** The client extension is
  spoofable, so image columns now check `getMimeType()` — the file must be an
  actual `image/*` and **never `image/svg+xml`** (scriptable → stored XSS on the
  public disk). Runs regardless of `colsUploadAllowedTypes`.
- **ACL screens are master-only.** New `ptah.master` middleware guards the
  permission-management routes (`/ptah-roles`, `/ptah-pages`, `/ptah-users-acl`,
  `/ptah-audit`, `/ptah-departments`, `/ptah-permission-guide`), which previously
  only required `auth`. **Breaking:** non-master authenticated users now get 403.

### Cleanup
- Removed dead/misleading config keys: `ptah.crud.export_driver` and
  `ptah.company.model` / `ptah.company.table` (never read — the model/table are
  fixed). `docs/Company.md` corrected to stop promising a configurable model/table.

## [1.3.0] — 2026-07-03

### Export — reworked to the print-style token model
- **Export now matches the listing exactly.** `BaseCrud::export()` /
  `bulkExport()` build the row set through the shared `buildBaseQuery()` /
  `applyGroupingAndSort()` (same search / filters / company scope / sort as the
  table), collect the ordered ids up to `exportConfig.maxRows`, and cache them
  under a short-lived, **user-scoped token**. The new
  `GET /ptah/export/download/{token}` (`ExportController::download`) resolves the
  model **server-side**, re-checks the CRUD allowlist + permission, and generates
  the file. The client no longer names a model or reapplies filters.
- **Removed** the naive `ExportController::applyFilters()` (ignored operators /
  relations / search / company scope), the duplicated request-based
  `export()`/`bulkExport()` controller actions and the `/ptah/export` +
  `/ptah/export/bulk` routes. A single `ptah:export-download` browser event
  replaces `ptah:export-sync` + `ptah:bulk-export`.
- **Removed** the dead async path (`asyncThreshold` / `Ptah\Jobs\BaseCrudExportJob`
  never shipped). Exports are synchronous, bounded by `exportConfig.maxRows`
  (default 5000). Sorting by a relation column degrades to primary-key order in
  the file.
- 4 tests rewritten for `download` (404 / 403-owner / allowlist / happy path).

### Skills — shipped and installable
- The package now bundles three agent skills under `resources/boost/skills`:
  `ptah-development` (conventions), **`ptah-scaffold`** (describe an entity/table →
  full CRUD runbook) and **`ptah-data-layer`** (BaseRepository / BaseService /
  BaseDTO usage + the `getData()` contract).
- New **`ptah-skills`** publish tag copies them into the app's `.claude/skills`,
  and `ptah:install --boost` now publishes them too (Laravel Boost does **not**
  auto-discover third-party package skills — the misleading success message was
  corrected).

## [1.2.1] — 2026-07-03

### Fixed
- **`ptah:config --list` crashed** with `Undefined array key "cacheTtl"` on any
  configuration that lacked `cacheTtl`/`cacheEnabled` (e.g. one built purely via
  declarative `--column` options). `TableFormatter::formatGeneral()` now guards
  both keys.

### Tests / docs
- First tests for the previously-untested **`ptah:config`** subsystem:
  `ColumnParser` (the `field:type:modifier:key=value` DSL) and `ConfigCommand`
  declarative `--non-interactive` mode (persist, `--set` casting, `--dry-run`,
  invalid model, `--list`).
- Fixed the bundled **`ptah-development` skill**: scaffolding examples used the
  non-existent `--soft-delete` flag (SoftDeletes is ON by default; disable with
  `--no-soft-deletes`).

## [1.2.0] — 2026-07-03

Security hardening from the audit + access-controlled config editor.

### ⚠️ BREAKING — CRUD config editor is now access-controlled

- The in-app configuration editor (`ptah-crud-config`) previously had **no
  authorization**: it was rendered for everyone and its `save()` was reachable by
  name, so anyone could persist joins / lifecycle hooks / link templates / custom
  methods (the inputs that feed the SQL and render sinks). It is now gated by
  `ptah_can_manage_config()`:
  - **permissions module ON** → master user or a `crud.config` **manage** grant;
  - **permissions module OFF** → the new `ptah.crud.config_editor` flag
    (`PTAH_CONFIG_EDITOR`), which **defaults to `false` (deny)**.
- **Upgrade note:** installs that use the editor **without** the permissions
  module must set `PTAH_CONFIG_EDITOR=true` (or publish the updated config) to
  restore access. The toolbar hides the trigger and both `openModal()`,
  `previewForm()` and `save()` re-check on the server.

### Security & correctness — hardening (batch 1)

- **SearchDropdown config properties are now `#[Locked]`.** `modelClass`,
  `serviceClass`, `useService`, `orderByRaw`, `value`, `label*`, `arraySearch`,
  `dataFilter`, `limit`, `mask*`, `listens` and `coringa` are server-set at mount
  and were client-mutable via the Livewire payload — turning them into SQLi
  (`orderByRaw`), arbitrary class/method execution (`serviceClass`+`useService`)
  and arbitrary-model/column exfiltration (`modelClass`+`label`) vectors. They are
  now locked; only the search term (a method argument) is user input.
- **Renderer XSS/scheme hardening.** `helperFlagChannel` now escapes its fallback
  (was stored XSS via `{!! !!}`); `renderLink` blocks `javascript:`/`data:`/
  `vbscript:` hrefs and escapes the URL; `renderQrcode` carries the value in a
  `data-` attribute (read via `$el.dataset.qr`) instead of interpolating it into a
  JS string literal.
- **SQL-identifier guards** added to the remaining config/client-driven column
  names: JOIN `select` aliases (raw `AS`), `configGroupBy`, totalizador columns
  (`sum/avg/…`), the `quickDateColumn` public property and `NumericFilterStrategy`
  (now matches `TextFilterStrategy`). Unsafe identifiers are silently discarded.
- **IDOR guard on single-record actions.** `openEdit`, `duplicateRecord`, the
  update path of `save()`, `deleteRecord` and `restoreRecord` now confine the
  client-supplied id to the current tenant (`companyFilter`) and master/detail
  lock (`lockedFilters`) via the new `scopedQuery()`/`recordInScope()` — the
  listing was scoped but these were not, so a crafted id could reach another
  company's rows.
- **Export endpoint allowlist + permission gate.** `/ptah/export` (and
  `/ptah/export/bulk`) now refuse any model that is not configured as a Ptah CRUD
  (blocks arbitrary `?model=User` dumps) and enforce the CRUD's `read` permission
  when the permissions module is active.

### Fixed
- **`afterCreate`/`afterUpdate` redirect was silently dropped.** `save()` called
  the global `redirect()` helper and discarded the result, so a hook returning a
  `RedirectResponse` never navigated. It now uses `$this->redirect()`.

## [1.1.1] — 2026-06-24

### Fixed
- **Config form preview crashed on `select` fields (HTTP 500).** Any BaseCrud
  screen whose `CrudConfig` had a savable `select` column returned a 500 for
  admins, because the preview iterated `colsSelect` as an array while the edit
  state holds it as a string (`"label;value;;…"`). The `foreach` over a string
  threw `foreach() argument must be of type array|object, string given`, and
  since the preview overlay is rendered (hidden via `x-show`, not `@if`), the
  page failed to load even with the preview closed.
  - `previewFormCols()` now returns `colsSelect` in array form (the edit-state
    string is left untouched so the editable input keeps working).
  - Extracted the string→array parsing into a shared `parseColsSelect()` helper
    reused by both the save path and the preview, so the two can't diverge again.
- 2 regression tests: `previewFormCols()` normalises the select string to an
  array (and leaves the edit state a string); opening the preview renders the
  `<option>`s without error.

## [1.1.0] — 2026-06-24

Dedicated print screen + nested relationship paths + shared query builder.

### Print screen (`/ptah/print`)
- **New: a dedicated print view** opened from the export menu. Unlike the old
  `window.print()` (which only printed the current paginated page), it renders
  **all filtered records** (up to `exportConfig.maxRows`, default 5000) on a clean,
  chrome-free HTML page in a new tab — ready to `Print` or `Copy (Excel)`.
  - **Same data as the listing**: the snapshot is built by the BaseCrud component
    itself (`printView()`), reusing the shared query and `formatCell()`, so badges,
    money, dates, select labels and nested relations render identically and respect
    the active search/filters/company scope. The component caches a ready payload
    under a short-lived, user-scoped token; `CrudPrintController` only displays it
    (no filter logic in the controller → it can never diverge).
  - **Totals footer**: totalizadores are shown per column, computed over the full
    filtered set (SQL aggregate, before the `maxRows` cut).
  - **Copy (Excel)**: copies the table as `text/html` (pastes into Excel / Google
    Sheets as a real table with split columns) plus a `text/plain` TSV fallback;
    uses the Clipboard API with an `execCommand('copy')` fallback.
  - A truncation note is shown when the result exceeds `maxRows`.

### Shared query builder — totals & export now honor every filter
- **Refactored**: extracted `buildBaseQuery()` + `applyGroupingAndSort()` from
  `rows()`; the listing, totals, export and print now all build the query through
  the **same single source of truth**.
- **Fixed (latent bug)**: `totalizadoresData()` previously applied only the form
  filters + date ranges, so the **footer totals could disagree with the visible
  rows** whenever a global search or company filter was active. Totals now reflect
  the exact same filtered query as the listing (search, company, locked, whereHas,
  quick date and custom filters all included).

### Filters/columns — nested relationship paths (`a.b`)
- **Fixed: a column whose `colsRelacao` is a nested path** (e.g.
  `purchaseIncomingInvoices.expeditionReceivingStatus` + `colsRelacaoExibe: name`)
  was broken on three fronts; now fully supported:
  - **Render** (`formatCell`): a dotted `colsRelacao` is resolved with `data_get`
    down the whole chain instead of a single magic-property lookup of the literal
    `"a.b"` key (which rendered empty).
  - **Filter** (`buildActiveFilters`): a selected id no longer filters the root FK
    (which points at the intermediate model, not the final one). Nested paths now
    always go through `whereHas` — numeric id matches the related primary key
    (`colsSDValor`, default `id`), text searches `colsRelacaoExibe` — both via
    Eloquent's native dotted `whereHas`. Single-level columns keep the FK shortcut.
  - **Sort**: nested relation columns are skipped by the relation-JOIN sort
    (`getOrderByRelationInfo` bails on a dotted path) to avoid an invalid table
    name / broken JOIN.
  - Eager loading already handled the dotted path (`with('a.b')`).
- 4 new tests: nested render via `data_get`, nested filter routing (numeric →
  whereHas on the related key, text → display column) and nested-column sort skip.

## [1.0.2] — 2026-06-11

Filter engine fixes + Laravel 13 compatibility.

### Compatibility — Laravel 13 / Livewire 4 / PHP 8.4
- Production constraints already allowed `laravel/framework: ^11|^12|^13` and
  `livewire/livewire: ^4.0`; this leg makes the **toolchain and CI actually cover
  Laravel 13**: `require-dev` widened to `orchestra/testbench: ^9|^10|^11` and
  `phpunit/phpunit: ^11|^12`, and the test matrix gained a Laravel 13 / Testbench 11
  job on PHP 8.4. README badge and requirements updated to 11 · 12 · 13.
- Bumped `guzzlehttp/guzzle` (≥7.12.1) and `guzzlehttp/psr7` (≥2.12.1) in the lock
  to clear three medium CVEs (transitive dev deps; `composer audit` now clean).

### Filters — relationship filtering fix + NULL operators + hardening
- **Fixed: filtering a relationship column by text was broken.** A column with
  `colsRelacao` + `colsRelacaoExibe` was filtered directly on the FK as text
  (`where fk LIKE '%name%'`), which never matches (the FK holds ids). Now
  `buildActiveFilters()` routes by value: a numeric value filters the FK directly
  (`where fk = id`, `!=` supported), and a text value searches the related display
  column via `whereHas(relation, col LIKE …)` through `RelationFilterStrategy`.
- **New: `IS NULL` / `IS NOT NULL` operators** — filter by a column with no value
  (e.g. "orders without an invoice"). Centralised in `FilterService::applyFilter()`
  so they work for every column type and inside AND **and** OR groups
  (`FilterService::NULL_OPERATORS` + `isNullOperator()`), guarded by
  `SqlIdentifier`. `FilterDTO::isValid()` accepts a value-less NULL filter;
  `buildActiveFilters()` keeps a filter that carries only a NULL operator;
  the filter panel exposes the two operators and disables the value input.
- **New: searchdropdown filters support `=` and `!=`** — the filter-panel
  searchdropdown gained an operator select, and `selectFilterDropdownOption()` now
  preserves a user-chosen operator instead of forcing `=` (e.g. "status different
  from finished"). The `!=` path reuses the relation FK-id branch. (Caveat noted in
  code: `fk != id` also excludes rows with a NULL FK.)
- **Hardening: an empty/"select…" operator no longer becomes an invalid clause.**
  `FilterDTO::fromArray()` and `buildActiveFilters()` normalise an empty or
  non-string operator to `=` (Laravel silently discards `where col '' value`).
- The `empty('0')` class of bug was already absent in ptah (strict `=== null/''`
  comparisons throughout); a regression test now locks that in.
- 19 new tests: NULL-operator behaviour (incl. OR groups + SQLi guard), FilterDTO
  operator normalisation / validity / `'0'` regression, and `buildActiveFilters`
  relation routing (numeric FK vs text whereHas) + NULL + empty-operator paths.

## [1.0.1] — 2026-06-11

Developer-experience release: theme your brand colors from config, preview the
form while configuring it, and publish views surgically.

### Theming — config-driven brand colors
- **New `config('ptah.theme.colors')`** (primary/success/danger/warn/dark, each
  with an `.env` override like `PTAH_COLOR_PRIMARY`). Ptah injects them as CSS
  custom properties (`--color-primary`, `--ptah-primary`, …) in the dashboard and
  auth layout `<head>` via a shared `partials/theme-colors` view. Because
  `ptah-components.css` derives every tint/ring/hover from `--color-primary` with
  `color-mix()`, setting one value rebrands the whole UI — no view publishing, and
  it survives `composer update`. The CDN-fallback Tailwind config in both layouts
  now reads the same config values, so colors are consistent with or without a
  Vite build.

### View publishing — granular tags (footgun prevention)
- Added **granular publish tags** so you no longer have to publish all 60+ views
  at once: `ptah-views-components`, `ptah-views-base-crud`, `ptah-views-auth`,
  `ptah-views-ai`. The blanket `ptah-views` remains but is documented as a last
  resort. Publishing a view means Laravel prefers your copy and `composer update`
  never refreshes it — the granular tags + a code comment + a README section make
  that trade-off explicit, steering devs to publish only what they edit (or
  nothing, since most customization is database-driven via CrudConfig).

### Config modal — inert form preview
- **"Preview form" button** in the CrudConfig modal footer opens an inert mirror
  of the create/edit form, built from the columns currently marked as savable
  (unsaved `formEditFields`): section headings (`colsFormBlock`), required marks,
  help text, per-type controls and the cascade gating hint — all disabled, no
  data binding, no validation, no queries, no actions. Lets the dev see the form
  layout while building it.
- **Discoverability fix:** moved `colsFormBlock` and `colsOnChange` from the
  "Mask" sub-tab (where they were easy to miss) to the "Basic" sub-tab of the
  column editor. Cascade fields stay in the "SearchDropdown" sub-tab.
- New `CrudConfig::previewForm()/closePreview()/previewFormCols()`, the
  `_config-form-preview.blade.php` partial, 7 i18n keys (en/pt_BR) and
  `ConfigFormPreviewTest` (3 tests).

## [1.0.0] — 2026-06-11

First public stable release on Packagist. Consolidates everything below: SOLID
scaffolding (`ptah:forge`), the database-driven BaseCrud (filters, master/detail,
group breaks, calculated fields, cascading dropdowns, card view, export, print),
the auth/permissions/menu/company/api/ai_agent modules, a security-reviewed
permission engine, the AI streaming chat, 339 passing tests, CI on PHP 8.2–8.4 ×
Laravel 11/12, and a brand-driven, dark-mode-ready UI.

### AI Agent module — streaming & token accounting
- **Streaming responses** — the chat widget now streams the answer token-by-token
  via a new `AiChatService::stream()` and Livewire `wire:stream`. Toggle with
  `ptah.ai_agent.stream` (default `true`). `send()` (blocking) remains for the
  toggle-off path. Shared guards/persistence were extracted so both paths behave
  identically. Note: the browser-side incremental render is verified manually; the
  PHP emission of stream directives is covered by tests.
- **Fixed token accounting** — `AiChatService` read `usage->inputTokens`/`outputTokens`
  which don't exist on Prism's `Usage` object, so `tokens_used` always recorded 0.
  Now reads `promptTokens`/`completionTokens`.
- Switched the Prism call from the deprecated `generate()` to `asText()`.
- `prism-php/prism` added to `require-dev` so the module is covered by the package
  test suite.
- Added tests: `AiChatServiceTest` (send + stream against `Prism::fake()`, token
  accounting, temperature forwarding, rate-limit/no-provider/guest guards, delta
  extraction for both the real `TextDeltaEvent` and the testing fake),
  `AiToolRegistryTest` (Prism Tool conversion) and `AiChatWidgetTest` (widget wiring
  + guest gating).

### Fixed
- **Base layer UI sentinels were not honored in `searchLike()`/`advancedSearch()`**
  — the methods filtered by the literal default value instead of skipping it, so a
  request with the default `searchLike`/`search`/`relations` returned no rows (or
  threw `RelationNotFoundException` for `relations`). The guards now match the
  documented contract.
- Renamed the base-layer sentinel values to English to match the documentation
  (`BaseLayer.md`) and the rest of the API surface: `search`/`searchLike` default
  sentinel is `Search` (was `Busca`), and the `relations` sentinel is `Relation`
  (was `Relacao`). `Incremental` is unchanged. **Breaking** only for REST clients
  that explicitly sent the old Portuguese magic words as no-op defaults.

### AI Agent module
- **Fixed: `temperature` was ignored** — `AiChatService` now passes the configured
  temperature to Prism (`->usingTemperature()`). Previously the column was stored
  and validated but never applied.
- **Fail-closed authorization on `AiModelConfigList`** — the `ai.config` permission
  is now re-checked on every mutating action (create/edit/save/delete/setDefault),
  not only on `mount()`. These records hold provider API keys.
- **Rate limit keyed by user** when authenticated (was session-only, bypassable by
  dropping the session cookie); the public `processAiMessage` listener re-checks
  provider availability.
- **Octane safety** — provider credentials applied at runtime are now restored after
  each request, so API keys don't bleed across requests on long-lived workers.
- **`getSystemInfo` tool** no longer leaks framework/PHP versions or the environment
  name unless `ptah.ai_agent.expose_system_details` is enabled.
- **Optional per-user daily token budget** via `ptah.ai_agent.daily_token_limit`.
- **`ptah.ai_agent.allow_guests`** (default `false`) — the chat widget and service
  are restricted to authenticated users unless explicitly enabled.
- Removed dead code from `AiToolRegistry` (`execute()`, `hasTools()`); clarified the
  `max_history` config docs (message count, not tokens).
- Added tests: `AiProviderConfigServiceTest` (config service, encrypted-at-rest API
  key, scopes) and `AiModelConfigListAuthTest` (fail-closed authorization).

### Security
- **Removed `eval()` from inline lifecycle hooks** (`HasCrudForm::executeInlineHook`).
  Inline hooks are now sandboxed Symfony ExpressionLanguage expressions — no
  arbitrary PHP execution, eliminating the RCE risk if a `crud_configs` row were
  tampered with. Adds `symfony/expression-language` as a dependency. **Breaking:**
  inline hooks that contained PHP statements must be migrated to a hook class;
  inline now only reshapes `data` (helpers: `merge`, `now`, `upper`, `lower`,
  `slug`, `uuid`). Class-based hooks are unchanged.
- **SQL injection hardening in dynamic filters** — column/identifier names are now
  validated by `Ptah\Support\SqlIdentifier` before being interpolated into raw SQL
  in `TextFilterStrategy`, `RelationFilterStrategy` (whereHas + aggregate/HAVING)
  and `HasCrudSearchDropdown`. Unsafe identifiers are rejected.
- **No insecure default admin password** — removed the hardcoded `admin@123`
  fallback from `config/ptah.php`, `ModuleCommand` and `DefaultAdminSeeder`. When
  `PTAH_ADMIN_PASSWORD` is unset, a strong random password is generated and shown
  once during installation.
- **XSS hardening in table actions** — `javascript:`/`data:`/`vbscript:` schemes are
  now blocked on `link`-type action columns in `_table.blade.php`.
- **Mass-assignment guard** — `save()` now strips `id`, timestamps and audit/`*_by`
  columns from submitted data regardless of the CRUD config.
- **Fail-closed authorization** — create/update/delete/restore now deny anonymous
  users when a `permissionIdentifier` is configured (previously the whole check was
  skipped for unauthenticated requests). Centralised in `authorizeCrudAction()`.
- **Rate limiting added** to password-reset requests (`ForgotPasswordPage`) and to
  the **2FA code challenge** (`TwoFactorChallengePage`), preventing brute-force of
  the verification code.

### Changed
- `ptah:forge --force` now asks for confirmation in interactive sessions before
  overwriting existing files.
- Generated migrations add an index on `deleted_at` when soft deletes are enabled,
  and `--no-soft-deletes` on a fresh migration no longer emits `softDeletes()`
  (the stub now uses a `{{ soft_deletes }}` placeholder controlled by the generator).
- Forge component docs (`forge-input`, `forge-button`) warn that icon props/slots
  render raw HTML and must never receive user-controlled data.

### Docs
- Standardised Livewire version to 4 across `BaseCrud.md` and `Modules.md`.
- Aligned admin-password documentation (no fixed default) across `Commands.md`,
  `Permissions.md`, `Modules.md` and `PetPlace-Prompt-Example.md`.
- Documented the `surname=`/`label=` field modifiers and added a `ptah:menu-sync`
  reference section in `Commands.md`.
- Rewrote the inline lifecycle-hook documentation in `Configuration.md` for the new
  sandboxed expression syntax.

### Permissions — cache invalidation rework (security)
- **Fixed: revoking a permission was not immediate.** Editing a role's object
  bindings (`RoleService::bindPageObject`/`unbindPageObject`/`syncPageBindings`)
  never cleared the permission cache, so a revoked action stayed effective for up
  to `cache_ttl` (default 1h). Replaced the broken tag-based invalidation (keys
  were never stored with tags, so `Cache::tags()->flush()` was a no-op) with
  **generation-based versioning**: every cache key embeds a global counter and a
  per-user counter; invalidation just increments a counter — O(1), works on every
  driver (file/database/redis/memcached), no key enumeration. Revocation now takes
  effect on the next check.
- Invalidation is wired via model observers (`Role`/`RolePermission` → global bump,
  `UserRole` → per-user bump) **and** explicit bumps in `RoleService` (covers
  query-builder mass deletes that don't fire model events).
- **Action whitelist** — `check()` and `getCompaniesForResource()` now reject any
  action outside `create/read/update/delete` before it is interpolated into the
  `can_{action}` column (typo + SQL-injection guard).
- **MASTER permission map is now cached** (per global generation) instead of
  querying `PageObject` on every request for master users.
- `clearCache()` no longer needs the `$companyId` argument — a per-user bump clears
  every company-scoped map at once.
- Docs: documented MASTER being global (not company-scoped), `company_id = null`
  meaning cross-tenant, and the generation-based cache. 10 new tests
  (`PermissionServiceTest`) including the immediate-revocation regression that
  would fail on the old code.

### Power features (ScriptCase-inspired)
- **Master/Detail** — `masterDetail` config adds an expand arrow per row that
  mounts a nested BaseCrud filtered by the parent key via the new
  `lockedFilters` mount parameter: enforced on every query, immune to the
  child's Clear filters, `SqlIdentifier`-guarded. Multiple detail grids per row
  supported; first entry editable in the CrudConfig modal (General tab).
- **Group break ("quebra") with subtotals** — `groupBreak` config keeps rows
  individual but makes the field the primary sort and renders a header per group
  plus per-group subtotal rows (reusing the Totalizer columns), styled with the
  brand tint. Unsafe field names are ignored.
- **Calculated fields** — `colsOnChange` column option runs a sandboxed
  expression (same ExpressionLanguage engine as the lifecycle hooks; variables
  `data`/`value`) whenever the field changes, live (`.live.debounce.600ms` on the
  trigger input). Errors are logged and never break the form.
- **Form sections** — `colsFormBlock` groups adjacent fields under a section
  heading in the create/edit modal.
- **Card (mosaic) view** — toolbar toggle (persisted per user) switches the
  listing between the table and a responsive card grid sharing the same row
  states, selection, actions and pagination.
- **Duplicate record** — copy action per row opens the create modal pre-filled
  with the source row (guarded/audit fields never copied).
- **Print view** — Export menu → Print with a dedicated `@media print`
  stylesheet (chrome, selection and action columns hidden, sticky columns
  flattened).
- Actions column now shrinks to its icons (`width:1%` + nowrap) instead of
  absorbing leftover table width.
- 9 new tests (duplicate, formulas incl. sandbox failure, break sort/render/
  guard, locked filters, detail toggle, view mode); 26 new i18n keys; docs in
  `BaseCrud.md`.

### Cascading (dependent) search dropdowns
- **New `colsSDDependsOn` / `colsSDFilterColumn` column options** — make a
  searchdropdown depend on another form field (Country → State → City, unlimited
  depth). The child is disabled with a "Select {parent} first…" placeholder until
  the parent has a value; its options are filtered by `WHERE {filterColumn} =
  {parent value}` (column guarded by `SqlIdentifier`); changing the parent clears
  the entire descendant chain (value, label, cached results) — including when the
  parent is a plain select, via the `updatedFormData` hook.
- Works in the **filter panel** as well: dependent searchdropdown filters follow
  the same gate/filter/reset rules against the active filters.
- Configurable in the CrudConfig modal (SearchDropdown tab → Cascading section);
  documented in `BaseCrud.md`; covered by 5 new tests (gate, parent filtering,
  recursive reset on both scopes).

### Visual refresh — modern, brand-driven styling
- **Single brand source** — every accent in `ptah-components.css` (focus rings, sort
  arrows, filter chips, active buttons, saved filters, quick-date buttons, bulk bar,
  selected dropdown items, modal icon) now derives from the host's
  `--color-primary` token via `color-mix()` tints. No more hardcoded blue clashing
  with a purple primary: change the token once and the whole CRUD follows.
- **Elevation** — dropdown menus gained a layered shadow + hairline ring and a
  scale/fade open transition; toolbar, filter panel and table wrapper have a subtle
  ambient shadow; modals are `shadow-2xl`; solid forge-buttons get `shadow-sm` and a
  visible `focus-visible` ring.
- **Row states** — hover is now neutral (`slate-50`); brand color is reserved for
  the new selected-row state (soft brand background + 2px brand edge) so bulk
  selection finally has visual feedback.
- **Badges modernised** — badge/pill/boolean renderers moved from the old
  `bg-*-100/text-*-800` look to the current soft + inset-ring idiom
  (`bg-green-50 text-green-700 ring-1 ring-inset ring-green-600/20`); the duplicated
  color map was extracted to a shared `badgeColorClasses()` helper.
- **Radius hierarchy** — containers (toolbar, table, filter panel, dropdowns)
  are `rounded-lg`, modals `rounded-xl`; controls keep `rounded-md`.
- **Detailing** — column drag-grip appears only on header hover (cleans 8× visual
  noise); thin styled scrollbar on the table wrapper; circular ringed empty-state
  icon; modal footer separator actually visible.

> After updating, rebuild the host assets (`npm run build`) so the new classes and
> CSS variables are picked up.

### BaseCrud UX overhaul (12 usability improvements)
- **Undo on delete** — the post-delete toast now shows an inline *Undo* button for
  soft-deletable records (calls `restoreRecord`); toasts with Undo stay visible for 6s.
- **Toasts now stack** — multiple notifications no longer overwrite each other; each
  has its own timer and dismiss button (`aria-live=polite`).
- **Native `confirm()` dialogs replaced** with styled, theme-aware dialogs for bulk
  delete / permanent delete (with an "irreversible" warning) and for the
  unsaved-changes check when closing the form modal (Esc first closes the warning).
- **Row links behave like real links** — Ctrl/Cmd-click and middle-click on a row
  with `configLinkLinha` open the record in a new tab (`ptahRowNav`).
- **"Save & add another"** button on the create modal (`saveAndNew()`): persists and
  reopens a blank form — for batch data entry. Covered by 3 new tests.
- **Keyboard shortcuts** — `/` focuses the global search, `n` opens the create modal
  (ignored while typing or with a modal open).
- **Accessibility** — column sort is now a real `<button>` with `aria-sort` on the
  `<th>` (keyboard sortable); `aria-label` on every icon-only button (row actions,
  refresh, clear filters, search clear), on bulk checkboxes and the per-page select.
- **Larger touch targets** — row action buttons gained padded hitboxes and the column
  resize handle is 2× wider without visual change.
- **Sticky actions column** — the default actions column stays visible during
  horizontal scroll (with row-hover background preserved via `group-hover`).
- **Floating bulk bar no longer covers pagination** (spacer when a selection is active).
- **i18n fix** — the "N active" filter badge was hardcoded in Portuguese; now uses
  `trans_choice` with proper pluralisation in both locales (11 new lang keys).

### Tests — BaseCrud save, renderers, search dropdown and export (P1, section 5 complete)
- **`CrudSaveTest`** (6) — end-to-end `save()` through the real component: create with
  mask transform applied, required-field validation blocking the insert, guarded
  fields stripped even when marked savable, inline sandbox hook reshaping data,
  edit-update without duplication, `prepareCreate()` state reset.
- **`CrudRenderersTest`** (14) — XSS safety first: plain values, badge fallbacks and
  config labels are always escaped; badge color maps (named + hex), boolean truthy
  variants and custom labels, money per currency, BR date formatting with
  unparseable passthrough, select label mapping, cell class/icon wrappers,
  conditional row styles (==, >), unknown-renderer fallback.
- **`CrudSearchDropdownExportTest`** (11) — model-backed lookups with value/label
  pairs, `colsSDLimit` cap, empty-query reset, option selection filling
  formData/labels, filter-panel selection + clear flows; export sync dispatch,
  disabled gate and bulk-export selection requirement.

### Tests — BaseCrud concerns and filter pipeline (P1, section 5)
- **`FilterServiceTest`** (15) — AND/OR composition against real rows, plain-array
  to DTO conversion, invalid-filter skipping, date-range form parsing (`_start/_end`,
  explicit operators, legacy `_from/_to`), custom-filter config parsing (whereHas,
  CSV `IN`), global search building (OR LIKE for text/select, whereHas for relations).
- **`FilterStrategiesTest`** (12) — Numeric (array/CSV BETWEEN, partial bounds,
  comparison operators), Date (same-day range covers startOfDay..endOfDay, out-of-window
  exclusion, whereDate equality, null no-op), Array (whereIn, CSV normalisation,
  NOT IN, blank CSV no-op).
- **`CrudMaskTransformsTest`** (13) — `money_to_float` for BR/EN/comma-only formats,
  `digits_only`, `plate_clean`, BR↔ISO dates (invalid input passes through untouched),
  case/trim, unknown transform and skip rules.
- **`FormValidatorServiceTest`** (13) — required (incl. legacy `'S'`), optional-empty
  short-circuit, numeric min/max vs string lengths, digits, in/notIn, regex,
  confirmed cross-field, email, CPF check digits, first-error-only per field.
- **`CrudDeletionTest`** (8) — the real BaseCrud component mounted with a DB config
  row: soft delete + `deleted_by` stamping, restore, trashed count, confirm/cancel
  flow, fail-closed delete for anonymous users.
- **`CrudQueryTest`** (7) — HasCrudQuery pipeline through the real component:
  global search, sort ASC/DESC, form filters, operator filters, per-page pagination,
  quick date filter.

### Fresh-install validation (bugs found and fixed)
Validated the full flow on a brand-new Laravel 12 app (create-project →
path-repository require → `ptah:install` → modules → `ptah:forge` → migrate →
serve). Two real bugs surfaced and were fixed:

- **Generated controller was missing imports** — `controller.stub` referenced
  `Store{Entity}Request`, `Update{Entity}Request` and `RedirectResponse` without
  `use` statements, fataling on store/update calls (subfolder entities included:
  requests now import from the sub-namespace). Covered by the new
  `ControllerGeneratorTest`.
- **Generated web route had no `auth` middleware** — anonymous visitors hit the
  controller and received the permission 403 instead of being redirected to
  `/login`. When `ptah.modules.auth` is active, `ptah:forge` now appends
  `->middleware('auth')` to the generated route.

> **Upgrade note:** stubs are published to `stubs/ptah/` on install and take
> precedence over the package copies. After upgrading, re-publish to get these
> fixes: `php artisan vendor:publish --tag=ptah-stubs --force` (or delete the
> stubs you did not customise).

### Tests — commands (P1)
- **`ScaffoldCommandTest`** (8 tests) — full web artefact set on disk (model, DTO,
  repository + interface, service, requests, resource, view, migration, route,
  binding, crud_configs row), subfolder entities, `--no-soft-deletes`, `--api-only`
  (no views/CrudConfig, API requests + apiResource route), `--force` confirmation
  abort, skip-without-force preserves user edits, acronym table naming
  (`POSSale` → `pos_sales`).
- **`MakeHooksCommandTest`** (4) — generated class implements `CrudHooksInterface`
  with the four hook methods, subfolder namespaces, `--force` semantics.
- **`MenuSyncCommandTest`** (4) — flat links/groups/children synced, idempotent
  re-run, `--fresh` clears stale rows, missing registry fails.
- **`ModuleCommandTest`** (2) — `--list` succeeds, unknown module fails.

### Contribution sandbox
- **`sandbox/docker-compose.yml` + `setup.sh`** — disposable Laravel app with the
  local package symlinked via path repository: `cd sandbox && docker compose up`
  and edit the package with instant feedback. No local PHP/Composer/Node required.
  Documented in `sandbox/README.md` and linked from `CONTRIBUTING.md`.

### Tests — generators (P1)
- **`GeneratorTestCase`** + 9 test files (36 tests) covering Model, DTO, Repository +
  Interface, Service, Requests (web + API), Resource, Routes, Binding, CrudConfig and
  View generators: generated content assertions, `php -l` lint checks, idempotency of
  route/binding injection and the `shouldRun` gates for api-only mode.
- **Fixed: generated DTOs emitted optional constructor parameters before required ones**
  (deprecated in PHP 8). `EntityContext::dtoProperties()` now orders required properties
  first; safe because `fromArray()` uses named arguments.

### Static analysis
- **PHPStan baseline reduced from 208 to 140 errors** via root-cause fixes: typed
  model-event closures in `HasAuditFields` (-40), removed compile-time `App\Models\User`
  references in favour of config-driven strings (-12), `@property` annotations on `Menu`,
  fixed malformed array-shape PHPDoc and declared `#[Computed]` properties in `RoleList`.
  A single documented `ignoreErrors` rule replaces 20 identical baseline entries for the
  package-namespace `view('ptah::…')` false positive.

### Community / DX
- Added `CONTRIBUTING.md`, YAML issue forms (bug / feature), `PULL_REQUEST_TEMPLATE.md`
  and `CODE_OF_CONDUCT.md` (Contributor Covenant 2.1 by reference).
- Added `docs/QuickStart.md` — first CRUD in 5 minutes (SQLite, one entity), linked
  from the README.

### Tests — P0 security regression suite
- **`FilterStrategySecurityTest`** (`tests/Unit/Services/Crud/FilterStrategySecurityTest.php`)
  — 10 tests: `TextFilterStrategy` and `RelationFilterStrategy` discard every class of
  malicious column name (SQL injection, semicolons, leading-digit, unquoted spaces, single
  quotes) and still apply safe identifiers and table-qualified names.
- **`CrudFormSecurityTest`** (`tests/Feature/Crud/CrudFormSecurityTest.php`)
  — 8 tests: `guardedFormFields()` lists all 8 audit/PK columns that must never come from
  form data; inline hooks with `merge(data, {...})` and `upper()` work correctly; arbitrary
  PHP (`file_put_contents`) and invalid syntax are rejected by the ExpressionLanguage sandbox
  without propagating exceptions; `authorizeCrudAction()` is fail-closed (anonymous users
  denied with `permissionIdentifier` set, allowed when module is off or identifier is absent).
- **`AuthRateLimitTest`** (`tests/Feature/Auth/AuthRateLimitTest.php`)
  — 6 tests: `LoginPage` blocks after 5 attempts and allows under the limit;
  `ForgotPasswordPage::sendLink()` throttles after 3 attempts; `TwoFactorChallengePage::verify()`
  throttles after 5 failed codes and keys the counter by `userId|ip` (different users have
  independent counters).
- **`DefaultAdminSeederTest`** (`tests/Feature/Seeders/DefaultAdminSeederTest.php`)
  — 4 tests: seeder never sets `admin@123`; uses `PTAH_ADMIN_PASSWORD` when provided;
  idempotent on second run; generated random password is strong (len > 20, not a dictionary word).

### Added
- **Unit tests — `BaseRepository`** (`tests/Unit/Base/BaseRepositoryTest.php`)
  - 28 test cases: full CRUD contracts (`find` → null, `findOrFail` → exception, `update` →
    fresh record, `delete` → exception), all four `findBy` signatures (string, array, Closure,
    Builder), `findByIn`, `allQuery` skip/limit, `searchLike` operators `}` (≥) and `{` (≤),
    `whereIn` and `additionalQueries` params, `advancedSearch` sentinel guard, `updateBatch`,
    `createQuietly`/`updateQuietly` event-suppression, `replicate`
- **Unit tests — `BaseService`** (`tests/Unit/Base/BaseServiceTest.php`)
  - 9 test cases: `destroy` returns `false` for missing ID (vs `delete` which throws),
    `destroy` removes existing record, `show` returns model or null, `getData` routing
    (search → advancedSearch, searchLike → searchLike, default → findAllFieldsAnd),
    `limit`/`direction` respected, `relations` sentinel `'Relacao'` produces empty array
- **Unit tests — `HasCrud`** (`tests/Unit/Traits/HasCrudTest.php`)
  - 7 test cases: end-to-end delegation chain for every method (`all`, `paginate`, `find`,
    `findOrFail`, `create`, `update`, `delete`), confirming no method-name typos or
    signature drift against `BaseRepositoryInterface`
- **Unit tests — `HasAuditFields`** (`tests/Unit/Traits/HasAuditFieldsTest.php`)
  - 14 test cases (new: `nao_preenche_deleted_by_em_force_delete` regression guard for [M-2])
  - All boot events, `=== null` guard, guest behaviour, `NoFillable` tolerance,
    hard-delete safety, `forceDelete` safety, updating-event semantics and all three
    `createdBy` / `updatedBy` / `deletedBy` relationships
  - Dedicated stub tables in `tests/migrations/` (`has_audit_stubs`, `no_soft_delete_stubs`)
  - Self-contained stub models (`AuditableStub`, `AuditableNoFillableStub`,
    `AuditableHardDeleteStub`) defined inline in the test file
  - Uses `#[Test]` attribute (PHPUnit 11 style) instead of deprecated `@test` docblock
- **`CHANGELOG.md`** — full version history using Keep a Changelog format
- **`tests/migrations/2024_01_10_000002_create_base_crud_stubs_table.php`** — `items` stub
  table (id, name, status, amount, timestamps) shared by BaseRepository, BaseService and
  HasCrud test suites
- **`BaseRepository::findByBuilder()`** — clean replacement for `findBy(Builder)` branch,
  accepts `(Builder $query, string $column, string $operator, mixed $value)` with explicit
  operator as first-class param; old Builder-union in `findBy()` removed [M-3]
- **`BaseRepository::getTableColumns()`** — public memoised helper (static cache per table)
  that returns validated column names for the model's table; replaces the former private
  `tableColumns()` anonymous function; exposed via `BaseService::getTableColumns()` delegation
- **`BaseService::getData()`** — renamed from `getDados()` with English name and
  `orderByRaw("{$col} {$dir}")` replaced by `orderBy($col, $dir)` with column/direction
  whitelisting [C-1]; `getDados()` kept as `@deprecated` alias for backward compatibility
- **`BaseRepositoryInterface`** — 15 previously unspecified methods added: `advancedSearch`,
  `searchLike`, `findAllFieldsAnd`, `autocompleteSearch`, `allQuery`, `findBy` (updated
  signature), `findByBuilder`, `findByIn`, `updateBatch`, `updateQuietly`, `createQuietly`,
  `truncate`, `replicate`, `useIndex`, `buildSelectFields`, `getTableColumns`, `getKeyName` [A-1]
- **`FilterDTO`** — now extends `BaseDTO` and implements `fromRequest(Request): static` [B-2]

### Changed
- **`BaseRepository::mountFieldsToSelect()`** renamed to `buildSelectFields()` — now also
  intersects requested fields against real table columns preventing column enumeration [A-3];
  deprecated alias `mountFieldsToSelect()` retained for backward compat
- **`BaseRepository::getWherehas()`** renamed to `applyWhereHas()` (protected internal method)
- **`BaseRepository::findBy()`** — removed `Builder` union type and `$boolean` parameter;
  use `findByBuilder()` for Builder-based queries [M-3]
- **`BaseRepository::truncate()`** — now multi-DB aware: MySQL/MariaDB uses
  `SET FOREIGN_KEY_CHECKS = 0/1`, PostgreSQL uses `TRUNCATE … RESTART IDENTITY CASCADE`,
  other drivers (SQLite, etc.) use plain `DB::table()->truncate()` [C-4]
- **`BaseRepository::useIndex()`** — returns plain Builder on non-MySQL/MariaDB drivers
  instead of injecting a MySQL-only hint; no behaviour change on MySQL [C-5]
- **`BaseService::destroy()`** — race condition removed: single `findOrFail()` inside
  `try/catch ModelNotFoundException` replaces the separate `find()` + `if(model)` pattern [A-2]
- **`BaseService::resolveRelations()`** — filters requested relations against
  `$allowedRelations` whitelist when non-empty; default `[]` means all allowed (backward
  compat) [A-4]
- **`HasAuditFields` `deleted` event** — guard changed from
  `method_exists($model, 'getDeletedAtColumn')` to `method_exists($model, 'trashed') &&
  $model->trashed()`; `forceDelete()` now correctly skips the raw UPDATE since
  `deleted_at` was never set and `trashed()` returns false [M-2]
- **`PtahServiceProvider`** — `SchemaInspector` singleton registered only when
  `runningInConsole()`; avoids unnecessary reflection overhead in HTTP requests [B-5]
- **`PtahServiceProvider`** — `setLocale()` now opt-in via `ptah.force_locale` config
  (`PTAH_FORCE_LOCALE` env); does not override host app locale by default [A-6]
- **`PtahServiceProvider`** — `loadMigrationsFrom()` only called when at least one module
  is enabled; no migrations auto-loaded on fresh installs with no modules [C-6]
- **`PtahServiceProvider`** — demo route removed from `staging` environment; available only
  in `local` and `development` [B-3]
- **`SchemaInspector::fromDatabase()`** — replaced MySQL-only `SHOW FULL COLUMNS FROM`
  with portable `Schema::getColumns()` (Laravel 10.23+); works on MySQL, PostgreSQL and
  SQLite; `parseDbColumn()` updated to accept `array` instead of `object` [B-1]
- **`config/ptah.php`** — added `force_locale` key; removed `'admin@123'` default from
  `admin_password` (now `null` unless `PTAH_ADMIN_PASSWORD` is set) [M-6]; config section
  comments translated to English

### Fixed
- **`TestCase.php`** — replaced non-functional `loadLaravelMigrations()` (Testbench 10 ships
  an empty `laravel/database/migrations/` directory) with a dedicated test migration
  `tests/migrations/2014_10_12_000000_create_test_users_table.php`; this also unblocked
  `CompanyModelTest` which was silently broken for the same reason
- **`CompanyModelTest`** — migrated from deprecated `@test` docblock to `#[Test]` attribute
- **SQL injection** — user-supplied column names and operators in `searchLike`
  (`whereIn`, `additionalQueries`) and `findAllFieldsAnd` validated against
  `getTableColumns()` whitelist [C-2, C-3, M-4]

---

## [1.0.0-rc.5] — 2026-03-03

### Added
- **`HasAuditFields` trait** (`src/Traits/HasAuditFields.php`)
  — automated audit stamping via Eloquent boot events:
  - `created_by` / `updated_by` on `creating`; `updated_by` always refreshed on `updating`
  - `deleted_by` via raw SQL on the `deleted` event (after soft-delete commits — prevents
    stale stamp if the soft-delete transaction fails)
  - Guard: `=== null` check (not `empty()`), so user ID `0` is never overwritten
  - `Auth::id()` cached once per event callback — no double call
  - Relationships: `createdBy()`, `updatedBy()`, `deletedBy()` resolved from
    `config('auth.providers.users.model')`
  - Tolerant: silently skips columns absent from `$fillable`
- **All package models** now use `HasAuditFields`:
  `Company`, `Department`, `Role`, `Menu`, `CrudConfig`, `PtahPage`, `PageObject`,
  `UserRole`, `RolePermission`
- **`model.stub`** — `use HasAuditFields` added to every scaffolded model
- **`migration.stub` + `MigrationGenerator`** — `created_by`, `updated_by` (always) and
  `deleted_by` (when `--soft-delete`) injected automatically into every generated migration
- **`EntityContext`** — `fillableList()`, `castsList()`, `resourceFields()` include audit fields
- **`BaseCrud`** — belt-and-suspenders: explicit audit injection in `save()` and
  `deleteRecord()`; `bulkDelete()` uses `->each()` so Eloquent events fire per-record
- **ALTER migration** `2024_01_05_000000_add_audit_fields_to_ptah_tables` — idempotent
  `hasColumn()` guards for upgrading existing installations
- **`--api` combined mode** (`ptah:forge … --api`) — generates web + API artefacts in a
  single command; pre-existing Model is preserved and only `@OA\Schema` is injected
- **`--api-only`** flag retains the legacy "API only, no web views" behaviour
- **i18n** — full `en` / `pt_BR` support via `PTAH_LOCALE`; 58 translation keys in
  `ptah::ui`; `ptah:install --locale` option; `ptah-lang` publish tag

### Fixed
- Post-install retrospective: `--boost` crash, immutable migration guard, Horizon docs,
  accent-encoding in publish paths, idempotent `ptah:install`
- `HasAuditFields` — three bugs found in peer review:
  1. `empty($model->created_by)` → `=== null` (falsy-ID-0 false-positive)
  2. `deleting` event → `deleted` (atomicity: stamp only after soft-delete commits)
  3. `Auth::id()` called twice per callback → cached in `$userId`

### Changed
- All Portuguese code comments in `HasAuditFields` translated to English

---

## [1.0.0-rc.4] — 2026-01-15

### Added
- **API module** (`ptah:module api`) — installs `darkaonline/l5-swagger`, publishes
  `BaseApiController`, `BaseResponse`, `SwaggerInfo`; full Swagger annotations generated
  by `ControllerApiGenerator`
- **Subfolders** in `ptah:forge` — `ptah:forge Product/ProductStock` generates all
  artefacts under `Product/` sub-namespace; model key stored as `Product/ProductStock`
- **`surname=` / `label=` modifiers** in `--fields` — override the display label shown in
  the BaseCrud column header without renaming the database column
- **`BaseRepository`** and **`BaseRepositoryInterface`** modernised — type-safe generics,
  `getDados()` intelligent search (OR/AND/searchLike/pagination), three type-error fixes
- **`forge-page-header`** and **`forge-tab` / `forge-tabs`** Blade components (slot +
  Livewire dual-mode)
- **Company Switcher** — horizontal tab bar in navbar, session-aware, hidden when single
  company; `forge-input` eye-toggle for password fields
- **Laravel Boost integration** (`ptah:install --boost`) — installs `laravel/boost`
  automatically; `SKILL.md` and `guidelines/core.blade.php` rewritten with full SOLID
  rules, design tokens, and post-scaffold checklist
- **Livewire 4** support (`^3.0|^4.0`); Livewire component aliases migrated from
  `ptah::` namespace to `ptah-` prefix for compatibility

### Fixed
- `forge-auth` layout `@extends` `ParseError`
- Alpine.js duplicated with Livewire 3 in forge-auth layout
- Route `[login] not defined` accessing protected routes
- Profile page blank — component/view alignment
- `seedDefaultAdmin` and `seedDemoData` check `Schema::hasTable` before running
- `installBoost` now checks `vendor/laravel/boost` path instead of exit code
  (false-positive on Windows)
- `forge-pagination` uses `\/\` instead of custom `@props`
- `relationshipsUse()` generates `// TODO:` placeholder instead of guessing import path

### Changed
- Boxicons + FontAwesome set as the official icon standard; legacy SVG inline map removed
- `ptah:install` now creates the default company and admin user automatically

---

## [1.0.0-rc.3] — 2025-10-20

### Added
- **Módulo auth** — login, logout, forgot + reset password, 2FA (TOTP + e-mail OTP),
  recovery codes, active session management
- **Módulo menu** — `config` (default, zero migrations) and `database` drivers; tree with
  accordion groups; `MenuService` with cache + Observer invalidation; management screen
  `/ptah-menu`; Boxicons/FontAwesome CSS icon support
- **Módulo company** — full company + department CRUD, `CompanyService` with session
  context, multi-company support, `DefaultCompanySeeder` (idempotent)
- **Módulo permissions** — hierarchical RBAC: roles, pages, page objects (button/field/
  section/api/report/tab/link/page), `can_create/read/update/delete` + JSON `extra`;
  `PermissionService` with Redis tag cache; `RoleService` with MASTER bypass and batch sync;
  global helpers `ptah_can()`, `ptah_is_master()`, `ptah_permissions()`; `Permission` Facade;
  `@ptahCan` / `@ptahMaster` Blade directives; `ptah.can` middleware; 5 admin screens;
  `DefaultAdminSeeder` (idempotent)
- **`ptah:module`** command — interactive module activation with migration publish + run
- **Dark mode** — full `ptah-dark` class coverage across all Forge components and module
  views; OS preference detection; `ptah:install --demo` seeds demo data
- **Rule::unique demo** and `CompanyModelTest` (factory-based unit tests)
- `forge-stat-card` component; profile photo upload (`WithFileUploads`)
- Admin dropdown in navbar; `storage:link` in `ptah:install`

### Fixed
- Multiple dark mode inconsistencies in navbar dropdown, search fields, page-list
- `forge-button` light contrast in light mode
- Company list column/wire:model issues
- Menu active-state matching exact path + sub-routes only

---

## [1.0.0-rc.2] — 2025-07-08

### Added
- **Configurable JOINs** — LEFT / INNER JOINs declared in `CrudConfig`; full filter, sort
  and export support without Eloquent relationships
- **Renderer DSL** — `badge`, `pill`, `boolean`, `money`, `link`, `image`, `truncate`
  with `colsRenderer` / `colsRendererBadges`
- **Masks** — `cpf`, `cnpj`, `phone`, `cep`, `currency`, `percent` + `colsMaskTransform`
- **12 new validations** and **8 new renderers** in `FormValidatorService`
- **`colsMetodoCustom`** multi-param support + `colsMetodoRaw`
- **Cell styling** — `colsCellStyle`, `colsCellClass`, `colsCellIcon`, `colsMinWidth`;
  icon shown in both `<th>` header and cell
- **Nested relations** — `colsRelacaoNested` with dot notation (`category.parent.name`)
- **Bulk Actions** — multi-select, bulk delete (with Eloquent event safety), bulk export,
  custom bulk actions
- **Advanced search** — multiple criteria with AND/OR logic
- **Quick date filters** — today / week / month / quarter / year toggle
- **Saved filters** — named filter sets persisted per user
- **Column visibility** — per-user show/hide with drag-and-drop reorder and resize;
  preferences persisted via `UserPreferences`
- **Drag-and-drop column reorder + resize** with persistence
- **CrudConfig modal** — full in-app CRUD configurator (columns, actions, filters, styles,
  general, permissions tabs)
- **SearchDropdown** — select2-like UX in both form modal and filter panel
- **Totalizadores** — sum/count/avg/max/min per column
- **Export** — sync and async (Job-based) export to Excel/CSV
- **Broadcast / real-time** — Echo listener configurable per model
- **Display name** — configurable via `CrudConfig`
- **`forge-tabs`** dual-mode (slot + Livewire)

### Fixed
- Searchdropdown results not showing after Livewire re-render
- Custom filter field name mapping (`colsFilterType`, `defaultOperator`, `field_relation`)
- `getRowStyle` field key mismatch + silent skip for non-existent fields
- Action rendering wrong field names (`actionIcone` / `actionCall`)
- Stale Livewire snapshot in `boot()` — reload `crudConfig` on hydration
- `BaseCrud` layout `ParseError` (form_lbl token corrupted by PowerShell)

### Changed
- S/N string flags replaced with `true`/`false` booleans across all `ColDef` fields
- Scaffold: removed create/edit/show views and full CRUD controller — BaseCrud modal
  manages all mutations; controller is now a single-method index wrapper

---

## [1.0.0-rc.1] — 2025-04-01

### Added
- **Initial package structure** — `composer.json`, `PtahServiceProvider`, `ptah:install`
- **`ptah:forge` scaffolding generator** — single command creates Model, Migration, DTO,
  `RepositoryContract`, `Repository`, `ServiceContract`, `Service`, `Controller`,
  `StoreRequest`, `UpdateRequest`, `Resource`, `CrudConfig` (DB), view index with
  `@livewire`, web route — 14 artefacts total
- **FK auto-detection** — `_id` suffix + `unsignedBigInteger` type generates
  `foreignId()->constrained()->cascadeOnDelete()` in migration and `belongsTo()` in model
- **`BaseCrud` Livewire component** — dynamic table with sort, pagination, global search,
  modal create/edit with validation, soft delete + restore, company multi-tenant filter,
  `whereHas` parent-entity pre-filter, error recovery (clears corrupted preferences),
  cache with per-model invalidation
- **26 Forge Blade components** (`<x-forge-*>`) — layout dashboard, layout auth, sidebar
  with collapse/expand, navbar, button, input, select, modal, alert, badge, table,
  pagination, stat-card, and more — all Tailwind v4 + Alpine.js 3, dark mode ready
- **Design tokens** — `primary` `#5b21b6`, `success` `#10b981`, `danger` `#ef4444`,
  `warn` `#f59e0b` as CSS custom properties
- **`stubs/ptah/`** — publishable stubs for all generated artefacts
- **`config/ptah.php`** — full configuration reference
- **`phpunit.xml`** with Orchestra Testbench + SQLite `:memory:` setup
- **`docs/`** — `BaseCrud.md` (1 500+ lines), `AI_Guide.md`, `Modules.md`,
  `Company.md`, `Permissions.md`
- **`SKILL.md`** for Laravel Boost — SOLID layer rules, design tokens, scaffolding guide,
  BaseCrud JSON reference, Livewire input conventions
- **`ptah:install`** — publishes config + stubs + migrations, runs migrate, optionally
  seeds demo data (`--demo`), installs Boost (`--boost`)

---

[Unreleased]: https://github.com/jonytonet/ptah/compare/v1.28.0...HEAD
[1.28.0]: https://github.com/jonytonet/ptah/compare/v1.27.0...v1.28.0
[1.27.0]: https://github.com/jonytonet/ptah/compare/v1.26.0...v1.27.0
[1.26.0]: https://github.com/jonytonet/ptah/compare/v1.25.0...v1.26.0
[1.25.0]: https://github.com/jonytonet/ptah/compare/v1.24.0...v1.25.0
[1.24.0]: https://github.com/jonytonet/ptah/compare/v1.23.0...v1.24.0
[1.23.0]: https://github.com/jonytonet/ptah/compare/v1.22.0...v1.23.0
[1.22.0]: https://github.com/jonytonet/ptah/compare/v1.21.0...v1.22.0
[1.21.0]: https://github.com/jonytonet/ptah/compare/v1.20.0...v1.21.0
[1.20.0]: https://github.com/jonytonet/ptah/compare/v1.19.0...v1.20.0
[1.19.0]: https://github.com/jonytonet/ptah/compare/v1.18.0...v1.19.0
[1.18.0]: https://github.com/jonytonet/ptah/compare/v1.17.0...v1.18.0
[1.17.0]: https://github.com/jonytonet/ptah/compare/v1.16.0...v1.17.0
[1.16.0]: https://github.com/jonytonet/ptah/compare/v1.15.2...v1.16.0
[1.15.2]: https://github.com/jonytonet/ptah/compare/v1.15.1...v1.15.2
[1.15.1]: https://github.com/jonytonet/ptah/compare/v1.15.0...v1.15.1
[1.15.0]: https://github.com/jonytonet/ptah/compare/v1.13.2...v1.15.0
[1.13.2]: https://github.com/jonytonet/ptah/compare/v1.13.1...v1.13.2
[1.13.1]: https://github.com/jonytonet/ptah/compare/v1.13.0...v1.13.1
[1.13.0]: https://github.com/jonytonet/ptah/compare/v1.12.0...v1.13.0
[1.12.0]: https://github.com/jonytonet/ptah/compare/v1.11.2...v1.12.0
[1.11.2]: https://github.com/jonytonet/ptah/compare/v1.11.1...v1.11.2
[1.11.1]: https://github.com/jonytonet/ptah/compare/v1.11.0...v1.11.1
[1.11.0]: https://github.com/jonytonet/ptah/compare/v1.10.1...v1.11.0
[1.10.1]: https://github.com/jonytonet/ptah/compare/v1.10.0...v1.10.1
[1.10.0]: https://github.com/jonytonet/ptah/compare/v1.9.1...v1.10.0
[1.9.1]: https://github.com/jonytonet/ptah/compare/v1.9.0...v1.9.1
[1.9.0]: https://github.com/jonytonet/ptah/compare/v1.8.0...v1.9.0
[1.8.0]: https://github.com/jonytonet/ptah/compare/v1.7.0...v1.8.0
[1.7.0]: https://github.com/jonytonet/ptah/compare/v1.6.0...v1.7.0
[1.6.0]: https://github.com/jonytonet/ptah/compare/v1.5.0...v1.6.0
[1.5.0]: https://github.com/jonytonet/ptah/compare/v1.4.1...v1.5.0
[1.4.1]: https://github.com/jonytonet/ptah/compare/v1.4.0...v1.4.1
[1.4.0]: https://github.com/jonytonet/ptah/compare/v1.3.0...v1.4.0
[1.3.0]: https://github.com/jonytonet/ptah/compare/v1.2.1...v1.3.0
[1.2.1]: https://github.com/jonytonet/ptah/compare/v1.2.0...v1.2.1
[1.2.0]: https://github.com/jonytonet/ptah/compare/v1.1.1...v1.2.0
[1.1.1]: https://github.com/jonytonet/ptah/compare/v1.1.0...v1.1.1
[1.1.0]: https://github.com/jonytonet/ptah/compare/v1.0.2...v1.1.0
[1.0.2]: https://github.com/jonytonet/ptah/compare/v1.0.1...v1.0.2
[1.0.1]: https://github.com/jonytonet/ptah/compare/v1.0.0...v1.0.1
[1.0.0]: https://github.com/jonytonet/ptah/releases/tag/v1.0.0
