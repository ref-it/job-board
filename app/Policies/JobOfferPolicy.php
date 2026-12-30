<?php

namespace App\Policies;

use App\Models\JobOffer;
use App\Models\Organization;

class JobOfferPolicy
{
    /**
     * Organisations see the status of their own job offers only.
     */
    public function view(Organization $organization, JobOffer $jobOffer): bool
    {
        return $jobOffer->organization_id === $organization->id;
    }

    /**
     * Organisations edit their own job offers only, and only until they are
     * approved - what was reviewed is what gets published.
     */
    public function update(Organization $organization, JobOffer $jobOffer): bool
    {
        return $this->view($organization, $jobOffer) && ! $jobOffer->approved;
    }

    public function delete(Organization $organization, JobOffer $jobOffer): bool
    {
        return $jobOffer->organization_id === $organization->id;
    }
}
