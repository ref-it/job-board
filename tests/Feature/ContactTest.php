<?php

test('the contact button opens the mail program without the address in the page', function (): void {
    config(['jobs.contact_email' => 'jobs@stura.example']);

    $this->withSession(['language' => 'de'])
        ->get('/')
        ->assertSee('Kontakt')
        ->assertSee(base64_encode(strrev('jobs@stura.example')))
        ->assertDontSee('jobs@stura.example')
        ->assertDontSee('mailto:jobs');
});

test('without a contact address there is no contact button', function (): void {
    config(['jobs.contact_email' => null]);

    $this->withSession(['language' => 'de'])
        ->get('/')
        ->assertDontSee('at-sign', false)
        ->assertDontSee(__('messages.contact_us', locale: 'de').'</', false);
});
