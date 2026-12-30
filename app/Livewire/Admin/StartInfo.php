<?php

namespace App\Livewire\Admin;

/**
 * The boxes next to the offers on the start page: the general notes and the
 * optional one about further offers
 */
class StartInfo extends EditsPageTexts
{
    protected function keys(): array
    {
        return ['start', 'start_more'];
    }

    protected function title(): string
    {
        return __('messages.start_info');
    }
}
