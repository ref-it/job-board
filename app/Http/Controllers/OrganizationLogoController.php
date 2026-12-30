<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Logos are shown at public job offers, so they are public too. Their URL
 * changes with every upload, which lets browsers keep them for a long time.
 */
class OrganizationLogoController extends Controller
{
    public function __invoke(Organization $organization): StreamedResponse|Response
    {
        if ($organization->logo === null || ! Storage::exists($organization->logo)) {
            return response('', 404);
        }

        return Storage::response($organization->logo, null, [
            'Content-Type' => 'image/webp',
            'Cache-Control' => 'public, max-age=31536000, immutable',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
