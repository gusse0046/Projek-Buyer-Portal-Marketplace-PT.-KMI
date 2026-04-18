<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalesOrderDraft extends Model
{
    protected $fillable = [
        'email_id',
        'pdf_processing_id',
        'buyer_user_id',
        // ORDER_HEADER_IN
        'doc_type',
        'sales_org',
        'distr_chan',
        'division',
        'sales_grp',
        'sales_off',
        'purch_date',
        'incoterms1',
        'incoterms2',
        'pmnttrms',
        'purch_no_c',
        // ORDER_PARTNERS
        'partn_role',
        'partn_numb',
        // Manual input field
        'buyer_name',
        // Field untuk RFC Z_FM_CREATE_SO
        'plant',
        'order_type',
        // Items & Schedules
        'order_items',
        'order_schedules',
        // Extraction metadata
        'extraction_warnings',
        'is_verified',
        'extracted_data',
        'verified_at',
        'verified_by',
        // SAP Response
        'sap_sales_document',
        'sap_so_number',
        'sap_response',
        'sap_errors',
        'sap_error_message',
        // Status
        'status',
        'notes',
        'submitted_at',
        'created_in_sap_at',
    ];

    protected $casts = [
        'purch_date' => 'date',
        'order_items' => 'array',
        'order_schedules' => 'array',
        'extraction_warnings' => 'array',
        'extracted_data' => 'array',
        'sap_response' => 'array',
        'sap_errors' => 'array',
        'is_verified' => 'boolean',
        'submitted_at' => 'datetime',
        'verified_at' => 'datetime',
        'created_in_sap_at' => 'datetime',
    ];

    // ============================================
    // RELATIONSHIPS
    // ============================================

    public function email(): BelongsTo
    {
        return $this->belongsTo(Email::class);
    }

    public function pdfProcessing(): BelongsTo
    {
        return $this->belongsTo(PdfProcessing::class);
    }

    public function verifiedByUser(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'verified_by');
    }

    public function buyerUser(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'buyer_user_id');
    }

    // ============================================
    // MODEL EVENTS - AUTO ACTIONS ON SAVE
    // ============================================
    
    /**
     * Boot method for auto-actions when saving draft
     * 
     * 1. Force EXPORT order type (company policy)
     * 2. Auto-link buyer user based on buyer_name
     */
    protected static function booted()
    {
        static::saving(function ($draft) {
            // ============================================
            // COMPANY POLICY: Force EXPORT order type
            // All orders MUST be EXPORT (ZOR1)
            // This ensures consistency and prevents errors
            // ============================================
            $draft->order_type = 'EXPORT';
            $draft->doc_type = 'ZOR1';
            $draft->distr_chan = '10';
            
            // ============================================
            // AUTO-LINK BUYER USER
            // Link draft to buyer user based on buyer_name
            // ============================================
            if (!empty($draft->buyer_name) && empty($draft->buyer_user_id)) {
                $buyerUser = \App\Models\User::where('role', 'buyer')
                    ->where('buyer_name', 'LIKE', '%' . $draft->buyer_name . '%')
                    ->first();
                    
                if ($buyerUser) {
                    $draft->buyer_user_id = $buyerUser->id;
                }
            }
        });
    }

    // ============================================
    // STATUS CHECK METHODS
    // ============================================

    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    public function isReady(): bool
    {
        return $this->status === 'ready';
    }

    public function isSubmitted(): bool
    {
        return $this->status === 'submitted';
    }

    public function isCreated(): bool
    {
        return $this->status === 'created';
    }

    public function isFailed(): bool
    {
        return $this->status === 'failed';
    }

    // ============================================
    // VALIDATION METHODS
    // ============================================

    /**
     * Check if required manual fields are filled
     */
    public function hasRequiredManualFields(): bool
    {
        return !empty($this->buyer_name) 
            && !empty($this->plant);
            // Note: order_type check removed karena always EXPORT
    }

    /**
     * Check if draft is ready for SAP submission
     */
    public function isReadyForSubmission(): bool
    {
        // Check required manual fields
        if (!$this->hasRequiredManualFields()) {
            return false;
        }

        // Check data is verified
        if (!$this->is_verified) {
            return false;
        }

        // Check has at least 1 item
        if (empty($this->order_items) || count($this->order_items) === 0) {
            return false;
        }

        // Check PO Number is not empty
        if (empty($this->purch_no_c)) {
            return false;
        }

        return true;
    }

    /**
     * Get validation errors
     */
    public function getValidationErrors(): array
    {
        $errors = [];

        if (empty($this->buyer_name)) {
            $errors[] = 'Buyer Name is required';
        }

        if (empty($this->plant)) {
            $errors[] = 'Plant is required (SURABAYA or SEMARANG)';
        }

        // order_type validation removed - always EXPORT

        if (empty($this->purch_no_c)) {
            $errors[] = 'PO Number is required';
        }

        if (empty($this->order_items) || count($this->order_items) === 0) {
            $errors[] = 'At least one line item is required';
        }

        if (!$this->is_verified) {
            $errors[] = 'Data must be verified before submission';
        }

        return $errors;
    }

    /**
     * Check if has extraction warnings
     */
    public function hasExtractionWarnings(): bool
    {
        return !empty($this->extraction_warnings) && count($this->extraction_warnings) > 0;
    }

    // ============================================
    // SAP HELPER METHODS
    // ============================================

    /**
     * Get SAP Plant code based on plant selection
     */
    public function getSapPlantCode(): string
    {
        return match(strtoupper($this->plant ?? 'SURABAYA')) {
            'SURABAYA' => '2000',
            'SEMARANG' => '3000',
            default => '2000'
        };
    }

    /**
     * Get SAP Doc Type - Always ZOR1 (EXPORT)
     */
    public function getSapDocType(): string
    {
        // Always return ZOR1 for EXPORT
        return 'ZOR1';
    }

    /**
     * Get SAP Distribution Channel - Always 10 (EXPORT)
     */
    public function getSapDistrChan(): string
    {
        // Always return 10 for EXPORT
        return '10';
    }

    /**
     * Get SAP Sales Office based on plant
     */
    public function getSapSalesOff(): string
    {
        return match(strtoupper($this->plant ?? 'SURABAYA')) {
            'SURABAYA' => '1000',
            'SEMARANG' => '1001',
            default => '1000'
        };
    }

    // ============================================
    // DATA ACCESSOR METHODS
    // ============================================

    /**
     * Get formatted extracted data
     */
    public function getFormattedExtractedData(): array
    {
        if (!empty($this->extracted_data)) {
            return $this->extracted_data;
        }

        return $this->mapToNewFormat();
    }

    /**
     * Map data to new format
     */
    protected function mapToNewFormat(): array
    {
        $items = [];
        
        foreach ($this->order_items ?? [] as $item) {
            $items[] = [
                'po_number' => $this->purch_no_c,
                'buyer_name' => $this->buyer_name ?? '',
                'sku' => $item['SKU'] ?? $item['sku'] ?? '',
                'material_description' => $item['MATERIAL_DESCRIPTION'] ?? $item['DESCRIPTION'] ?? $item['description'] ?? '',
                'qty' => floatval($item['QTY'] ?? $item['qty'] ?? 0),
                'doc_type' => 'ZOR1', // Always EXPORT
                'plant' => $this->plant ?? 'SURABAYA',
                'order_type' => 'EXPORT', // Always EXPORT
                'vendor_pn' => $item['VENDOR_PN'] ?? $item['vendor_pn'] ?? '',
                'upc_gtin' => $item['UPC_GTIN'] ?? $item['upc_gtin'] ?? '',
                'unit_price' => floatval($item['UNIT_PRICE'] ?? $item['unit_price'] ?? 0),
                'uom' => $item['UOM'] ?? $item['uom'] ?? 'EA',
                'item_total' => floatval($item['ITEM_TOTAL'] ?? $item['item_total'] ?? 0),
                'line' => $item['LINE'] ?? $item['line'] ?? '',
            ];
        }

        return [
            'header' => [
                'po_number' => $this->purch_no_c,
                'buyer_name' => $this->buyer_name ?? '',
                'plant' => $this->plant ?? 'SURABAYA',
                'order_type' => 'EXPORT',
                'doc_type' => 'ZOR1',
                'po_date' => $this->purch_date ? $this->purch_date->format('Y-m-d') : null,
            ],
            'items' => $items,
        ];
    }

    // ============================================
    // SAP BAPI STRUCTURE METHODS
    // ============================================

    /**
     * Get ORDER_HEADER_IN structure for SAP BAPI
     */
    public function getOrderHeaderIn(): array
    {
        return [
            'DOC_TYPE' => 'ZOR1', // Always EXPORT
            'SALES_ORG' => '1000',
            'DISTR_CHAN' => '10', // Always EXPORT
            'DIVISION' => '00',
            'SALES_GRP' => '100',
            'SALES_OFF' => $this->getSapSalesOff(),
            'PURCH_DATE' => $this->purch_date ? $this->purch_date->format('d.m.Y') : null,
            'INCOTERMS1' => $this->incoterms1 ?? 'FOB',
            'INCOTERMS2' => $this->incoterms2 ?? 'INDONESIA',
            'PMNTTRMS' => $this->pmnttrms ?? 'Z030',
            'PURCH_NO_C' => $this->purch_no_c,
        ];
    }

    /**
     * Get ORDER_HEADER_INX structure for SAP BAPI
     */
    public function getOrderHeaderInx(): array
    {
        $inx = ['UPDATEFLAG' => 'I'];
        
        $fields = ['DOC_TYPE', 'SALES_ORG', 'DISTR_CHAN', 'DIVISION', 'SALES_GRP', 
                   'SALES_OFF', 'PURCH_DATE', 'INCOTERMS1', 'INCOTERMS2', 'PMNTTRMS', 'PURCH_NO_C'];
        
        foreach ($fields as $field) {
            $inx[$field] = 'X';
        }
        
        return $inx;
    }

    /**
     * Get ORDER_PARTNERS structure for SAP BAPI
     */
    public function getOrderPartners(): array
    {
        return [
            [
                'PARTN_ROLE' => $this->partn_role ?? 'AG',
                'PARTN_NUMB' => $this->partn_numb,
            ]
        ];
    }

    /**
     * Get ORDER_ITEMS_IN structure for SAP BAPI
     */
    public function getOrderItemsIn(): array
    {
        return $this->order_items ?? [];
    }

    /**
     * Get ORDER_ITEMS_INX structure for SAP BAPI
     */
    public function getOrderItemsInx(): array
    {
        $items = $this->order_items ?? [];
        $inx = [];
        
        foreach ($items as $item) {
            $inx[] = [
                'ITM_NUMBER' => $item['ITM_NUMBER'] ?? '',
                'MATERIAL' => 'X',
                'PLANT' => 'X',
                'TARGET_QTY' => 'X',
                'TARGET_QU' => 'X',
            ];
        }
        
        return $inx;
    }

    /**
     * Get ORDER_SCHEDULES_IN structure for SAP BAPI
     */
    public function getOrderSchedulesIn(): array
    {
        return $this->order_schedules ?? [];
    }

    /**
     * Get ORDER_SCHEDULES_INX structure for SAP BAPI
     */
    public function getOrderSchedulesInx(): array
    {
        $schedules = $this->order_schedules ?? [];
        $inx = [];
        
        foreach ($schedules as $schedule) {
            $inx[] = [
                'ITM_NUMBER' => $schedule['ITM_NUMBER'] ?? '',
                'REQ_QTY' => 'X',
            ];
        }
        
        return $inx;
    }

    /**
     * Get full BAPI structure
     */
    public function getBapiStructure(): array
    {
        return [
            'ORDER_HEADER_IN' => $this->getOrderHeaderIn(),
            'ORDER_HEADER_INX' => $this->getOrderHeaderInx(),
            'ORDER_PARTNERS' => $this->getOrderPartners(),
            'ORDER_ITEMS_IN' => $this->getOrderItemsIn(),
            'ORDER_ITEMS_INX' => $this->getOrderItemsInx(),
            'ORDER_SCHEDULES_IN' => $this->getOrderSchedulesIn(),
            'ORDER_SCHEDULES_INX' => $this->getOrderSchedulesInx(),
        ];
    }
}