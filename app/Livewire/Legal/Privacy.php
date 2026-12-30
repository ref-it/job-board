<?php

namespace App\Livewire\Legal;

use App\Models\PageText;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class Privacy extends Component
{
    public function render(): View
    {
        return view('livewire.legal.privacy', [
            'content' => PageText::html('privacy'),
        ])
            ->title(__('messages.privacy_policy'));
    }
}
