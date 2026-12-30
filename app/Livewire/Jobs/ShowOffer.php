<?php

namespace App\Livewire\Jobs;

use App\Models\JobOffer;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class ShowOffer extends Component
{
    public JobOffer $jobOffer;

    public function mount(JobOffer $jobOffer): void
    {
        // unpublished offers stay visible to the organisation that submitted
        // them (as a preview) and to administrators
        $mayPreview = auth('admin')->check()
            || ($jobOffer->organization_id !== null && auth('web')->id() === $jobOffer->organization_id);

        abort_unless($jobOffer->isVisible() || $mayPreview, 404);

        $this->jobOffer = $jobOffer;
    }

    public function render(): View
    {
        return view('livewire.jobs.show-offer')->title($this->jobOffer->title);
    }
}
