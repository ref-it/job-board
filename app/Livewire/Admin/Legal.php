<?php

namespace App\Livewire\Admin;

/**
 * Imprint, privacy policy and accessibility statement
 */
class Legal extends EditsPageTexts
{
    protected function keys(): array
    {
        return ['imprint', 'privacy', 'accessibility'];
    }

    protected function title(): string
    {
        return __('messages.legal_info');
    }
}
