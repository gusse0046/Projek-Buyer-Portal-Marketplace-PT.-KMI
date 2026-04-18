<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SoTracking extends Model
{
    protected $fillable = [
        'sales_order_draft_id',
        'sap_so_number',
        'current_status',
        'in_production_at',
        'in_warehouse_at',
        'goods_issue_at',
        'production_order',
        'delivery_number',
        'gi_document',
        'shipment_number',
        'carrier_name',
        'tracking_url',
        'notes',
        'estimated_production_date',
        'estimated_delivery_date',
    ];

    protected $casts = [
        'in_production_at' => 'datetime',
        'in_warehouse_at' => 'datetime',
        'goods_issue_at' => 'datetime',
        'estimated_production_date' => 'date',
        'estimated_delivery_date' => 'date',
    ];

    /**
     * Status list - SIMPLIFIED TO 3 STATUSES ONLY
     */
    const STATUSES = [
        'in_production' => [
            'label' => 'In Production',
            'description' => 'Order is currently being manufactured',
            'icon' => 'fa-industry',
            'color' => 'warning'
        ],
        'in_warehouse' => [
            'label' => 'In Warehouse',
            'description' => 'Finished goods have arrived in warehouse',
            'icon' => 'fa-warehouse',
            'color' => 'info'
        ],
        'goods_issue' => [
            'label' => 'Goods Issue (GI)',
            'description' => 'Goods have been issued from warehouse',
            'icon' => 'fa-dolly',
            'color' => 'success'
        ],
    ];

    // ============================================
    // RELATIONSHIPS
    // ============================================

    public function salesOrderDraft(): BelongsTo
    {
        return $this->belongsTo(SalesOrderDraft::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(SoTrackingLog::class)->orderBy('created_at', 'desc');
    }

    // ============================================
    // ACCESSORS
    // ============================================

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->current_status]['label'] ?? $this->current_status;
    }

    public function getStatusIconAttribute(): string
    {
        return self::STATUSES[$this->current_status]['icon'] ?? 'fa-question';
    }

    public function getStatusColorAttribute(): string
    {
        return self::STATUSES[$this->current_status]['color'] ?? 'secondary';
    }

    public function getStatusDescriptionAttribute(): string
    {
        return self::STATUSES[$this->current_status]['description'] ?? '';
    }

    /**
     * Get progress percentage (0-100)
     */
    public function getProgressPercentageAttribute(): int
    {
        $statusOrder = array_keys(self::STATUSES);
        $currentIndex = array_search($this->current_status, $statusOrder);
        
        if ($currentIndex === false) return 0;
        
        // Calculate: (currentIndex + 1) / totalSteps * 100
        return round(($currentIndex + 1) / count($statusOrder) * 100);
    }

    /**
     * Get timeline data for display
     */
    public function getTimelineAttribute(): array
    {
        $timeline = [];
        
        foreach (self::STATUSES as $status => $info) {
            $timestampField = $status . '_at';
            $timestamp = $this->$timestampField;
            
            $timeline[] = [
                'status' => $status,
                'label' => $info['label'],
                'description' => $info['description'],
                'icon' => $info['icon'],
                'color' => $info['color'],
                'completed' => !is_null($timestamp),
                'timestamp' => $timestamp,
                'is_current' => $this->current_status === $status,
            ];
        }
        
        return $timeline;
    }

    // ============================================
    // METHODS
    // ============================================

    /**
     * Update status ke status baru
     */
    public function updateStatus(string $newStatus, ?string $description = null, ?string $sapDocument = null, ?array $sapData = null): bool
    {
        if (!array_key_exists($newStatus, self::STATUSES)) {
            return false;
        }

        $timestampField = $newStatus . '_at';
        
        $this->update([
            'current_status' => $newStatus,
            $timestampField => now(),
        ]);

        // Create log entry
        $this->logs()->create([
            'status' => $newStatus,
            'description' => $description ?? self::STATUSES[$newStatus]['description'],
            'updated_by' => auth()->user()->name ?? 'System',
            'sap_document' => $sapDocument,
            'sap_data' => $sapData,
        ]);

        return true;
    }

    /**
     * Check if status can be updated to new status
     */
    public function canUpdateTo(string $newStatus): bool
    {
        $statusOrder = array_keys(self::STATUSES);
        $currentIndex = array_search($this->current_status, $statusOrder);
        $newIndex = array_search($newStatus, $statusOrder);
        
        // Can only move forward or stay at same status
        return $newIndex !== false && $newIndex >= $currentIndex;
    }

    /**
     * Get next available status
     */
    public function getNextStatus(): ?string
    {
        $statusOrder = array_keys(self::STATUSES);
        $currentIndex = array_search($this->current_status, $statusOrder);
        
        if ($currentIndex === false || $currentIndex >= count($statusOrder) - 1) {
            return null;
        }
        
        return $statusOrder[$currentIndex + 1];
    }

    /**
     * Check if tracking is completed
     */
    public function isCompleted(): bool
    {
        return $this->current_status === 'goods_issue';
    }

    /**
     * Create tracking record for new SO
     */
    public static function createForSalesOrder(SalesOrderDraft $draft): self
    {
        $tracking = self::create([
            'sales_order_draft_id' => $draft->id,
            'sap_so_number' => $draft->sap_so_number,
            'current_status' => 'in_production', // Start with in_production
            'in_production_at' => now(),
        ]);

        // Create initial log
        $tracking->logs()->create([
            'status' => 'in_production',
            'description' => 'Order ' . $draft->sap_so_number . ' has entered production',
            'updated_by' => auth()->user()->name ?? 'System',
        ]);

        return $tracking;
    }
}