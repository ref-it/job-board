<?php

namespace App\Support;

use AltchaOrg\Altcha\Algorithm\Pbkdf2;
use AltchaOrg\Altcha\Altcha;
use AltchaOrg\Altcha\CreateChallengeOptions;
use AltchaOrg\Altcha\Payload;
use AltchaOrg\Altcha\VerifySolutionOptions;
use Illuminate\Support\Facades\Cache;
use InvalidArgumentException;

/**
 * Protects forms anybody can send from spam with ALTCHA: the browser has to
 * solve a small computation (proof of work), nobody has to read an image.
 * Runs on this server only, without cookies.
 */
class Captcha
{
    public static function enabled(): bool
    {
        return ! config('captcha.disable');
    }

    /**
     * A new challenge for the widget
     *
     * @return array<string, mixed>
     */
    public static function challenge(): array
    {
        $max = config()->integer('captcha.max_counter');

        return self::altcha()->createChallenge(new CreateChallengeOptions(
            algorithm: new Pbkdf2,
            cost: config()->integer('captcha.cost'),
            counter: random_int(intdiv($max, 2), $max),
            expiresAt: now()->addSeconds(config()->integer('captcha.expires')),
        ))->toArray();
    }

    /**
     * Whether the challenge was solved. Every solution counts only once.
     */
    public static function verify(string $solution): bool
    {
        try {
            $payload = Payload::fromBase64($solution);
        } catch (InvalidArgumentException) {
            return false;
        }

        if (! self::altcha()->verifySolution(new VerifySolutionOptions($payload, new Pbkdf2))->verified) {
            return false;
        }

        // kept until the challenge has expired for sure
        return Cache::add('captcha:'.$payload->challenge->signature, true, config()->integer('captcha.expires') + 60);
    }

    private static function altcha(): Altcha
    {
        // a key of its own, derived from the one of the application
        return new Altcha(hash_hmac('sha256', 'captcha', config()->string('app.key')));
    }
}
