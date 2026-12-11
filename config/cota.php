<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Socios
    |--------------------------------------------------------------------------
    |
    | Mails y contraseñas iniciales de los dos socios, usados por el
    | SociosSeeder. Se leen del .env acá (único lugar donde se debe usar
    | env()) para que los datos reales nunca queden escritos en el código y
    | para que sigan funcionando aunque en el hosting se corra
    | `php artisan config:cache`. Si no se define el mail, el seeder usa uno
    | de ejemplo (sirve para desarrollo y tests).
    |
    */

    'socios' => [
        'marce' => [
            'email' => env('SOCIO_MARCE_EMAIL'),
            'password' => env('SOCIO_MARCE_PASSWORD'),
        ],
        'lucho' => [
            'email' => env('SOCIO_LUCHO_EMAIL'),
            'password' => env('SOCIO_LUCHO_PASSWORD'),
        ],
    ],

];
