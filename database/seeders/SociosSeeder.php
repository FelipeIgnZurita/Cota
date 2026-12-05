<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class SociosSeeder extends Seeder
{
    /**
     * Crea (o actualiza) los dos socios del estudio.
     *
     * No hay registro público: estos son los únicos usuarios del sistema.
     * Los emails son la credencial de login y las contraseñas salen del
     * .env a través de config/cota.php (nunca se escriben en el código).
     * Se usa updateOrCreate por email para que el seeder sea idempotente:
     * correrlo de nuevo no duplica usuarios ni rompe por el email único.
     *
     * `env_var` es solo informativo: el nombre de la variable del .env que
     * hay que definir, para poder darlo en el mensaje de error.
     *
     * @var list<array{name: string, email: string, config_key: string, env_var: string}>
     */
    private const SOCIOS = [
        [
            'name' => 'Marcelo',
            'email' => 'marce@cota.app',
            'config_key' => 'cota.socios.marce.password',
            'env_var' => 'SOCIO_MARCE_PASSWORD',
        ],
        [
            'name' => 'Luciano',
            'email' => 'lucho@cota.app',
            'config_key' => 'cota.socios.lucho.password',
            'env_var' => 'SOCIO_LUCHO_PASSWORD',
        ],
    ];

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        foreach (self::SOCIOS as $socio) {
            $password = config($socio['config_key']);

            if (empty($password)) {
                throw new RuntimeException(
                    "Falta la variable {$socio['env_var']} en el .env. ".
                    'Definila antes de correr el seeder de socios.'
                );
            }

            User::updateOrCreate(
                ['email' => $socio['email']],
                [
                    'name' => $socio['name'],
                    'password' => $password,
                    'email_verified_at' => now(),
                ],
            );
        }
    }
}
