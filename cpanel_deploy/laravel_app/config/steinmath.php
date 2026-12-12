<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Demo Administrator
    |--------------------------------------------------------------------------
    |
    | Credentials used by the seeders to create the first Filament user. The
    | defaults are demo values only; set ADMIN_EMAIL and ADMIN_PASSWORD in
    | .env before seeding a real deployment.
    |
    */

    'admin' => [
        'name' => env('ADMIN_NAME', 'Admin SteinMath'),
        'email' => env('ADMIN_EMAIL', 'admin@steinmath.test'),
        'password' => env('ADMIN_PASSWORD', 'password'),
    ],

];
