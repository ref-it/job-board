<?php

use App\Http\Controllers\FeedController;
use App\Http\Controllers\OrganizationLogoController;
use Illuminate\Support\Facades\Route;

// Public and the same for everybody, so proxies may keep them: loaded without
// the web middleware, as a cookie in a kept response would go to others

Route::get('/organizations/{organization}/logo', OrganizationLogoController::class)
    ->whereNumber('organization')
    ->name('organizations.logo');
Route::get('/feed', FeedController::class)->name('feed');
