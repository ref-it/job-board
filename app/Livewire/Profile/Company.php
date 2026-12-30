<?php

namespace App\Livewire\Profile;

use App\Livewire\Concerns\StripsLinkPrefixes;
use App\Livewire\Forms\CompanyForm;
use App\Models\Organization;
use Flux\Flux;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * The company data shown at all job offers of the organisation. Its name is
 * edited with the profile information.
 */
class Company extends Component
{
    use StripsLinkPrefixes;

    public CompanyForm $company;

    public function mount(#[CurrentUser('web')] Organization $organization): void
    {
        $this->company->setOrganization($organization);
    }

    public function save(#[CurrentUser('web')] Organization $organization): void
    {
        // the name is part of the profile information
        $this->company->name = $organization->name;
        $this->company->validate();

        $organization->update(collect($this->company->organizationAttributes())->except('name')->all());

        Flux::toast(variant: 'success', text: __('messages.company_profile_saved'));
    }

    public function render(): View
    {
        return view('livewire.profile.company');
    }
}
