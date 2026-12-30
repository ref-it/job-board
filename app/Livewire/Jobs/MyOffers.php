<?php

namespace App\Livewire\Jobs;

use App\Models\JobOffer;
use App\Models\Organization;
use Flux\Flux;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class MyOffers extends Component
{
    public ?int $deleting = null;

    public function confirmDelete(int $id): void
    {
        $this->authorize('delete', JobOffer::findOrFail($id));

        $this->deleting = $id;
        Flux::modal('delete-job-offer')->show();
    }

    public function delete(): void
    {
        $jobOffer = JobOffer::findOrFail($this->deleting);
        $this->authorize('delete', $jobOffer);

        $jobOffer->delete();

        $this->deleting = null;
        Flux::modal('delete-job-offer')->close();
    }

    public function render(#[CurrentUser('web')] Organization $organization): View
    {
        return view('livewire.jobs.my-offers', [
            'jobOffers' => $organization->jobOffers()->latest('published_from')->get(),
        ])->title(__('messages.my_job_offers'));
    }
}
