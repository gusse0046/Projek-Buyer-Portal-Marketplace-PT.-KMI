<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Models\SalesOrderDraft;
use App\Models\SoTracking;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class BuyerTrackingController extends Controller
{
    public function index()
    {
        $buyer = Auth::user();
        
        $salesOrders = SalesOrderDraft::where('buyer_user_id', $buyer->id)
            ->orWhere('buyer_name', 'LIKE', '%' . $buyer->buyer_name . '%')
            ->whereNotNull('sap_so_number')
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        // Initialize stats
        $stats = [
            'total' => 0,
            'in_production' => 0,
            'in_warehouse' => 0,
            'goods_issue' => 0,
        ];

        // Count stats
        foreach ($salesOrders as $so) {
            if ($so->sap_so_number) {
                $stats['total']++;
                
                $tracking = SoTracking::where('sap_so_number', $so->sap_so_number)->first();
                if ($tracking) {
                    switch ($tracking->current_status) {
                        case 'in_production':
                            $stats['in_production']++;
                            break;
                        case 'in_warehouse':
                            $stats['in_warehouse']++;
                            break;
                        case 'goods_issue':
                            $stats['goods_issue']++;
                            break;
                    }
                }
            }
        }

        return view('buyer.dashboard', compact('salesOrders', 'stats', 'buyer'));
    }

    public function show($soNumber)
    {
        $buyer = Auth::user();
        
        $salesOrder = SalesOrderDraft::where('sap_so_number', $soNumber)
            ->where(function($q) use ($buyer) {
                $q->where('buyer_user_id', $buyer->id)
                  ->orWhere('buyer_name', 'LIKE', '%' . $buyer->buyer_name . '%');
            })
            ->firstOrFail();

        // Get tracking - will be null if not exists (will be created by SAP later)
        $tracking = SoTracking::where('sap_so_number', $soNumber)->with('logs')->first();

        return view('buyer.tracking-detail', compact('tracking', 'salesOrder', 'buyer'));
    }

    public function getTrackingData($soNumber)
    {
        $buyer = Auth::user();
        
        $salesOrder = SalesOrderDraft::where('sap_so_number', $soNumber)
            ->where(function($q) use ($buyer) {
                $q->where('buyer_user_id', $buyer->id)
                  ->orWhere('buyer_name', 'LIKE', '%' . $buyer->buyer_name . '%');
            })
            ->first();

        if (!$salesOrder) {
            return response()->json(['success' => false, 'message' => 'Not found'], 404);
        }

        $tracking = SoTracking::where('sap_so_number', $soNumber)->first();

        if (!$tracking) {
            return response()->json([
                'success' => false, 
                'message' => 'Tracking not available yet'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'so_number' => $tracking->sap_so_number,
                'current_status' => $tracking->current_status,
                'status_label' => $tracking->status_label,
                'progress' => $tracking->progress_percentage,
                'timeline' => $tracking->timeline,
            ]
        ]);
    }
}