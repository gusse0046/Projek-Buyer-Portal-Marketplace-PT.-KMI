<?php

namespace App\Http\Controllers;

use App\Models\SalesOrderDraft;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;

class SapController extends Controller
{
    /**
     * Python SAP Service URL
     */
    private const SAP_SERVICE_URL = 'http://192.168.17.247:5555';

    /**
     * Create Sales Order in SAP from SO Draft
     * IMPROVED: Better item validation and error messages
     */
    public function createSalesOrder($draftId)
    {
        try {
            $soDraft = SalesOrderDraft::findOrFail($draftId);

            // Validasi status
            if ($soDraft->status === 'created' && !empty($soDraft->sap_so_number)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Sales Order already created in SAP',
                    'so_number' => $soDraft->sap_so_number
                ], 400);
            }

            // Validasi manual fields
            if (empty($soDraft->buyer_name)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Buyer Name is required'
                ], 422);
            }

            // Validasi PLANT
            $plant = strtoupper(trim($soDraft->plant ?? 'SURABAYA'));
            if (!in_array($plant, ['SURABAYA', 'SEMARANG'])) {
                return response()->json([
                    'success' => false,
                    'message' => "Invalid Plant: {$plant}. Must be 'SURABAYA' or 'SEMARANG'"
                ], 422);
            }
            
            // Validasi ORDER_TYPE
            $orderType = strtoupper(trim($soDraft->order_type ?? 'EXPORT'));
            if (!in_array($orderType, ['EXPORT', 'LOCAL'])) {
                return response()->json([
                    'success' => false,
                    'message' => "Invalid Order Type: {$orderType}. Must be 'EXPORT' or 'LOCAL'"
                ], 422);
            }

            // ============================================
            // IMPROVED: Better line items collection
            // ============================================
            $lineItems = [];
            $itemErrors = [];
            
            foreach ($soDraft->order_items ?? [] as $index => $item) {
                $lineNumber = $index + 1;
                
                // Try both uppercase and lowercase keys
                $sku = trim($item['sku'] ?? $item['SKU'] ?? '');
                $qty = floatval($item['qty'] ?? $item['QTY'] ?? 0);
                
                // Validation with detailed error messages
                if (empty($sku)) {
                    $itemErrors[] = "Line {$lineNumber}: SKU is empty";
                    continue;
                }
                
                if ($qty <= 0) {
                    $itemErrors[] = "Line {$lineNumber} (SKU: {$sku}): Quantity must be greater than 0 (got: {$qty})";
                    continue;
                }
                
                // Valid item - keep simple structure for Python service
                $lineItems[] = [
                    'sku' => $sku,
                    'qty' => $qty
                ];
                
                Log::info("✓ Valid item #{$lineNumber}", [
                    'sku' => $sku,
                    'qty' => $qty
                ]);
            }

            // Check if we have any valid items
            if (empty($lineItems)) {
                $errorMessage = 'No valid line items found.';
                if (!empty($itemErrors)) {
                    $errorMessage .= ' Issues: ' . implode('; ', $itemErrors);
                } else {
                    $errorMessage .= ' No items in order_items array.';
                }
                
                Log::error('No valid line items', [
                    'draft_id' => $draftId,
                    'order_items_count' => count($soDraft->order_items ?? []),
                    'errors' => $itemErrors
                ]);
                
                return response()->json([
                    'success' => false,
                    'message' => $errorMessage,
                    'item_errors' => $itemErrors
                ], 422);
            }

            // Prepare data untuk Python service
            $orderData = [
                'po_number' => $soDraft->purch_no_c,
                'buyer_name' => $soDraft->buyer_name,
                'plant' => $plant,
                'order_type' => $orderType,
                'po_date' => $soDraft->purch_date ? $soDraft->purch_date->format('Y-m-d') : now()->format('Y-m-d'),
                'line_items' => $lineItems
            ];

            // ============================================
            // DETAILED LOGGING FOR DEBUGGING
            // ============================================
            Log::info('========== SAP CREATE SO REQUEST ==========');
            Log::info('Draft ID: ' . $draftId);
            Log::info('Request Time: ' . now()->toDateTimeString());
            Log::info('Valid Items Count: ' . count($lineItems));
            
            if (!empty($itemErrors)) {
                Log::warning('Item Validation Warnings:', $itemErrors);
            }
            
            Log::info('Draft Raw Data:', [
                'buyer_name' => $soDraft->buyer_name,
                'plant_raw' => $soDraft->plant,
                'order_type_raw' => $soDraft->order_type,
                'purch_no_c' => $soDraft->purch_no_c,
                'status' => $soDraft->status,
                'total_items_in_db' => count($soDraft->order_items ?? []),
            ]);
            
            Log::info('Processed Data (Sent to Python):', [
                'full_payload' => $orderData,
                'items_count' => count($orderData['line_items']),
            ]);
            
            Log::info('Python Service URL: ' . self::SAP_SERVICE_URL . '/create-so');
            Log::info('==========================================');

            // HTTP Request ke Python Flask service
            $startTime = microtime(true);
            
            $response = Http::timeout(120)
                ->post(self::SAP_SERVICE_URL . '/create-so', $orderData);
            
            $duration = round(microtime(true) - $startTime, 2);

            $result = $response->json();

            Log::info('========== SAP CREATE SO RESPONSE ==========');
            Log::info('Response Time: ' . $duration . 's');
            Log::info('HTTP Status: ' . $response->status());
            Log::info('Response Body:', $result ?? []);
            Log::info('===========================================');

            if ($result && ($result['success'] ?? false)) {
                // Update SO Draft
                $soDraft->update([
                    'status' => 'created',
                    'sap_so_number' => $result['so_number'],
                    'sap_sales_document' => $result['so_number'],
                    'created_in_sap_at' => now(),
                    'is_verified' => true,
                    'verified_at' => now(),
                    'sap_response' => $result,
                ]);

                Log::info('✅ SO Created Successfully', [
                    'draft_id' => $draftId,
                    'so_number' => $result['so_number'],
                    'po_number' => $orderData['po_number']
                ]);

                return response()->json([
                    'success' => true,
                    'so_number' => $result['so_number'],
                    'message' => $result['message'] ?? 'SO created successfully',
                    'po_number' => $orderData['po_number'],
                    'plant' => $plant,
                    'order_type' => $orderType,
                    'items_processed' => count($lineItems)
                ]);
            } else {
                // Update with error
                $soDraft->update([
                    'status' => 'failed',
                    'sap_error_message' => $result['message'] ?? 'Failed to create SO',
                    'sap_response' => $result,
                ]);

                Log::error('❌ SO Creation Failed', [
                    'draft_id' => $draftId,
                    'error_message' => $result['message'] ?? 'Unknown error',
                    'is_sap_error' => $result['is_sap_error'] ?? false,
                    'sap_message' => $result['sap_message'] ?? null
                ]);

                return response()->json([
                    'success' => false,
                    'message' => $result['message'] ?? 'Failed to create SO in SAP'
                ], 422);
            }

        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            Log::error('Python service connection failed', [
                'error' => $e->getMessage(),
                'service_url' => self::SAP_SERVICE_URL
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Cannot connect to SAP service. Make sure Python service is running on ' . self::SAP_SERVICE_URL
            ], 500);

        } catch (\Exception $e) {
            Log::error('SAP SO creation error', [
                'draft_id' => $draftId ?? null,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Test SAP Connection
     */
    public function testConnection()
    {
        try {
            Log::info('Testing SAP connection via Python service');
            
            $response = Http::timeout(30)->get(self::SAP_SERVICE_URL . '/test-connection');
            $result = $response->json();
            
            Log::info('SAP connection test result', [
                'success' => $result['success'] ?? false,
                'message' => $result['message'] ?? 'No message'
            ]);
            
            return response()->json($result);
            
        } catch (\Exception $e) {
            Log::error('SAP connection test failed', [
                'error' => $e->getMessage()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Cannot connect to Python service: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Preview BAPI Structure
     */
    public function previewBapiStructure($draftId)
    {
        try {
            $soDraft = SalesOrderDraft::findOrFail($draftId);

            $orderData = [
                'po_number' => $soDraft->purch_no_c,
                'buyer_name' => $soDraft->buyer_name,
                'plant' => strtoupper(trim($soDraft->plant ?? 'SURABAYA')),
                'order_type' => strtoupper(trim($soDraft->order_type ?? 'EXPORT')),
                'po_date' => $soDraft->purch_date ? $soDraft->purch_date->format('Y-m-d') : now()->format('Y-m-d'),
                'line_items' => []
            ];

            foreach ($soDraft->order_items ?? [] as $item) {
                $orderData['line_items'][] = [
                    'sku' => $item['sku'] ?? $item['SKU'] ?? '',
                    'qty' => floatval($item['qty'] ?? $item['QTY'] ?? 0)
                ];
            }

            Log::info('Preview BAPI Structure', [
                'draft_id' => $draftId,
                'data' => $orderData
            ]);

            $response = Http::timeout(10)->post(self::SAP_SERVICE_URL . '/preview', $orderData);

            return response()->json([
                'success' => true,
                'data' => $orderData,
                'preview' => $response->json()['preview'] ?? []
            ]);

        } catch (\Exception $e) {
            Log::error('Preview BAPI Structure failed', [
                'draft_id' => $draftId ?? null,
                'error' => $e->getMessage()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }
}