<?php

namespace App\Models;

use App\Enums\TicketCategory;
use App\Enums\TicketImpact;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Enums\TicketUrgency;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Ticket extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia, SoftDeletes;

    protected $fillable = [
        'title',
        'description',
        'status',
        'priority',
        'impact',
        'urgency',
        'category',
        'assigned_to',
        'created_by',
        'team_id',
        'due_date',
        'sla_due_at',
        'equipment_id',
        'location',
        'maintenance_type',
    ];

    protected function casts(): array
    {
        return [
            'due_date' => 'datetime',
            'sla_due_at' => 'datetime',
            'status' => TicketStatus::class,
            'priority' => TicketPriority::class,
            'impact' => TicketImpact::class,
            'urgency' => TicketUrgency::class,
            'category' => TicketCategory::class,
        ];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('attachments')->useDisk('local');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class, 'equipment_id');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function activities(): HasMany
    {
        return $this->hasMany(Activity::class);
    }

    public function scopeOverdue(Builder $query): Builder
    {
        return $query->where('status', '!=', TicketStatus::Cerrado)
            ->whereRaw('COALESCE(sla_due_at, due_date) < ?', [now()]);
    }

    public function scopeUnassigned(Builder $query): Builder
    {
        return $query->where('status', '!=', TicketStatus::Cerrado)->whereNull('assigned_to');
    }

    public function scopeOrderByDeadline(Builder $query): Builder
    {
        return $query->orderByRaw('CASE WHEN COALESCE(sla_due_at, due_date) IS NULL THEN 1 ELSE 0 END')
            ->orderByRaw('COALESCE(sla_due_at, due_date)');
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $query->when(
            ! $user->hasAnyRole(['Admin', 'Agente']),
            fn (Builder $q) => $q->where('created_by', $user->id),
        );
    }
}
