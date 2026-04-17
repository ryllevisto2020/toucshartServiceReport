<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Crypt; // ✅ <-- Add this line

class ServiceRecord extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'machine_id',
        'service_type',
        'other_service_type',
        'identification_verification',
        'root_cause_findings',
        'action_taken',
        'equipment_status',
        'recommendations',
        'parts_replaced',
        'approved_by',
        'service_engineer',
        'service_engineer_department',
        'service_date',
        'service_images',
        'before_images',
        'after_images',
        'calibration_images',
        'medtech_signature',
        'completed_by_user_id',
        'completion_notes'
    ];

    protected $casts = [
        'service_date' => 'datetime',
        'service_images' => 'array',
        'before_images' => 'array',
        'after_images' => 'array',
        'calibration_images' => 'array',
        'parts_replaced' => 'array',
        'service_type' => 'array',
    ];

    protected $dates = [
        'service_date',
        'created_at',
        'updated_at',
        'deleted_at'
    ];

    // ======================
    // RELATIONSHIPS
    // ======================
    public function machine()
    {
        return $this->belongsTo(Machine::class);
    }

    public function completedBy()
    {
        return $this->belongsTo(User::class, 'completed_by_user_id');
    }

    // ======================
    // ACCESSORS
    // ======================
    protected function getImageUrls(?array $images): array
    {
        if (!$images) {
            return [];
        }

        return collect($images)->map(fn($img) => Storage::url($img))->toArray();
    }
    public function getMedtechSignatureUrlAttribute()
    {
        if (!$this->medtech_signature) {
            return null;
        }

        return Storage::url($this->medtech_signature);
    }

    public function getServiceImagesUrlsAttribute()
    {
        return $this->getImageUrls($this->service_images);
    }

    public function getBeforeImagesUrlsAttribute()
    {
        return $this->getImageUrls($this->before_images);
    }

    public function getAfterImagesUrlsAttribute()
    {
        return $this->getImageUrls($this->after_images);
    }

    public function getCalibrationImagesUrlsAttribute()
    {
        return $this->getImageUrls($this->calibration_images);
    }

    public function getFormattedServiceDateAttribute()
    {
        return $this->service_date ? $this->service_date->format('M d, Y g:i A') : 'N/A';
    }

    public function getServiceTypeDisplayAttribute()
    {
        if (!$this->service_type) {
            return 'Not specified';
        }

        $types = collect($this->service_type);

        if ($types->contains('Others') && $this->other_service_type) {
            $types = $types->reject('Others')->push($this->other_service_type);
        }

        return $types->implode(', ');
    }

    public function getPartsReplacedDisplayAttribute()
    {
        if (!$this->parts_replaced || empty($this->parts_replaced)) {
            return 'No parts replaced';
        }

        return collect($this->parts_replaced)->map(function ($part) {
            $qty = $part['qty'] ?? '';
            $particulars = $part['particulars'] ?? '';
            $si_dr_no = $part['si_dr_no'] ?? '';
            return trim("{$qty} {$particulars} (S.I./D.R.: {$si_dr_no})");
        })->filter()->implode('; ');
    }

    // ======================
    // SCOPES
    // ======================
    public function scopeRecent($query, $days = 30)
    {
        return $query->where('service_date', '>=', now()->subDays($days));
    }

    public function scopeByEngineer($query, $engineer)
    {
        return $query->where('service_engineer', $engineer);
    }

    public function scopeByServiceType($query, $type)
    {
        return $query->whereJsonContains('service_type', $type);
    }

    public function scopeWithImages($query)
    {
        return $query->where(function ($q) {
            $q->whereNotNull('service_images')->where('service_images', '!=', '[]')
              ->orWhereNotNull('before_images')->where('before_images', '!=', '[]')
              ->orWhereNotNull('after_images')->where('after_images', '!=', '[]')
              ->orWhereNotNull('calibration_images')->where('calibration_images', '!=', '[]');
        });
    }
    // ======================
    // STATISTICS
    // ======================
    public static function getStatistics($machineId = null)
    {
        $query = static::query();

        if ($machineId) {
            $query->where('machine_id', $machineId);
        }

        return [
            'total_services' => $query->count(),
            'recent_services' => $query->recent()->count(),
            'services_with_images' => $query->withImages()->count(),
            'unique_engineers' => $query->distinct('service_engineer')->count('service_engineer'),
            'most_common_service_type' => static::getMostCommonServiceType($machineId),
        ];
    }

    public static function getMostCommonServiceType($machineId = null)
    {
        $query = static::query();

        if ($machineId) {
            $query->where('machine_id', $machineId);
        }

        $records = $query->whereNotNull('service_type')->get();
        $typeCounts = [];

        foreach ($records as $record) {
            if ($record->service_type) {
                foreach ($record->service_type as $type) {
                    $typeCounts[$type] = ($typeCounts[$type] ?? 0) + 1;
                }
            }
        }

        if (empty($typeCounts)) {
            return null;
        }

        arsort($typeCounts);
        return array_key_first($typeCounts);
    }
}
