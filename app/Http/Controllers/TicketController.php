<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSavedViewRequest;
use App\Models\SavedView;
use App\Models\Ticket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TicketController extends Controller
{
    public function index(Request $request): View
    {
        $filters = [];
        foreach (['search', 'status', 'category'] as $filter) {
            $value = $request->query->all()[$filter] ?? null;
            $filters[$filter] = is_string($value) ? $value : '';
        }

        $focus = $request->query->all()['focus'] ?? null;
        $filters['focus'] = in_array($focus, ['overdue', 'unassigned'], true) ? $focus : '';

        $tickets = Ticket::query()
            ->when($filters['focus'] === 'overdue', fn ($query) => $query->overdue()->orderByDeadline())
            ->when($filters['focus'] === 'unassigned', fn ($query) => $query->unassigned())
            ->when($filters['status'] !== '', fn ($query) => $query->where('status', $filters['status']))
            ->when($filters['category'] !== '', fn ($query) => $query->where('category', $filters['category']))
            ->when($filters['search'] !== '', function ($query) use ($filters): void {
                $search = $filters['search'];
                $ticketId = filter_var(ltrim($search, '#'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                $query->where(function ($searchQuery) use ($search, $ticketId): void {
                    $searchQuery
                        ->where('title', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%")
                        ->orWhere('location', 'like', "%{$search}%")
                        ->when($ticketId !== false, fn ($query) => $query->orWhere('id', $ticketId))
                        ->orWhereHas('equipment', fn ($equipmentQuery) => $equipmentQuery
                            ->where('name', 'like', "%{$search}%")
                            ->orWhere('serial_number', 'like', "%{$search}%"));
                });
            })
            ->visibleTo(auth()->user())
            ->with(['creator', 'assignee', 'equipment'])
            ->latest()
            ->paginate(15)
            ->appends(array_filter($filters, fn (string $value): bool => $value !== ''));

        $savedViews = SavedView::query()
            ->where(function ($query): void {
                $query->where('user_id', auth()->id())->orWhere('is_shared', true);
            })
            ->latest()
            ->get();

        return view('tickets.index', compact('tickets', 'savedViews', 'filters'));
    }

    public function storeView(StoreSavedViewRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $filters = array_filter($data['filters']);

        SavedView::create([
            'user_id' => auth()->id(),
            'name' => $data['name'],
            'filters' => $filters,
        ]);

        return redirect()->route('tickets.index', $filters)
            ->with('status', __('Vista guardada.'));
    }

    public function create(): View
    {
        return view('tickets.create');
    }

    public function show(Ticket $ticket): View
    {
        $this->authorize('view', $ticket);

        $ticket->load([
            'creator',
            'assignee',
            'equipment',
            'media',
            'comments' => fn ($query) => $query->with(['user', 'media'])->latest()->limit(50),
        ]);

        return view('tickets.show', compact('ticket'));
    }

    public function edit(Ticket $ticket): View
    {
        $this->authorize('update', $ticket);

        return view('tickets.edit', compact('ticket'));
    }

    public function destroy(Ticket $ticket): RedirectResponse
    {
        $this->authorize('delete', $ticket);

        $ticket->delete();

        session()->flash('status', __('Ticket eliminado.'));

        return redirect()->route('tickets.index');
    }
}
