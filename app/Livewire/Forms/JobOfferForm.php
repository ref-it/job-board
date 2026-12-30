<?php

namespace App\Livewire\Forms;

use App\Models\Category;
use App\Models\Course;
use App\Models\JobOffer;
use App\Models\Organization;
use App\Rules\MinimumTextLength;
use App\Support\Geocoder;
use App\Support\Links;
use App\Support\RichText;
use Illuminate\Validation\Rule;
use Livewire\Form;
use LogicException;

/**
 * The fields of a job offer, shared by submitting and editing.
 */
class JobOfferForm extends Form
{
    public ?JobOffer $jobOffer = null;

    public string $title = '';

    public string $language = 'de';

    public string $description = '';

    /** @var list<int|string> */
    public array $categories = [];

    /** @var list<int|string> */
    public array $courses = [];

    public string $place = '';

    public bool $remote = false;

    public string $link = '';

    public string $salary = '';

    public string $published_from = '';

    public string $published_until = '';

    public string $contact_person = '';

    public string $contact_email = '';

    public string $contact_phone = '';

    public bool $contact_public = false;

    public function setJobOffer(JobOffer $jobOffer): void
    {
        $this->jobOffer = $jobOffer;

        foreach (array_diff($this->fields(), ['published_from', 'published_until']) as $field) {
            // optional fields are NULL in the database, but empty strings here
            $this->{$field} = $jobOffer->{$field} ?? match (true) {
                is_array($this->{$field}) => [],
                is_string($this->{$field}) => '',
                default => null,
            };
        }
        $this->published_from = $jobOffer->published_from->format('Y-m-d');
        $this->published_until = $jobOffer->published_until->format('Y-m-d');
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        $optional = ['nullable', 'string', 'max:255'];

        return [
            'title' => ['required', 'string', 'min:3', 'max:255'],
            'language' => ['required', Rule::in(array_keys(config('app.locales')))],
            'description' => ['required', 'string', new MinimumTextLength(100)],
            // only required once administrators created categories / degree programmes
            'categories' => [Rule::requiredIf(fn () => Category::exists()), 'array'],
            'categories.*' => ['integer', 'exists:categories,id'],
            'courses' => [Rule::requiredIf(fn () => Course::exists()), 'array'],
            'courses.*' => ['integer', 'exists:courses,id'],
            'place' => $optional,
            'remote' => ['boolean'],
            'link' => $optional,
            'salary' => $optional,
            // the start may stay in the past once an offer is published
            'published_from' => ['required', 'date', ...($this->jobOffer instanceof JobOffer ? [] : ['after_or_equal:today'])],
            'published_until' => ['required', 'date', 'after_or_equal:published_from', 'after_or_equal:today'],
            'contact_person' => ['required', 'string', 'min:3', 'max:255'],
            'contact_email' => ['required', 'email', 'max:255'],
            'contact_phone' => $optional,
            'contact_public' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'title' => __('messages.job_title'),
            'language' => __('messages.job_language'),
            'description' => __('messages.job_description'),
            'categories' => __('messages.job_categories'),
            'courses' => __('messages.job_courses'),
            'place' => __('messages.job_location'),
            'link' => __('messages.job_link'),
            'salary' => __('messages.job_salary'),
            'published_from' => __('messages.visibility_start'),
            'published_until' => __('messages.visibility_end'),
            'contact_person' => __('messages.contact_person'),
            'contact_email' => __('messages.contact_email'),
            'contact_phone' => __('messages.contact_phone'),
        ];
    }

    /**
     * Submit a new job offer for the given organisation. It waits for the
     * approval of an administrator.
     */
    public function store(Organization $organization): JobOffer
    {
        $this->validate();

        $jobOffer = $organization->jobOffers()->make($this->attributes());
        $this->locate($jobOffer);
        $jobOffer->save();

        return $jobOffer;
    }

    /**
     * Save the changes. A changed offer has to be approved again.
     */
    public function update(): void
    {
        if (! $this->jobOffer instanceof JobOffer) {
            throw new LogicException('There is no job offer to update.');
        }

        $jobOffer = $this->jobOffer;
        $this->validate();

        $jobOffer->fill($this->attributes());
        $this->locate($jobOffer);
        $jobOffer->forceFill(['approved' => false, 'approved_by' => null, 'approved_at' => null]);
        $jobOffer->save();
    }

    /**
     * The position on the map follows the place, looked up when it changed.
     */
    private function locate(JobOffer $jobOffer): void
    {
        if ($jobOffer->exists && ! $jobOffer->isDirty('place')) {
            return;
        }

        $position = Geocoder::locate((string) $jobOffer->place);
        $jobOffer->forceFill(['latitude' => $position['latitude'] ?? null, 'longitude' => $position['longitude'] ?? null]);
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(): array
    {
        $attributes = $this->only($this->fields());

        $attributes['description'] = RichText::clean($this->description);
        $attributes['link'] = Links::strip('link', $this->link);
        $attributes['categories'] = array_map(intval(...), $this->categories);
        $attributes['courses'] = array_map(intval(...), $this->courses);

        // optional fields left empty are stored as NULL
        return array_map(fn ($value) => $value === '' ? null : $value, $attributes);
    }

    /**
     * @return list<string>
     */
    private function fields(): array
    {
        return array_values((new JobOffer)->getFillable());
    }
}
