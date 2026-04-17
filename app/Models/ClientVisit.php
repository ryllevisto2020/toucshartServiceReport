<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

class ClientVisit extends Model
{
    use HasFactory;

    protected $fillable = [
        'shift_assignment_id',
        'client_id',
        'user_id',
        'visit_date',
        'scheduled_start_time',
        'scheduled_end_time',
        'actual_start_time',
        'actual_end_time',
        'agenda',
        'checklist_items',
        'status',
        'completion_notes',
        'display_order',
    ];

    protected $casts = [
        'visit_date' => 'date',
        'actual_start_time' => 'datetime',
        'actual_end_time' => 'datetime',
        'checklist_items' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public const STATUSES = [
        'pending' => ['label' => 'Pending', 'icon' => '⏳', 'color' => '#f59e0b'],
        'in_progress' => ['label' => 'In Progress', 'icon' => '▶️', 'color' => '#3b82f6'],
        'completed' => ['label' => 'Completed', 'icon' => '✓', 'color' => '#22c55e'],
        'missed' => ['label' => 'Missed', 'icon' => '✗', 'color' => '#ef4444'],
        'cancelled' => ['label' => 'Cancelled', 'icon' => '🚫', 'color' => '#6b7280'],
    ];

    // Relationships
    public function shiftAssignment(): BelongsTo
    {
        return $this->belongsTo(ShiftAssignment::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Scopes
    public function scopeForDate($query, $date)
    {
        return $query->where('visit_date', $date);
    }

    public function scopeForUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    public function scopeForClient($query, $clientId)
    {
        return $query->where('client_id', $clientId);
    }

    public function scopeWithStatus($query, $status)
    {
        return $query->where('status', $status);
    }

    // Accessors
    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status]['label'] ?? ucfirst($this->status);
    }

    public function getStatusIconAttribute(): string
    {
        return self::STATUSES[$this->status]['icon'] ?? '';
    }

    public function getStatusColorAttribute(): string
    {
        return self::STATUSES[$this->status]['color'] ?? '#000000';
    }

    public function getAgendaItemsAttribute(): array
    {
        if (empty($this->agenda)) {
            return [];
        }
        
        return array_filter(array_map('trim', explode("\n", $this->agenda)));
    }

    public function getDurationFormattedAttribute(): ?string
    {
        if (!$this->actual_start_time || !$this->actual_end_time) {
            return null;
        }

        $minutes = $this->actual_start_time->diffInMinutes($this->actual_end_time);
        $hours = floor($minutes / 60);
        $mins = $minutes % 60;

        if ($hours > 0) {
            return $hours . 'h ' . $mins . 'm';
        }
        
        return $mins . 'm';
    }

    public function getChecklistProgressAttribute(): array
    {
        $items = $this->agenda_items;
        if (empty($items)) {
            return ['total' => 0, 'completed' => 0, 'percentage' => 0];
        }

        $total = count($items);
        $completed = 0;

        if (is_array($this->checklist_items)) {
            foreach ($this->checklist_items as $item) {
                if (isset($item['completed']) && $item['completed']) {
                    $completed++;
                }
            }
        }

        return [
            'total' => $total,
            'completed' => $completed,
            'percentage' => $total > 0 ? round(($completed / $total) * 100) : 0
        ];
    }

    // Session Management
    public function startSession(): void
    {
        $this->update([
            'status' => 'in_progress',
            'actual_start_time' => now(),
        ]);
    }

    public function completeSession(?string $notes = null): void
    {
        $this->update([
            'status' => 'completed',
            'actual_end_time' => now(),
            'completion_notes' => $notes,
        ]);
    }

    public function cancelVisit(?string $reason = null): void
    {
        $this->update([
            'status' => 'cancelled',
            'completion_notes' => $reason,
        ]);
    }

    // Helper Methods
    public function canStart(): bool
    {
        return $this->status === 'pending' && 
               $this->visit_date->isToday();
    }

    public function canComplete(): bool
    {
        return $this->status === 'in_progress';
    }

    public function isOverdue(): bool
    {
        return $this->status === 'pending' && 
               $this->visit_date->isPast();
    }

    // Auto-update missed visits
    public static function updateMissedVisits(): void
    {
        self::where('status', 'pending')
            ->where('visit_date', '<', now()->startOfDay())
            ->update(['status' => 'missed']);
    }
}