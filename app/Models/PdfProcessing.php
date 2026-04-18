<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PdfProcessing extends Model
{
    protected $fillable = [
        'email_id',
        'extracted_text',
        'extracted_json',
        // NEW: Structured data format baru
        'structured_data',
        'ocr_confidence',
        'pdf_type',
        'extraction_warnings',
        'extraction_version',
        // Legacy fields
        'txt_file_path',
        'json_file_path',
        'excel_file_path',
        'status',
        'error_message',
        'processed_at'
    ];

    protected $casts = [
        'extracted_json' => 'array',
        'structured_data' => 'array',
        'extraction_warnings' => 'array',
        'processed_at' => 'datetime',
        'ocr_confidence' => 'integer',
    ];

    // ============================================
    // RELATIONSHIPS
    // ============================================

    public function email(): BelongsTo
    {
        return $this->belongsTo(Email::class);
    }

    public function salesOrderDraft(): HasOne
    {
        return $this->hasOne(SalesOrderDraft::class);
    }

    // ============================================
    // STATUS CHECK METHODS
    // ============================================

    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    public function isFailed(): bool
    {
        return $this->status === 'failed';
    }

    public function isProcessing(): bool
    {
        return $this->status === 'processing';
    }

    // ============================================
    // EXTRACTION DATA METHODS
    // ============================================

    /**
     * Get structured extraction data
     * Prefer format baru, fallback ke format lama
     */
    public function getStructuredData(): array
    {
        // Jika ada structured_data baru, gunakan itu
        if (!empty($this->structured_data)) {
            return $this->structured_data;
        }

        // Fallback ke extracted_json (format lama)
        return $this->extracted_json ?? [];
    }

    /**
     * Check if extraction has warnings
     */
    public function hasWarnings(): bool
    {
        return !empty($this->extraction_warnings) && count($this->extraction_warnings) > 0;
    }

    /**
     * Get OCR confidence level description
     */
    public function getOcrConfidenceLevel(): string
    {
        if ($this->ocr_confidence === null) {
            return 'Unknown';
        }

        if ($this->ocr_confidence >= 90) {
            return 'High';
        } elseif ($this->ocr_confidence >= 70) {
            return 'Medium';
        } elseif ($this->ocr_confidence >= 50) {
            return 'Low';
        } else {
            return 'Very Low';
        }
    }

    /**
     * Check if PDF is scanned (needs OCR)
     */
    public function isScannedPdf(): bool
    {
        return $this->pdf_type === 'scanned';
    }

    /**
     * Check if PDF is digital text
     */
    public function isDigitalPdf(): bool
    {
        return $this->pdf_type === 'digital';
    }

    /**
     * Get extraction version
     */
    public function getExtractionVersion(): string
    {
        return $this->extraction_version ?? '1.0';
    }

    /**
     * Check if using new extraction format
     */
    public function usesNewFormat(): bool
    {
        return version_compare($this->getExtractionVersion(), '2.0', '>=');
    }

    // ============================================
    // DATA ACCESSOR METHODS
    // ============================================

    /**
     * Get PO Number dari extraction
     */
    public function getPoNumber(): ?string
    {
        $data = $this->getStructuredData();
        return $data['po_number'] ?? $data['header']['po_number'] ?? null;
    }

    /**
     * Get items dari extraction
     */
    public function getExtractedItems(): array
    {
        $data = $this->getStructuredData();
        return $data['items'] ?? [];
    }

    /**
     * Get total items count
     */
    public function getItemsCount(): int
    {
        return count($this->getExtractedItems());
    }
}
