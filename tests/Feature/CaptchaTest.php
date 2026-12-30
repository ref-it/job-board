<?php

use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as Router;
use Mews\Captcha\CaptchaServiceProvider;

test('no easier kind of captcha can be requested', function (string $path, int $status): void {
    // the package leaves its routes out while the captcha is disabled
    config(['captcha.disable' => false]);
    $fallback = collect(Router::getRoutes()->getRoutes())->first(fn (Route $route): bool => $route->isFallback);
    expect($fallback)->not->toBeNull();
    new CaptchaServiceProvider($this->app)->boot();

    $this->get($path)->assertStatus($status);
})->with([
    ['/captcha/default', 200],
    ['/captcha', 200],
    ['/captcha/math', 404],
    ['/captcha/mini', 404],
    ['/captcha/unknown', 404],
    ['/captcha/api/math', 404],
]);
