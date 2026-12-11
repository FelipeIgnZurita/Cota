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
     * Los emails son la credencial de login y, al igual que las contraseñas,
     * salen del .env a través de config/cota.php (nunca se escriben los datos
     * reales en el código). Si no se define el mail en el .env, se usa uno de
     * ejemplo para desarrollo y tests.
     * Se usa updateOrCreate por email para que el seeder sea idempotente:
     * correrlo de nuevo no duplica usuarios ni rompe por el email único.
     *
     * `env_var` es solo informativo: el nombre de la variable del .env que
     * hay que definir, para poder darlo en el mensaje de error.
     *
     * @var list<array{name: string, email_key: string, email_default: string, password_key: string, env_var: string}>
     */
    private const SOCIOS = [
        [
            'name' => 'Marcelo',
            'email_key' => 'cota.socios.marce.email',
            'email_default' => 'marce@cota.app',
            'password_key' => 'cota.socios.marce.password',
            'env_var' => 'SOCIO_MARCE_PASSWORD',
        ],
        [
            'name' => 'Luciano',
            'email_key' => 'cota.socios.lucho.email',
            'email_default' => 'lucho@cota.app',
            'password_key' => 'cota.socios.lucho.password',
            'env_var' => 'SOCIO_LUCHO_PASSWORD',
        ],
    ];

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        foreach (self::SOCIOS as $socio) {
            $email = config($socio['email_key']) ?: $socio['email_default'];
            $password = config($socio['password_key']);

            if (empty($password)) {
                throw new RuntimeException(
                    "Falta la variable {$socio['env_var']} en el .env. ".
                    'Definila antes de correr el seeder de socios.'
                );
            }

            User::updateOrCreate(
                ['email' => $email],
                [
                    'name' => $socio['name'],
                    'password' => $password,
                    'email_verified_at' => now(),
                ],
            );
        }
    }
}
