<?php

use Diglactic\Breadcrumbs\Generator;
use Diglactic\Breadcrumbs\Manager;

return [

    // rendered in the header, see partials/breadcrumbs
    'view' => 'partials.breadcrumbs',

    'files' => base_path('routes/breadcrumbs.php'),

    // pages without a trail simply show none
    'unnamed-route-exception' => false,
    'missing-route-bound-breadcrumb-exception' => false,
    'invalid-named-breadcrumb-exception' => env('APP_ENV') !== 'production',

    'manager-class' => Manager::class,
    'generator-class' => Generator::class,

];
