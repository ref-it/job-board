<?php

namespace App\Livewire\Admin;

use App\Models\Admin;
use App\Models\Organization;
use Flux\Flux;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * The accounts of the organisations, which administrators can block
 */
class Organizations extends Component
{
    use WithPagination;

    public const string STATUS_ACTIVE = 'active';

    public const string STATUS_BLOCKED = 'blocked';

    /**
     * One of the STATUS_* or "all"
     */
    #[Url(except: 'all')]
    public string $status = 'all';

    #[Url(except: '')]
    public string $search = '';

    /**
     * The organisation about to be blocked
     */
    public ?int $blocking = null;

    public function updated(string $property): void
    {
        if (in_array($property, ['status', 'search'], true)) {
            $this->resetPage();
        }
    }

    public function confirmBlock(int $id): void
    {
        $this->blocking = Organization::findOrFail($id)->id;
        Flux::modal('block-organization')->show();
    }

    public function block(#[CurrentUser('admin')] Admin $admin): void
    {
        $organization = Organization::findOrFail($this->blocking);
        $organization->block($admin);

        $this->blocking = null;
        Flux::modal('block-organization')->close();
        Flux::toast(variant: 'success', text: __('messages.organization_blocked', ['name' => $organization->name]));
    }

    public function unblock(int $id): void
    {
        $organization = Organization::findOrFail($id);
        $organization->unblock();

        Flux::toast(variant: 'success', text: __('messages.organization_unblocked', ['name' => $organization->name]));
    }

    /**
     * Excludes the account from being deleted for inactivity, or allows it again
     */
    public function toggleKeep(int $id): void
    {
        $organization = Organization::findOrFail($id);
        $organization->keep(! $organization->keep_account);

        Flux::toast(variant: 'success', text: __($organization->keep_account ? 'messages.organization_kept' : 'messages.organization_not_kept', ['name' => $organization->name]));
    }

    public function render(): View
    {
        $search = trim($this->search);

        return view('livewire.admin.organizations', [
            'organizations' => Organization::query()
                ->when($this->status === self::STATUS_ACTIVE, fn ($query) => $query->whereNull('blocked_at'))
                ->when($this->status === self::STATUS_BLOCKED, fn ($query) => $query->whereNotNull('blocked_at'))
                ->when($search !== '', fn ($query) => $query->where(fn (Builder $query) => $query
                    ->whereLike('name', '%'.$search.'%')
                    ->orWhereLike('email', '%'.$search.'%')))
                ->with('blockedBy')
                ->withCount('jobOffers')
                ->orderBy('name')
                ->orderBy('id')
                ->paginate(25),
            'counts' => [
                'all' => Organization::count(),
                self::STATUS_ACTIVE => Organization::whereNull('blocked_at')->count(),
                self::STATUS_BLOCKED => Organization::whereNotNull('blocked_at')->count(),
            ],
            'blockingOrganization' => $this->blocking !== null ? Organization::find($this->blocking) : null,
        ])->title(__('messages.organizations'));
    }
}
