<?php

namespace App\Livewire\Admin;

use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Managing entries with a title in German and English, like categories and
 * degree programmes.
 *
 * @template TModel of Model
 */
abstract class ManagesTitledEntries extends Component
{
    /**
     * The edited entry, null while adding one
     */
    #[Locked]
    public ?int $editing = null;

    #[Locked]
    public ?int $deleting = null;

    public string $titleDe = '';

    public string $titleEn = '';

    /**
     * @return class-string<TModel>
     */
    abstract protected function model(): string;

    abstract protected function heading(): string;

    abstract protected function singular(): string;

    /**
     * How many job offers use the entry
     */
    abstract protected function usage(Model $entry): int;

    /**
     * Remove the entry from the job offers using it, before it is deleted.
     */
    abstract protected function detach(Model $entry): void;

    public function add(): void
    {
        $this->reset('editing', 'titleDe', 'titleEn');
        $this->resetValidation();
        Flux::modal('titled-entry')->show();
    }

    public function edit(int $id): void
    {
        $entry = $this->model()::findOrFail($id);
        $this->editing = $entry->getKey();
        $this->titleDe = (string) ($entry->title['de'] ?? '');
        $this->titleEn = (string) ($entry->title['en'] ?? '');
        $this->resetValidation();
        Flux::modal('titled-entry')->show();
    }

    public function save(): void
    {
        $this->validate([
            'titleDe' => ['required', 'string', 'max:255'],
            'titleEn' => ['nullable', 'string', 'max:255'],
        ], [], [
            'titleDe' => __('messages.title_de'),
            'titleEn' => __('messages.title_en'),
        ]);

        // the German title is required, the English one optional
        $title = ['de' => trim($this->titleDe)];
        if (trim($this->titleEn) !== '') {
            $title['en'] = trim($this->titleEn);
        }

        if ($this->editing === null) {
            $this->model()::create(['title' => $title]);
        } else {
            $this->model()::findOrFail($this->editing)->update(['title' => $title]);
        }

        Flux::modal('titled-entry')->close();
        Flux::toast(variant: 'success', text: __('messages.entry_saved', ['name' => $title['de']]));
        $this->reset('editing', 'titleDe', 'titleEn');
    }

    public function confirmDelete(int $id): void
    {
        $this->deleting = $this->model()::findOrFail($id)->getKey();
        Flux::modal('delete-titled-entry')->show();
    }

    public function delete(): void
    {
        $entry = $this->model()::findOrFail($this->deleting);
        $this->detach($entry);
        $entry->delete();

        $this->deleting = null;
        Flux::modal('delete-titled-entry')->close();
        Flux::toast(text: __('messages.entry_deleted'));
    }

    public function render(): View
    {
        /** @var Collection<int, TModel> $entries */
        $entries = $this->model()::all()->sortBy(fn (Model $entry): string => mb_strtolower((string) ($entry->title['de'] ?? '')))->values();

        return view('livewire.admin.titled-entries', [
            'heading' => $this->heading(),
            'singular' => $this->singular(),
            'entries' => $entries->map(fn (Model $entry): array => [
                'id' => $entry->getKey(),
                'de' => $entry->title['de'] ?? '',
                'en' => $entry->title['en'] ?? '',
                'usage' => $this->usage($entry),
            ]),
            'deletingUsage' => $this->deleting === null ? 0 : $this->usage($this->model()::findOrFail($this->deleting)),
        ])->title($this->heading());
    }
}
