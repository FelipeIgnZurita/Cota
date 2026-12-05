<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Socios
    |--------------------------------------------------------------------------
    |
    | Contraseñas iniciales de los dos socios, usadas por el SociosSeeder.
    | Se leen del .env acá (único lugar donde se debe usar env()) para que
    | nunca queden escritas en el código y para que sigan funcionando aunque
    | en el hosting se corra `php artisan config:cache`.
    |
    */

    'socios' => [
        'marce' => [
            'password' => env('SOCIO_MARCE_PASSWORD'),
        ],
        'lucho' => [
            'password' => env('SOCIO_LUCHO_PASSWORD'),
        ],
    ],

];
