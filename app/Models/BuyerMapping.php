<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

class BuyerMapping extends Model
{
    protected $fillable = [
        'ocr_name',
        'sap_buyer_name',
        'sap_customer_code',
        'confidence_threshold',
        'is_active',
        'notes',
        'usage_count',
        'last_used_at',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'usage_count' => 'integer',
        'confidence_threshold' => 'integer',
        'last_used_at' => 'datetime',
    ];

    // ============================================
    // QUERY SCOPES
    // ============================================

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    // ============================================
    // STATIC METHODS - MAPPING LOGIC
    // ============================================

    /**
     * Find SAP buyer name from OCR result
     * 
     * Search priority:
     * 1. Exact match (case-insensitive)
     * 2. Partial match (contains)
     * 3. Fuzzy match (similar_text)
     * 
     * @param string $ocrName - Buyer name from OCR
     * @return array|null - ['sap_buyer_name' => '...', 'sap_customer_code' => '...', 'confidence' => 100]
     */
    public static function findSapBuyer(string $ocrName): ?array
    {
        if (empty($ocrName)) {
            return null;
        }

        $ocrNameClean = self::cleanName($ocrName);

        // 1. Try exact match (case-insensitive)
        $exactMatch = self::active()
            ->whereRaw('LOWER(ocr_name) = ?', [strtolower($ocrNameClean)])
            ->first();

        if ($exactMatch) {
            Log::info('Buyer mapping: Exact match found', [
                'ocr_name' => $ocrName,
                'sap_buyer_name' => $exactMatch->sap_buyer_name,
            ]);
            
            $exactMatch->recordUsage();
            
            return [
                'sap_buyer_name' => $exactMatch->sap_buyer_name,
                'sap_customer_code' => $exactMatch->sap_customer_code,
                'confidence' => 100,
                'match_type' => 'exact',
            ];
        }

        // 2. Try partial match (contains)
        $partialMatch = self::active()
            ->where(function($query) use ($ocrNameClean) {
                $query->whereRaw('LOWER(ocr_name) LIKE ?', ['%' . strtolower($ocrNameClean) . '%'])
                      ->orWhereRaw('LOWER(?) LIKE CONCAT("%", LOWER(ocr_name), "%")', [$ocrNameClean]);
            })
            ->first();

        if ($partialMatch) {
            Log::info('Buyer mapping: Partial match found', [
                'ocr_name' => $ocrName,
                'sap_buyer_name' => $partialMatch->sap_buyer_name,
            ]);
            
            $partialMatch->recordUsage();
            
            return [
                'sap_buyer_name' => $partialMatch->sap_buyer_name,
                'sap_customer_code' => $partialMatch->sap_customer_code,
                'confidence' => 85,
                'match_type' => 'partial',
            ];
        }

        // 3. Try fuzzy match (similar_text)
        $fuzzyMatch = self::findBySimilarity($ocrNameClean);
        
        if ($fuzzyMatch) {
            Log::info('Buyer mapping: Fuzzy match found', [
                'ocr_name' => $ocrName,
                'sap_buyer_name' => $fuzzyMatch['sap_buyer_name'],
                'similarity' => $fuzzyMatch['confidence'],
            ]);
            
            return $fuzzyMatch;
        }

        // No match found
        Log::warning('Buyer mapping: No match found', ['ocr_name' => $ocrName]);
        
        return null;
    }

    /**
     * Find buyer using fuzzy string matching
     */
    protected static function findBySimilarity(string $ocrName): ?array
    {
        $allMappings = self::active()->get();
        $bestMatch = null;
        $bestScore = 0;

        foreach ($allMappings as $mapping) {
            // Calculate similarity percentage
            similar_text(
                strtolower($ocrName), 
                strtolower($mapping->ocr_name), 
                $similarity
            );

            if ($similarity > $bestScore && $similarity >= $mapping->confidence_threshold) {
                $bestScore = $similarity;
                $bestMatch = $mapping;
            }
        }

        if ($bestMatch) {
            $bestMatch->recordUsage();
            
            return [
                'sap_buyer_name' => $bestMatch->sap_buyer_name,
                'sap_customer_code' => $bestMatch->sap_customer_code,
                'confidence' => round($bestScore),
                'match_type' => 'fuzzy',
            ];
        }

        return null;
    }

    /**
     * Clean buyer name for matching
     */
    protected static function cleanName(string $name): string
    {
        // Remove common noise
        $cleaned = $name;
        $cleaned = trim($cleaned);
        
        // Remove multiple spaces
        $cleaned = preg_replace('/\s+/', ' ', $cleaned);
        
        return $cleaned;
    }

    /**
     * Record usage of this mapping
     */
    public function recordUsage(): void
    {
        $this->increment('usage_count');
        $this->update(['last_used_at' => now()]);
    }

    // ============================================
    // ADMIN HELPERS
    // ============================================

    /**
     * Create or update mapping
     */
    public static function createOrUpdateMapping(
        string $ocrName, 
        string $sapBuyerName, 
        ?string $sapCustomerCode = null,
        ?string $notes = null
    ): self {
        return self::updateOrCreate(
            ['ocr_name' => $ocrName],
            [
                'sap_buyer_name' => $sapBuyerName,
                'sap_customer_code' => $sapCustomerCode,
                'notes' => $notes,
                'is_active' => true,
            ]
        );
    }

    /**
     * Get unmapped buyer names from recent drafts
     * (For admin to review and create mappings)
     */
    public static function getUnmappedBuyers(): array
    {
        $drafts = \App\Models\SalesOrderDraft::whereNotNull('buyer_name')
            ->select('buyer_name')
            ->distinct()
            ->get();

        $unmapped = [];

        foreach ($drafts as $draft) {
            $mapping = self::findSapBuyer($draft->buyer_name);
            
            if (!$mapping) {
                $unmapped[] = $draft->buyer_name;
            }
        }

        return array_unique($unmapped);
    }
}