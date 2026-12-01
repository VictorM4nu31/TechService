<?php

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk()
        ->assertSee('workspace-summary', false)
        ->assertSee('aria-label="Cerrar navegación"', false)
        ->assertSee(route('tickets.index', ['focus' => 'overdue']))
        ->assertSeeText('Qué necesita atención');
});

test('el dashboard muestra los contadores reales de tickets', function () {
    $this->seed(RoleAndPermissionSeeder::class);

    $user = User::factory()->create()->assignRole('Cliente');
    Ticket::factory()->create([
        'created_by' => $user->id,
        'title' => 'Solicitud del dashboard',
        'status' => TicketStatus::Abierto,
    ]);

    $response = $this->actingAs($user)->get(route('dashboard'));

    $response->assertOk()
        ->assertSee('Qué necesita atención')
        ->assertSee('Próximas acciones')
        ->assertSee('Buscar o ejecutar')
        ->assertSee('Solicitud del dashboard');
});

test('la cola de vencidos coincide con el panel y respeta el alcance del cliente', function () {
    $this->freezeTime();
    $this->seed(RoleAndPermissionSeeder::class);

    $user = User::factory()->create()->assignRole('Cliente');
    $anotherUser = User::factory()->create()->assignRole('Cliente');
    $tickets = Ticket::factory()->state([
        'created_by' => $user->id,
        'status' => TicketStatus::Abierto,
    ]);

    $tickets->create(['title' => 'Vencido anterior', 'sla_due_at' => null, 'due_date' => now()->subDays(2)]);
    $tickets->create(['title' => 'SLA vencido reciente', 'sla_due_at' => now()->subDay(), 'due_date' => null]);
    $tickets->create(['title' => 'SLA futuro prevalece', 'sla_due_at' => now()->addDay(), 'due_date' => now()->subDays(3)]);
    $tickets->create(['title' => 'Ticket cerrado vencido', 'sla_due_at' => now()->subDay(), 'status' => TicketStatus::Cerrado]);
    $tickets->create(['title' => 'Ticket ajeno vencido', 'sla_due_at' => now()->subDay(), 'created_by' => $anotherUser->id]);

    $this->actingAs($user)->get(route('dashboard'))
        ->assertOk()
        ->assertViewHas('stats', fn (array $stats): bool => $stats['overdue'] === 2)
        ->assertSeeInOrder(['Vencido anterior', 'SLA vencido reciente']);

    $this->get(route('tickets.index', ['focus' => 'overdue']))
        ->assertOk()
        ->assertSeeText('Tickets con SLA vencido')
        ->assertSeeInOrder(['Vencido anterior', 'SLA vencido reciente'])
        ->assertDontSeeText('SLA futuro prevalece')
        ->assertDontSeeText('Ticket cerrado vencido')
        ->assertDontSeeText('Ticket ajeno vencido');

    $this->post(route('ticket-views.store'), ['name' => 'Vencimientos', 'filters' => ['focus' => 'overdue']])
        ->assertRedirect(route('tickets.index', ['focus' => 'overdue']));

    $this->assertDatabaseHas('saved_views', ['name' => 'Vencimientos', 'user_id' => $user->id]);
});
