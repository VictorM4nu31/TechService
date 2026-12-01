<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;

test('the public homepage introduces support workflows and links to the portal', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSeeText('Soporte técnico para tu empresa')
        ->assertSeeText('Todos los tickets')
        ->assertSeeText('Mantenimiento de equipos')
        ->assertSee('href="#mantenimiento"', false)
        ->assertSee('href="'.route('login').'"', false);
});

test('the homepage links signed-in users to their dashboard', function () {
    $this->actingAs(User::factory()->make())
        ->get(route('home'))
        ->assertOk()
        ->assertSee('href="'.route('dashboard').'"', false)
        ->assertSeeText('Abrir el panel')
        ->assertDontSeeText('Iniciar sesión');
});

test('error pages use the branded layout and default to light', function (int $status, string $heading) {
    config(['app.debug' => false]);

    if ($status !== 404) {
        Route::get('/error-page-test', static fn () => abort($status));
    }

    $this->get('/error-page-test')
        ->assertStatus($status)
        ->assertSeeText($heading)
        ->assertSee('signal-panel', false)
        ->assertSee('href="'.route('home').'"', false)
        ->assertSee('>'.$status.'</p>', false)
        ->assertSee("preferences.includes(preference) ? preference : 'light'", false);
})->with([
    '403' => [403, 'Acceso denegado'],
    '404' => [404, 'Página no encontrada'],
    '419' => [419, 'Página expirada'],
    '500' => [500, 'Error interno del servidor'],
]);
