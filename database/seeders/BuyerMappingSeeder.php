<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\BuyerMapping;

class BuyerMappingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * 
     * INITIAL BUYER MAPPINGS
     * Based on actual SAP master data
     * 
     * Format:
     * [
     *   'ocr_name' => 'Name variations from OCR',
     *   'sap_buyer_name' => 'EXACT name in SAP',
     *   'sap_customer_code' => 'Customer code in SAP (optional)',
     * ]
     */
    public function run(): void
    {
        $mappings = [
            // ============================================
            // EXPORT CUSTOMERS
            // ============================================
            [
                'ocr_name' => 'BUNGA TERATAI BERSINAR',
                'sap_buyer_name' => 'BUNGA TERATAI BERSINAR',
                'sap_customer_code' => null,
                'notes' => 'Local customer',
            ],
            [
                'ocr_name' => 'Ethan Allen Operations',
                'sap_buyer_name' => 'ETHAN ALLEN OPERATIONS, INC.',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'ETHAN ALLEN',
                'sap_buyer_name' => 'ETHAN ALLEN OPERATIONS, INC.',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'Century Furniture',
                'sap_buyer_name' => 'CENTURY FURNITURE',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'Brunswick Billiards',
                'sap_buyer_name' => 'BRUNSWICK BILLIARDS-LIFE FITNESS',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'Brunswick Billiards-Life Fitness',
                'sap_buyer_name' => 'BRUNSWICK BILLIARDS-LIFE FITNESS',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'LIFE FITNESS',
                'sap_buyer_name' => 'BRUNSWICK BILLIARDS-LIFE FITNESS',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'Pella Corporation',
                'sap_buyer_name' => 'PELLA CORPORATION',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'PELLA',
                'sap_buyer_name' => 'PELLA CORPORATION',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'Vanguard Furniture',
                'sap_buyer_name' => 'VANGUARD FURNITURE',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'VANGUARD',
                'sap_buyer_name' => 'VANGUARD FURNITURE',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'Baker Knapp & Tubbs',
                'sap_buyer_name' => 'BAKER KNAPP & TUBBS',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'BAKER KNAPP',
                'sap_buyer_name' => 'BAKER KNAPP & TUBBS',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'Hickory Chair',
                'sap_buyer_name' => 'HICKORY CHAIR, LLC',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'HICKORY CHAIR LLC',
                'sap_buyer_name' => 'HICKORY CHAIR, LLC',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'Crate & Barrel',
                'sap_buyer_name' => 'CRATE&BARREL',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'CRATE AND BARREL',
                'sap_buyer_name' => 'CRATE&BARREL',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'Arhaus',
                'sap_buyer_name' => 'ARHAUS',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'SA Poreaux et Cie',
                'sap_buyer_name' => 'SA POREAUX ET CIE_e',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'Williams Sonoma Singapore',
                'sap_buyer_name' => 'WILLIAMS-SONOMA-SINGAPORE PTE LTD',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'WILLIAMS SONOMA',
                'sap_buyer_name' => 'WILLIAMS-SONOMA-SINGAPORE PTE LTD',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'Modern History',
                'sap_buyer_name' => 'MODERN HISTORY',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'Euro Market Design',
                'sap_buyer_name' => 'EURO MARKET DESIGN, INC',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'Blue Print',
                'sap_buyer_name' => 'BLUE PRINT',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'Massoud',
                'sap_buyer_name' => 'MASSOUD',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'Lee Industries',
                'sap_buyer_name' => 'LEE INDUSTRIES',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'Sift Creations',
                'sap_buyer_name' => 'SIFT CREATIONS',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'Shanghai Red Star Macalline',
                'sap_buyer_name' => 'SHANGHAI RED STAR MACALLINE',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'Thos Baker',
                'sap_buyer_name' => 'THOS BAKER',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'Ovadia Design Group',
                'sap_buyer_name' => 'OVADIA DESIGN GROUP',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'Customer Lain-Lain',
                'sap_buyer_name' => 'CUSTOMER LAIN-LAIN',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'Surjantoro',
                'sap_buyer_name' => 'SURJANTORO',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'Frontgate',
                'sap_buyer_name' => 'FRONTGATE',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'Markor International Furniture',
                'sap_buyer_name' => 'MARKOR INTERNATIONAL FURNITURE (tia',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'Carolina Casting',
                'sap_buyer_name' => 'CAROLINA CASTING',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'Art Conservation',
                'sap_buyer_name' => 'ART CONSERVATION',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'Harry Susilo',
                'sap_buyer_name' => 'HARRY SUSILO',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'RH Furniture',
                'sap_buyer_name' => 'RH Furniture',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'RH FURNITURE',
                'sap_buyer_name' => 'RH Furniture',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'Restoration Hardware',
                'sap_buyer_name' => 'RH Furniture',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'Lurline Bay',
                'sap_buyer_name' => 'LURLINE BAY LLC',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'Lazar',
                'sap_buyer_name' => 'LAZAR',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'The Uttermost Co',
                'sap_buyer_name' => 'THE UTTERMOST Co.',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'UTTERMOST',
                'sap_buyer_name' => 'THE UTTERMOST Co.',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'SMB Kenzai',
                'sap_buyer_name' => 'SMB KENZAI Co., Ltd.',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'Marble Dimensions Worldwide',
                'sap_buyer_name' => 'MARBLE DIMENSIONS WORLDWIDE',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'Makerspalm',
                'sap_buyer_name' => 'MAKERSPALM, LLC',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'Lulu & Georgia',
                'sap_buyer_name' => 'LULU & GEORGIA',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'LULU AND GEORGIA',
                'sap_buyer_name' => 'LULU & GEORGIA',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'Mitchell Gold Bob Williams',
                'sap_buyer_name' => 'MITCHELL GOLD + BOB WILLIAMS',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'MITCHELL GOLD',
                'sap_buyer_name' => 'MITCHELL GOLD + BOB WILLIAMS',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'Mr Brown London',
                'sap_buyer_name' => 'Mr. BROWN LONDON',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'MR. BROWN',
                'sap_buyer_name' => 'Mr. BROWN LONDON',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'Bunny Williams House',
                'sap_buyer_name' => 'BUNNY WILLIAM HOUSE',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'Blu Dot Design',
                'sap_buyer_name' => 'BLU DOT DESIGN & MANUFACTURING',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'BLU DOT',
                'sap_buyer_name' => 'BLU DOT DESIGN & MANUFACTURING',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'Lakeshore Learning Materials',
                'sap_buyer_name' => 'LAKESHORE LEARNING MATERIALS,LLC',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'LAKESHORE LEARNING',
                'sap_buyer_name' => 'LAKESHORE LEARNING MATERIALS,LLC',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'Articolo Lighting',
                'sap_buyer_name' => 'ARTICOLO LIGHTING STUDIO & SHOWROOM',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'Plank & Hide',
                'sap_buyer_name' => 'PLANK & HIDE CO.',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'PLANK AND HIDE',
                'sap_buyer_name' => 'PLANK & HIDE CO.',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'Bernhardt Design',
                'sap_buyer_name' => 'BERNHARDT DESIGN',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'Rowe Fine Furniture',
                'sap_buyer_name' => 'ROWE FINE FURNITURE INC',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'ROWE FURNITURE',
                'sap_buyer_name' => 'ROWE FINE FURNITURE INC',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'Thayer Coggin',
                'sap_buyer_name' => 'THAYER COGGIN, INC',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'PT Skyline Jaya',
                'sap_buyer_name' => 'PT SKYLINE JAYA',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'SKYLINE JAYA',
                'sap_buyer_name' => 'PT SKYLINE JAYA',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'Gabby',
                'sap_buyer_name' => 'GABBY',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'Exteriorist',
                'sap_buyer_name' => 'Exteriorist Co Limited',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'Presidential Billiards',
                'sap_buyer_name' => 'PRESIDENTIAL BILLIARDS WAREHOUSE',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'Bradley',
                'sap_buyer_name' => 'BRADLEY',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'Stanley Halim',
                'sap_buyer_name' => 'STANLEY HALIM',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'Sawyer Twain',
                'sap_buyer_name' => 'SAWYER TWAIN',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'Doc & Holliday',
                'sap_buyer_name' => 'DOC & HOLLIDAY, LLC',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'DOC AND HOLLIDAY',
                'sap_buyer_name' => 'DOC & HOLLIDAY, LLC',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'Tropical Outdoor',
                'sap_buyer_name' => 'TROPICAL OUTDOOR',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'Hunan Holykell',
                'sap_buyer_name' => 'HUNAN HOLYKELL ELECTRONIC CO.',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'Kayu Mebel Indonesia',
                'sap_buyer_name' => 'KAYU MEBEL INDONESIA, PT.',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'PT KAYU MEBEL',
                'sap_buyer_name' => 'KAYU MEBEL INDONESIA, PT.',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'Tanjung Benoa Indonesia',
                'sap_buyer_name' => 'TANJUNG BENOA INDONESIA,',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'Sinar Rimba Pasifik',
                'sap_buyer_name' => 'SINAR RIMBA PASIFIK, PT.',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'PT SINAR RIMBA',
                'sap_buyer_name' => 'SINAR RIMBA PASIFIK, PT.',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'Sample Customer',
                'sap_buyer_name' => 'SAMPLE CUSTOMER',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'Pasifik Pertama Indonesia',
                'sap_buyer_name' => 'PASIFIK PERTAMA INDONESIA',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'Panca Wana Indonesia',
                'sap_buyer_name' => 'PANCA WANA INDONESIA',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'PT PANCA WANA',
                'sap_buyer_name' => 'PANCA WANA INDONESIA',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'Jelly Space',
                'sap_buyer_name' => 'JELLY SPACE, PT',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'PT JELLY SPACE',
                'sap_buyer_name' => 'JELLY SPACE, PT',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'Holiday Inn Resort Bali Benoa',
                'sap_buyer_name' => 'HOLIDAY INN RESORT BALI BENOA',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'HOLIDAY INN BENOA',
                'sap_buyer_name' => 'HOLIDAY INN RESORT BALI BENOA',
                'sap_customer_code' => null,
            ],
            
            // ============================================
            // LOCAL CUSTOMERS
            // ============================================
            [
                'ocr_name' => 'Lain-Lain Lokal',
                'sap_buyer_name' => 'LAIN-LAIN LOKAL',
                'sap_customer_code' => null,
                'notes' => 'Local miscellaneous customer',
            ],
            [
                'ocr_name' => 'Moko',
                'sap_buyer_name' => 'MOKO',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'A. Santoso',
                'sap_buyer_name' => 'A. SANTOSO',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'A SANTOSO',
                'sap_buyer_name' => 'A. SANTOSO',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'Lina Agustin',
                'sap_buyer_name' => 'LINA AGUSTIN',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'APP Timber',
                'sap_buyer_name' => 'APP TIMBER',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'PT Asmon Karya Utama',
                'sap_buyer_name' => 'PT ASMON KARYA UTAMA',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'ASMON KARYA UTAMA',
                'sap_buyer_name' => 'PT ASMON KARYA UTAMA',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'PT Dwijaya Selamat Mandiri',
                'sap_buyer_name' => 'PT DWIJAYA SELAMAT MANDIRI',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'DWIJAYA SELAMAT',
                'sap_buyer_name' => 'PT DWIJAYA SELAMAT MANDIRI',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'Stephanie Sampoerna',
                'sap_buyer_name' => 'STEPHANIE SAMPOERNA',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'Domi Suryono',
                'sap_buyer_name' => 'DOMI SURYONO',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'Woodbright Asia',
                'sap_buyer_name' => 'WOODBRIGHT ASIA',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'Muhammad Ali Imron',
                'sap_buyer_name' => 'MUHAMMAD ALI IMRON',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'Penta Nusa Bahagia',
                'sap_buyer_name' => 'PENTA NUSA BAHAGIA PT.',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'PT PENTA NUSA',
                'sap_buyer_name' => 'PENTA NUSA BAHAGIA PT.',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'Panca Graha Indonesia',
                'sap_buyer_name' => 'PANCA GRAHA INDONESIA PT.',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'PT PANCA GRAHA',
                'sap_buyer_name' => 'PANCA GRAHA INDONESIA PT.',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'Kawan Lama Solusi',
                'sap_buyer_name' => 'KAWAN LAMA SOLUSI, PT',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'PT KAWAN LAMA',
                'sap_buyer_name' => 'KAWAN LAMA SOLUSI, PT',
                'sap_customer_code' => null,
            ],
            [
                'ocr_name' => 'Holiday Inn Canggu',
                'sap_buyer_name' => 'Holiday Inn Canggu',
                'sap_customer_code' => null,
            ],
        ];

        foreach ($mappings as $mapping) {
            BuyerMapping::updateOrCreate(
                ['ocr_name' => $mapping['ocr_name']],
                $mapping
            );
        }

        $this->command->info('Buyer mappings seeded: ' . count($mappings) . ' records');
    }
}