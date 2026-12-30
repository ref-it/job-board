<?php

namespace App\Livewire\Admin;

use App\Models\Course;
use App\Models\JobOffer;
use Illuminate\Database\Eloquent\Model;

/**
 * @extends ManagesTitledEntries<Course>
 */
class Courses extends ManagesTitledEntries
{
    protected function model(): string
    {
        return Course::class;
    }

    protected function heading(): string
    {
        return __('messages.courses');
    }

    protected function singular(): string
    {
        return __('messages.course');
    }

    protected function usage(Model $entry): int
    {
        return JobOffer::forCourses([$entry->getKey()])->count();
    }

    protected function detach(Model $entry): void
    {
        $id = $entry->getKey();

        JobOffer::forCourses([$id])->each(function (JobOffer $jobOffer) use ($id): void {
            $jobOffer->forceFill([
                'courses' => array_values(array_filter($jobOffer->courses ?? [], fn (mixed $course): bool => (int) $course !== $id)),
            ])->save();
        });
    }
}
