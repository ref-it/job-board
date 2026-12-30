<?php

namespace App\Livewire\Profile;

use App\Models\Organization;
use App\Support\Logo as LogoStorage;
use Flux\Flux;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Contracts\View\View;
use InvalidArgumentException;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * The square logo of an organisation, shown at its job offers. The upload is
 * cropped in the browser with cropper.js, which only sends the position of
 * the square - the uploaded original is cropped on the server.
 */
class Logo extends Component
{
    use WithFileUploads;

    /**
     * Longest side in pixels: decoded, an image takes memory for each of its
     * pixels, however small its file is
     */
    public const int MAX_SIDE = 6000;

    /** @var TemporaryUploadedFile|null */
    #[Validate(['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:max_width='.self::MAX_SIDE.',max_height='.self::MAX_SIDE])]
    public $upload;

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return ['upload.dimensions' => __('messages.logo_too_many_pixels', ['side' => self::MAX_SIDE])];
    }

    public function updatedUpload(): void
    {
        $this->validateOnly('upload');
    }

    public function saveLogo(int $x, int $y, int $side, #[CurrentUser('web')] Organization $organization): void
    {
        $this->validateOnly('upload');

        if (! $this->upload instanceof TemporaryUploadedFile) {
            return;
        }

        try {
            LogoStorage::store($organization, $this->upload, $x, $y, $side);
        } catch (InvalidArgumentException) {
            $this->addError('upload', __('messages.logo_unreadable'));

            return;
        }

        $this->reset('upload');
        Flux::toast(variant: 'success', text: __('messages.logo_saved'));
    }

    public function cancelUpload(): void
    {
        $this->reset('upload');
        $this->resetValidation();
    }

    public function deleteLogo(#[CurrentUser('web')] Organization $organization): void
    {
        LogoStorage::delete($organization);
        Flux::toast(variant: 'success', text: __('messages.logo_deleted'));
    }

    public function render(#[CurrentUser('web')] Organization $organization): View
    {
        return view('livewire.profile.logo', [
            'logoUrl' => $organization->logoUrl(),
            'organizationName' => $organization->name,
        ]);
    }
}
