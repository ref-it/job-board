<?php

use App\Support\Captcha;

beforeEach(fn () => config(['captcha.disable' => false]));

test('challenges are different every time, expire and are not cached', function (): void {
    $first = $this->get('/captcha/challenge')->assertOk();
    $second = $this->get('/captcha/challenge')->assertOk();

    expect($first->headers->get('Cache-Control'))->toContain('no-store')
        ->and($first->json('signature'))->not->toBe($second->json('signature'))
        ->and($first->json('parameters.expiresAt'))->toBeGreaterThan(time())
        // the answer is not given away
        ->and($first->json('parameters'))->not->toHaveKey('counter');
});

test('a solution counts only once', function (): void {
    $solution = solveCaptcha();

    expect(Captcha::verify($solution))->toBeTrue()
        ->and(Captcha::verify($solution))->toBeFalse();
});

test('an expired solution is refused', function (): void {
    config(['captcha.expires' => -1]);

    expect(Captcha::verify(solveCaptcha()))->toBeFalse();
});

test('a challenge made easier, or with another expiry, is refused', function (string $parameter, mixed $value): void {
    $payload = json_decode(base64_decode(solveCaptcha()), true);
    $payload['challenge']['parameters'][$parameter] = $value;

    expect(Captcha::verify(base64_encode(json_encode($payload, JSON_THROW_ON_ERROR))))->toBeFalse();
})->with([['cost', 1], ['keyPrefix', ''], ['expiresAt', 4102444800]]);

test('a wrong solution is refused', function (): void {
    $payload = json_decode(base64_decode(solveCaptcha()), true);
    $payload['solution']['counter']++;

    expect(Captcha::verify(base64_encode(json_encode($payload, JSON_THROW_ON_ERROR))))->toBeFalse();
});

test('anything else is refused', function (string $solution): void {
    expect(Captcha::verify($solution))->toBeFalse();
})->with(['wrong', '', base64_encode('[]'), base64_encode('{"challenge":null,"solution":null,"test":true}'), base64_encode('{"challenge":{"parameters":{}},"solution":{}}')]);
