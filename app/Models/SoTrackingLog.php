<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SoTrackingLog extends Model
{
    public $timestamps = false;
    
    protected $fillable = [
        'so_tracking_id',
        'status',
        'description',
        'updated_by',
        'sap_document',
        'sap_data',
        'created_at',
    ];

    protected $casts = [
        'sap_data' => 'array',
        'created_at' => 'datetime',
    ];

    public function tracking(): BelongsTo
    {
        return $this->belongsTo(SoTracking::class, 'so_tracking_id');
    }

    /**
     * Get status info
     */
    public function getStatusInfoAttribute(): array
    {
        return SoTracking::STATUSES[$this->status] ?? [
            'label' => $this->status,
            'icon' => 'fa-circle',
            'color' => 'secondary'
        ];
    }
}