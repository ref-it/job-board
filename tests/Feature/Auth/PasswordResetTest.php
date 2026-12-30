<?php

use App\Models\Organization;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Support\Facades\Notification;

test('reset password link screen can be rendered', function (): void {
    $response = $this->get('/forgot-password');

    $response->assertStatus(200);
});

test('reset password link can be requested', function (): void {
    Notification::fake();

    $user = Organization::factory()->create();

    $this->post('/forgot-password', ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPasswordNotification::class);
});

test('reset password screen can be rendered', function (): void {
    Notification::fake();

    $user = Organization::factory()->create();

    $this->post('/forgot-password', ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPasswordNotification::class, function ($notification): true {
        $response = $this->get('/reset-password/'.$notification->token);

        $response->assertStatus(200);

        return true;
    });
});

test('password can be reset with valid token', function (): void {
    Notification::fake();

    $user = Organization::factory()->create();

    $this->post('/forgot-password', ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPasswordNotification::class, function ($notification) use ($user): true {
        $response = $this->post('/reset-password', [
            'token' => $notification->token,
            'email' => $user->email,
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('login'));

        return true;
    });
});

test('the answer does not tell whether there is an account', function (): void {
    Notification::fake();
    $user = Organization::factory()->create();

    foreach ([$user->email, 'unknown@example.org', $user->email] as $email) {
        $this->post('/forgot-password', ['email' => $email])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', __('passwords.sent'));
    }
    Notification::assertSentToTimes($user, ResetPasswordNotification::class, 1);

    foreach ([$user->email, 'unknown@example.org'] as $email) {
        $this->post('/reset-password', ['token' => 'wrong', 'email' => $email, 'password' => 'password', 'password_confirmation' => 'password'])
            ->assertSessionHasErrors(['email' => __('passwords.token')]);
    }
});

test('a new password ends the sessions logged in with the old one', function (): void {
    $user = Organization::factory()->create();
    $this->post('/login', ['email' => $user->email, 'password' => 'password']);
    $this->get('/profile')->assertOk();

    // reset in another browser
    $user->forceFill(['password' => 'new-password'])->save();
    auth()->forgetGuards();

    $this->get('/profile')->assertRedirect(route('login'));
    $this->assertGuest();
});
