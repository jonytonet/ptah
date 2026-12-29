# SearchDropdown — Complete Documentation

Ptah offers **two flavours** of SearchDropdown:

| Flavour | When to use |
|---|---|
| [Standalone component](#standalone-component) | In any view, outside BaseCrud |
| [Inline in BaseCrud](#inline-in-basecrud) | Form field or filter managed by BaseCrud |

---

## Table of Contents

1. [Standalone Component](#standalone-component)
   - [Available props](#available-props)
   - [Return event](#return-event)
   - [Via direct model](#via-direct-model)
   - [Via custom service](#via-custom-service-standalone)
   - [Format masks](#format-masks)
   - [Multiple labels](#multiple-labels)
   - [SearchDropdownDTO](#searchdropdowndto)
2. [Inline in BaseCrud](#inline-in-basecrud)
   - [Configuration keys](#basecrud-inline-widget-configuration-surface)
   - [Via model](#via-model)
   - [Via custom service](#via-custom-service-basecrud)
   - [Filter in the side panel](#filter-in-the-side-panel)
   - [Internal flow](#internal-flow)
   - [Internal state (properties)](#internal-state-properties)
3. [Service return contract](#service-return-contract)
4. [Full examples](#full-examples)

---

## Standalone Component

The `ptah-search-dropdown` component is an independent Livewire component that can be used **anywhere in the project** — dashboards, custom forms, sidebars, etc.

```blade
@livewire('ptah-search-dropdown', [
    'model'   => 'Product',
    'label'   => 'name',
    'listens' => 'onProductSelected',
])
```

### Available props

#### Field configuration

| Prop | Type | Default | Description |
|---|---|---|---|
| `model` | `string` | `''` | Model name (e.g. `Product`) or sub-directory (`Purchase/Order`) |
| `value` | `string` | `'id'` | Column whose value is returned in the event |
| `label` | `string` | `'name'` | Column displayed as the main label. In model-mode, accepts dot-notation for a relation column (e.g. `user.name`, or nested `a.b.name`) — see [note below](#via-direct-model) |
| `labelTwo` | `string\|null` | `null` | Column displayed as the second label. Same dot-notation support as `label` |
| `labelThree` | `string\|null` | `null` | Column displayed as the third label. Same dot-notation support as `label` |
| `arraySearch` | `array` | `[]` | Extra columns included in the LIKE besides `label`/`labelTwo`/`labelThree`/`value` (which are always searched) |

#### Data and filters

| Prop | Type | Default | Description |
|---|---|---|---|
| `dataFilter` | `array` | `[]` | Extra WHERE filters: `[['col', 'op', 'val']]` or `['col' => 'val']` |
| `limit` | `int` | `10` | Limit of returned results |
| `orderByRaw` | `string` | `'id asc'` | Raw ORDER BY clause |

#### Custom service

| Prop | Type | Default | Description |
|---|---|---|---|
| `useService` | `string\|null` | `null` | Name of the method in the service to call. When set, uses service instead of direct model |

#### UI

| Prop | Type | Default | Description |
|---|---|---|---|
| `key` | `string` | `''` | Unique component key for `wire:key` |
| `placeholder` | `string` | `'Select'` | Input placeholder text |
| `startList` | `string` | `'bottom'` | List position: `'top'` or `'bottom'` |
| `initWithData` | `bool` | `true` | If `true`, loads items without needing to type |

#### Event

| Prop | Type | Default | Description |
|---|---|---|---|
| `listens` | `string` | `'searchDropdownResult'` | Name of the Livewire 4 event dispatched when an item is selected |
| `coringa` | `string` | `''` | Extra value passed in the event payload (useful to identify which SD fired) |

#### Masks

| Prop | Type | Default | Description |
|---|---|---|---|
| `maskOne` | `string` | `'defaultMask'` | Mask applied to `label` |
| `maskTwo` | `string` | `'defaultMask'` | Mask applied to `labelTwo` |
| `maskThree` | `string` | `'defaultMask'` | Mask applied to `labelThree` |

---

### Return event

When the user selects an item, the component dispatches:

```php
$this->dispatch($this->listens, [
    'useService' => $this->useService,   // string|null
    'value'      => $value,              // valor da coluna $value (normalmente o id)
    'label'      => $label,              // label principal do item (sem máscara; aceita dot-notation)
    'searchTerm' => $value . ' - ' . $label, // texto exibido no input após seleção
    'coringa'    => $this->coringa,      // valor extra configurado no componente
]);
```

Clearing the selection dispatches the same event with `value`, `label` and `searchTerm` all `''`.

To capture in the parent component:

```php
use Livewire\Attributes\On;

#[On('onProductSelected')]
public function onProductSelected(array $data): void
{
    $this->productId   = $data['value'];
    $this->productName = $data['label'];
}
```

Or in JavaScript/Alpine:

```js
window.addEventListener('onProductSelected', (event) => {
    console.log(event.detail[0]); // { value, label, searchTerm, coringa, useService }
});
```

---

### Via direct model

The default mode. The component queries `App\Models\{model}`, splitting the typed term into words and applying `LIKE %word%` on `label`, `labelTwo`, `labelThree`, `value` and every `arraySearch` column: all words must appear in the same column, and any column may satisfy the match:

```blade
@livewire('ptah-search-dropdown', [
    'model'    => 'BusinessPartner',
    'value'    => 'id',
    'label'    => 'name',
    'listens'  => 'onPartnerSelected',
    'limit'    => 20,
    'orderByRaw' => 'name ASC',
])
```

**Sub-directory:**

```blade
@livewire('ptah-search-dropdown', [
    'model'   => 'Purchase/Supplier',  // → App\Models\Purchase\Supplier
    'label'   => 'trade_name',
    'listens' => 'onSupplierSelected',
])
```

**With extra filter (e.g. active only):**

```blade
@livewire('ptah-search-dropdown', [
    'model'      => 'Product',
    'label'      => 'name',
    'listens'    => 'onProductSelected',
    'dataFilter' => [['status', '=', 'active']],
])
```

#### Relation label (`label`/`labelTwo`/`labelThree` with dot-notation)

In model-mode, `label`, `labelTwo` and `labelThree` may each point to a column on a related model instead of a column on `model` itself:

```blade
@livewire('ptah-search-dropdown', [
    'model'   => 'Purchase/Order',
    'label'   => 'supplier.trade_name',
    'listens' => 'onOrderSelected',
])
```

Here `model` is queried as usual, but the label comes from the `supplier` relation's `trade_name` column:

- **Label** is resolved with `data_get($model, 'supplier.trade_name')` against the **Eloquent model instance** (before it is converted to an array) — so use the real relation **method name** exactly as declared on the model (camelCase, e.g. `supplierCompany`, not `supplier_company`), and any depth is supported (`a.b.name`). Resolving from the model — rather than from the array `toArray()` produces — matters because Eloquent snake-cases relation keys when converting to an array (`user->userAddress` becomes the `user_address` key); reading a camelCase path back from that array would silently return an empty label.
- **Search** is applied via `orWhereHas('supplier', fn ($q) => $q->where('trade_name', 'LIKE', '%word%'))` — the same word-split `LIKE` filter used on the plain-column path, just scoped inside the relation instead of applied directly on `model`. This part already uses the relation's real method name, so it works regardless of the label-resolution detail above.
- **Eager loading** (`with('supplier')`) is applied automatically to avoid N+1 queries, and the base `select()` column restriction is skipped so the underlying FK column survives.

> **Ordering caveat:** `orderByRaw` does **not** order by a relation column — the standalone component always applies it as-is (default `'id asc'`), independently of `label`. There is no automatic fallback here (unlike the inline BaseCrud dropdown): if you pass a relation path in `orderByRaw`, the query will fail. Order by a column on the base `model`, or switch to [service-mode](#via-custom-service-standalone) where you control the query (JOIN, `orderBy`, etc.) directly in your Repository/Service.

---

### Via custom service (standalone)

When the search logic is more complex (JOINs, scopes, multi-tenant, business rules), use the **Interface → Repository → Service** architecture, which correctly separates responsibilities:

- **Repository** — the only layer that queries the database;
- **Service** — receives the Repository via injection, calls the query and processes/transforms the data;
- **SearchDropdown** — calls the Service via `useService`, without knowing anything about persistence.

#### 1. Interface (Contract)

```php
// app/Contracts/BusinessPartnerRepositoryInterface.php
namespace App\Contracts;

use Illuminate\Support\Collection;
use Ptah\DTO\SearchDropdownDTO;

interface BusinessPartnerRepositoryInterface
{
    public function searchDropDown(SearchDropdownDTO $dto): Collection;
}
```

#### 2. Repository (database access)

```php
// app/Repositories/BusinessPartnerRepository.php
namespace App\Repositories;

use App\Contracts\BusinessPartnerRepositoryInterface;
use App\Models\BusinessPartner;
use Illuminate\Support\Collection;
use Ptah\DTO\SearchDropdownDTO;

class BusinessPartnerRepository implements BusinessPartnerRepositoryInterface
{
    public function __construct(private readonly BusinessPartner $model) {}

    public function searchDropDown(SearchDropdownDTO $dto): Collection
    {
        $cols = array_filter([$dto->value, $dto->label, $dto->labelTwo]);

        $query = $this->model
            ->select(array_values($cols))
            ->where('active', true)
            ->whereHas('businessPartnerParams', function ($q) {
                $q->where('flag_purchase_trade', '!=', true);
            });

        if (!empty($dto->searchTerm)) {
            if (is_numeric($dto->searchTerm) && strlen($dto->searchTerm) <= 5) {
                $query->where($dto->value, $dto->searchTerm);
            } else {
                $query->where(function ($q) use ($dto) {
                    $q->where($dto->label, 'LIKE', "%{$dto->searchTerm}%")
                      ->orWhere($dto->value, $dto->searchTerm);

                    if ($dto->labelTwo) {
                        $q->orWhere($dto->labelTwo, 'LIKE', "%{$dto->searchTerm}%");
                    }
                });
            }
        }

        return $query
            ->orderByRaw($dto->orderByRaw)
            ->limit($dto->limit)
            ->get();
    }
}
```

#### 3. Service (business logic and data transformation)

```php
// app/Services/BusinessPartnerService.php
namespace App\Services;

use App\Contracts\BusinessPartnerRepositoryInterface;
use Illuminate\Support\Collection;
use Ptah\DTO\SearchDropdownDTO;

class BusinessPartnerService
{
    public function __construct(
        private readonly BusinessPartnerRepositoryInterface $repository
    ) {}

    /**
     * The service is responsible for transforming data before delivering
     * it to the component — here it strips the CNPJ mask (leaves only digits)
     * so the maskTwo='cnpj' prop formats it visually in the dropdown.
     */
    public function searchDropDown(SearchDropdownDTO $dto): Collection
    {
        return $this->repository
            ->searchDropDown($dto)
            ->map(fn ($partner) => [
                ...$partner->toArray(),
                'cnpj' => preg_replace('/\D/', '', (string) ($partner['cnpj'] ?? '')),
            ]);
    }
}
```

#### 4. Blade

```blade
@livewire('ptah-search-dropdown', [
    'model'      => 'BusinessPartner',   // resolves App\Services\BusinessPartnerService
    'useService' => 'searchDropDown',
    'value'      => 'id',
    'label'      => 'name',
    'labelTwo'   => 'cnpj',
    'maskTwo'    => 'cnpj',              // formats CNPJ digits on display
    'listens'    => 'onPartnerSelected',
])
```

#### 5. Bind no AppServiceProvider

```php
// app/Providers/AppServiceProvider.php
$this->app->bind(
    \App\Contracts\BusinessPartnerRepositoryInterface::class,
    \App\Repositories\BusinessPartnerRepository::class,
);
```

> The Service is resolved via IoC with `app()->make('App\Services\BusinessPartnerService')`, so Repository injection happens automatically.

---

### Format masks

Applied when displaying labels in the results list:

| Mask | Format |
|---|---|
| `defaultMask` | No transformation |
| `cnpj` | `00.000.000/0000-00`, also with letters (`12.ABC.345/01DE-35`) |
| `cpf` | `000.000.000-00` |
| `money` | `R$ 1.234,56` |
| `phone` | `(11) 9 9999-9999` or `(11) 9999-9999` |
| `date` | `dd/mm/yyyy` (via `Carbon::parse`) |
| `App\Helpers\Masks::format` | Static call — `Class::method($value)` |
| `App\Services\MaskService@format` | IoC instance — `app(Class)->method($value)` |
| `nomeMetodo` | Public method on the component itself |

**Dynamic masks** allow using any formatting helper or service without relying on built-ins:

```blade
{{-- Static mask --}}
@livewire('ptah-search-dropdown', [
    'model'   => 'Supplier',
    'label'   => 'trade_name',
    'labelTwo' => 'cnpj_number',
    'maskTwo' => 'App\Helpers\DocumentMasks::cnpj',
    'listens' => 'onSupplierSelected',
])

{{-- IoC mask --}}
@livewire('ptah-search-dropdown', [
    'model'   => 'Product',
    'label'   => 'name',
    'labelTwo' => 'price',
    'maskTwo' => 'App\Services\CurrencyService@formatBrl',
    'listens' => 'onProductSelected',
])
```

---

### Multiple labels

Displays up to 3 columns in the list item — `value` always in bold, followed by the labels:

```
[id em negrito] - [label] - [labelTwo] - [labelThree]
```

```blade
@livewire('ptah-search-dropdown', [
    'model'      => 'Product',
    'value'      => 'id',
    'label'      => 'name',
    'labelTwo'   => 'sku',
    'labelThree' => 'sale_price',
    'maskThree'  => 'money',
    'listens'    => 'onProductSelected',
])
```

---

### SearchDropdownDTO

Structure passed to the service when `useService` is defined:

```php
namespace Ptah\DTO;

readonly class SearchDropdownDTO
{
    public function __construct(
        public ?string $searchTerm,   // Typed term (null = no filter)
        public string  $value,        // Value column (e.g. 'id')
        public string  $label,        // Main label column (e.g. 'name')
        public ?string $labelTwo   = null, // Second label column (optional)
        public ?string $labelThree = null, // Third label column (optional)
        public string  $orderByRaw = 'id asc',
        public int     $limit      = 10,
        public array   $arraySearch = [],
        public array   $dataFilter  = [],
    ) {}
}
```

---

## Inline in BaseCrud

SearchDropdown also works embedded in BaseCrud forms and the filter panel, managed by the `HasCrudSearchDropdown` trait.

No component instantiation is needed — just configure the column with `colsTipo: searchdropdown`.

### BaseCrud inline widget configuration surface

Every key below is read by `HasCrudSearchDropdown::sdSettings()` — the single
resolver both the modal-form widget and the filter-panel widget call to
normalise a column's configuration. It accepts three historical dialects
(the canonical keys, the visual CrudConfig editor's earlier split fields, and
the CLI wizard's now-dead field names) and falls back through them in that
order, so a config written by any of them behaves identically — see
[Read-alias resolution](#read-alias-resolution) below.

#### Form column — canonical keys

| Key | Type | Default | Description |
|---|---|---|---|
| `colsSDModel` | `string` | — | Model class (e.g. `BusinessPartner`), or — in service mode — `Namespace\Class\method` (composed automatically from `colsSDService`+`colsSDServiceMethod` when absent — see [via custom service](#via-custom-service-basecrud)) |
| `colsSDTipo` | `'model'\|'service'` | `'model'` | Search mode |
| `colsSDLabel` | `string` | `'name'` | Column displayed as the label. In model-mode, accepts dot-notation for a relation column (e.g. `user.name`, or nested `a.b.name`) — see [note below](#via-model) |
| `colsSDLabelTwo` | `string\|null` | `null` | Second label column, rendered as a smaller second line in the list item — only appears in the result item when set |
| `colsSDLabelThree` | `string\|null` | `null` | Third label column, same rendering as `colsSDLabelTwo` |
| `colsSDValor` | `string` | `'id'` | Column used as the value (saved in `formData`) |
| `colsSDOrder` | `string` | `'{label} ASC'` | Raw `ORDER BY` |
| `colsSDLimit` | `int` | `15` | Results limit |
| `colsSDInitWithData` | `bool` | `true` | When `false`, the dropdown stays empty on focus until the user types a term (mirrors the standalone component's `initWithData`) — lighter for very large tables |
| `colsSDPlaceholder` | `string\|null` | `null` | Input placeholder; falls back to the generic "Search :label..." text when unset |
| `colsSDStartList` | `'bottom'\|'top'` | `'bottom'` | Whether the results list opens below or above the input |
| `colsSDArraySearch` | `string\|list<string>` | `[]` | Extra columns also matched by the LIKE search, besides `colsSDLabel` — CSV string or array; every column is validated by `SqlIdentifier::isSafe()`, unsafe ones are silently dropped |
| `colsSDFilters` | `string\|array` | `[]` | Static `WHERE` filters, always applied in addition to the search term. Accepts a JSON string of `{"field","value","op"?}` objects, a plain list of `[column, operator, value]` triples, or an associative `{"column": "value"}` map (implicit `=`). Every column/operator is validated (`SqlIdentifier::isSafe()` + a fixed operator allow-list: `=`,`!=`,`>`,`>=`,`<`,`<=`,`LIKE`) — anything unsafe or unrecognised is silently discarded |
| `colsSDMaskOne` | `string` | `'defaultMask'` | Format mask applied to the label (`cnpj`\|`cpf`\|`money`\|`phone`\|`date`, or `'defaultMask'` for no transformation — see [SearchDropdownMask](../src/Support/SearchDropdownMask.php); unlike the standalone component's `maskOne`, dynamic `Class::method`/`Class@method` masks are NOT supported here — a config-editable class/method call is a code-execution vector) |
| `colsSDMaskTwo` | `string` | `'defaultMask'` | Same builtins, applied to `colsSDLabelTwo` |
| `colsSDMaskThree` | `string` | `'defaultMask'` | Same builtins, applied to `colsSDLabelThree` |
| `colsSDDependsOn` | `string\|null` | `null` | Physical name of a parent field — turns this into a **cascading** dropdown, locked until the parent has a value (see [Cascading dropdowns](#cascading-dependent-dropdowns) below) |
| `colsSDFilterColumn` | `string\|null` | same as `colsSDDependsOn` | Column on this field's model used to filter by the parent's value |
| `colsSDService` | `string\|null` | — | Service class, service mode only (paired with `colsSDServiceMethod`) |
| `colsSDServiceMethod` | `string\|null` | — | Service method name, service mode only |
| `colsRelacao` | `string\|null` | `null` | Eloquent relation name used to pre-fill the label in edit mode (masked with `colsSDMaskOne` when set) |
| `colsRelacaoExibe` | `string\|null` | `null` | Relation attribute displayed in the input in edit mode |

> **Mask vs. search caveat:** the LIKE search always runs against the RAW
> column value — exactly like the standalone component — never against the
> masked/formatted display. If users search by typing the masked form (e.g.
> `123.456.789-09`), it will not match a raw `12345678909` column. Store the
> value in the shape users are most likely to type, or add the raw column to
> `colsSDArraySearch` so both the formatted label and an alternate raw column
> can be searched together.

#### Read-alias resolution

`sdSettings()` reads each setting canonical-first, then falls back — in this
order — to the visual editor's pre-existing dialect, then the CLI wizard's
dead dialect, then a hard default:

| Setting | Canonical | Editor dialect (legacy) | CLI-wizard dialect (legacy) |
|---|---|---|---|
| Model | `colsSDModel` | — | `colsSdTable` |
| Value | `colsSDValor` | `colsSDValueField` | `colsSdValueColumn` |
| Label | `colsSDLabel` | `colsSDLabelField` | `colsSdSelectColumn` |
| Order | `colsSDOrder` | `colsSDOrderBy` | `colsSdOrderBy` |
| Limit | `colsSDLimit` | — | `colsSdLimit` |
| Search mode | `colsSDTipo` | `colsSDMode` (only when it holds `'model'` or `'service'` — any other value, e.g. `'both'`, is ignored and falls back to `'model'`) | — |

The legacy keys are never deleted by this resolution — `CrudConfig::formatFieldsForDb()`
additively writes the canonical key alongside them when saving from the
editor, and `ptah:config:doctor --fix` does the same for any already-persisted
config (idempotent — a second run finds nothing left to normalise).

#### Cascading (dependent) dropdowns

```json
[
  {"colsNomeFisico": "state_id", "colsTipo": "searchdropdown", "colsSDModel": "State"},
  {
    "colsNomeFisico": "city_id",
    "colsTipo": "searchdropdown",
    "colsSDModel": "City",
    "colsSDDependsOn": "state_id",
    "colsSDFilterColumn": "state_id"
  }
]
```

`city_id` stays disabled until `state_id` has a value; once it does, its
options are filtered by `WHERE state_id = :parentValue`. Selecting a new
parent value clears every descendant field (and its cached results),
recursively.

#### Component ↔ BaseCrud key matrix

| Standalone `SearchDropdown` prop | BaseCrud config key |
|---|---|
| `model` | `colsSDModel` |
| `label` | `colsSDLabel` |
| `labelTwo` | `colsSDLabelTwo` |
| `labelThree` | `colsSDLabelThree` |
| `value` | `colsSDValor` |
| `orderByRaw` | `colsSDOrder` |
| `limit` | `colsSDLimit` |
| `initWithData` | `colsSDInitWithData` |
| `arraySearch` | `colsSDArraySearch` |
| `dataFilter` | `colsSDFilters` |
| `maskOne`/`maskTwo`/`maskThree` | `colsSDMaskOne`/`colsSDMaskTwo`/`colsSDMaskThree` (built-ins only — see caveat above) |
| `useService` | `colsSDTipo: 'service'` + `colsSDService`/`colsSDServiceMethod` |
| `placeholder` | `colsSDPlaceholder` |
| `startList` | `colsSDStartList` |

#### Filter keys (side panel)

To use SD as a filter, mark the `searchdropdown` column itself as filterable — the panel reads that column's own SearchDropdown keys (`colsSDModel`, `colsSDLabel`, `colsSDValor`, ...):

```json
{
  "colsNomeFisico": "supplier_id",
  "colsTipo": "searchdropdown",
  "colsIsFilterable": true,
  "colsSDModel": "Supplier",
  "colsSDLabel": "trade_name",
  "colsSDValor": "id"
}
```

> A `customFilters` entry with `colsFilterType: searchdropdown` is rendered as a plain text filter (since 1.41.5); it does not open a dropdown.

---

### Via model

```json
{
  "colsNomeFisico": "business_partner_id",
  "colsNomeLogico": "Business Partner",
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

**`colsRelacao` + `colsRelacaoExibe`** cause the label to be pre-filled in **edit** mode: Ptah reads `$record->businessPartner->name` and displays it in the input without a new query.

#### Relation label (`colsSDLabel` with dot-notation)

In model-mode, `colsSDLabel` may point to a column on a related model instead of a column on `colsSDModel` itself:

```json
{
  "colsNomeFisico": "supplier_id",
  "colsNomeLogico": "Supplier",
  "colsTipo": "searchdropdown",
  "colsGravar": true,
  "colsSDModel": "Purchase/Order",
  "colsSDLabel": "supplier.trade_name",
  "colsSDValor": "id",
  "colsSDTipo": "model"
}
```

Here `colsSDModel` is queried as usual, but the label comes from the `supplier` relation's `trade_name` column:

- **Label** is read with `data_get($item, 'supplier.trade_name')` — works for any relation depth (`a.b.name`).
- **Search** is applied via `orWhereHas('supplier', fn ($q) => $q->whereRaw('LOWER(trade_name) LIKE ?', [...]))` (OR-ed with the `colsSDArraySearch` columns) — the same case-insensitive `LOWER(column) LIKE ?` filter used on the plain-column path, just scoped inside the relation instead of applied directly on `colsSDModel`.
- **Eager loading** (`with('supplier')`) is applied automatically to avoid N+1 queries on the result set.

> **Ordering caveat:** `colsSDOrder` does **not** order by a relation column — the query has no JOIN, so ordering by `supplier.trade_name` would fail. When the configured (or default `"{label} ASC"`) order column contains a dot, Ptah silently falls back to ordering by `colsSDValor` (default `id`). If you need to order by a related column, use [service-mode](#via-custom-service-basecrud) instead, where you control the query (JOIN, `orderBy`, etc.) directly in your Repository/Service.

---

### Via custom service (BaseCrud)

```json
{
  "colsNomeFisico": "product_id",
  "colsNomeLogico": "Product",
  "colsTipo": "searchdropdown",
  "colsGravar": true,
  "colsSDModel": "Product\\ProductService\\active",
  "colsSDTipo": "service"
}
```

**Format of `colsSDModel` for service:**

```
{Namespace}\{ClassName}\{key}
```

Ptah takes the last segment as a **key** and the rest as the class:

```
Product\ProductService\active
→ class: App\Services\Product\ProductService
→ call:  searchDropdown($query, 'active')
```

**The class must implement `Ptah\Contracts\SearchDropdownSource` (1.49.0).**
Before 1.49.0 the last segment was a method name and ptah called it on any
class — whoever could edit a screen config could point it at any public
method of the application or of `vendor/`, with the term the user typed as
the argument. Now ptah only calls `searchDropdown()` on a class that opted
in, and the last segment is just a string the class receives: one service can
serve several dropdowns and dispatch on it. A class without the interface
returns no results, logs a warning, and `ptah:config:doctor` reports it as an
error.

`searchDropdown()` receives what the user typed (`''` for the initial list)
and the key, and **must return** `array<int, array{value: mixed, label: string}>`:

```php
namespace App\Services\Product;

use Ptah\Contracts\SearchDropdownSource;

class ProductService implements SearchDropdownSource
{
    public function searchDropdown(string $query, string $key): array
    {
        $q = match ($key) {
            'active' => Product::active(),
            default  => Product::query(),
        };

        return $q->where('name', 'LIKE', "%{$query}%")
            ->limit(15)
            ->get()
            ->map(fn ($p) => ['value' => $p->id, 'label' => $p->name])
            ->toArray();
    }
}
```

**Upgrading from before 1.49.0:** add `implements SearchDropdownSource` and a
`searchDropdown()` that calls your existing method — e.g.
`return $this->searchActive($query);` — the config does not change.

> **Note:** Ptah resolves the service via `app($class)`, so dependency injection works.

**Label when editing (1.48.0).** Model mode finds the label of the saved value
through the relation; service mode has none, and the field used to open empty.
Now ptah asks the service:

- if it implements `Ptah\Contracts\SearchDropdownLabelSource`,
  `searchDropdownLabel($value)` answers directly — the right choice when the
  search method cannot find an item by its value;
- otherwise `searchDropdown()` is called with the saved value as the term,
  and only an item whose `value` matches **exactly** is used.

```php
class BranchService implements \Ptah\Contracts\SearchDropdownSource, \Ptah\Contracts\SearchDropdownLabelSource
{
    public function searchDropdown(string $query, string $key): array { /* ... */ }

    public function searchDropdownLabel(mixed $value): ?string
    {
        return $this->erp->branchName((string) $value);
    }
}
```

> **Editor shortcut:** the visual CrudConfig editor's "sd" tab lets you fill
> `colsSDService` (e.g. `Product\ProductService`) and `colsSDServiceMethod`
> (the key the service receives, e.g. `active`) as two separate fields instead of composing the
> `Namespace\Class\method` string by hand — `sdSettings()` composes it for you
> at read time (and `CrudConfig::formatFieldsForDb()` also composes it into
> `colsSDModel` when saving from the editor). Either form works; service-mode
> results are returned by your service as-is — `colsSDLabelTwo`/`colsSDLabelThree`/
> `colsSDMaskOne` and friends are model-mode-only, since the service already
> controls the shape of every returned item.

---

### Filter in the side panel

When a `searchdropdown` column is filterable (`colsIsFilterable: true`), its filter field uses the same mechanism:

- **Input focus** → `openFilterDropdown($field)` → loads the first N items
- **Typing** → `filterSearchDropdown($field, $query)` → filters in real time
- **Selection** → `selectFilterDropdownOption($field, $value, $label)` → stores in `$filters[$field]`; the operator defaults to `=` unless one was already chosen (the panel offers `=`, `!=`, `IS NULL`, `IS NOT NULL`)
- **Clear** → `clearFilterDropdownSelection($field)` → removes from `$filters` and resets pagination

**More than one value (1.63.0).** With `colsFilterMultiple: true` on the column, each selection is
**added** to a list instead of replacing the previous one: `$filters[$field]` becomes a list of values and
`$sdFilterLabels[$field]` a `value => label` map. Each value shows as a chip with its own ✕
(`removeFilterValue($field, $value)`; the last one out clears the filter). The listing filters by `IN`,
or `NOT IN` when the operator is `!=`. A `select` column with the flag shows its options as toggle
buttons (`toggleFilterValue($field, $value)`, only values of `colsSelect`). React and Vue behave the same
(`multiple` in the filter meta). At most 100 values per filter.

---

### Internal flow

#### Form (create/edit modal)

```
Input focus
  → openDropdown($field)
  → sdResults[$field] = first N items (no filter)

Typing (debounce 300ms)
  → searchDropdown($field, $query)
  → sdResults[$field] = items filtered by LOWER(label) LIKE ?

Item selection
  → selectDropdownOption($field, $value, $label)
  → formData[$field]   = value       ← saved in formData
  → sdLabels[$field]   = label       ← label displayed in the input
  → sdResults[$field]  = []          ← closes the dropdown
  → sdSearches[$field] = ''
```

#### Filter in the side panel

```
Input focus
  → openFilterDropdown($field)
  → sdResults['filter_' . $field] = first N items

Typing
  → filterSearchDropdown($field, $query)
  → sdResults['filter_' . $field] = filtered items

Item selection
  → selectFilterDropdownOption($field, $value, $label)
  → filters[$field]              = value   ← activates the filter in the query
  → filterOperators[$field]      = '='   ← only when no operator was set yet
  → sdFilterLabels[$field]       = label
  → sdResults['filter_' . $field] = []

Clear
  → clearFilterDropdownSelection($field)
  → removes filters[$field], filterOperators[$field], sdFilterLabels[$field]
  → sdResults['filter_' . $field] = []
```

---

### Internal state (properties)

Properties maintained in the BaseCrud component by the `HasCrudSearchDropdown` trait:

| Property | Type | Description |
|---|---|---|
| `$sdResults` | `array` | Results indexed by `$field` (form) or `'filter_' . $field` (filter) |
| `$sdLabels` | `array` | Selected label per field in the form — displayed in the input after selection |
| `$sdSearches` | `array` | Typed term per field (preserved when the dropdown is reopened) |
| `$sdFilterLabels` | `array` | Selected label per field in the filter panel |

---

## Service return contract

In the standalone component the service can return an `array` **or** an `Illuminate\Support\Collection` — the component normalises automatically (in BaseCrud service mode, `SearchDropdownSource::searchDropdown()` returns an `array`):

```php
// Return as array (always accepted)
return [
    ['value' => 1, 'label' => 'Product A'],
    ['value' => 2, 'label' => 'Product B'],
];

// Return as Collection (also accepted)
return $this->repository->searchDropDown($dto); // Collection of models or arrays
```

Minimum required keys per item:

| Key | Type | Description |
|---|---|---|
| `value` | `mixed` | Value saved in `formData` / event payload (usually the `id`) |
| `label` | `string` | Text displayed in the input after selection |

Additional columns for `labelTwo`/`labelThree` must be present in the return by their real column name:

```php
// Item with labelTwo='cnpj' needs the 'cnpj' key in the array
['value' => 1, 'label' => 'Acme Ltda', 'cnpj' => '12345678000190']
```

> If the return does not contain the key expected by `labelTwo`/`labelThree`, the component displays an empty string in that slot — no error.

---

## Full examples

### 1. Standalone simple — search client

```blade
{{-- View --}}
@livewire('ptah-search-dropdown', [
    'key'         => 'client-sd',
    'model'       => 'Client',
    'label'       => 'name',
    'listens'     => 'onClientSelected',
    'placeholder' => 'Search client...',
])
```

```php
// Parent Livewire component
use Livewire\Attributes\On;

#[On('onClientSelected')]
public function onClientSelected(array $data): void
{
    $this->clientId   = $data['value'];
    $this->clientName = $data['label'];
}
```

---

### 2. Standalone with service and multiple labels

See the full SOLID example in the [Via custom service](#via-custom-service-standalone) section — it uses `BusinessPartner` with `labelTwo='cnpj'` and `maskTwo='cnpj'`.

Abbreviated example of how to use it in Blade after configuring Interface + Repository + Service:

```blade
@livewire('ptah-search-dropdown', [
    'key'        => 'supplier-sd',
    'model'      => 'BusinessPartner',
    'useService' => 'searchDropDown',
    'value'      => 'id',
    'label'      => 'name',
    'labelTwo'   => 'cnpj',
    'maskTwo'    => 'cnpj',
    'listens'    => 'onSupplierSelected',
    'coringa'    => 'purchase-form',
])
```

> **Note:** To display `cnpj` via `labelTwo`, the array/Collection returned by the Service must include the `cnpj` key in each item.

---

### 3. BaseCrud — form field via model

```json
{
  "colsNomeFisico":    "category_id",
  "colsNomeLogico":    "Category",
  "colsTipo":          "searchdropdown",
  "colsGravar":        true,
  "colsSDModel":       "Category",
  "colsSDLabel":       "name",
  "colsSDValor":       "id",
  "colsSDOrder":       "name ASC",
  "colsSDTipo":        "model",
  "colsSDLimit":       20,
  "colsRelacao":       "category",
  "colsRelacaoExibe":  "name"
}
```

---

### 4. BaseCrud — form field via service

```json
{
  "colsNomeFisico": "product_id",
  "colsNomeLogico": "Product",
  "colsTipo":       "searchdropdown",
  "colsGravar":     true,
  "colsSDModel":    "Inventory\\ProductService\\available",
  "colsSDTipo":     "service",
  "colsRelacao":    "product",
  "colsRelacaoExibe": "name"
}
```

```php
// App\Services\Inventory\ProductService
class ProductService implements \Ptah\Contracts\SearchDropdownSource
{
    // $key is the last segment of colsSDModel ('available')
    public function searchDropdown(string $query, string $key): array
    {
        return Product::available()
            ->where('company_id', session('company_id'))
            ->when($query, fn($q) => $q->where('name', 'LIKE', "%{$query}%"))
            ->limit(15)
            ->get()
            ->map(fn($p) => ['value' => $p->id, 'label' => $p->name])
            ->toArray();
    }
}
```

---

### 5. BaseCrud — filter in the side panel via service

```json
{
  "colsNomeFisico":   "supplier_id",
  "colsNomeLogico":   "Supplier",
  "colsTipo":         "searchdropdown",
  "colsIsFilterable": true,
  "colsSDModel":      "Supplier\\SupplierService\\active",
  "colsSDTipo":       "service"
}
```

`App\Services\Supplier\SupplierService` must implement `Ptah\Contracts\SearchDropdownSource` (it receives the key `active`).

---

> 📄 See also: [BaseCrud.md](BaseCrud.md) · [Configuration.md](Configuration.md) · [Commands.md](Commands.md)
