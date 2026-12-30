<?php

namespace App\Http\Controllers;

use App\Support\Captcha;
use Illuminate\Http\JsonResponse;

/**
 * A new challenge for the ALTCHA widget, see partials.captcha-widget
 */
class CaptchaController extends Controller
{
    public function __invoke(): JsonResponse
    {
        return response()->json(Captcha::challenge())->header('Cache-Control', 'no-store');
    }
}
