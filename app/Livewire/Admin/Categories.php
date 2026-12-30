<?php

namespace App\Livewire\Admin;

use App\Models\Category;
use App\Models\JobOffer;
use Illuminate\Database\Eloquent\Model;

/**
 * @extends ManagesTitledEntries<Category>
 */
class Categories extends ManagesTitledEntries
{
    protected function model(): string
    {
        return Category::class;
    }

    protected function heading(): string
    {
        return __('messages.categories');
    }

    protected function singular(): string
    {
        return __('messages.job_category');
    }

    protected function usage(Model $entry): int
    {
        return JobOffer::inCategories([$entry->getKey()])->count();
    }

    protected function detach(Model $entry): void
    {
        $id = $entry->getKey();

        JobOffer::inCategories([$id])->each(function (JobOffer $jobOffer) use ($id): void {
            $jobOffer->forceFill([
                'categories' => array_values(array_filter($jobOffer->categories ?? [], fn (mixed $category): bool => (int) $category !== $id)),
            ])->save();
        });
    }
}
