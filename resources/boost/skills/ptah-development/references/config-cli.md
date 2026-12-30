# ptah:config — less common options — reference

Loaded on demand, not with the skill. Read this when the task configures a
join, screen permissions or a custom bulk action.

## --join

Format: `type:table:first=second[:distinct][:select=col,col as alias]` (`JoinParser`) — `type` is `left` or `inner`. Stored as `{type, table, first, second, distinct, select: [{column, alias}]}`. Any other `key=value` (e.g. `where=`) is **refused**: a JOIN has no WHERE of its own.

**Example:** `left:suppliers:products.supplier_id=suppliers.id:select=suppliers.name as supplier_name`

## --permission

Format: `key=value`, repeatable. `create`, `edit`, `delete`, `restore`, `export`, `import`, `history`, `attachments` take a **Gate name** (string, checked with `can()`); to turn an action off use `showCreateButton=false`, `showEditButton=false`, `showDeleteButton=false` or `showTrashButton=false` — never a boolean in `create|edit|delete`. `permissionIdentifier=<key>` is the screen's permission. With the default driver (`ptah.permissions.driver = ptah`) it is the ACL key of the Permissions module and gates nothing while `PTAH_MODULE_PERMISSIONS` is off; with `driver = gate` (1.56.0 — Spatie, Bouncer, policies) it is checked as the Gate abilities `<key>.read/create/update/delete` (pattern in `ptah.permissions.gate_ability`), and a column's `colsPermission` is a Gate ability too (see [Permissions.md](../../../../../docs/Permissions.md)).

**Example:** `--permission="edit=products.update" --permission="showDeleteButton=false"`

## Custom bulk actions

`bulkActions` entries (`{label, action, method}`) with `"method": "Class@key"`: the class MUST implement `Ptah\Contracts\BulkActionHandler` (`handleBulkAction(array $ids, string $model, string $key): void`); the part after `@` is only a key handed to it, never a method name ptah calls. Without the interface the action does not run (`ptah:config:doctor` reports it). Since 1.55.0 the selection bar draws one button per action; optional `permission` (a Gate ability — without it the action needs the edit permission), `confirm` (true or the text) and `icon`. The row checkboxes appear when the user may delete or run any bulk action.

## Since 1.72

- `repeater=product=Product,required;qty=Quantity,number`: lines in one JSON column.
- `pivot=`, `pivot_foreign=`, `pivot_related=`: many-to-many.
- `relation_link=clients`: the relation links to `/clients?f[id]=<key>`.
- `--tab="late:label=Late:color=danger:where=due_date < {today}"`: a tab with its count.
- `--chart="status:type=breakdown:label=By status:group_by=status"` or `--chart="month:type=trend:aggregate=sum:field=total:format=money:date_field=issued_at:group=month:days=365"`: a chart over the listing (since 1.75.1); a click on a bar filters it. `style=line` or `area` (trend) and `style=donut` (breakdown, count or sum) draw it another way. `group_by` also takes `relation.column` of a belongsTo.
- `--set="compare.enabled=true"`: compare the selected rows.
- `.env`: `PTAH_GLOBAL_SEARCH` (Ctrl+K; a screen opts in with `CrudScreen::register(...)->globalSearch()`), `PTAH_IMPERSONATION` (enter as another user; the middleware `ptah.own-account` locks a sensitive page), `PTAH_CRUD_CONFLICT_CHECK` (on by default: two people on the same record do not erase each other's changes).
