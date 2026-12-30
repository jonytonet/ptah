<div align="center">
  <img src="docs/logo.png" alt="Ptah — Enterprise Structure. Startup Speed." width="420" />

  <h3>Enterprise Structure. Startup Speed.</h3>

  <p>
    Generate your system's entire structure in minutes — you focus only on the business logic.<br>
    Built for AI agents: the architecture comes ready, so the agent spends a fraction of the tokens.
  </p>

  <p><a href="https://jonytonet.github.io/ptah/"><strong>Website</strong></a>: screenshots, comparisons and the PHP, Rust and Go versions</p>
</div>

[![PHP Version](https://img.shields.io/badge/PHP-8.2%2B-blue)](https://php.net)
[![Laravel Version](https://img.shields.io/badge/Laravel-11%20%7C%2012%20%7C%2013-red)](https://laravel.com)
[![Livewire Version](https://img.shields.io/badge/Livewire-4-blueviolet.svg)](https://livewire.laravel.com)
[![Tailwind CSS](https://img.shields.io/badge/Tailwind-v4-06b6d4)](https://tailwindcss.com)
[![License: MIT](https://img.shields.io/badge/License-MIT-yellow.svg)](LICENSE)

---

## What is Ptah?

**Ptah** is a Laravel package that combines SOLID scaffolding, ready-made visual components and a dynamic CRUD system in a single installation. With one command you generate the entire structure of an entity — model, migration, DTO, repository, service, controller, requests, resource, Livewire view and routes — ready to use from the very first `php artisan serve`.

| Pillar | What it delivers |
|---|---|
| **Ptah Forge** | 31 Blade components (`<x-forge-*>`) with Tailwind v4 + Alpine.js — layout, sidebar, navbar, modal, table, forms and much more |
| **ptah:forge** | SOLID scaffolding generator: an entire entity in seconds, with layered architecture and customisable stubs |
| **BaseCrud** | Fully generated Livewire screen — filters, create/edit modal, soft delete, export, rows grouped under headers with subtotals ([grouping](docs/BaseCrud.md#grouping-rows-in-the-table)) and per-user preferences, all configurable via the database |
| **Stacks** | The same screens in **Livewire** (default), **React** or **Vue** — chosen at install, over one engine: a screen configured once works in all three ([Stacks](docs/Stacks.md)) |

---

> **In a hurry?** Follow the **[Quick Start →](docs/QuickStart.md)** — one entity, SQLite, working CRUD in 5 minutes.

## ⚡ The full structure in minutes — far fewer tokens with AI

> **What Ptah generates in minutes:** the complete, layered structure of every entity (model, migration, DTO, repository, service, controller, requests, resource, Livewire screen and routes), plus auth, RBAC and a dynamic menu. **What stays with you:** the specific business logic and a short post-scaffold review (see [Known Limitations](docs/KnownLimitations.md)).
>
> **Why this saves tokens:** with **ptah + AI** (GitHub Copilot, Claude, Cursor) the agent doesn't waste tokens generating dozens of boilerplate files and re-deciding the architecture on every entity — that's already delivered, consistently. The agent spends its budget only on your differentiator. Fewer tokens, fewer files to review, and an architecture that doesn't drift between entities.

### Example: IT Helpdesk — full CRUD structure in ~3 minutes

#### Step 0 — Check system requirements

Before you start, confirm your environment meets the minimum versions:

```bash
php -v        # Required: PHP 8.2+
composer -V   # Required: Composer 2+
node -v       # Required: Node.js 18+
npm -v        # Required: npm 9+
```

Expected output (example):
```
PHP 8.2.x ...
Composer version 2.x.x ...
v20.x.x
10.x.x
```

> If any version is below the minimum, update it before proceeding. See the [full requirements →](docs/InstallationGuide.md#prerequisites) for database and extension requirements.

---

#### Step 1 — Create the Laravel project

```bash
composer create-project laravel/laravel ptah-app
cd ptah-app
```

---

#### Step 2 — Install Ptah

Choose **one** of the two options below:

**Option A — From Packagist (stable — recommended):**

```bash
composer require jonytonet/ptah
```

**Option B — From GitHub (latest dev version):**

Add the VCS repository to your `composer.json` before requiring the package:

```json
{
    "repositories": [
        {
            "type": "vcs",
            "url": "https://github.com/jonytonet/ptah"
        }
    ],
    "minimum-stability": "dev",
    "prefer-stable": true
}
```

Then run:

```bash
composer require jonytonet/ptah:dev-main
```

**Both options — finish the installation:**

```bash
php artisan ptah:install
```

Copy the admin password at the end of the output: it is displayed only once.

---

#### Step 3 — Configure your database

Edit `.env` to point to your database of choice before running migrations.

**SQLite** *(quick start)*:
```env
DB_CONNECTION=sqlite
```
```bash
touch database/database.sqlite
```

**MySQL**:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=ptah_app
DB_USERNAME=root
DB_PASSWORD=your_password
```

**PostgreSQL**:
```env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=ptah_app
DB_USERNAME=postgres
DB_PASSWORD=your_password
```

> See the [full database guide →](docs/InstallationGuide.md#step-3--configure-the-environment) for more options.

---

#### Step 4 — Enable the required modules

```bash
php artisan ptah:module auth
php artisan ptah:module permissions
php artisan ptah:module menu
```

---

#### Step 5 — Generate the 3 system entities

**Category:**
```bash
php artisan ptah:forge Category --fields="name:string,color:string:nullable,description:text:nullable"
```

**Agent:**
```bash
php artisan ptah:forge Agent --fields="name:string,email:string,department_id:unsignedBigInteger:nullable"
```

**Ticket:**
```bash
php artisan ptah:forge Ticket --fields="title:string,description:text,status:string,priority:string,category_id:unsignedBigInteger,agent_id:unsignedBigInteger:nullable,resolved_at:datetime:nullable"
```

---

#### Step 6 — Run migrations, sync menu and serve

```bash
php artisan migrate
php artisan ptah:menu-sync
php artisan serve
```

**What you get at the end (the structure):**

- ✅ Login with session protection and 2FA
- ✅ Full CRUD for Categories, Agents and Tickets — table, filters, modal, soft delete, export
- ✅ Role-based access control (MASTER + custom roles)
- ✅ Enter as another user, with a reason, a way back, and both people on record
- ✅ Dynamic sidebar menu
- ✅ SOLID architecture: Controller → Service → Repository → DTO
- ✅ Generated validations, Resources and RESTful routes
- ✅ 14 artefacts created per entity, zero manual boilerplate

**What's still yours to do** (the actual application): wire up relationships left as TODOs, review the generated validation rules, and add the business logic — ticket escalation, priority notifications, integrations. Then the usual road to production: tests, security review and deploy. See the [post-scaffold checklist](docs/KnownLimitations.md).

**Why AI loves this:** instead of generating hundreds of files — thousands of tokens, with architectural drift between entities — the agent runs the commands above and spends its token budget only on your differentiator. Ptah handles the structure; AI handles the business logic.

---

## 🚀 Installation

### From Packagist (stable — recommended)

```bash
# 1. Install the package
composer require jonytonet/ptah

# 2. Run the installer
php artisan ptah:install

# 3. (Optional) Install Laravel Boost for AI agent integration
php artisan ptah:install --boost
```

### Choose your stack (since 1.59.0)

```bash
php artisan ptah:install                 # Livewire (default)
php artisan ptah:install --stack=react   # React 19
php artisan ptah:install --stack=vue     # Vue 3
```

The back end is the same in the three — models, services, screen configs,
permissions, hooks. React and Vue draw the screens over the
[headless CRUD API](docs/HeadlessApi.md), which runs the very engine of the
Livewire screen, so nothing is lost: filters, views (table, cards, kanban,
calendar), master/detail, import/export, attachments, history, the visual
config editor, the administration screens, realtime and single-page
navigation. `ptah:forge` generates each entity's screen for the stack you
chose, and you can switch later by running the installer with the other
`--stack`. See **[Stacks →](docs/Stacks.md)**.

### What each screen can do without code

Set in the config of the screen (visual editor, `ptah:config`, or JSON), the same in the three stacks:

- **Fields:** formatted text (`richtext`), a list of lines inside a record (`repeater`), and several related
  records (`manytomany`), next to the usual text, date, money, options, and searchable relations.
- **Listing:** charts that count the records of the listing and filter it with a click, tabs with a count
  ("Open 12, Late 3"), relations that link to their record, records compared
  side by side, filters, groups with subtotals, and Excel and PDF exports.
- **Work in a team:** when two people edit the same record, both changes are kept, and the form asks when they
  changed the same field.
- **Search everything:** Ctrl+K finds the screens of the menu and the records of the screens that opt in
  (`PTAH_GLOBAL_SEARCH=true`).

See **[BaseCrud →](docs/BaseCrud.md)**.

### Tailwind or Bootstrap

```bash
php artisan ptah:install                  # Tailwind (default) — wires your app.css
php artisan ptah:install --css=bootstrap  # Bootstrap 5.3 — no Tailwind in your project
```

With `--css=bootstrap` ptah ships its own pre-compiled stylesheet
(`public/vendor/ptah/ptah.css`), isolated from your Bootstrap: ptah's screens
keep their look, your Bootstrap markup keeps its meaning — even next to them.
A BaseCrud can also live in your own Bootstrap layout (`<x-ptah-assets />` in
the `<head>`) and follows your theme there. See **[CSS →](docs/Css.md)**.

### From GitHub (latest dev version)

Add to your `composer.json` before requiring:

```json
{
    "repositories": [
        {
            "type": "vcs",
            "url": "https://github.com/jonytonet/ptah"
        }
    ],
    "minimum-stability": "dev",
    "prefer-stable": true
}
```

Then:

```bash
composer require jonytonet/ptah:dev-main
php artisan ptah:install
```

> See the **[full installation guide →](docs/InstallationGuide.md)** for database setup, optional modules and troubleshooting.

---

## 🧩 Optional modules

Enable only what you need. Each module updates `.env` and runs its own migrations.

| Module | Command | What it enables |
|---|---|---|
| **auth** | `php artisan ptah:module auth` | Login, logout, password recovery, 2FA (TOTP + email), profile, active sessions |
| **menu** | `php artisan ptah:module menu` | Dynamic sidebar menu via database with cache, accordion groups |
| **company** | `php artisan ptah:module company` | Company and department management, company switcher, multi-tenant support |
| **permissions** | `php artisan ptah:module permissions` | Full RBAC — roles, pages, objects, middleware, Blade directives, audit log. Optional for screens: with `PTAH_PERMISSION_DRIVER=gate`, BaseCrud uses Laravel's Gate (Spatie, policies) instead |
| **api** | `php artisan ptah:module api` | REST API with Swagger/OpenAPI via `darkaonline/l5-swagger`, standardised `BaseResponse` |
| **ai_agent** | `php artisan ptah:module ai_agent` | Floating AI chat widget (JivoChat-style) + provider config admin — powered by `prism-php/prism` |

```bash
# Check current state of all modules
php artisan ptah:module --list
```

---

## 🤖 Ptah + AI

Ptah is designed to work with AI agents. When installed with `--boost`, the package automatically registers its guidelines in the configured agents (GitHub Copilot, Claude, Cursor, Gemini, etc.), giving the agent deep knowledge of Ptah conventions, commands and architecture.

**Why this matters:**

- **Without Ptah:** AI needs to generate model + migration + repository + service + controller + requests + resource + view + routes for each entity — dozens of files, thousands of tokens, high risk of inconsistency
- **With Ptah:** AI runs `ptah:forge MyEntity --fields="..."`, the structure is ready, and it spends its tokens only on the business logic — fewer tokens, architecture guaranteed by the package

> For prompts, templates and AI workflow, see the **[AI Guide →](docs/AI_Guide.md)**.
> Agents reading this repo (or `vendor/jonytonet/ptah`) should start at
> **[AGENTS.md](AGENTS.md)** — a one-page router that says which document
> answers which question, and the two rules that prevent the most wasted work:
> *configure before you code* and *every color through a token*.

---

## 📟 Commands

| Command | Description |
|---|---|
| `php artisan ptah:install` | Installs the package (config, stubs, migrations, default data). Flags: `--stack=livewire\|react\|vue`, `--demo`, `--boost`, `--force`, `--skip-npm` |
| `php artisan ptah:forge {Entity}` | **Generates the complete structure for an entity** ⭐ |
| `php artisan ptah:config {Model}` | Configures a BaseCrud screen (columns/filters/actions/styles) via CLI. Accepts the FQCN or the runtime key |
| `php artisan ptah:config:doctor` | Audits all CRUD configs — orphan keys, malformed configs, empty screens, route ambiguity (`--fix` rewrites non-canonical model keys and migrates legacy shapes) |
| `php artisan ptah:config:relabel` | Re-humanises column labels generated before the scaffold's label humaniser existed (`--dry-run`, `--all`) |
| `php artisan ptah:config:export-all` / `import-all` | Version the whole config set to a git-friendly directory and rebuild it (seeding) |
| `php artisan ptah:permission:sync` | Registers the RBAC objects derived from existing CRUD configs; `--role`/`--grant` binds a role in the same step |
| `php artisan ptah:permission:why` | Explains why `ptah_can()` grants or denies access for a given user + object key |
| `php artisan ptah:audit-prune` | Deletes `ptah_permission_audits` rows older than the retention window (destructive — `--days`) |
| `php artisan ptah:export-prune` | Deletes stale async export files and records (expired + orphaned) |
| `php artisan ptah:notification-prune` | Deletes read or dismissed notifications older than the retention window (destructive — `--days`, `--dry-run`) |
| `php artisan ptah:module {module}` | Enables an optional module |
| `php artisan ptah:module --list` | Lists modules and their states |
| `php artisan ptah:menu-sync` | Syncs the sidebar menu from the MenuRegistry |
| `php artisan ptah:hooks {Name}` | Scaffolds a lifecycle-hooks class (e.g. `ProductHooks`, optional subfolder) in `app/CrudHooks` |

**Agent tools** — one call instead of reading files ([Agent Tools](docs/AgentTools.md)). With Laravel Boost they are also MCP tools (`ptah-map`, `ptah-screen`, `ptah-check`, `ptah-why-empty`…):

| Command | Description |
|---|---|
| `php artisan ptah:docs {topic}` | Option reference for `ptah:config` (column, filter, style, action, join, mask), from the parser itself |
| `php artisan ptah:map` | Compact project map: entities, fields, relations, screens, menu, pending TODOs (`--write` → `.ptah/map.md`) |
| `php artisan ptah:screen {model}` | One screen in ~20 lines: columns, filters, actions, styles, hooks, permission |
| `php artisan ptah:why-empty {model} --as={id}` | Why a screen lists no rows for a user: row count after each layer, final SQL |
| `php artisan ptah:check` | Renders every configured screen and checks its config against model and table (`--write` round-trip, rolled back) |
| `php artisan ptah:field {Entity} add {field}` | Adds a field everywhere: migration, `$fillable`/`$casts`, rules, DTO, crud config |
| `php artisan ptah:blueprint {spec.json}` | A whole module from one spec: forge in FK order, migrate, config, menu, permissions, seed |
| `php artisan ptah:last-error` | The last log error, compact: exception, SQL, application frames only |
| `php artisan ptah:upgrade-check` | After updating ptah: what this project must do (config keys, published views/stubs, FK, migrations) |
| `php artisan ptah:spa-audit` | Before turning `PTAH_SPA_NAVIGATION` on: what in this project's views and scripts assumes a document load |

> Full reference for every command and every flag: **[Commands.md](docs/Commands.md)**.
> Swagger/OpenAPI docs are generated via `ptah:forge --api` (or `ptah:module api`) followed
> by `php artisan l5-swagger:generate`. (`ptah:docs` is the option reference above, not Swagger.)

---

## 🎨 Theming & customizing views

**Brand colors — set once, everything follows.** Define your palette in
`config/ptah.php` (or via `.env`) and the whole UI — BaseCrud, Forge components,
modules — picks it up. No view publishing, survives `composer update`:

```php
// config/ptah.php
'theme' => [
    'colors' => [
        'primary' => env('PTAH_COLOR_PRIMARY', '#5b21b6'),
        'success' => env('PTAH_COLOR_SUCCESS', '#10b981'),
        'danger'  => env('PTAH_COLOR_DANGER',  '#ef4444'),
        'warn'    => env('PTAH_COLOR_WARN',     '#f59e0b'),
        'dark'    => env('PTAH_COLOR_DARK',     '#1e293b'),
    ],
],
```

```dotenv
# .env — rebrand without touching code
PTAH_COLOR_PRIMARY=#0d9488
```

Ptah injects these as CSS variables (`--color-primary`, `--ptah-primary`, …) in the
layout `<head>`; every tint, focus ring and hover is derived from them via
`color-mix()`. Accepts any CSS color (hex, rgb, hsl, oklch).

**Per-user Appearance.** Every authenticated user can also pick their own combination of
**6 independent axes** — light tone, dark tone, accent color, font color, density and
font size — from a 6th tab at `/profile`, persisted server-side and applied on `<html>`
with no flash. See
[Configuration.md — Per-user Appearance](docs/Configuration.md#per-user-appearance-profile--6th-tab).

**Building your own screens on the theme.** Anything you build yourself follows
all 6 axes automatically **if** every color resolves through a token — `<x-forge-*>`
props, `bg-primary`-style semantic classes, or `var(--ptah-*)`. Fixed-palette
classes (`bg-white`, `bg-slate-*`, `dark:` variants) produce elements that stay
white when a user switches the light tone to *papel*. The full token contract,
the conversion table for existing screens, and a troubleshooting recipe live in
**[CustomScreens.md](docs/CustomScreens.md)**.

**Customizing views — publish only what you edit.** Most customization is done
through the CrudConfig modal (database-driven), so you rarely need to touch a Blade
file. If you do, ⚠️ **publishing a view means you own it** — Laravel will prefer your
copy and `composer update` will never refresh it again. Publish the **smallest** slice:

```bash
php artisan vendor:publish --tag=ptah-views-components   # just the <x-forge-*>
php artisan vendor:publish --tag=ptah-views-base-crud    # just the BaseCrud screen
php artisan vendor:publish --tag=ptah-views-auth         # just the auth pages
php artisan vendor:publish --tag=ptah-views-ai           # just the AI widget
# (ptah-views still publishes ALL 60+ views — avoid it unless you really mean to)
```

To keep the UI always up to date, keep `resources/views/vendor/ptah/` empty.

---

## 📚 Documentation

| Document | Contents |
|---|---|
| **[Quick Start](docs/QuickStart.md)** | Your first CRUD in 5 minutes — one entity, SQLite, zero decisions |
| **[Installation Guide](docs/InstallationGuide.md)** | Step-by-step guide with real terminal output — Laravel 11/12/13, all modules and Boost |
| **[Stacks](docs/Stacks.md)** | Livewire, React or Vue — installing each, the generated screens, `<PtahCrud>` and the other components, single-page navigation, realtime, what differs between them |
| **[Headless API](docs/HeadlessApi.md)** | The BaseCrud over JSON (`ptah/api/crud/{screen}`) — the engine behind the React and Vue stacks, usable from any client |
| **[BaseCrud](docs/BaseCrud.md)** | Complete reference — column schema, types, filters, renderers, export, preferences and UI configuration |
| **[Configuration](docs/Configuration.md)** | Every `config/ptah.php` key, the CRUD JSON config shape and the per-user Appearance system |
| **[Commands](docs/Commands.md)** | Every `artisan ptah:*` command, every flag and the full `ptah:config` CLI syntax |
| **[Modules](docs/Modules.md)** | Detailed documentation for Auth, Menu, Company, Permissions and API modules |
| **[Company](docs/Company.md)** | Company module — companies, departments, company switcher and multi-company |
| **[Permissions](docs/Permissions.md)** | Permissions module — RBAC, roles, middleware, helpers, Blade directives and audit log |
| **[Notifications](docs/Notifications.md)** | Notification centre — the 3-state navbar slot, opt-in table, service, audiences, dedupe, config-driven per-CRUD rules, optional Reverb/Echo realtime and the bell |
| **[SearchDropdown](docs/SearchDropdown.md)** | Async search-select column/filter type — model mode, service mode, relation labels, cascading |
| **[Validation System](docs/Validation-System.md)** | `ConfigSchemaValidator` / `JsonSchemaBuilder` — how CRUD configs are validated and the JSON Schema they generate |
| **[Base Layer](docs/BaseLayer.md)** | BaseDTO, BaseRepository, BaseService — all methods, signatures, examples and REST API query parameters |
| **[Custom Screens](docs/CustomScreens.md)** | Building your own screens outside BaseCrud — design tokens, the 6 appearance axes, the `<x-forge-*>` catalog and common pitfalls (pt-BR) |
| **[Agent Tools](docs/AgentTools.md)** | `ptah:map`, `ptah:check`, `ptah:field`, `ptah:blueprint`, `ptah:last-error`, `ptah:upgrade-check`, `ptah:docs`, `ptah:forge --factory` — commands that replace reading files |
| **[Dashboard](docs/Dashboard.md)** | Dashboard widgets (stat, trend, latest) from any model, per company and permission |
| **[Settings](docs/Settings.md)** | System settings declared in code, edited at /ptah-settings, read with `ptah_setting()` |
| **[AI Guide](docs/AI_Guide.md)** | AI agent integration — prompts, templates and workflow with Copilot, Claude and Cursor |
| **[AI Agent module](docs/AiAgent.md)** | The optional in-app AI chat widget module — providers, tools, rate limits and token budget |
| **[Known Limitations](docs/KnownLimitations.md)** | Developer checklist — decimal precision, FK constraints, composite indexes, post-forge responsibilities |
| **[Testing](docs/Testing.md)** | How to run the standard suite and the browser (Dusk) suite — setup, gotchas, coverage (pt-BR) |
| **[Roadmap](docs/Roadmap.md)** | The road to 2.0 (stable public API) and the plugin ecosystem planned after it |

---

## 📋 Requirements

| Requirement | Minimum version |
|---|---|
| PHP | 8.2 |
| Laravel | 11, 12 or 13 |
| Node.js + npm | 18+ |
| Livewire | v4 (included as dependency) |

---

## 📄 License

Open source under the [MIT License](LICENSE).

---

<div align="center">
  <p>Made by <a href="https://github.com/jonytonet">jonytonet</a></p>
  <p><em>Ptah — Enterprise Structure. Startup Speed.</em></p>
</div>
