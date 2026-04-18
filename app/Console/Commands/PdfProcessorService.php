<?php

namespace App\Services;

use App\Models\Email;
use App\Models\PdfProcessing;
use App\Models\SalesOrderDraft;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Exception;

class PdfProcessorService
{
    protected string $pythonPath;
    protected string $scriptPath;
    protected int $timeout = 300;

    public function __construct()
    {
        $this->pythonPath = base_path('venv/bin/python');
        $this->scriptPath = base_path('python/pdf_processor_v4_hybrid_ocr.py');
        
        Log::info('PdfProcessorService initialized', [
            'python_path' => $this->pythonPath,
            'script_path' => $this->scriptPath,
            'python_exists' => file_exists($this->pythonPath),
            'script_exists' => file_exists($this->scriptPath),
        ]);
    }

    public function processPdf(Email $email): array
    {
        try {
            Log::info('Starting PDF processing', [
                'email_id' => $email->id,
                'pdf_path' => $email->pdf_path,
            ]);

            if (!$email->has_pdf || empty($email->pdf_path)) {
                throw new Exception("Email does not have a PDF attachment");
            }

            $pdfProcessing = $this->processAndSave($email);
            
            return [
                'success' => true,
                'message' => 'PDF processed successfully',
                'data' => $pdfProcessing,
            ];

        } catch (Exception $e) {
            Log::error('processPdf error', [
                'email_id' => $email->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return [
                'success' => false,
                'message' => 'Failed to process PDF: ' . $e->getMessage(),
                'data' => null,
            ];
        }
    }

    protected function processPdfFile(string $pdfPath, int $emailId): array
    {
        Log::info('Starting PDF file processing', [
            'email_id' => $emailId,
            'pdf_path' => $pdfPath,
        ]);

        $fullPath = $this->resolvePdfPath($pdfPath);
        
        if (!file_exists($fullPath)) {
            throw new Exception("PDF file not found: {$fullPath}");
        }

        if (!is_readable($fullPath)) {
            throw new Exception("PDF file is not readable: {$fullPath}");
        }

        $this->validatePythonEnvironment();

        $command = sprintf(
            '%s %s %s %s 2>&1',
            escapeshellarg($this->pythonPath),
            escapeshellarg($this->scriptPath),
            escapeshellarg($fullPath),
            escapeshellarg($emailId)
        );

        Log::info('Executing Python command', [
            'command' => $command,
            'timeout' => $this->timeout,
        ]);

        $startTime = microtime(true);
        $output = [];
        $returnCode = 0;
        
        exec($command, $output, $returnCode);
        
        $duration = round(microtime(true) - $startTime, 2);
        $outputString = implode("\n", $output);

        Log::info('Python execution completed', [
            'duration' => $duration . 's',
            'return_code' => $returnCode,
            'output_length' => strlen($outputString),
        ]);

        if ($returnCode !== 0) {
            Log::error('Python script failed', [
                'email_id' => $emailId,
                'return_code' => $returnCode,
                'output' => $outputString,
            ]);
            throw new Exception("PDF processing failed (code {$returnCode}): " . $outputString);
        }

        try {
            $result = $this->parseOutput($outputString);

            Log::info('PDF processing successful', [
                'email_id' => $emailId,
                'duration' => $duration . 's',
                'po_number' => $result['structured_data']['po_number'] ?? 'N/A',
                'items_count' => count($result['structured_data']['items'] ?? []),
            ]);

            return [
                'success' => true,
                'txt_file' => $result['txt_file'] ?? null,
                'json_file' => $result['json_file'] ?? null,
                'structured_data' => $result['structured_data'] ?? [],
                'duration' => $duration,
            ];

        } catch (Exception $e) {
            Log::error('Failed to parse Python output', [
                'email_id' => $emailId,
                'error' => $e->getMessage(),
                'output' => $outputString,
            ]);
            throw $e;
        }
    }

    protected function resolvePdfPath(string $pdfPath): string
    {
        if (file_exists($pdfPath)) {
            return $pdfPath;
        }

        $fullPath = storage_path('app/public/' . $pdfPath);
        if (file_exists($fullPath)) {
            return $fullPath;
        }

        $basename = basename($pdfPath);
        $fullPath = storage_path('app/public/pdfs/' . $basename);
        if (file_exists($fullPath)) {
            return $fullPath;
        }

        throw new Exception("Cannot resolve PDF path: {$pdfPath}");
    }

    protected function validatePythonEnvironment(): void
    {
        if (!file_exists($this->pythonPath)) {
            $alternatives = [
                '/usr/bin/python3',
                '/usr/bin/python',
                base_path('venv/bin/python3'),
            ];

            foreach ($alternatives as $altPath) {
                if (file_exists($altPath)) {
                    Log::warning('Using alternative Python path', [
                        'original' => $this->pythonPath,
                        'alternative' => $altPath,
                    ]);
                    $this->pythonPath = $altPath;
                    return;
                }
            }

            throw new Exception("Python not found at: {$this->pythonPath}");
        }

        if (!file_exists($this->scriptPath)) {
            throw new Exception("Python script not found at: {$this->scriptPath}");
        }
    }

    protected function parseOutput(string $output): array
    {
        $result = [];

        if (preg_match('/TXT_FILE:(.+)/', $output, $txtMatches)) {
            $result['txt_file'] = trim($txtMatches[1]);
        }

        if (preg_match('/JSON_FILE:(.+)/', $output, $jsonMatches)) {
            $result['json_file'] = trim($jsonMatches[1]);
        }

        if (preg_match('/STRUCTURED_DATA:(.+)$/s', $output, $dataMatches)) {
            $jsonString = trim($dataMatches[1]);
            
            try {
                $structuredData = json_decode($jsonString, true);

                if (json_last_error() !== JSON_ERROR_NONE) {
                    throw new Exception('JSON decode error: ' . json_last_error_msg());
                }

                $result['structured_data'] = $structuredData;
                
            } catch (Exception $e) {
                Log::error('Failed to parse structured data JSON', [
                    'error' => $e->getMessage(),
                    'json_string' => substr($jsonString, 0, 500),
                ]);
                throw $e;
            }
        } else {
            throw new Exception('STRUCTURED_DATA not found in Python output');
        }

        return $result;
    }

    public function processAndSave(Email $email): PdfProcessing
    {
        $existing = PdfProcessing::where('email_id', $email->id)->first();
        
        if ($existing && $existing->status === 'completed') {
            Log::info('PDF already processed', [
                'email_id' => $email->id,
                'processing_id' => $existing->id,
            ]);
            
            // IMPORTANT: Update email status if not already processed
            if ($email->status !== 'processed') {
                $email->update(['status' => 'processed']);
                Log::info('Email status updated to processed', ['email_id' => $email->id]);
            }
            
            return $existing;
        }

        $pdfProcessing = PdfProcessing::updateOrCreate(
            ['email_id' => $email->id],
            [
                'status' => 'processing',
                'processed_at' => now(),
                'error_message' => null,
            ]
        );

        try {
            $result = $this->processPdfFile($email->pdf_path, $email->id);
            
            if (!$result['success']) {
                throw new Exception("PDF processing failed");
            }

            $structuredData = $result['structured_data'];

            $extractedText = '';
            if (!empty($result['txt_file']) && file_exists($result['txt_file'])) {
                $extractedText = file_get_contents($result['txt_file']);
            }

            $pdfProcessing->update([
                'extracted_text' => $extractedText,
                'extracted_json' => $structuredData,
                'structured_data' => $structuredData,
                'txt_file_path' => $result['txt_file'] ?? null,
                'json_file_path' => $result['json_file'] ?? null,
                'ocr_confidence' => $structuredData['ocr_confidence'] ?? null,
                'pdf_type' => $structuredData['pdf_type'] ?? 'unknown',
                'extraction_warnings' => $structuredData['extraction_warnings'] ?? [],
                'extraction_version' => $structuredData['extraction_method'] ?? '4.1',
                'status' => 'completed',
                'error_message' => null,
                'processed_at' => now(),
            ]);

            // CRITICAL FIX: Update email status to 'processed'
            $email->update(['status' => 'processed']);
            Log::info('Email status updated to processed', ['email_id' => $email->id]);

            Log::info('PDF processing completed and saved', [
                'email_id' => $email->id,
                'pdf_processing_id' => $pdfProcessing->id,
                'po_number' => $structuredData['po_number'] ?? 'N/A',
                'items_count' => count($structuredData['items'] ?? []),
            ]);

            if (!$pdfProcessing->salesOrderDraft) {
                try {
                    $this->createSalesOrderDraft($email, $pdfProcessing, $structuredData);
                } catch (Exception $e) {
                    Log::error('Failed to create Sales Order Draft', [
                        'email_id' => $email->id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            return $pdfProcessing->fresh();

        } catch (Exception $e) {
            $pdfProcessing->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);

            // Update email status to failed
            $email->update(['status' => 'failed']);
            Log::info('Email status updated to failed', ['email_id' => $email->id]);

            Log::error('PDF processing failed', [
                'email_id' => $email->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            throw $e;
        }
    }

    protected function createSalesOrderDraft(Email $email, PdfProcessing $pdfProcessing, array $structuredData): SalesOrderDraft
    {
        Log::info('Creating Sales Order Draft', [
            'email_id' => $email->id,
            'pdf_processing_id' => $pdfProcessing->id,
        ]);

        $headerData = [
            'email_id' => $email->id,
            'pdf_processing_id' => $pdfProcessing->id,
            'purch_no_c' => $structuredData['po_number'] ?? null,
            'purch_date' => $structuredData['po_date'] ?? now()->format('Y-m-d'),
            'buyer_name' => $structuredData['buyer_name'] ?? null,
            'doc_type' => 'ZOR1',
            'sales_org' => '1000',
            'distr_chan' => '10',
            'division' => '00',
            'sales_grp' => '100',
            'sales_off' => '1000',
            'incoterms1' => 'FOB',
            'incoterms2' => 'INDONESIA',
            'pmnttrms' => 'Z030',
            'partn_role' => 'AG',
            'partn_numb' => '1000000012',
            'plant' => 'SURABAYA',
            'order_type' => 'EXPORT',
            'extracted_data' => $structuredData,
            'extraction_warnings' => $structuredData['extraction_warnings'] ?? [],
            'is_verified' => false,
            'status' => 'draft',
        ];

        $items = [];
        $schedules = [];

        foreach ($structuredData['items'] ?? [] as $index => $item) {
            $itemNumber = str_pad(($index + 1) * 10, 6, '0', STR_PAD_LEFT);
            $qty = floatval($item['qty'] ?? 0);

            $items[] = [
                'ITM_NUMBER' => $itemNumber,
                'MATERIAL' => $item['sku'] ?? '',
                'SKU' => $item['sku'] ?? '',
                'PLANT' => '2000',
                'TARGET_QTY' => $qty,
                'TARGET_QU' => $item['uom'] ?? 'EA',
                'DESCRIPTION' => $item['material_description'] ?? '',
                'UNIT_PRICE' => floatval($item['unit_price'] ?? 0),
                'UOM' => $item['uom'] ?? 'EA',
                'QTY' => $qty,
                'LINE' => $item['line'] ?? ($index + 1),
                'VENDOR_PN' => $item['vendor_pn'] ?? '',
                'UPC_GTIN' => $item['upc_gtin'] ?? '',
                'ITEM_TOTAL' => floatval($item['item_total'] ?? 0),
            ];

            $schedules[] = [
                'ITM_NUMBER' => $itemNumber,
                'SCHED_LINE' => '0001',
                'REQ_QTY' => $qty,
            ];
        }

        $headerData['order_items'] = $items;
        $headerData['order_schedules'] = $schedules;

        $draft = SalesOrderDraft::updateOrCreate(
            ['email_id' => $email->id],
            $headerData
        );

        Log::info('Sales Order Draft created', [
            'draft_id' => $draft->id,
            'po_number' => $draft->purch_no_c,
            'items_count' => count($items),
        ]);

        return $draft;
    }

    public function needsManualReview(PdfProcessing $pdfProcessing): bool
    {
        if (($pdfProcessing->ocr_confidence ?? 0) < 70) {
            return true;
        }

        if (!empty($pdfProcessing->extraction_warnings)) {
            return true;
        }

        $structuredData = $pdfProcessing->structured_data ?? [];

        if (empty($structuredData['po_number'])) {
            return true;
        }

        if (empty($structuredData['items'])) {
            return true;
        }

        return false;
    }
}