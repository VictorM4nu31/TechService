<?php

use App\Livewire\TicketCreate;
use App\Models\Client;
use App\Models\Comment;
use App\Models\Equipment;
use App\Models\Ticket;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Dom\HTMLDocument;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
});

test('un cliente no puede ver el listado de equipos tecnicos (teams)', function () {
    $client = User::factory()->create()->assignRole('Cliente');

    $this->actingAs($client)->get(route('teams.index'))->assertForbidden();
});

test('un agente puede ver el listado de equipos tecnicos (teams)', function () {
    $agent = User::factory()->create()->assignRole('Agente');

    $this->actingAs($agent)->get(route('teams.index'))->assertOk();
});

test('un admin puede ver el listado de equipos tecnicos (teams)', function () {
    $admin = User::factory()->create()->assignRole('Admin');

    $this->actingAs($admin)->get(route('teams.index'))->assertOk();
});

test('un agente puede ver el inventario completo de equipos', function () {
    $owner = User::factory()->create()->assignRole('Cliente');
    $agent = User::factory()->create()->assignRole('Agente');
    $equipment = Equipment::factory()->create(['user_id' => $owner->id, 'name' => 'Equipo QA Agente']);

    $this->assertTrue($agent->can('view', $equipment));

    $this->actingAs($agent)->get(route('equipment.show', $equipment))->assertOk();
    $this->actingAs($agent)->get(route('equipment.index'))->assertOk();
});

test('un cliente solo ve sus propios equipos en el indice', function () {
    $owner = User::factory()->create()->assignRole('Cliente');
    $other = User::factory()->create()->assignRole('Cliente');

    Equipment::factory()->create(['user_id' => $owner->id, 'name' => 'Equipo Propio QA']);
    Equipment::factory()->create(['user_id' => $other->id, 'name' => 'Equipo Ajeno QA']);

    $this->actingAs($owner)->get(route('equipment.index'))
        ->assertSee('Equipo Propio QA')
        ->assertDontSee('Equipo Ajeno QA');
});

test('maintenance store exige autorizacion de staff aunque el form request tambien la valide', function () {
    $client = User::factory()->create()->assignRole('Cliente');
    $equipment = Equipment::factory()->create();

    $this->actingAs($client)->post(route('maintenance-schedules.store'), [
        'equipment_id' => $equipment->id,
        'name' => 'Tarea QA',
        'frequency_days' => 30,
    ])->assertForbidden();
});

test('la cola tolera filtros con valores no escalares', function () {
    $client = User::factory()->create()->assignRole('Cliente');

    $this->actingAs($client)->get(route('tickets.index', [
        'search' => ['valor'],
        'status' => ['Abierto'],
        'category' => ['Correctivo'],
    ]))->assertOk()->assertSee(__('Todos los Tickets'));
});

test('los adjuntos privados del ticket y sus comentarios requieren acceso al ticket', function () {
    Storage::fake('local');
    Storage::fake('public');
    $owner = User::factory()->create()->assignRole('Cliente');
    $other = User::factory()->create()->assignRole('Cliente');
    $ticket = Ticket::factory()->create(['created_by' => $owner->id]);
    $otherTicket = Ticket::factory()->create(['created_by' => $owner->id]);
    $comment = Comment::query()->create([
        'ticket_id' => $ticket->id,
        'user_id' => $owner->id,
        'content' => 'Comentario con adjunto.',
    ]);

    $ticketAttachment = $ticket->addMedia(UploadedFile::fake()->image('reporte.png'))->toMediaCollection('attachments');
    $commentAttachment = $comment->addMedia(UploadedFile::fake()->create('informe.pdf', 10, 'application/pdf'))->toMediaCollection('attachments');

    foreach ([$ticketAttachment, $commentAttachment] as $attachment) {
        expect($attachment->disk)->toBe('local');
        Storage::disk('local')->assertExists($attachment->getPathRelativeToRoot());
        Storage::disk('public')->assertMissing($attachment->getPathRelativeToRoot());
    }

    $attachmentUrl = route('tickets.attachments.show', [$ticket, $ticketAttachment]);

    $this->get($attachmentUrl)->assertRedirect(route('login'));
    $this->actingAs($other)->get($attachmentUrl)->assertForbidden();
    $this->actingAs($owner)->get(route('tickets.attachments.show', [$otherTicket, $ticketAttachment]))->assertNotFound();
    $this->get($attachmentUrl)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
    $this->get(route('tickets.attachments.show', [$ticket, $commentAttachment]))->assertDownload('informe.pdf');
    $this->get(route('tickets.show', $ticket))->assertSee(route('tickets.attachments.show', [$ticket, $commentAttachment]));
});

test('crear, guardar borrador y editar validan los límites de texto del ticket', function () {
    $client = User::factory()->create()->assignRole('Cliente');
    $ticket = Ticket::factory()->create(['created_by' => $client->id, 'status' => 'Abierto']);
    $title = str_repeat('a', 256);

    $this->actingAs($client);
    Livewire::test(TicketCreate::class)
        ->set('title', $title)
        ->call('saveDraft')
        ->assertHasErrors(['title' => 'max'])
        ->set('description', 'Descripción válida.')
        ->call('save')
        ->assertHasErrors(['title' => 'max']);

    Livewire::test('tickets.edit', ['ticket' => $ticket])
        ->set('title', $title)
        ->call('save')
        ->assertHasErrors(['title' => 'max']);
});

test('buscar por número de ticket admite el prefijo numeral', function () {
    $client = User::factory()->create()->assignRole('Cliente');
    $ticket = Ticket::factory()->create(['created_by' => $client->id, 'title' => 'Incidencia para búsqueda directa']);

    $this->actingAs($client)->get(route('tickets.index', ['search' => '#'.$ticket->id]))
        ->assertOk()
        ->assertSee($ticket->title);
});

test('la creación de tickets rechaza tipos de archivo no permitidos', function () {
    $client = User::factory()->create()->assignRole('Cliente');
    $title = 'Incidencia con archivo de texto';

    $this->actingAs($client);
    Livewire::test(TicketCreate::class)
        ->set('title', $title)
        ->set('description', 'Descripción válida para comprobar los archivos.')
        ->set('attachments', [UploadedFile::fake()->create('notas.txt', 1, 'text/plain')])
        ->call('save')
        ->assertHasErrors(['attachments.0' => 'mimes']);

    $this->assertDatabaseMissing('tickets', ['title' => $title]);
});

test('el historial de un equipo aplica la misma visibilidad que la cola de tickets', function () {
    $owner = User::factory()->create()->assignRole('Cliente');
    $other = User::factory()->create()->assignRole('Cliente');
    $agent = User::factory()->create()->assignRole('Agente');
    $equipment = Equipment::factory()->create(['user_id' => $owner->id]);
    $ownTicket = Ticket::factory()->create(['created_by' => $owner->id, 'equipment_id' => $equipment->id]);
    $otherTicket = Ticket::factory()->create(['created_by' => $other->id, 'equipment_id' => $equipment->id]);

    $this->actingAs($owner)->get(route('equipment.show', $equipment))
        ->assertOk()
        ->assertSee($ownTicket->title)
        ->assertDontSee($otherTicket->title);

    $this->actingAs($agent)->get(route('equipment.show', $equipment))
        ->assertOk()
        ->assertSee($otherTicket->title)
        ->assertDontSee(route('equipment.edit', $equipment));

    $this->get(route('equipment.index'))->assertDontSee(route('equipment.edit', $equipment));
});

test('el listado de clientes ofrece eliminar solo al administrador', function () {
    $client = Client::query()->latest('id')->firstOrFail();
    $deleteForm = 'action="'.route('clients.destroy', $client).'"';

    $this->actingAs(User::factory()->create()->assignRole('Agente'))
        ->get(route('clients.index'))->assertOk()->assertDontSee($deleteForm, false);
    $this->get(route('clients.show', $client))->assertOk()->assertDontSee($deleteForm, false);

    $this->actingAs(User::factory()->create()->assignRole('Admin'))
        ->get(route('clients.index'))->assertOk()->assertSee($deleteForm, false);
});

test('la barra indica solo el destino activo y mantiene perfil en el menú de cuenta', function () {
    $admin = User::factory()->create()->assignRole('Admin');
    $this->actingAs($admin);

    foreach ([
        [['status' => 'Abierto'], 'Tickets abiertos'],
        [['category' => 'Emergencia'], 'Emergencias'],
        [['search' => 'impresora'], 'Todos los tickets'],
        [['status' => 'Abierto', 'category' => 'Emergencia'], 'Todos los tickets'],
    ] as [$filters, $label]) {
        $response = $this->get(route('tickets.index', $filters))->assertOk();
        $document = HTMLDocument::createFromString($response->getContent(), LIBXML_NOERROR);
        $currentItems = $document->querySelectorAll('[data-flux-sidebar-item][data-current]');
        expect($currentItems->length)->toBe(1)
            ->and(trim($currentItems->item(0)->textContent))->toStartWith($label)
            ->and($document->querySelector('[data-flux-sidebar-item][href="'.route('profile.edit').'"]'))->toBeNull();
    }
});

test('el buscador y la barra ofrecen las mismas opciones al cliente', function () {
    $response = $this->actingAs(User::factory()->create()->assignRole('Cliente'))
        ->get(route('dashboard'))->assertOk();
    $document = HTMLDocument::createFromString($response->getContent(), LIBXML_NOERROR);
    $quickLinks = $document->querySelector('nav[aria-label="Acciones rápidas"]');

    expect($quickLinks->textContent)->toContain('Mis solicitudes', 'Nueva solicitud', 'Solicitudes abiertas', 'Mis equipos')
        ->not->toContain('Emergencias', 'Plantilla técnica', 'Programaciones');
});
