<?php

namespace App\Services;

use App\Models\PdfProcessing;
use App\Models\SalesOrderDraft;
use App\Models\BuyerMapping;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

/**
 * SalesOrderService - Create SO Draft from PDF Processing
 * 
 * UPDATED: Now includes automatic buyer name mapping to SAP
 */
class SalesOrderService
{
    /**
     * Create Sales Order Draft from PDF Processing
     * 
     * UPDATED: Auto-map buyer name using BuyerMapping
     */
    public function createDraftFromProcessing(PdfProcessing $pdfProcessing): ?SalesOrderDraft
    {
        try {
            Log::info('=== CREATING SO DRAFT FROM PROCESSING ===');
            Log::info('PDF Processing ID: ' . $pdfProcessing->id);
            
            $structuredData = $pdfProcessing->structured_data ?? [];
            
            if (empty($structuredData)) {
                Log::warning('No structured data found in PDF processing');
                return null;
            }
            
            Log::info('Structured Data:', $structuredData);
            
            // Extract metadata
            $poNumber = $structuredData['po_number'] ?? '';
            $poDate = $structuredData['po_date'] ?? null;
            $ocrBuyerName = $structuredData['buyer_name'] ?? '';
            
            // ============================================
            // NEW: Auto-map buyer name to SAP
            // ============================================
            $buyerName = $ocrBuyerName;
            $sapCustomerCode = null;
            $mappingConfidence = null;
            $mappingWarnings = [];
            
            if (!empty($ocrBuyerName)) {
                $mapping = BuyerMapping::findSapBuyer($ocrBuyerName);
                
                if ($mapping) {
                    $buyerName = $mapping['sap_buyer_name'];
                    $sapCustomerCode = $mapping['sap_customer_code'];
                    $mappingConfidence = $mapping['confidence'];
                    
                    Log::info('✓ Buyer name mapped successfully', [
                        'ocr_name' => $ocrBuyerName,
                        'sap_name' => $buyerName,
                        'confidence' => $mappingConfidence,
                        'match_type' => $mapping['match_type'],
                    ]);
                    
                    // Add warning if confidence is low
                    if ($mappingConfidence < 90) {
                        $mappingWarnings[] = "Buyer name mapped with {$mappingConfidence}% confidence. Please verify: {$ocrBuyerName} → {$buyerName}";
                    }
                } else {
                    // No mapping found - keep OCR name and add warning
                    Log::warning('✗ No buyer mapping found', ['ocr_name' => $ocrBuyerName]);
                    $mappingWarnings[] = "Buyer name '{$ocrBuyerName}' not found in SAP mapping. Please select correct buyer or add mapping.";
                }
            }
            
            // Convert items to order_items format
            $orderItems = $this->convertItemsToOrderItems($structuredData['items'] ?? []);
            
            Log::info('Converted ' . count($orderItems) . ' items to order_items format');
            foreach ($orderItems as $item) {
                Log::info("Item: SKU={$item['SKU']}, DESC={$item['MATERIAL_DESCRIPTION']}, QTY={$item['QTY']}");
            }
            
            // Merge extraction warnings with mapping warnings
            $allWarnings = array_merge(
                $structuredData['warnings'] ?? [],
                $mappingWarnings
            );
            
            // Create draft
            $draft = SalesOrderDraft::create([
                'email_id' => $pdfProcessing->email_id,
                'pdf_processing_id' => $pdfProcessing->id,
                'purch_no_c' => $poNumber,
                'purch_date' => $poDate ? Carbon::parse($poDate) : null,
                'buyer_name' => $buyerName,  // ← UPDATED: Menggunakan SAP-mapped name
                'partn_numb' => $sapCustomerCode,  // ← NEW: Auto-fill customer code if available
                'order_items' => $orderItems,
                'status' => 'draft',
                'extraction_warnings' => $allWarnings,  // ← UPDATED: Include mapping warnings
                'extracted_data' => array_merge($structuredData, [
                    'ocr_buyer_name' => $ocrBuyerName,  // Store original OCR name
                    'mapped_buyer_name' => $buyerName,
                    'mapping_confidence' => $mappingConfidence,
                ]),
                // Default values
                'doc_type' => 'ZOR1',
                'sales_org' => '1000',
                'distr_chan' => '10',
                'division' => '00',
                'partn_role' => 'AG',
                'plant' => 'SURABAYA',
                'order_type' => 'EXPORT',
            ]);
            
            Log::info('SO Draft created successfully', [
                'draft_id' => $draft->id,
                'items_count' => count($orderItems),
                'buyer_name' => $buyerName,
                'mapping_confidence' => $mappingConfidence,
            ]);
            
            return $draft;
            
        } catch (\Exception $e) {
            Log::error('Error creating SO draft: ' . $e->getMessage());
            Log::error($e->getTraceAsString());
            return null;
        }
    }
    
    /**
     * Convert Python items format to order_items format
     */
    protected function convertItemsToOrderItems(array $items): array
    {
        $orderItems = [];
        
        foreach ($items as $idx => $item) {
            // Normalize keys to UPPERCASE
            $orderItem = [
                'LINE' => $item['line'] ?? $item['LINE'] ?? ($idx + 1),
                'SKU' => $item['sku'] ?? $item['SKU'] ?? '',
                'MATERIAL_DESCRIPTION' => $item['material_description'] ?? $item['MATERIAL_DESCRIPTION'] ?? '',
                'QTY' => isset($item['qty']) ? (int)$item['qty'] : (isset($item['QTY']) ? (int)$item['QTY'] : 0),
                'UOM' => strtoupper($item['uom'] ?? $item['UOM'] ?? 'EA'),
                'UNIT_PRICE' => floatval($item['unit_price'] ?? $item['UNIT_PRICE'] ?? 0),
                'ITEM_TOTAL' => floatval($item['item_total'] ?? $item['ITEM_TOTAL'] ?? 0),
            ];
            
            // Only add if has SKU
            if (!empty($orderItem['SKU'])) {
                $orderItems[] = $orderItem;
            }
        }
        
        return $orderItems;
    }
    
    /**
     * Update SO Draft
     * 
     * UPDATED: Also applies buyer mapping when buyer_name is updated
     */
    public function updateDraft(SalesOrderDraft $draft, array $data): SalesOrderDraft
    {
        // Normalize items if provided
        if (isset($data['items']) && is_array($data['items'])) {
            $data['order_items'] = $this->convertItemsToOrderItems($data['items']);
            unset($data['items']);
        }
        
        // NEW: Apply buyer mapping if buyer_name is being updated
        if (isset($data['buyer_name']) && !empty($data['buyer_name'])) {
            $mapping = BuyerMapping::findSapBuyer($data['buyer_name']);
            
            if ($mapping) {
                $data['buyer_name'] = $mapping['sap_buyer_name'];
                
                // Auto-fill customer code if available
                if (!empty($mapping['sap_customer_code'])) {
                    $data['partn_numb'] = $mapping['sap_customer_code'];
                }
                
                Log::info('Buyer name mapped on update', [
                    'original' => $data['buyer_name'],
                    'mapped' => $mapping['sap_buyer_name'],
                ]);
            }
        }
        
        $draft->update($data);
        
        return $draft->fresh();
    }
    
    /**
     * Get buyer suggestions for autocomplete
     * 
     * @param string $query - Search query
     * @return array - List of SAP buyer names
     */
    public function getBuyerSuggestions(string $query): array
    {
        if (strlen($query) < 2) {
            return [];
        }
        
        $mappings = BuyerMapping::active()
            ->where(function($q) use ($query) {
                $q->where('sap_buyer_name', 'LIKE', "%{$query}%")
                  ->orWhere('ocr_name', 'LIKE', "%{$query}%");
            })
            ->orderBy('usage_count', 'desc')
            ->limit(10)
            ->get();
        
        return $mappings->map(function($mapping) {
            return [
                'label' => $mapping->sap_buyer_name,
                'value' => $mapping->sap_buyer_name,
                'customer_code' => $mapping->sap_customer_code,
                'usage_count' => $mapping->usage_count,
            ];
        })->toArray();
    }

    /**
     * Verify Sales Order Draft - mark as verified by user
     * 
     * @param SalesOrderDraft $draft - The draft to verify
     * @return SalesOrderDraft - The verified draft
     */
    public function verifyDraft(SalesOrderDraft $draft): SalesOrderDraft
    {
        try {
            Log::info('=== VERIFYING SO DRAFT ===', [
                'draft_id' => $draft->id,
                'po_number' => $draft->purch_no_c,
                'buyer_name' => $draft->buyer_name,
            ]);

            // Mark draft as verified
            $draft->update([
                'is_verified' => true,
                'verified_at' => Carbon::now(),
                'verified_by' => auth()->check() ? auth()->id() : null,
                'status' => 'ready',
            ]);

            Log::info('SO Draft verified successfully', [
                'draft_id' => $draft->id,
                'verified_by' => auth()->id(),
            ]);

            return $draft->fresh();

        } catch (\Exception $e) {
            Log::error('Error verifying SO draft: ' . $e->getMessage());
            Log::error($e->getTraceAsString());
            throw $e;
        }
    }
}