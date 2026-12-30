<?php

namespace App\Livewire\Admin;

use App\Models\JobOffer;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * The sidebar entry of the job offers, counting the ones waiting for
 * approval - updated as soon as the administration changes one.
 */
class PendingJobOffersItem extends Component
{
    /**
     * Taken from the page: Livewire's own update requests go to another URL
     */
    #[Locked]
    public bool $current = false;

    public function mount(): void
    {
        $this->current = request()->is('admin/jobs*');
    }

    #[On('job-offers-changed')]
    public function refresh(): void
    {
        // re-rendering counts anew
    }

    public function render(): View
    {
        return view('livewire.admin.pending-job-offers-item', [
            'pending' => JobOffer::withStatus(JobOffer::STATUS_PENDING)->count(),
        ]);
    }
}
