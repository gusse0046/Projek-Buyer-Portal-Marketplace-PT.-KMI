<?php

namespace Database\Seeders;

use App\Models\Buyer;
use App\Models\PurchaseOrder;
use Illuminate\Database\Seeder;

class PurchaseOrderSeeder extends Seeder
{
    public function run(): void
    {
        $buyers = Buyer::where('role', 'buyer')->get();
        
        // Updated to use only 3 statuses
        $statuses = [
            PurchaseOrder::STATUS_IN_PRODUCTION,
            PurchaseOrder::STATUS_IN_WAREHOUSE,
            PurchaseOrder::STATUS_SHIPPED
        ];
        
        // TODO: Replace with SAP RFC Data
        // This dummy data will be replaced with real data from SAP system
        
        foreach ($buyers as $buyer) {
            // Generate 10-20 dummy POs per buyer
            $poCount = rand(10, 20);
            
            for ($i = 1; $i <= $poCount; $i++) {
                PurchaseOrder::create([
                    'buyer_code' => $buyer->buyer_code,
                    'po_number' => 'PO-' . $buyer->buyer_code . '-' . date('Y') . '-' . str_pad($i, 4, '0', STR_PAD_LEFT),
                    'item_code' => 'ITEM-' . rand(1000, 9999),
                    'description' => 'Furniture Item ' . $i . ' - ' . ['Chair', 'Table', 'Sofa', 'Cabinet', 'Desk'][rand(0, 4)],
                    'qty' => rand(10, 500),
                    'price' => rand(100, 5000),
                    'status' => $statuses[array_rand($statuses)],
                    'created_at' => now()->subDays(rand(1, 90)),
                ]);
            }
        }
    }
}
