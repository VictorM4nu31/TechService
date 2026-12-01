<?php

use App\Http\Controllers\ClientController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EquipmentController;
use App\Http\Controllers\MaintenanceScheduleController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\TicketAttachmentController;
use App\Http\Controllers\TicketController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::middleware(['auth', 'throttle:60,1'])->group(function () {
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('tickets', [TicketController::class, 'index'])->name('tickets.index');
    Route::post('ticket-views', [TicketController::class, 'storeView'])->name('ticket-views.store');
    Route::get('tickets/create', [TicketController::class, 'create'])->name('tickets.create');
    Route::get('tickets/{ticket}', [TicketController::class, 'show'])->name('tickets.show');
    Route::get('tickets/{ticket}/attachments/{attachment}', TicketAttachmentController::class)->name('tickets.attachments.show');
    Route::get('tickets/{ticket}/edit', [TicketController::class, 'edit'])->name('tickets.edit');
    Route::delete('tickets/{ticket}', [TicketController::class, 'destroy'])->name('tickets.destroy');

    Route::get('teams', [TeamController::class, 'index'])->name('teams.index');

    Route::resource('equipment', EquipmentController::class);
    Route::resource('clients', ClientController::class);
    Route::resource('maintenance-schedules', MaintenanceScheduleController::class)->except(['show']);
    Route::get('calendar', function () {
        return view('calendar');
    })->name('calendar');

    Route::post('notifications/read', function () {
        auth()->user()->unreadNotifications()->update(['read_at' => now()]);

        return back();
    })->name('notifications.read');
});

require __DIR__.'/settings.php';
