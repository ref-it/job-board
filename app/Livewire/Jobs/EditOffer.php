<?php

namespace App\Livewire\Jobs;

use App\Livewire\Concerns\StripsLinkPrefixes;
use App\Livewire\Forms\JobOfferForm;
use App\Models\Category;
use App\Models\Course;
use App\Models\JobOffer;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class EditOffer extends Component
{
    use StripsLinkPrefixes;

    public JobOfferForm $form;

    public function mount(JobOffer $jobOffer): void
    {
        // the status is shown for approved offers too, the form only until then
        $this->authorize('view', $jobOffer);

        $this->form->setJobOffer($jobOffer);
    }

    public function save(): void
    {
        $this->authorize('update', $this->form->jobOffer);

        $this->form->update();

        session()->flash('status', __('messages.job_offer_updated'));

        $this->redirectRoute('jobs.mine', navigate: true);
    }

    public function render(): View
    {
        return view('livewire.jobs.edit-offer', [
            'categories' => Category::all()->sortBy(fn (Category $category): string => $category->translatedTitle()),
            'courses' => Course::all()->sortBy(fn (Course $course): string => $course->translatedTitle()),
        ])->title(__('messages.edit_job_offer'));
    }
}
