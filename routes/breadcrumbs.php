<?php

/*
 * The trails shown in the header, like StuMV. The house icon in front of them
 * always leads to the start page; a crumb without URL is the current page.
 */

use App\Models\JobOffer;
use Diglactic\Breadcrumbs\Breadcrumbs;
use Diglactic\Breadcrumbs\Generator as BreadcrumbTrail;

Breadcrumbs::for('start', function (BreadcrumbTrail $trail): void {
    $trail->push(__('messages.job_offers'), route('start'));
});

Breadcrumbs::for('jobs.show', function (BreadcrumbTrail $trail, JobOffer $jobOffer): void {
    $trail->parent('start');
    $trail->push($jobOffer->title, route('jobs.show', $jobOffer));
});

Breadcrumbs::for('jobs.submit', function (BreadcrumbTrail $trail): void {
    $trail->push(__('messages.submit_job'), route('jobs.submit'));
});

Breadcrumbs::for('jobs.mine', function (BreadcrumbTrail $trail): void {
    $trail->push(__('messages.my_job_offers'), route('jobs.mine'));
});

Breadcrumbs::for('jobs.edit', function (BreadcrumbTrail $trail, JobOffer $jobOffer): void {
    $trail->parent('jobs.mine');
    $trail->push($jobOffer->title, route('jobs.edit', $jobOffer));
});

Breadcrumbs::for('profile.edit', function (BreadcrumbTrail $trail): void {
    $trail->push(__('messages.profile'), route('profile.edit'));
});

foreach ([
    'newsletter' => 'messages.newsletter',
    'imprint' => 'messages.imprint',
    'privacy' => 'messages.privacy_policy',
    'accessibility' => 'messages.accessibility',
    'login' => 'account.log_in',
    'register' => 'account.register',
    'password.request' => 'account.forgot_password',
    'password.reset' => 'account.reset_password',
    'password.confirm' => 'account.confirm_password',
    'verification.notice' => 'account.verify_email',
] as $route => $title) {
    Breadcrumbs::for($route, function (BreadcrumbTrail $trail) use ($route, $title): void {
        $trail->push(__($title), request()->routeIs($route) ? url()->current() : route($route));
    });
}

// the administration

Breadcrumbs::for('admin', function (BreadcrumbTrail $trail): void {
    $trail->push(__('messages.administration'), route('admin.jobs'));
});

foreach ([
    'admin.jobs' => 'messages.job_offers',
    'admin.organizations' => 'messages.organizations',
    'admin.categories' => 'messages.categories',
    'admin.courses' => 'messages.courses',
    'admin.newsletter' => 'messages.newsletter_subscribers',
    'admin.info.start' => 'messages.start_info',
    'admin.info.legal' => 'messages.legal_info',
] as $route => $title) {
    Breadcrumbs::for($route, function (BreadcrumbTrail $trail) use ($route, $title): void {
        $trail->parent('admin');
        $trail->push(__($title), route($route));
    });
}
