<?php

namespace App\Support;

use App\Models\Organization;
use Illuminate\Http\UploadedFile;
use Illuminate\Image\ImageException;
use Illuminate\Support\Facades\Image;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Square logos of organisations. The uploaded original is cropped and drawn
 * anew as WebP, so only its pixels are kept - never the uploaded file itself.
 */
class Logo
{
    public const int SIZE = 400;

    private const string DIRECTORY = 'logos';

    /**
     * Store the given square of the uploaded image (in its own pixels) as
     * the logo of the organisation, replacing its previous one.
     *
     * @throws InvalidArgumentException if the upload is no readable image
     */
    public static function store(Organization $organization, UploadedFile $upload, int $x, int $y, int $side): void
    {
        try {
            $original = Image::fromUpload($upload);
            [$width, $height] = [$original->width(), $original->height()];

            // A square within the image: Intervention pads anything beyond
            // its edges with a background colour instead of clamping it
            $side = max(1, min($side, $width, $height));
            $x = max(0, min($x, $width - $side));
            $y = max(0, min($y, $height - $side));

            // a fresh pipeline - encoding consumes the one of an image
            $bytes = Image::fromUpload($upload)
                ->crop($side, $side, $x, $y)
                ->resize(self::SIZE, self::SIZE)
                ->toWebp()
                ->toBytes();
        } catch (ImageException $e) {
            throw new InvalidArgumentException('The image could not be read.', 0, $e);
        }

        $filename = self::DIRECTORY.'/'.$organization->id.'-'.Str::random(16).'.webp';
        Storage::put($filename, $bytes);

        $previous = $organization->logo;
        $organization->forceFill(['logo' => $filename])->save();

        if ($previous !== null) {
            Storage::delete($previous);
        }
    }

    public static function delete(Organization $organization): void
    {
        if ($organization->logo === null) {
            return;
        }

        Storage::delete($organization->logo);
        $organization->forceFill(['logo' => null])->save();
    }
}
