<?php

namespace App\Livewire\Admin;

use App\Models\Admin;
use App\Models\JobOffer;
use App\Notifications\JobOfferApproved;
use Flux\Flux;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Approving the job offers organisations submitted
 */
class JobsAdministration extends Component
{
    use WithPagination;

    /**
     * One of the JobOffer::STATUS_* or "all"
     */
    #[Url(except: JobOffer::STATUS_PENDING)]
    public string $status = JobOffer::STATUS_PENDING;

    #[Url(except: '')]
    public string $search = '';

    public ?int $deleting = null;

    public function updated(string $property): void
    {
        if (in_array($property, ['status', 'search'], true)) {
            $this->resetPage();
        }
    }

    /**
     * @param  string  $version  of the offer as listed, see JobOffer::reviewVersion()
     */
    public function approve(int $id, string $version, #[CurrentUser('admin')] Admin $admin): void
    {
        $jobOffer = JobOffer::findOrFail($id);

        // what was reviewed is what gets published
        if (! hash_equals($jobOffer->reviewVersion(), $version)) {
            Flux::toast(variant: 'warning', text: __('messages.job_offer_changed_meanwhile', ['title' => $jobOffer->title]));

            return;
        }

        $jobOffer->approve($admin);
        $jobOffer->organization?->notify(new JobOfferApproved($jobOffer));

        $this->dispatch('job-offers-changed');
        Flux::toast(variant: 'success', text: __('messages.job_offer_approved', ['title' => $jobOffer->title]));
    }

    public function revokeApproval(int $id): void
    {
        $jobOffer = JobOffer::findOrFail($id);
        $jobOffer->revokeApproval();

        $this->dispatch('job-offers-changed');
        Flux::toast(text: __('messages.job_offer_approval_revoked', ['title' => $jobOffer->title]));
    }

    public function toggleFeatured(int $id): void
    {
        $jobOffer = JobOffer::findOrFail($id);
        $jobOffer->forceFill(['featured' => ! $jobOffer->featured])->save();
    }

    public function confirmDelete(int $id): void
    {
        $this->deleting = JobOffer::findOrFail($id)->id;
        Flux::modal('admin-delete-job-offer')->show();
    }

    public function delete(): void
    {
        JobOffer::findOrFail($this->deleting)->delete();

        $this->deleting = null;
        Flux::modal('admin-delete-job-offer')->close();
        $this->dispatch('job-offers-changed');
        Flux::toast(text: __('messages.job_offer_deleted'));
    }

    public function render(): View
    {
        $statuses = [JobOffer::STATUS_PENDING, JobOffer::STATUS_PUBLISHED, JobOffer::STATUS_SCHEDULED, JobOffer::STATUS_EXPIRED];

        return view('livewire.admin.jobs', [
            'jobOffers' => JobOffer::query()
                ->when(in_array($this->status, $statuses, true), fn ($query) => $query->withStatus($this->status))
                ->when($this->search !== '', fn ($query) => $query->where(fn ($query) => $query
                    ->whereLike('title', '%'.$this->search.'%')
                    ->orWhereHas('organization', fn ($query) => $query->whereLike('name', '%'.$this->search.'%'))))
                ->with('organization', 'approvedBy')
                // the oldest submissions first while approving, the newest otherwise
                ->orderBy('published_from', $this->status === JobOffer::STATUS_PENDING ? 'asc' : 'desc')
                ->orderBy('id')
                ->paginate(25),
            'counts' => collect($statuses)->mapWithKeys(fn (string $status): array => [$status => JobOffer::withStatus($status)->count()]),
        ])->title(__('messages.job_offers'));
    }
}
