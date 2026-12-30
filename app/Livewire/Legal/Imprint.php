<?php

namespace App\Livewire\Legal;

use App\Models\PageText;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class Imprint extends Component
{
    public function render(): View
    {
        return view('livewire.legal.imprint', [
            'content' => PageText::html('imprint'),
        ])
            ->title(__('messages.imprint'));
    }
}
