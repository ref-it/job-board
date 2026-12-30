<?php

use App\Http\Controllers\CaptchaController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\NewsletterController;
use App\Http\Controllers\ProfileController;
use App\Livewire\Admin\Categories;
use App\Livewire\Admin\Courses;
use App\Livewire\Admin\JobsAdministration;
use App\Livewire\Admin\Legal;
use App\Livewire\Admin\NewsletterSubscribers;
use App\Livewire\Admin\Organizations;
use App\Livewire\Admin\StartInfo;
use App\Livewire\Jobs\EditOffer;
use App\Livewire\Jobs\MyOffers;
use App\Livewire\Jobs\ShowOffer;
use App\Livewire\Jobs\SubmitOffer;
use App\Livewire\Legal\Accessibility;
use App\Livewire\Legal\Imprint;
use App\Livewire\Legal\Privacy;
use App\Livewire\Newsletter;
use App\Livewire\NewsletterSettings;
use App\Livewire\Start;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Route;

Route::get('/', Start::class)->name('start');
// many people may share an address, e.g. on campus
Route::get('/captcha/challenge', CaptchaController::class)->middleware('throttle:120,1')->name('captcha.challenge');
// the job offers are listed on the start page
Route::redirect('/jobs', '/');
// submitting works without an account too - one is created along the way
Route::get('/jobs/submit', SubmitOffer::class)->name('jobs.submit');

// organisations manage their own job offers
Route::middleware(['auth:web', 'verified'])->group(function (): void {
    Route::get('/jobs/mine', MyOffers::class)->name('jobs.mine');
    Route::get('/jobs/{jobOffer}/edit', EditOffer::class)->name('jobs.edit');
});

Route::get('/jobs/{jobOffer}', ShowOffer::class)->whereNumber('jobOffer')->name('jobs.show');

Route::get('/newsletter', Newsletter::class)->name('newsletter');
// the links of the newsletter emails, the token is the key
Route::pattern('newsletterToken', '[A-Za-z0-9]{64}');
Route::get('/newsletter/confirm/{newsletterToken}', [NewsletterController::class, 'confirm'])->name('newsletter.confirm');
Route::get('/newsletter/{newsletterToken}', NewsletterSettings::class)->name('newsletter.settings');
Route::get('/newsletter/{newsletterToken}/unsubscribe', NewsletterSettings::class)->name('newsletter.unsubscribe');
Route::post('/newsletter/{newsletterToken}/unsubscribe', [NewsletterController::class, 'unsubscribe'])->name('newsletter.unsubscribe.one-click');

Route::get('/imprint', Imprint::class)->name('imprint');
Route::get('/privacy', Privacy::class)->name('privacy');
Route::get('/accessibility', Accessibility::class)->name('accessibility');

Route::middleware('auth:admin')->prefix('admin')->name('admin')->group(function (): void {
    Route::redirect('/', '/admin/jobs');
    Route::get('/jobs', JobsAdministration::class)->name('.jobs');
    Route::get('/courses', Courses::class)->name('.courses');
    Route::get('/categories', Categories::class)->name('.categories');
    Route::get('/organizations', Organizations::class)->name('.organizations');
    Route::get('/newsletter', NewsletterSubscribers::class)->name('.newsletter');
    Route::get('/info/start', StartInfo::class)->name('.info.start');
    Route::get('/info/legal', Legal::class)->name('.info.legal');
});

Route::get('/language/{language}', LanguageController::class)->name('language');

Route::get('/dashboard', fn (): Factory|View => view('dashboard'))->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function (): void {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';

// unknown addresses get their 404 page through the web middleware: in the
// language of the visitor, with the sidebar of the logged in organisation
Route::fallback(fn () => abort(404));
