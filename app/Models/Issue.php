<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;

class Issue extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'incident_id',
        'client_name',
        'issue_title',
        'issue_description',
        'reported_by',
        'reporter_position',
        'department',
        'assisted_through',
        'status',
        'resolved_by',
        'reported_at',
        'acknowledged_at',
        'resolved_at',
        'resolution_notes',
        'attachments',
    ];

    protected $casts = [
        'reported_at' => 'datetime',
        'acknowledged_at' => 'datetime',
        'resolved_at' => 'datetime',
        'attachments' => 'array',
    ];

    /**
     * Boot method to handle auto-escalation
     */
    protected static function boot()
    {
        parent::boot();

        // Auto-escalate pending issues to critical after 3 hours
        static::retrieved(function ($issue) {
            if (in_array($issue->status, ['pending', 'ongoing']) && $issue->reported_at) {
                $hoursSinceReported = $issue->reported_at->diffInHours(now());
                
                if ($hoursSinceReported >= 3) {
                    $issue->status = 'critical';
                    $issue->saveQuietly();
                }
            }
        });
    }

    /**
     * Generate unique incident ID
     */
    public static function generateIncidentId(): string
    {
        $lastIssue = self::withTrashed()->orderBy('id', 'desc')->first();
        $number = $lastIssue ? intval(substr($lastIssue->incident_id, 5)) + 1 : 1;
        return 'TMEI-' . str_pad($number, 3, '0', STR_PAD_LEFT);
    }

    /**
     * Scope for filtering by status
     */
    public function scopeByStatus($query, $status)
    {
        return $query->where('status', $status);
    }

    /**
     * Scope to get pending/ongoing issues
     */
    public function scopePendingOrOngoing($query)
    {
        return $query->whereIn('status', ['pending', 'ongoing', 'critical'])
                     ->whereNull('resolved_at');
    }

    /**
     * Check if issue should be escalated to critical
     */
    public function shouldEscalate(): bool
    {
        if (!in_array($this->status, ['pending', 'ongoing']) || !$this->reported_at) {
            return false;
        }
        
        return $this->reported_at->diffInHours(now()) >= 3;
    }

    /**
     * Get hours since reported
     */
    public function getHoursSinceReportedAttribute(): int
    {
        return $this->reported_at ? $this->reported_at->diffInHours(now()) : 0;
    }

    /**
     * Get minutes until escalation
     */
    public function getMinutesUntilEscalationAttribute(): int
    {
        if (!in_array($this->status, ['pending', 'ongoing']) || !$this->reported_at) {
            return 0;
        }
        
        $minutesSinceReported = $this->reported_at->diffInMinutes(now());
        $escalationThresholdMinutes = 180;
        
        return max(0, $escalationThresholdMinutes - $minutesSinceReported);
    }

    /**
     * Get status badge color
     */
    public function getStatusColorAttribute(): string
    {
        if (in_array($this->status, ['pending', 'ongoing']) && $this->shouldEscalate()) {
            $this->status = 'critical';
            $this->saveQuietly();
        }

        return match($this->status) {
            'resolved' => 'status-resolved',
            'pending' => 'status-pending',
            'ongoing' => 'status-ongoing',
            'critical' => 'status-critical',
            default => 'status-pending',
        };
    }

    /**
     * Get current status with auto-escalation check
     */
    public function getCurrentStatusAttribute(): string
    {
        if (in_array($this->status, ['pending', 'ongoing']) && $this->shouldEscalate()) {
            return 'critical';
        }
        return $this->status;
    }

    /**
     * Get attachment count
     */
    public function getAttachmentCountAttribute(): int
    {
        return is_array($this->attachments) ? count($this->attachments) : 0;
    }

    /**
     * Get formatted department name
     */
    public function getDepartmentBadgeAttribute(): string
    {
        if (!$this->department) return '';
        
        $colors = [
            'Information Technology' => 'bg-blue-100 text-blue-800',
            'Technical Engineer' => 'bg-purple-100 text-purple-800',
            'Specialist' => 'bg-green-100 text-green-800',
            'Logistics' => 'bg-orange-100 text-orange-800',
        ];

        return $colors[$this->department] ?? 'bg-gray-100 text-gray-800';
    }
}