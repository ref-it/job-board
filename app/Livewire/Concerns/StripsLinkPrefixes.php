<?php

namespace App\Livewire\Concerns;

use App\Livewire\Forms\CompanyForm;
use App\Livewire\Forms\JobOfferForm;
use App\Support\Links;

/**
 * A pasted address loses the part shown in front of its input as soon as
 * the field is left (wire:model.live.blur), see App\Support\Links.
 */
trait StripsLinkPrefixes
{
    public function updated(string $property): void
    {
        if (preg_match('/^(company|form)\.(link|website|linkedin|xing|instagram|mastodon)$/', $property, $matches) !== 1) {
            return;
        }

        [, $formName, $field] = $matches;
        $form = $this->{$formName} ?? null;

        if (($form instanceof CompanyForm || $form instanceof JobOfferForm) && is_string($form->{$field} ?? null)) {
            $form->{$field} = Links::strip($field, $form->{$field});
        }
    }
}
