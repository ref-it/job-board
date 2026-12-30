<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Notifications about submitted job offers
    |--------------------------------------------------------------------------
    |
    | Every newly submitted job offer is announced to this address, e.g. the
    | job portal representatives. Nothing is sent while it is empty.
    |
    */

    'notification_email' => env('JOB_OFFER_NOTIFICATION_EMAIL'),

    /*
    |--------------------------------------------------------------------------
    | Contact
    |--------------------------------------------------------------------------
    |
    | Opened in the mail program by the contact link in the footer - kept out
    | of the HTML against spam. No contact link while empty.
    |
    */

    'contact_email' => env('CONTACT_EMAIL'),

    /*
    |--------------------------------------------------------------------------
    | Operator
    |--------------------------------------------------------------------------
    |
    | Shown in the footer of the public pages, e.g. the student council. The
    | address may span several lines ("\n" in a double-quoted .env value).
    | Without a name the app name is shown; empty parts are left out.
    |
    */

    'operator' => [
        'name' => env('OPERATOR_NAME'),
        'address' => env('OPERATOR_ADDRESS'),
        'url' => env('OPERATOR_URL'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Map of the place of a job offer
    |--------------------------------------------------------------------------
    |
    | A MapLibre style (vector tiles, by default from OpenFreeMap), as in
    | gisela and sturis; without a style there is no map. The place of an
    | offer is looked up in the places of GeoNames when it is saved, which the
    | command places:import loads into the database; without them offers get
    | no position.
    |
    */

    'map' => [
        'style' => env('MAP_STYLE', 'https://tiles.openfreemap.org/styles/liberty'),
        // named when asking for consent to load the map (default: the host of the style)
        'provider' => env('MAP_PROVIDER', 'OpenFreeMap'),
        // linked when asking for consent to load the map
        'privacy_url' => env('MAP_PRIVACY_URL', 'https://openfreemap.org/privacy/'),
        // countries whose places and postal codes places:import loads
        'places_countries' => array_values(array_filter(explode(' ', strtoupper((string) env('MAP_PLACES_COUNTRIES', 'DE AT CH'))))),
        // of places with the same name those near here are preferred
        'latitude' => (float) env('MAP_DEFAULT_LATITUDE', 50.68137),
        'longitude' => (float) env('MAP_DEFAULT_LONGITUDE', 10.93318),
    ],

];
