<?php

declare(strict_types=1);

namespace Ptah\Livewire\Permission;

use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;
use Ptah\Livewire\Permission\Concerns\RequiresMasterAccess;
use Ptah\Models\PermissionAudit;
use Ptah\Support\LikePattern;

#[Layout('ptah::layouts.forge-dashboard')]
class AuditList extends Component
{
    use RequiresMasterAccess;
    use WithPagination;

    public function boot(): void
    {
        $this->assertMasterAccess();
    }

    public string $search = '';

    public string $filterResult = '';  // '' | 'granted' | 'denied'

    public string $filterAction = '';  // '' | 'create' | 'read' | 'update' | 'delete'

    public string $dateFrom = '';

    public string $dateTo = '';

    public int $perPage = 50;

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingFilterResult(): void
    {
        $this->resetPage();
    }

    public function updatingFilterAction(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'filterResult', 'filterAction', 'dateFrom', 'dateTo']);
        $this->resetPage();
    }

    #[Computed]
    public function rows(): LengthAwarePaginator
    {
        return PermissionAudit::query()
            ->when($this->search, fn ($q) => $q->where(function ($q2) {
                $q2->where('resource_key', LikePattern::operator($q2), "%{$this->search}%")
                    ->orWhere('ip_address', LikePattern::operator($q2), "%{$this->search}%");
                // PostgreSQL refuses a text, or a number too big, in a bigint column.
                if (preg_match('/^\d{1,18}$/', $this->search)) {
                    $q2->orWhere('user_id', (int) $this->search);
                }
            }))
            ->when($this->filterResult, fn ($q) => $q->where('result', $this->filterResult))
            ->when($this->filterAction, fn ($q) => $q->where('action', $this->filterAction))
            ->when($this->dateFrom, fn ($q) => $q->where('created_at', '>=', $this->dateFrom))
            ->when($this->dateTo, fn ($q) => $q->where('created_at', '<=', $this->dateTo.' 23:59:59'))
            ->latest('created_at')
            ->latest('id')
            ->paginate($this->perPage);
    }

    public function render()
    {
        return view('ptah::livewire.permission.audit-list', [
            'rows' => $this->rows,
        ]);
    }
}
