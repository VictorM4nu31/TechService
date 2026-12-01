<?php

namespace App\Http\Controllers;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Activity;
use App\Models\Ticket;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();
        $cacheKey = "dashboard:{$user->id}";

        $data = cache()->remember($cacheKey, 60, function () use ($user) {
            $stats = [
                'total' => Ticket::visibleTo($user)->count(),
                'open' => Ticket::visibleTo($user)->where('status', TicketStatus::Abierto)->count(),
                'in_progress' => Ticket::visibleTo($user)->where('status', TicketStatus::EnProgreso)->count(),
                'resolved' => Ticket::visibleTo($user)->where('status', TicketStatus::Cerrado)->count(),
                'overdue' => Ticket::visibleTo($user)->overdue()->count(),
                'unassigned' => Ticket::visibleTo($user)->unassigned()->count(),
            ];

            $pendingTickets = Ticket::visibleTo($user)
                ->whereIn('status', [TicketStatus::Abierto, TicketStatus::EnProgreso])
                ->with(['assignee', 'equipment']);

            $criticalTickets = (clone $pendingTickets)->where('priority', TicketPriority::Alta)
                ->latest()
                ->take(3)
                ->get();

            $nextActions = $pendingTickets
                ->orderByDeadline()
                ->orderByRaw("CASE priority WHEN 'Alta' THEN 1 WHEN 'Media' THEN 2 ELSE 3 END")
                ->latest()
                ->take(8)
                ->get()
                ->concat($criticalTickets)
                ->unique('id')
                ->sortBy(fn (Ticket $ticket): string => ($ticket->sla_due_at ?? $ticket->due_date)?->toDateTimeString() ?? '9999-12-31');

            $activities = Activity::with(['user', 'ticket'])
                ->when(! $user->hasAnyRole(['Admin', 'Agente']), fn ($q) => $q
                    ->whereHas('ticket', fn ($sq) => $sq->where('created_by', $user->id))
                    ->orWhere('user_id', $user->id))
                ->latest()->take(10)->get();

            return compact('stats', 'nextActions', 'activities');
        });

        return view('dashboard', $data);
    }
}
