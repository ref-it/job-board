<?php

use AltchaOrg\Altcha\Algorithm\Pbkdf2;
use AltchaOrg\Altcha\Altcha;
use AltchaOrg\Altcha\Challenge;
use AltchaOrg\Altcha\Payload;
use AltchaOrg\Altcha\SolveChallengeOptions;
use App\Livewire\Jobs\SubmitOffer;
use App\Models\PageText;
use App\Models\PlaceName;
use App\Support\Captcha;
use App\Support\Geocoder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Livewire\Features\SupportTesting\Testable;
use Mockery\MockInterface;
use SocialiteProviders\Manager\OAuth2\User;
use SocialiteProviders\OpenIDConnect\Provider;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| Feature tests are bound to the Laravel TestCase and refresh the database
| between tests. Unit tests run against the plain PHPUnit TestCase.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| OpenID Connect
|--------------------------------------------------------------------------
*/

function fakeOidcProvider(): MockInterface&Provider
{
    $provider = Mockery::mock(Provider::class);
    Socialite::shouldReceive('driver')->with('openidconnect')->andReturn($provider);

    return $provider;
}

/**
 * @param  array<string, mixed>  $claims
 */
function fakeOidcUser(array $claims = []): void
{
    $claims += [
        'sub' => 'sub-123',
        'name' => 'Jane Doe',
        'email' => 'jane@example.org',
        'groups' => ['jobs-admins'],
        'sid' => 'sid-123',
    ];

    $user = (new User)->setRaw($claims)->map([
        'id' => $claims['sub'],
        'name' => $claims['name'],
        'email' => $claims['email'],
    ])->setAccessTokenResponseBody(['id_token' => 'id-token-value']);

    fakeOidcProvider()->shouldReceive('user')->andReturn($user);
}

/*
|--------------------------------------------------------------------------
| Spam protection
|--------------------------------------------------------------------------
*/

/**
 * What the widget sends for a new challenge - with less work than usual
 */
function solveCaptcha(): string
{
    config(['captcha.cost' => 10, 'captcha.max_counter' => 20]);

    $challenge = Challenge::fromArray(Captcha::challenge());
    $solution = new Altcha()->solveChallenge(new SolveChallengeOptions($challenge, new Pbkdf2)) ?? throw new RuntimeException('Not solved');

    return new Payload($challenge, $solution)->toBase64();
}

/*
|--------------------------------------------------------------------------
| Page texts
|--------------------------------------------------------------------------
*/

function setPageText(string $key, ?string $de, ?string $en = null): void
{
    PageText::updateOrCreate(['key' => $key], ['de' => $de, 'en' => $en]);
}

/*
|--------------------------------------------------------------------------
| Job offers
|--------------------------------------------------------------------------
*/

function longText(string $word = 'Text'): string
{
    return '<p>'.str_repeat($word.' ', 30).'</p>';
}

/**
 * @template TComponent of \Livewire\Component
 *
 * @param  Testable<TComponent>  $component
 * @param  array<string, mixed>  $overrides
 * @return Testable<TComponent>
 */
function fillJobOffer(Testable $component, array $overrides = []): Testable
{
    $values = $overrides + [
        'title' => 'Werkstudent:in Webentwicklung',
        'description' => longText('Aufgaben'),
        'place' => 'Ilmenau',
        'published_from' => today()->format('Y-m-d'),
        'published_until' => today()->addMonth()->format('Y-m-d'),
        'contact_person' => 'Max Mustermann',
        'contact_email' => 'jobs@example.org',
    ];

    // without an account, the account and the company are asked too
    if ($component->instance() instanceof SubmitOffer && auth('web')->guest()) {
        $values += [
            'accountEmail' => 'account@example.org',
            'company.name' => 'ACME GmbH',
            'company.description' => longText('Firma'),
        ];
    }

    foreach ($values as $field => $value) {
        // "accountEmail" and "company.*" as given, the fields of the offer in "form"
        $component->set($field === 'accountEmail' || str_starts_with($field, 'company.') ? $field : 'form.'.$field, $value);
    }

    return $component;
}

/**
 * Places to locate offers with, as places:import brings them
 *
 * @param  array<array-key, array{0: float, 1: float, 2?: int}>  $places  latitude, longitude and population by name
 */
function fakePlaces(array $places): void
{
    foreach ($places as $name => $place) {
        PlaceName::query()->insert(['name' => Geocoder::key((string) $name), 'latitude' => $place[0], 'longitude' => $place[1], 'population' => $place[2] ?? 0]);
    }
}
