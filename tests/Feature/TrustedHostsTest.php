<?php

use Illuminate\Http\Request;

// the hosts are not checked in the environments "local" and "testing"
beforeEach(function (): void {
    config(['app.url' => 'https://jobs.example.org']);
    $this->app['env'] = 'production';
});

afterEach(function (): void {
    Request::setTrustedHosts([]);
});

test('the host of the application is answered', function (): void {
    $this->get('https://jobs.example.org/forgot-password')->assertOk();
});

test('other hosts are refused, so they do not end up in the links of emails', function (string $host): void {
    $this->get("https://{$host}/forgot-password")->assertBadRequest();
})->with(['evil.example', 'evil.jobs.example.org', 'jobs.example.org.evil.example']);
