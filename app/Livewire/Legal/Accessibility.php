<?php

namespace App\Livewire\Legal;

use App\Models\PageText;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class Accessibility extends Component
{
    public function render(): View
    {
        return view('livewire.legal.accessibility', [
            'content' => PageText::html('accessibility'),
        ])
            ->title(__('messages.accessibility'));
    }
}
