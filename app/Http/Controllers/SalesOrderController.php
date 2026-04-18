<?php

namespace App\Http\Controllers;

use App\Models\SalesOrderDraft;
use App\Models\BuyerMapping; // ← NEW: Import untuk buyer mapping
use App\Services\SapRfcService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class SalesOrderController extends Controller
{
    protected $sapService;

    public function __construct(SapRfcService $sapService)
    {
        $this->sapService = $sapService;
    }

    /**
     * Display SO Dashboard
     * 
     * NO CHANGES - Remains exactly as-is
     */
    public function index()
    {
        $drafts = SalesOrderDraft::with(['email', 'pdfProcessing'])
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        $stats = [
            'total' => SalesOrderDraft::count(),
            'draft' => SalesOrderDraft::where('status', 'draft')->count(),
            'submitted' => SalesOrderDraft::where('status', 'submitted')->count(),
            'failed' => SalesOrderDraft::where('status', 'failed')->count(),
        ];

        return view('sales-orders.index', compact('drafts', 'stats'));
    }

    /**
     * Show SO Draft detail for editing
     * 
     * NO CHANGES - Remains exactly as-is
     */
    public function show(SalesOrderDraft $draft)
    {
        $draft->load(['email', 'pdfProcessing']);
        
        return view('sales-orders.show', compact('draft'));
    }

    /**
     * Update SO Draft
     * 
     * UPDATED: Added buyer mapping logic (lines marked with ← NEW)
     * All existing validation and logic preserved
     */
    public function update(Request $request, SalesOrderDraft $draft)
    {
        try {
            $validated = $request->validate([
                'purch_no_c' => 'required|string',
                'purch_date' => 'required|date',
                'buyer_name' => 'nullable|string',
                'partn_numb' => 'required|string',
                'order_items' => 'required|array',
                'order_items.*.SKU' => 'required|string',
                'order_items.*.QTY' => 'required|numeric|min:0',
                'order_items.*.UOM' => 'required|string',
                'order_items.*.UNIT_PRICE' => 'required|numeric|min:0',
            ]);

            // ============================================
            // NEW: Apply buyer mapping if buyer_name changed
            // ============================================
            if (isset($validated['buyer_name']) && !empty($validated['buyer_name'])) {
                $ocrBuyerName = $validated['buyer_name'];
                $mapping = BuyerMapping::findSapBuyer($ocrBuyerName);
                
                if ($mapping) {
                    // Auto-map to SAP buyer name
                    $validated['buyer_name'] = $mapping['sap_buyer_name'];
                    
                    // Auto-fill customer code if available
                    if (!empty($mapping['sap_customer_code']) && empty($validated['partn_numb'])) {
                        $validated['partn_numb'] = $mapping['sap_customer_code'];
                    }
                    
                    Log::info('Buyer name mapped on update', [
                        'draft_id' => $draft->id,
                        'ocr_name' => $ocrBuyerName,
                        'sap_name' => $mapping['sap_buyer_name'],
                        'confidence' => $mapping['confidence'],
                        'match_type' => $mapping['match_type'],
                    ]);
                    
                    // Store mapping info in extracted_data for audit
                    $extractedData = $draft->extracted_data ?? [];
                    $extractedData['last_buyer_mapping'] = [
                        'ocr_name' => $ocrBuyerName,
                        'mapped_name' => $mapping['sap_buyer_name'],
                        'confidence' => $mapping['confidence'],
                        'match_type' => $mapping['match_type'],
                        'mapped_at' => now()->toDateTimeString(),
                    ];
                    $validated['extracted_data'] = $extractedData;
                } else {
                    // No mapping found - log warning
                    Log::warning('No buyer mapping found on update', [
                        'draft_id' => $draft->id,
                        'buyer_name' => $ocrBuyerName,
                    ]);
                }
            }
            // ============================================
            // END NEW CODE
            // ============================================

            // Original update logic - unchanged
            $draft->update($validated);

            Log::info('SO Draft updated', ['draft_id' => $draft->id]);

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'SO Draft updated successfully',
                    'draft' => $draft->fresh()
                ]);
            }

            return redirect()->route('sales-orders.show', $draft)
                ->with('success', 'SO Draft updated successfully');

        } catch (\Exception $e) {
            Log::error('Error updating SO Draft: ' . $e->getMessage());

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error: ' . $e->getMessage()
                ], 500);
            }

            return back()->with('error', 'Error: ' . $e->getMessage());
        }
    }

    /**
     * Submit SO Draft to SAP
     * 
     * NO CHANGES - Remains exactly as-is
     * SAP submission logic is not modified
     */
    public function submit(Request $request, SalesOrderDraft $draft)
    {
        try {
            // Check if already submitted
            if ($draft->status === 'submitted' && !empty($draft->sap_so_number)) {
                return response()->json([
                    'success' => false,
                    'message' => 'This Sales Order has already been submitted to SAP',
                    'sap_so_number' => $draft->sap_so_number,
                ], 400);
            }

            // Prepare header data
            $headerData = [
                'doc_type'   => $draft->doc_type ?? 'ZOR1',
                'sales_org'  => $draft->sales_org ?? '1000',
                'distr_chan' => $draft->distr_chan ?? '10',
                'division'   => $draft->division ?? '00',
                'sales_grp'  => $draft->sales_grp ?? '100',
                'sales_off'  => $draft->sales_off ?? '1000',
                'purch_date' => $draft->purch_date,
                'incoterms1' => $draft->incoterms1 ?? 'FOB',
                'incoterms2' => $draft->incoterms2 ?? 'INDONESIA',
                'pmnttrms'   => $draft->pmnttrms ?? 'Z030',
                'purch_no_c' => $draft->purch_no_c,
                'partn_role' => $draft->partn_role ?? 'AG',
                'partn_numb' => $draft->partn_numb ?? '1000000012',
            ];

            // Prepare items
            $items = [];
            foreach ($draft->order_items ?? [] as $item) {
                $items[] = [
                    'material'   => $item['SKU'] ?? '',
                    'SKU'        => $item['SKU'] ?? '',
                    'plant'      => '2000',
                    'qty'        => floatval($item['QTY'] ?? 0),
                    'QTY'        => floatval($item['QTY'] ?? 0),
                    'uom'        => $item['UOM'] ?? 'M3',
                    'UOM'        => $item['UOM'] ?? 'M3',
                    'unit_price' => floatval($item['UNIT_PRICE'] ?? 0),
                    'UNIT_PRICE' => floatval($item['UNIT_PRICE'] ?? 0),
                    'cond_type'  => 'ZPR0',
                    'currency'   => 'USD',
                ];
            }

            // Prepare partners
            $partners = [
                [
                    'partn_role' => $headerData['partn_role'],
                    'partn_numb' => $headerData['partn_numb'],
                ],
            ];

            // Prepare schedules
            $schedules = [];
            foreach ($items as $index => $item) {
                $schedules[] = [
                    'ITM_NUMBER' => str_pad(($index + 1) * 10, 6, '0', STR_PAD_LEFT),
                    'REQ_QTY'    => $item['qty'],
                ];
            }

            Log::info('Submitting SO Draft to SAP', [
                'draft_id' => $draft->id,
                'po_number' => $headerData['purch_no_c'],
                'items_count' => count($items),
            ]);

            // Call SAP RFC
            $result = $this->sapService->createSalesOrder($headerData, $items, $partners, $schedules);

            if ($result['success']) {
                // Update draft
                $draft->update([
                    'status' => 'submitted',
                    'sap_so_number' => $result['sales_document'],
                    'submitted_at' => now(),
                    'sap_response' => $result,
                ]);

                Log::info('SAP Sales Order created successfully', [
                    'draft_id' => $draft->id,
                    'sap_so_number' => $result['sales_document'],
                ]);

                return response()->json([
                    'success' => true,
                    'message' => 'Sales Order created successfully in SAP',
                    'sap_so_number' => $result['sales_document'],
                    'draft_id' => $draft->id,
                ]);
            } else {
                // Update draft status to failed
                $draft->update([
                    'status' => 'failed',
                    'sap_error_message' => $result['message'],
                    'sap_response' => $result,
                ]);

                Log::error('SAP Sales Order creation failed', [
                    'draft_id' => $draft->id,
                    'error' => $result['message'],
                ]);

                return response()->json([
                    'success' => false,
                    'message' => $result['message'],
                    'errors' => $result['errors'] ?? [],
                ], 500);
            }

        } catch (\Exception $e) {
            Log::error('Error submitting SO to SAP: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Delete SO Draft
     * 
     * NO CHANGES - Remains exactly as-is
     */
    public function destroy(SalesOrderDraft $draft)
    {
        try {
            // Don't allow deleting submitted SO
            if ($draft->status === 'submitted') {
                return response()->json([
                    'success' => false,
                    'message' => 'Cannot delete submitted Sales Order'
                ], 400);
            }

            $draft->delete();

            Log::info('SO Draft deleted', ['draft_id' => $draft->id]);

            return response()->json([
                'success' => true,
                'message' => 'SO Draft deleted successfully'
            ]);

        } catch (\Exception $e) {
            Log::error('Error deleting SO Draft: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    // ============================================
    // NEW METHOD: Buyer Autocomplete API
    // ============================================
    
    /**
     * Get buyer name suggestions for autocomplete
     * 
     * NEW METHOD - Added for buyer mapping autocomplete
     * 
     * Usage: /api/buyer-suggestions?q=Brunswick
     * Returns: [{"label": "BRUNSWICK BILLIARDS-LIFE FITNESS", "value": "...", ...}]
     */
    public function getBuyerSuggestions(Request $request)
    {
        try {
            $query = $request->input('q', '');
            
            if (strlen($query) < 2) {
                return response()->json([
                    'success' => true,
                    'suggestions' => []
                ]);
            }
            
            $mappings = BuyerMapping::active()
                ->where(function($q) use ($query) {
                    $q->where('sap_buyer_name', 'LIKE', "%{$query}%")
                      ->orWhere('ocr_name', 'LIKE', "%{$query}%");
                })
                ->orderBy('usage_count', 'desc')
                ->limit(10)
                ->get();
            
            $suggestions = $mappings->map(function($mapping) {
                return [
                    'label' => $mapping->sap_buyer_name,
                    'value' => $mapping->sap_buyer_name,
                    'customer_code' => $mapping->sap_customer_code,
                    'usage_count' => $mapping->usage_count,
                ];
            })->toArray();
            
            return response()->json([
                'success' => true,
                'suggestions' => $suggestions
            ]);
            
        } catch (\Exception $e) {
            Log::error('Error getting buyer suggestions: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
                'suggestions' => []
            ], 500);
        }
    }
}