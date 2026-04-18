<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;

class SapRfcService
{
    /**
     * Path to Python executable
     */
    protected string $pythonPath = 'C:\\Python313\\python.exe';
    
    /**
     * Path to SAP RFC Python script
     */
    protected string $scriptPath;

    public function __construct()
    {
        $this->scriptPath = base_path('scripts/sap_rfc.py');
    }

    /**
     * Create Sales Order using Python RFC script
     */
    public function createSalesOrder(array $headerData, array $items, array $partners, array $schedules, array $conditions = []): array
    {
        try {
            // Prepare data for Python script
            $data = [
                'doc_type'   => $headerData['doc_type'] ?? 'ZOR1',
                'sales_org'  => $headerData['sales_org'] ?? '1000',
                'distr_chan' => $headerData['distr_chan'] ?? '10',
                'division'   => $headerData['division'] ?? '00',
                'sales_grp'  => $headerData['sales_grp'] ?? '100',
                'sales_off'  => $headerData['sales_off'] ?? '1000',
                'purch_date' => $this->formatSapDate($headerData['purch_date'] ?? now()),
                'incoterms1' => $headerData['incoterms1'] ?? 'FOB',
                'incoterms2' => $headerData['incoterms2'] ?? 'INDONESIA',
                'pmnttrms'   => $headerData['pmnttrms'] ?? 'Z030',
                'purch_no_c' => $headerData['purch_no_c'] ?? '',
                'partn_role' => $headerData['partn_role'] ?? 'AG',
                'partn_numb' => $headerData['partn_numb'] ?? '1000000012',
                'items'      => [],
                'partners'   => $partners,
            ];

            // Prepare items
            foreach ($items as $item) {
                $data['items'][] = [
                    'material'   => $item['material'] ?? $item['SKU'] ?? '',
                    'sku'        => $item['SKU'] ?? $item['material'] ?? '',
                    'plant'      => $item['plant'] ?? '2000',
                    'qty'        => floatval($item['qty'] ?? $item['QTY'] ?? 0),
                    'uom'        => $item['uom'] ?? $item['UOM'] ?? 'EA',
                    'unit_price' => floatval($item['unit_price'] ?? $item['UNIT_PRICE'] ?? 0),
                    'cond_type'  => $item['cond_type'] ?? 'ZPR0',
                    'currency'   => $item['currency'] ?? 'USD',
                ];
            }

            Log::info('SAP RFC: Calling Python script to create Sales Order', [
                'script' => $this->scriptPath,
                'po_number' => $data['purch_no_c'],
                'items_count' => count($data['items']),
            ]);

            // Check if script exists
            if (!file_exists($this->scriptPath)) {
                throw new \Exception("Python script not found: {$this->scriptPath}");
            }

            // Encode data as JSON
            $jsonData = json_encode($data);

            // Call Python script
            $result = Process::timeout(120)
                ->input($jsonData)
                ->run("{$this->pythonPath} \"{$this->scriptPath}\" create");

            if (!$result->successful()) {
                $errorOutput = $result->errorOutput();
                Log::error('SAP RFC Python Error', ['error' => $errorOutput, 'output' => $result->output()]);
                
                return [
                    'success' => false,
                    'sales_document' => null,
                    'message' => 'Python script error: ' . ($errorOutput ?: $result->output()),
                    'errors' => [$errorOutput ?: 'Unknown error'],
                ];
            }

            // Parse JSON response
            $output = trim($result->output());
            $response = json_decode($output, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                Log::error('SAP RFC: Invalid JSON response', ['output' => $output]);
                return [
                    'success' => false,
                    'sales_document' => null,
                    'message' => 'Invalid response from Python script: ' . $output,
                    'errors' => ['JSON parse error'],
                ];
            }

            Log::info('SAP RFC: Python script response', $response);

            return $response;

        } catch (\Exception $e) {
            Log::error('SAP RFC Error: ' . $e->getMessage());
            
            return [
                'success' => false,
                'sales_document' => null,
                'message' => 'SAP RFC Error: ' . $e->getMessage(),
                'errors' => [$e->getMessage()],
            ];
        }
    }

    /**
     * Test SAP Connection
     */
    public function testConnection(): array
    {
        try {
            if (!file_exists($this->scriptPath)) {
                return [
                    'success' => false,
                    'message' => "Python script not found: {$this->scriptPath}",
                ];
            }

            $result = Process::timeout(30)
                ->run("{$this->pythonPath} \"{$this->scriptPath}\" test");

            if (!$result->successful()) {
                return [
                    'success' => false,
                    'message' => 'Python script error: ' . $result->errorOutput(),
                ];
            }

            $output = trim($result->output());
            $response = json_decode($output, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                return [
                    'success' => false,
                    'message' => 'Invalid response: ' . $output,
                ];
            }

            return $response;

        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Format date for SAP (DD.MM.YYYY)
     */
    protected function formatSapDate($date): string
    {
        if ($date instanceof \Carbon\Carbon) {
            return $date->format('d.m.Y');
        }
        
        if (is_string($date)) {
            try {
                return \Carbon\Carbon::parse($date)->format('d.m.Y');
            } catch (\Exception $e) {
                return date('d.m.Y');
            }
        }
        
        return date('d.m.Y');
    }
}