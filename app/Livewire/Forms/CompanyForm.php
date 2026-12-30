<?php

namespace App\Livewire\Forms;

use App\Models\Organization;
use App\Rules\MinimumTextLength;
use App\Support\Links;
use App\Support\RichText;
use Livewire\Form;

/**
 * The company data of an organisation, shown at all of its job offers:
 * asked when submitting without an account, edited in the profile after.
 */
class CompanyForm extends Form
{
    public string $name = '';

    public string $description = '';

    public string $website = '';

    public string $linkedin = '';

    public string $xing = '';

    public string $instagram = '';

    public string $mastodon = '';

    public function setOrganization(Organization $organization): void
    {
        foreach (array_keys($this->organizationAttributes()) as $field) {
            $this->{$field} = (string) $organization->{$field};
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        $optional = ['nullable', 'string', 'max:255'];

        return [
            'name' => ['required', 'string', 'min:3', 'max:255'],
            'description' => ['required', 'string', new MinimumTextLength(100)],
            'website' => $optional,
            'linkedin' => $optional,
            'xing' => $optional,
            'instagram' => $optional,
            'mastodon' => $optional,
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'name' => __('messages.company_name'),
            'description' => __('messages.company_description'),
            'website' => __('messages.company_website'),
            'linkedin' => __('messages.company_linkedin'),
            'xing' => __('messages.company_xing'),
            'instagram' => __('messages.company_instagram'),
            'mastodon' => __('messages.company_mastodon'),
        ];
    }

    /**
     * The validated data, as stored at the organisation
     *
     * @return array<string, string|null>
     */
    public function organizationAttributes(): array
    {
        return array_map(fn (string $value): ?string => $value === '' ? null : $value, [
            'name' => trim($this->name),
            'description' => RichText::clean($this->description),
            'website' => Links::strip('website', $this->website),
            'linkedin' => Links::strip('linkedin', $this->linkedin),
            'xing' => Links::strip('xing', $this->xing),
            'instagram' => Links::strip('instagram', $this->instagram),
            'mastodon' => Links::strip('mastodon', $this->mastodon),
        ]);
    }
}
