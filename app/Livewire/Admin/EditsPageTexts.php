<?php

namespace App\Livewire\Admin;

use App\Models\Admin;
use App\Models\PageText;
use App\Support\RichText;
use Flux\Flux;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * Editing page texts in German and English with the rich text editor.
 */
abstract class EditsPageTexts extends Component
{
    /**
     * @var array<string, array{de: string, en: string}>
     */
    public array $texts = [];

    /**
     * @return list<string> keys of the edited texts, see PageText::KEYS
     */
    abstract protected function keys(): array;

    abstract protected function title(): string;

    public function mount(): void
    {
        foreach ($this->keys() as $key) {
            $text = PageText::firstWhere('key', $key);
            $this->texts[$key] = ['de' => (string) $text?->de, 'en' => (string) $text?->en];
        }
    }

    public function save(#[CurrentUser('admin')] Admin $admin): void
    {
        $this->validate([
            'texts' => ['array'],
            'texts.*.de' => ['nullable', 'string', 'max:200000'],
            'texts.*.en' => ['nullable', 'string', 'max:200000'],
        ]);

        foreach ($this->keys() as $key) {
            $content = [];
            foreach (PageText::LOCALES as $locale) {
                $html = RichText::clean($this->texts[$key][$locale] ?? '');
                // an emptied editor still holds markup like <p></p>
                $content[$locale] = RichText::text($html) === '' ? null : $html;
            }

            PageText::updateOrCreate(['key' => $key], [...$content, 'updated_by' => $admin->id]);
            $this->texts[$key] = ['de' => (string) $content['de'], 'en' => (string) $content['en']];
        }

        Flux::toast(variant: 'success', text: __('messages.texts_saved'));
    }

    public function render(): View
    {
        return view('livewire.admin.texts', [
            'heading' => $this->title(),
        ])->title($this->title());
    }
}
