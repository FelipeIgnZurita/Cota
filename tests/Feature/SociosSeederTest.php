<?php

use App\Models\User;
use Database\Seeders\SociosSeeder;

/**
 * Deja las contraseñas de los socios en la config antes de sembrar,
 * como si vinieran del .env (config/cota.php las lee de ahí).
 */
function setSocioPasswords(string $marce = 'clave-marce', string $lucho = 'clave-lucho'): void
{
    config()->set('cota.socios.marce.password', $marce);
    config()->set('cota.socios.lucho.password', $lucho);
}

test('crea los dos socios con su nombre y email verificado', function () {
    setSocioPasswords();

    $this->seed(SociosSeeder::class);

    expect(User::count())->toBe(2);

    $marce = User::where('email', 'marce@cota.app')->first();
    expect($marce->name)->toBe('Marcelo');
    expect($marce->email_verified_at)->not->toBeNull();

    $lucho = User::where('email', 'lucho@cota.app')->first();
    expect($lucho->name)->toBe('Luciano');
});

test('la contraseña sale de la config y sirve para loguearse', function () {
    setSocioPasswords(marce: 'secreto-de-marce');

    $this->seed(SociosSeeder::class);

    $response = $this->post(route('login.store'), [
        'email' => 'marce@cota.app',
        'password' => 'secreto-de-marce',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('obras.index', absolute: false));
});

test('usa el mail del .env cuando está definido', function () {
    setSocioPasswords();
    config()->set('cota.socios.marce.email', 'marcelo@tcaarquitectura.com.ar');

    $this->seed(SociosSeeder::class);

    expect(User::where('email', 'marcelo@tcaarquitectura.com.ar')->where('name', 'Marcelo')->exists())->toBeTrue();
    expect(User::where('email', 'marce@cota.app')->exists())->toBeFalse();
});

test('es idempotente: correrlo dos veces no duplica socios', function () {
    setSocioPasswords();

    $this->seed(SociosSeeder::class);
    $this->seed(SociosSeeder::class);

    expect(User::count())->toBe(2);
});

test('falla con un mensaje claro si falta la contraseña', function () {
    config()->set('cota.socios.marce.password', null);
    config()->set('cota.socios.lucho.password', null);

    expect(fn () => $this->seed(SociosSeeder::class))
        ->toThrow(RuntimeException::class, 'SOCIO_MARCE_PASSWORD');

    expect(User::count())->toBe(0);
});
