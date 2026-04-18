<?php

namespace App\Http\Controllers;

use App\Models\SalesOrderDraft;
use App\Models\SoTracking;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;

class SoTrackingController extends Controller
{
    /**
     * Get tracking data for a Sales Order
     */
    public function show(string $soNumber): JsonResponse
    {
        try {
            // Cari tracking berdasarkan SO Number
            $tracking = SoTracking::where('sap_so_number', $soNumber)
                ->with('logs')
                ->first();

            if (!$tracking) {
                // Jika belum ada tracking, coba buat dari draft
                $draft = SalesOrderDraft::where('sap_so_number', $soNumber)->first();
                
                if ($draft) {
                    $tracking = SoTracking::createForSalesOrder($draft);
                    $tracking->load('logs');
                } else {
                    return response()->json([
                        'success' => false,
                        'message' => 'Tracking data not found for SO: ' . $soNumber
                    ], 404);
                }
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'so_number' => $tracking->sap_so_number,
                    'current_status' => $tracking->current_status,
                    'status_label' => $tracking->status_label,
                    'status_icon' => $tracking->status_icon,
                    'status_color' => $tracking->status_color,
                    'progress' => $tracking->progress_percentage,
                    'timeline' => $tracking->timeline,
                    'documents' => [
                        'production_order' => $tracking->production_order,
                        'delivery_number' => $tracking->delivery_number,
                        'gi_document' => $tracking->gi_document,
                        'shipment_number' => $tracking->shipment_number,
                    ],
                    'shipping' => [
                        'carrier_name' => $tracking->carrier_name,
                        'tracking_url' => $tracking->tracking_url,
                    ],
                    'dates' => [
                        'estimated_production' => $tracking->estimated_production_date?->format('d M Y'),
                        'estimated_delivery' => $tracking->estimated_delivery_date?->format('d M Y'),
                    ],
                    'notes' => $tracking->notes,
                    'logs' => $tracking->logs->map(function($log) {
                        return [
                            'status' => $log->status,
                            'status_info' => $log->status_info,
                            'description' => $log->description,
                            'updated_by' => $log->updated_by,
                            'sap_document' => $log->sap_document,
                            'created_at' => $log->created_at->format('d M Y H:i'),
                        ];
                    }),
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Error fetching SO tracking: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Error fetching tracking data: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update tracking status
     */
    public function updateStatus(Request $request, string $soNumber): JsonResponse
    {
        try {
            $request->validate([
                'status' => 'required|string|in:' . implode(',', array_keys(SoTracking::STATUSES)),
                'description' => 'nullable|string|max:500',
                'sap_document' => 'nullable|string|max:50',
                'notes' => 'nullable|string|max:1000',
            ]);

            $tracking = SoTracking::where('sap_so_number', $soNumber)->first();

            if (!$tracking) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tracking not found for SO: ' . $soNumber
                ], 404);
            }

            $newStatus = $request->status;

            // Validate status transition
            if (!$tracking->canUpdateTo($newStatus)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cannot update status from ' . $tracking->status_label . ' to ' . SoTracking::STATUSES[$newStatus]['label']
                ], 400);
            }

            // Update status
            $tracking->updateStatus(
                $newStatus,
                $request->description,
                $request->sap_document
            );

            // Update additional fields if provided
            if ($request->has('notes')) {
                $tracking->update(['notes' => $request->notes]);
            }

            Log::info('SO Tracking updated', [
                'so_number' => $soNumber,
                'new_status' => $newStatus,
                'updated_by' => auth()->user()->name ?? 'System'
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Status updated to: ' . SoTracking::STATUSES[$newStatus]['label'],
                'data' => [
                    'current_status' => $tracking->fresh()->current_status,
                    'progress' => $tracking->fresh()->progress_percentage,
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Error updating SO tracking: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Error updating status: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update tracking documents (Production Order, Delivery, GI, Shipment)
     */
    public function updateDocuments(Request $request, string $soNumber): JsonResponse
    {
        try {
            $request->validate([
                'production_order' => 'nullable|string|max:20',
                'delivery_number' => 'nullable|string|max:20',
                'gi_document' => 'nullable|string|max:20',
                'shipment_number' => 'nullable|string|max:50',
                'carrier_name' => 'nullable|string|max:100',
                'tracking_url' => 'nullable|url|max:500',
                'estimated_production_date' => 'nullable|date',
                'estimated_delivery_date' => 'nullable|date',
            ]);

            $tracking = SoTracking::where('sap_so_number', $soNumber)->first();

            if (!$tracking) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tracking not found for SO: ' . $soNumber
                ], 404);
            }

            $tracking->update($request->only([
                'production_order',
                'delivery_number',
                'gi_document',
                'shipment_number',
                'carrier_name',
                'tracking_url',
                'estimated_production_date',
                'estimated_delivery_date',
            ]));

            return response()->json([
                'success' => true,
                'message' => 'Documents updated successfully'
            ]);

        } catch (\Exception $e) {
            Log::error('Error updating SO tracking documents: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Error updating documents: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Sync tracking from SAP (called by scheduler or manual)
     */
    public function syncFromSap(string $soNumber): JsonResponse
    {
        try {
            // TODO: Implement SAP RFC call to get latest status
            // This would call SAP to check:
            // - Production Order status
            // - Delivery status
            // - GI status
            // - Shipment status

            return response()->json([
                'success' => true,
                'message' => 'Sync from SAP not yet implemented'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error syncing from SAP: ' . $e->getMessage()
            ], 500);
        }
    }
}