<?php

namespace App\Services;

use App\Models\Email;
use App\Models\PdfProcessing;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Process;
use Symfony\Component\Process\Exception\ProcessFailedException;

class PdfProcessorService
{
    /**
     * Current extraction version
     */
    const EXTRACTION_VERSION = '3.0';

    /**
     * Process PDF from email
     */
    public function processPdf(Email $email)
    {
        if (!$email->has_pdf || !$email->pdf_path) {
            return [
                'success' => false,
                'message' => 'Email does not have PDF attachment'
            ];
        }

        try {
            // Update email status
            $email->update(['status' => 'processing']);

            // Create or get PDF processing record
            $pdfProcessing = PdfProcessing::firstOrCreate(
                ['email_id' => $email->id],
                [
                    'status' => 'processing',
                    'extraction_version' => self::EXTRACTION_VERSION,
                ]
            );

            $pdfProcessing->update([
                'status' => 'processing',
                'extraction_version' => self::EXTRACTION_VERSION,
            ]);

            // Get full path to PDF file
            $pdfFullPath = Storage::path('public/' . $email->pdf_path);
            
            Log::info('Processing PDF for Email ID: ' . $email->id);
            Log::info('PDF Path from DB: ' . $email->pdf_path);
            Log::info('PDF Full Path: ' . $pdfFullPath);
            
            if (!file_exists($pdfFullPath)) {
                throw new \Exception('PDF file not found: ' . $pdfFullPath);
            }

            // Detect PDF type (scanned vs digital)
            $pdfType = $this->detectPdfType($pdfFullPath);
            
            // Process PDF using improved Python script with pdfplumber
            $result = $this->runPythonPdfReader($pdfFullPath, $email->id);

            if ($result['success']) {
                // Extract structured data dari hasil Python
                $structuredData = $result['structured_data'] ?? [];
                
                // If structured_data not returned by Python, use extractStructuredData
                if (empty($structuredData)) {
                    $structuredData = $this->extractStructuredData($result['text'], $result['json']);
                }

                 $structuredData = $this->normalizeStructuredData($structuredData);
                
                // Calculate OCR confidence
                $ocrConfidence = $this->calculateOcrConfidence($result['text'], $structuredData);
                
                // Generate extraction warnings
                $warnings = $this->generateExtractionWarnings($structuredData, $ocrConfidence, $pdfType);
                
                // Update processing record
                $pdfProcessing->update([
                    'extracted_text' => $result['text'],
                    'extracted_json' => $result['json'],
                    'structured_data' => $structuredData,
                    'txt_file_path' => $result['txt_file'],
                    'json_file_path' => $result['json_file'],
                    'pdf_type' => $pdfType,
                    'ocr_confidence' => $ocrConfidence,
                    'extraction_warnings' => $warnings,
                    'status' => 'completed',
                    'processed_at' => now()
                ]);

                // Update email status
                $email->update([
                    'status' => 'completed',
                    'is_processed' => true
                ]);

                return [
                    'success' => true,
                    'message' => 'PDF processed successfully',
                    'data' => $pdfProcessing->fresh(),
                    'warnings' => $warnings,
                ];

            } else {
                throw new \Exception($result['message']);
            }

        } catch (\Exception $e) {
            Log::error('PDF processing error: ' . $e->getMessage());

            // Update status to failed
            if (isset($pdfProcessing)) {
                $pdfProcessing->update([
                    'status' => 'failed',
                    'error_message' => $e->getMessage(),
                    'extraction_warnings' => [
                        [
                            'type' => 'error',
                            'message' => 'Processing failed: ' . $e->getMessage(),
                        ]
                    ],
                ]);
            }

            $email->update(['status' => 'failed']);

            return [
                'success' => false,
                'message' => 'Error processing PDF: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Detect if PDF is scanned or digital text
     */
    protected function detectPdfType(string $pdfPath): string
    {
        try {
            // Simple heuristic: try to extract text and check length
            $process = new Process(['pdftotext', '-layout', $pdfPath, '-']);
            $process->setTimeout(30);
            $process->run();

            if ($process->isSuccessful()) {
                $text = $process->getOutput();
                $textLength = strlen(trim($text));
                
                // If very little text, likely scanned
                if ($textLength < 100) {
                    return 'scanned';
                } elseif ($textLength > 500) {
                    return 'digital';
                } else {
                    return 'mixed';
                }
            }
        } catch (\Exception $e) {
            Log::warning('Could not detect PDF type: ' . $e->getMessage());
        }

        return 'unknown';
    }

    /**
     * Extract structured data - fallback method if Python doesn't return it
     */
    protected function extractStructuredData(string $text, array $jsonData): array
    {
        Log::info('=== EXTRACTING STRUCTURED DATA (v3.0 - PHP Fallback) ===');
        
        // Extract PO Number
        $poNumber = $this->extractPoNumber($text);
        
        // Extract PO Date
        $poDate = $this->extractPoDate($text);
        
        // Extract items - prefer from JSON if available
        $items = [];
        if (!empty($jsonData['items'])) {
            $items = $jsonData['items'];
        } else {
            $items = $this->extractLineItems($text, $jsonData);
        }
        
        $structuredData = [
            'po_number' => $poNumber,
            'po_date' => $poDate,
            'extraction_date' => now()->toIso8601String(),
            'items' => $items,
            'totals' => [
                'total_items' => count($items),
                'total_qty' => array_sum(array_column($items, 'qty')),
                'total_amount' => array_sum(array_column($items, 'item_total')),
            ],
        ];
        
        Log::info('Structured Data Extracted', [
            'po_number' => $poNumber,
            'po_date' => $poDate,
            'items_count' => count($items),
        ]);
        
        return $structuredData;
    }

    /**
     * Extract PO Number dengan pattern untuk SPS Commerce / Arhaus
     */
    protected function extractPoNumber(string $text): string
    {
        // Pattern khusus untuk format "Order #: XXXXXXX"
        $patterns = [
            // Format: Order #: 1597036 (SPS Commerce / Arhaus)
            '/Order\s*#\s*:\s*(\d{6,})/i',
            
            // Format: PO #123456, PO# 123456, PO Number: 123456
            '/P\.?O\.?\s*#?\s*(?:Number|No\.?)?\s*[:\s]*([A-Z0-9\-]+)/i',
            
            // Format: Purchase Order 123456
            '/Purchase\s+Order\s*#?\s*[:\s]*([A-Z0-9\-]+)/i',
            
            // Format: Order Number: 123456
            '/Order\s*(?:Number|No\.?)?\s*[:\s]*([A-Z0-9\-]+)/i',
        ];
        
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $text, $matches)) {
                $poNumber = trim($matches[1]);
                // Validate: minimal 4 karakter, mengandung angka
                if (strlen($poNumber) >= 4 && preg_match('/\d/', $poNumber)) {
                    Log::info("✓ PO Number found: {$poNumber}");
                    return $poNumber;
                }
            }
        }
        
        // Fallback: cari angka 6-7 digit pertama yang mungkin PO
        if (preg_match('/\b(\d{6,7})\b/', $text, $matches)) {
            Log::info("✓ PO Number (fallback): {$matches[1]}");
            return $matches[1];
        }
        
        Log::warning('PO Number not found in text');
        return '';
    }

    /**
     * Extract PO Date dengan berbagai format
     */
    protected function extractPoDate(string $text): ?string
    {
        // Pattern untuk format tanggal
        $patterns = [
            // Format: PO Date: 11/12/2024 atau PO Date:\n11/12/2024
            '/PO\s*Date\s*:\s*\n?\s*(\d{1,2}\/\d{1,2}\/\d{4})/i',
            
            // Format: Date: 11/12/2024
            '/\bDate\s*:\s*(\d{1,2}\/\d{1,2}\/\d{4})/i',
            
            // Format: 2024-11-12
            '/\b(\d{4}-\d{2}-\d{2})\b/',
            
            // Format: November 12, 2024
            '/\b((?:January|February|March|April|May|June|July|August|September|October|November|December)\s+\d{1,2},?\s+\d{4})\b/i',
        ];
        
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $text, $matches)) {
                $dateStr = trim($matches[1]);
                try {
                    $date = \Carbon\Carbon::parse($dateStr);
                    Log::info("✓ PO Date found: {$date->format('Y-m-d')}");
                    return $date->format('Y-m-d');
                } catch (\Exception $e) {
                    continue;
                }
            }
        }
        
        Log::warning('PO Date not found in text');
        return null;
    }

    /**
     * Extract line items dari text
     */
    protected function extractLineItems(string $text, array $jsonData): array
    {
        $items = [];
        $lines = explode("\n", $text);
        
        Log::info('=== EXTRACTING LINE ITEMS ===', ['total_lines' => count($lines)]);
        
        // Strategy 1: Table-based extraction untuk SPS Commerce format
        $tableItems = $this->extractFromSpsCommerceTable($lines);
        if (!empty($tableItems)) {
            Log::info('Items extracted from SPS Commerce table format', ['count' => count($tableItems)]);
            return $this->normalizeItems($tableItems);
        }
        
        // Strategy 2: Generic table extraction
        $tableItems = $this->extractFromTable($lines);
        if (!empty($tableItems)) {
            Log::info('Items extracted from generic table format', ['count' => count($tableItems)]);
            return $this->normalizeItems($tableItems);
        }
        
        // Strategy 3: Pattern-based extraction
        $patternItems = $this->extractFromPatterns($lines);
        if (!empty($patternItems)) {
            Log::info('Items extracted from patterns', ['count' => count($patternItems)]);
            return $this->normalizeItems($patternItems);
        }
        
        Log::warning('No line items could be extracted');
        return [];
    }

    /**
     * Extract items dari format tabel SPS Commerce / Arhaus
     */
    protected function extractFromSpsCommerceTable(array $lines): array
    {
        $items = [];
        $inTable = false;
        
        // Cari baris dengan pola LINE diikuti SKU
        for ($i = 0; $i < count($lines); $i++) {
            $line = trim($lines[$i]);
            
            // Detect table header dengan kolom LINE SKU VENDOR PN dll
            if (preg_match('/\bLINE\b.*\bSKU\b/i', $line)) {
                $inTable = true;
                Log::info("SPS Commerce table header found at line {$i}");
                continue;
            }
            
            if (!$inTable) continue;
            
            // Detect end of table
            if (preg_match('/^(\d+)\s+#\s+of\s+Line\s+Items/i', $line)) {
                break;
            }
            
            // Parse item row - format: LINE_NUM SKU VENDOR_PN UPC/GTIN DESCRIPTION...
            // Cari baris yang dimulai dengan angka (LINE number)
            if (preg_match('/^(\d+)\s+([A-Z0-9\-]+)\s+/', $line, $matches)) {
                $lineNum = $matches[1];
                $sku = $matches[2];
                
                // Extract description dan data lainnya
                $item = $this->parseSpsCommerceRow($line, $i, $lines);
                if ($item) {
                    $item['line'] = $lineNum;
                    $item['sku'] = $sku;
                    $items[] = $item;
                    Log::info("SPS Item extracted: LINE={$lineNum}, SKU={$sku}, QTY=" . ($item['qty'] ?? 'N/A'));
                }
            }
        }
        
        return $items;
    }

    /**
     * Parse SPS Commerce row - format kompleks dengan multi-line
     */
    protected function parseSpsCommerceRow(string $line, int $lineIndex, array $allLines): ?array
    {
        $item = [
            'vendor_pn' => '',
            'upc_gtin' => '',
            'material_description' => '',
            'qty' => 0,
            'uom' => 'Each',
            'unit_price' => 0,
            'item_total' => 0,
        ];
        
        // Pattern untuk extract unit price dan qty dari baris yang sama atau baris berikutnya
        // Cari Unit Price: XXX.XX dan angka QTY sebelum "Each"
        
        // Look for "Unit Price:" pattern in current line or next few lines
        $searchText = $line;
        for ($j = $lineIndex + 1; $j < min($lineIndex + 5, count($allLines)); $j++) {
            $searchText .= ' ' . trim($allLines[$j]);
        }
        
        // Extract Unit Price
        if (preg_match('/Unit\s*Price\s*:?\s*([\d,]+\.?\d*)/i', $searchText, $m)) {
            $item['unit_price'] = $this->parseNumber($m[1]);
        }
        
        // Extract QTY - biasanya diikuti "Each" atau angka decimal seperti "7.0"
        // Pattern: angka decimal sebelum "Each"
        if (preg_match('/([\d]+\.?\d*)\s*Each/i', $searchText, $m)) {
            $item['qty'] = $this->parseNumber($m[1]);
        }
        
        // Extract Item Total - biasanya format "X,XXX.XX" di akhir
        // Cari angka terakhir yang besar (total)
        if (preg_match_all('/([\d,]+\.?\d{2})\s*$/m', $searchText, $matches)) {
            $totals = $matches[1];
            if (!empty($totals)) {
                $item['item_total'] = $this->parseNumber(end($totals));
            }
        }
        
        // Extract Vendor PN
        if (preg_match('/^(\d+)\s+([A-Z0-9\-]+)\s+([A-Z0-9\-\.]+)\s+(\d{12,})?/i', $line, $m)) {
            if (isset($m[3])) {
                $item['vendor_pn'] = $m[3];
            }
            if (isset($m[4])) {
                $item['upc_gtin'] = $m[4];
            }
        }
        
        // Extract description - biasanya setelah "Item Detail:"
        if (preg_match('/Item\s+Detail\s*:\s*(.+?)(?:Supplier|Brand|Pack|Product|Unit|$)/is', $searchText, $m)) {
            $item['material_description'] = trim($m[1]);
        }
        
        return ($item['qty'] > 0) ? $item : null;
    }

    /**
     * Extract items dari format tabel generik
     */
    protected function extractFromTable(array $lines): array
    {
        $items = [];
        $inTable = false;
        
        foreach ($lines as $i => $line) {
            $line = trim($line);
            
            // Detect table header
            if (preg_match('/\b(LINE|ITEM|SKU|MATERIAL|DESCRIPTION|QTY|QUANTITY|PRICE|AMOUNT)\b/i', $line)) {
                if (preg_match('/\b(SKU|MATERIAL|ITEM)\b/i', $line) && 
                    (preg_match('/\b(QTY|QUANTITY)\b/i', $line) || preg_match('/\b(PRICE|AMOUNT)\b/i', $line))) {
                    $inTable = true;
                    continue;
                }
            }
            
            if (!$inTable) continue;
            
            // Skip empty lines
            if (empty($line) || preg_match('/^[\-=_]+$/', $line)) continue;
            
            // Detect end of table
            if (preg_match('/^(TOTAL|SUBTOTAL|GRAND TOTAL|SUMMARY)/i', $line)) {
                break;
            }
            
            // Try to extract item data
            $item = $this->parseTableRow($line);
            if ($item) {
                $items[] = $item;
            }
        }
        
        return $items;
    }

    /**
     * Parse a table row into item data
     */
    protected function parseTableRow(string $line): ?array
    {
        // Pattern 1: LINE SKU DESCRIPTION QTY PRICE AMOUNT
        if (preg_match('/^(\d+)\s+([A-Z0-9\-]{3,})\s+(.+?)\s+(\d+\.?\d*)\s+([\d,]+\.?\d*)\s+([\d,]+\.?\d*)$/i', $line, $m)) {
            return [
                'line' => $m[1],
                'sku' => $m[2],
                'material_description' => trim($m[3]),
                'qty' => $this->parseNumber($m[4]),
                'unit_price' => $this->parseNumber($m[5]),
                'item_total' => $this->parseNumber($m[6]),
            ];
        }
        
        // Pattern 2: SKU dengan angka
        if (preg_match('/^([A-Z0-9\-]{4,})\s+(.+?)\s+(\d+\.?\d*)\s+([\d,]+\.?\d*)/i', $line, $m)) {
            $qty = $this->parseNumber($m[3]);
            $price = $this->parseNumber($m[4]);
            return [
                'sku' => $m[1],
                'material_description' => trim($m[2]),
                'qty' => $qty,
                'unit_price' => $price,
                'item_total' => $qty * $price,
            ];
        }
        
        return null;
    }

    /**
     * Extract items using pattern matching
     */
    protected function extractFromPatterns(array $lines): array
    {
        $items = [];
        $currentItem = null;
        
        foreach ($lines as $line) {
            $line = trim($line);
            if (empty($line)) continue;
            
            // SKU Pattern
            if (preg_match('/^([A-Z0-9\-]{4,})$/i', $line, $skuMatch)) {
                if ($currentItem && !empty($currentItem['sku'])) {
                    $items[] = $currentItem;
                }
                $currentItem = [
                    'sku' => $skuMatch[1],
                    'material_description' => '',
                    'qty' => 0,
                    'unit_price' => 0,
                    'item_total' => 0,
                ];
                continue;
            }
            
            if ($currentItem) {
                if (preg_match('/Unit\s*Price[:\s]*([\d,\.]+)/i', $line, $m)) {
                    $currentItem['unit_price'] = $this->parseNumber($m[1]);
                }
                if (preg_match('/Qty[:\s]*(\d+)/i', $line, $m)) {
                    $currentItem['qty'] = $this->parseNumber($m[1]);
                }
            }
        }
        
        if ($currentItem && !empty($currentItem['sku'])) {
            $items[] = $currentItem;
        }
        
        return $items;
    }

    /**
     * Normalize items to standard format
     */
    protected function normalizeItems(array $items): array
    {
        $normalized = [];
        $lineNum = 1;
        
        foreach ($items as $item) {
            $qty = floatval($item['qty'] ?? 0);
            $price = floatval($item['unit_price'] ?? 0);
            $total = floatval($item['item_total'] ?? 0);
            
            if ($total == 0 && $qty > 0 && $price > 0) {
                $total = $qty * $price;
            }
            
            $normalized[] = [
                'line' => $item['line'] ?? $lineNum,
                'sku' => $item['sku'] ?? '',
                'material_description' => $item['material_description'] ?? $item['description'] ?? '',
                'qty' => $qty,
                'unit_price' => $price,
                'item_total' => $total,
                'vendor_pn' => $item['vendor_pn'] ?? '',
                'upc_gtin' => $item['upc_gtin'] ?? '',
                'uom' => $item['uom'] ?? 'EA',
            ];
            
            $lineNum++;
        }
        
        return $normalized;
    }

    /**
     * Calculate OCR confidence score (0-100)
     */
    protected function calculateOcrConfidence(string $text, array $structuredData): int
    {
        $confidence = 100;
        
        if (empty($structuredData['po_number'])) {
            $confidence -= 30;
        }
        
        if (empty($structuredData['items'])) {
            $confidence -= 40;
        }
        
        foreach ($structuredData['items'] ?? [] as $item) {
            if (empty($item['sku'])) {
                $confidence -= 5;
            }
            if (empty($item['qty']) || $item['qty'] <= 0) {
                $confidence -= 5;
            }
        }
        
        $specialCharRatio = preg_match_all('/[^\w\s\.,\-]/', $text) / max(strlen($text), 1);
        if ($specialCharRatio > 0.1) {
            $confidence -= 20;
        }
        
        return max(0, min(100, $confidence));
    }

    /**
     * Generate extraction warnings
     */
    protected function generateExtractionWarnings(array $structuredData, int $confidence, string $pdfType): array
    {
        $warnings = [];
        
        if (empty($structuredData['po_number'])) {
            $warnings[] = [
                'type' => 'warning',
                'field' => 'po_number',
                'message' => 'PO Number could not be automatically detected. Please enter manually.',
            ];
        }
        
        if (empty($structuredData['items']) || count($structuredData['items']) === 0) {
            $warnings[] = [
                'type' => 'error',
                'field' => 'items',
                'message' => 'No line items could be extracted from the PDF. Please enter manually.',
            ];
        }
        
        if ($confidence < 70) {
            $warnings[] = [
                'type' => 'warning',
                'field' => 'general',
                'message' => 'Extraction confidence is low (' . $confidence . '%). Please verify all data carefully.',
            ];
        }
        
        if ($pdfType === 'scanned') {
            $warnings[] = [
                'type' => 'info',
                'field' => 'general',
                'message' => 'This PDF appears to be scanned. OCR was used for text extraction. Please verify accuracy.',
            ];
        }
        
        foreach ($structuredData['items'] ?? [] as $i => $item) {
            if (empty($item['sku'])) {
                $warnings[] = [
                    'type' => 'warning',
                    'field' => "items.{$i}.sku",
                    'message' => "Line " . ($i + 1) . ": SKU is missing",
                ];
            }
            if (empty($item['qty']) || $item['qty'] <= 0) {
                $warnings[] = [
                    'type' => 'warning',
                    'field' => "items.{$i}.qty",
                    'message' => "Line " . ($i + 1) . ": Quantity is missing or zero",
                ];
            }
        }
        
        return $warnings;
    }

    /**
     * Parse number from string
     */
    protected function parseNumber(string $value): float
    {
        return floatval(preg_replace('/[^\d\.]/', '', $value));
    }

    /**
     * Run Python PDF reader script - IMPROVED VERSION with pdfplumber
     */
    protected function runPythonPdfReader($pdfPath, $emailId)
    {
        try {
            // Use external pdf_processor.py file (v4.1 with enhanced description extraction)
            $pythonScript = base_path('python/pdf_processor.py');
            
            // Fallback: create embedded script if external file not found
            if (!file_exists($pythonScript)) {
                Log::warning('External pdf_processor.py not found, using embedded script');
                $pythonScript = $this->createImprovedPythonScript();
            } else {
                Log::info('Using external pdf_processor.py v4.1');
            }
            
            // Normalize paths for Windows
            $pdfPath = str_replace('/', DIRECTORY_SEPARATOR, $pdfPath);
            $pythonScript = str_replace('/', DIRECTORY_SEPARATOR, $pythonScript);
            
            Log::info('PDF Path: ' . $pdfPath);
            Log::info('Python Script: ' . $pythonScript);
            
            if (!file_exists($pythonScript)) {
                throw new \Exception('Python script not found: ' . $pythonScript);
            }
            
            $pythonCmd = PHP_OS_FAMILY === 'Windows' ? 'python' : '/srv/www/buyer-portal/venv/bin/python';
            
            $process = new Process([
                $pythonCmd,
                $pythonScript,
                $pdfPath,
                (string)$emailId
            ]);
            
            $process->setEnv([
                'PYTHONHASHSEED' => '0',
                'PYTHONIOENCODING' => 'utf-8'
            ]);

            $process->setTimeout(300);
            $process->setWorkingDirectory(base_path());
            $process->run();

            $output = $process->getOutput();
            $errorOutput = $process->getErrorOutput();
            
            Log::info('Python Process Output: ' . $output);
            if ($errorOutput) {
                Log::warning('Python Process Error Output: ' . $errorOutput);
            }

            if (!$process->isSuccessful()) {
                $errorMessage = 'Python process failed. Exit Code: ' . $process->getExitCode();
                if ($errorOutput) {
                    $errorMessage .= '. Error: ' . $errorOutput;
                }
                throw new \Exception($errorMessage);
            }

            // Parse output
            $lines = explode("\n", trim($output));
            $txtFile = null;
            $jsonFile = null;
            $structuredDataJson = null;

            foreach ($lines as $line) {
                if (strpos($line, 'TXT_FILE:') === 0) {
                    $txtFile = trim(str_replace('TXT_FILE:', '', $line));
                }
                if (strpos($line, 'JSON_FILE:') === 0) {
                    $jsonFile = trim(str_replace('JSON_FILE:', '', $line));
                }
                if (strpos($line, 'STRUCTURED_DATA:') === 0) {
                    $structuredDataJson = trim(str_replace('STRUCTURED_DATA:', '', $line));
                }
            }

            if (!$txtFile || !$jsonFile) {
                throw new \Exception('Python script did not return file paths. Output: ' . $output);
            }

            // Read files
            $extractedText = '';
            $extractedJson = [];
            $structuredData = [];

            if ($txtFile && file_exists($txtFile)) {
                $extractedText = file_get_contents($txtFile);
                $storageTxtPath = 'processed/txt/' . $emailId . '_extracted.txt';
                Storage::makeDirectory('public/processed/txt');
                Storage::put('public/' . $storageTxtPath, $extractedText);
                unlink($txtFile);
                $txtFile = $storageTxtPath;
            } else {
                throw new \Exception('TXT file not found: ' . $txtFile);
            }

            if ($jsonFile && file_exists($jsonFile)) {
                $jsonContent = file_get_contents($jsonFile);
                $extractedJson = json_decode($jsonContent, true) ?: [];
                $storageJsonPath = 'processed/json/' . $emailId . '_extracted.json';
                Storage::makeDirectory('public/processed/json');
                Storage::put('public/' . $storageJsonPath, $jsonContent);
                unlink($jsonFile);
                $jsonFile = $storageJsonPath;
            } else {
                throw new \Exception('JSON file not found: ' . $jsonFile);
            }

            // Parse structured data from Python output
            if ($structuredDataJson) {
                $structuredData = json_decode($structuredDataJson, true) ?: [];
            }

            return [
                'success' => true,
                'text' => $extractedText,
                'json' => $extractedJson,
                'txt_file' => $txtFile,
                'json_file' => $jsonFile,
                'structured_data' => $structuredData,
            ];

        } catch (\Exception $e) {
            Log::error('Python script execution error: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    protected function normalizeStructuredData(array $structuredData): array
{
    \Log::info('=== NORMALIZING STRUCTURED DATA ===');
    
    // Normalize items
    if (isset($structuredData['items']) && is_array($structuredData['items'])) {
        $normalizedItems = [];
        
        foreach ($structuredData['items'] as $idx => $item) {
            $normalizedItem = [
                'LINE' => $item['line'] ?? $item['LINE'] ?? ($idx + 1),
                'SKU' => $item['sku'] ?? $item['SKU'] ?? '',
                // KEY FIX: material_description → MATERIAL_DESCRIPTION
                'MATERIAL_DESCRIPTION' => $item['material_description'] ?? $item['MATERIAL_DESCRIPTION'] ?? '',
                // KEY FIX: qty → QTY (as integer, no decimals)
                'QTY' => isset($item['qty']) ? intval($item['qty']) : (isset($item['QTY']) ? intval($item['QTY']) : 0),
                'UOM' => strtoupper($item['uom'] ?? $item['UOM'] ?? 'EA'),
                'UNIT_PRICE' => floatval($item['unit_price'] ?? $item['UNIT_PRICE'] ?? 0),
                'ITEM_TOTAL' => floatval($item['item_total'] ?? $item['ITEM_TOTAL'] ?? 0),
            ];
            
            // Log for debugging
            \Log::info("Normalized item {$idx}: SKU={$normalizedItem['SKU']}, DESC=" . substr($normalizedItem['MATERIAL_DESCRIPTION'], 0, 40) . ", QTY={$normalizedItem['QTY']}");
            
            $normalizedItems[] = $normalizedItem;
        }
        
        $structuredData['items'] = $normalizedItems;
        
        // Update totals
        if (isset($structuredData['totals'])) {
            $structuredData['totals']['total_items'] = count($normalizedItems);
            $structuredData['totals']['total_qty'] = array_sum(array_column($normalizedItems, 'QTY'));
            $structuredData['totals']['total_amount'] = array_sum(array_column($normalizedItems, 'ITEM_TOTAL'));
        }
    }
    
    \Log::info('Normalized total items: ' . count($structuredData['items'] ?? []));
    
    return $structuredData;
}

    /**
     * Create improved Python script with pdfplumber for better table extraction
     */
    protected function createImprovedPythonScript()
    {
        $scriptContent = '#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""
Improved PDF Processor for PO Documents (SPS Commerce / Arhaus Format)
Version 3.0 - Using pdfplumber for accurate table extraction
"""
import sys
import os
import tempfile
import json
import re
from datetime import datetime

# Set encoding
if sys.platform.startswith("win"):
    import codecs
    sys.stdout = codecs.getwriter("utf-8")(sys.stdout.detach())
    sys.stderr = codecs.getwriter("utf-8")(sys.stderr.detach())

# Try importing pdfplumber (preferred) or fall back to PyPDF2
try:
    import pdfplumber
    USE_PDFPLUMBER = True
except ImportError:
    USE_PDFPLUMBER = False
    try:
        from PyPDF2 import PdfReader
    except ImportError:
        print("ERROR: Please install pdfplumber: pip install pdfplumber")
        sys.exit(1)


def extract_text_pdfplumber(pdf_path):
    """Extract text using pdfplumber (better layout preservation)"""
    full_text = ""
    with pdfplumber.open(pdf_path) as pdf:
        for i, page in enumerate(pdf.pages, 1):
            full_text += f"\\n--- PAGE {i} ---\\n"
            text = page.extract_text() or ""
            full_text += text + "\\n"
    return full_text


def extract_tables_pdfplumber(pdf_path):
    """Extract tables using pdfplumber"""
    all_tables = []
    with pdfplumber.open(pdf_path) as pdf:
        for i, page in enumerate(pdf.pages, 1):
            tables = page.extract_tables()
            for table in tables:
                if table and len(table) > 1:
                    all_tables.append({
                        "page": i,
                        "data": table
                    })
    return all_tables


def extract_text_pypdf2(pdf_path):
    """Extract text using PyPDF2 (fallback)"""
    reader = PdfReader(pdf_path)
    full_text = ""
    for i, page in enumerate(reader.pages, 1):
        full_text += f"\\n--- PAGE {i} ---\\n"
        try:
            full_text += page.extract_text() + "\\n"
        except:
            full_text += "[Error extracting page]\\n"
    return full_text


def extract_po_number(text):
    """Extract PO Number from text - optimized for SPS Commerce"""
    patterns = [
        r"Order\\s*#\\s*:\\s*(\\d{6,})",           # Order #: 1597036
        r"PO\\s*#?\\s*:?\\s*(\\d{6,})",            # PO #: 123456
        r"Purchase\\s+Order\\s*#?\\s*:?\\s*(\\d{6,})",  # Purchase Order: 123456
        r"Order\\s+Number\\s*:?\\s*(\\d{6,})",     # Order Number: 123456
    ]
    
    for pattern in patterns:
        match = re.search(pattern, text, re.IGNORECASE)
        if match:
            return match.group(1)
    
    # Fallback: find first 6-7 digit number
    match = re.search(r"\\b(\\d{6,7})\\b", text)
    if match:
        return match.group(1)
    
    return ""


def extract_po_date(text):
    """Extract PO Date from text - optimized for SPS Commerce format"""
    patterns = [
        # SPS Commerce format: "RDER 11/12/2024 04/18/2025" where first date is PO Date
        (r"(?:ORDER|RDER)\\s+(\\d{1,2}/\\d{1,2}/\\d{4})", "%m/%d/%Y"),
        # Format: "PO Date: 11/12/2024"
        (r"PO\\s*Date\\s*:?\\s*\\n?\\s*(\\d{1,2}/\\d{1,2}/\\d{4})", "%m/%d/%Y"),
        # Format after PO Date label
        (r"PO\\s*Date.*?(\\d{1,2}/\\d{1,2}/\\d{4})", "%m/%d/%Y"),
        # Format: "Date: 11/12/2024"
        (r"\\bDate\\s*:\\s*(\\d{1,2}/\\d{1,2}/\\d{4})", "%m/%d/%Y"),
        # Format: "2024-11-12"
        (r"\\b(\\d{4}-\\d{2}-\\d{2})\\b", "%Y-%m-%d"),
    ]
    
    for pattern, date_format in patterns:
        match = re.search(pattern, text, re.IGNORECASE | re.DOTALL)
        if match:
            date_str = match.group(1).strip()
            try:
                dt = datetime.strptime(date_str, date_format)
                return dt.strftime("%Y-%m-%d")
            except:
                return date_str
    
    return None


def extract_items_from_tables(tables, text):
    """Extract line items from tables - optimized for SPS Commerce format"""
    items = []
    
    for table_info in tables:
        table = table_info["data"]
        if not table or len(table) < 2:
            continue
        
        # Find header row
        header_idx = -1
        for idx, row in enumerate(table):
            row_text = " ".join(str(cell or "") for cell in row).upper()
            if "SKU" in row_text and ("QTY" in row_text or "QUANTITY" in row_text or "PRICE" in row_text):
                header_idx = idx
                break
            if "LINE" in row_text and "SKU" in row_text:
                header_idx = idx
                break
        
        if header_idx < 0:
            continue
        
        # Map column indices
        header = [str(cell or "").upper().strip() for cell in table[header_idx]]
        col_map = {}
        for i, h in enumerate(header):
            if "LINE" in h:
                col_map["line"] = i
            elif "SKU" in h:
                col_map["sku"] = i
            elif "VENDOR" in h or "PN" in h:
                col_map["vendor_pn"] = i
            elif "UPC" in h or "GTIN" in h:
                col_map["upc_gtin"] = i
            elif "DESC" in h:
                col_map["description"] = i
            elif "QTY" in h or "QUANTITY" in h:
                col_map["qty"] = i
            elif "UOM" in h or "UNIT" in h:
                col_map["uom"] = i
            elif "PRICE" in h or "COST" in h:
                col_map["unit_price"] = i
            elif "TOTAL" in h or "AMOUNT" in h:
                col_map["item_total"] = i
        
        # Process data rows
        for row in table[header_idx + 1:]:
            if not row or len(row) < 2:
                continue
            
            # Skip summary rows
            row_text = " ".join(str(cell or "") for cell in row).lower()
            if "total" in row_text and "line" not in row_text:
                continue
            if "# of line items" in row_text:
                continue
            
            item = {}
            
            # Extract each field
            if "line" in col_map and col_map["line"] < len(row):
                val = str(row[col_map["line"]] or "").strip()
                if val.isdigit():
                    item["line"] = int(val)
            
            if "sku" in col_map and col_map["sku"] < len(row):
                item["sku"] = str(row[col_map["sku"]] or "").strip()
            
            if "vendor_pn" in col_map and col_map["vendor_pn"] < len(row):
                item["vendor_pn"] = str(row[col_map["vendor_pn"]] or "").strip()
            
            if "upc_gtin" in col_map and col_map["upc_gtin"] < len(row):
                item["upc_gtin"] = str(row[col_map["upc_gtin"]] or "").strip()
            
            if "description" in col_map and col_map["description"] < len(row):
                desc = str(row[col_map["description"]] or "").strip()
                # Clean up description - remove extra info
                desc = re.sub(r"Item Detail:\\s*", "", desc)
                desc = re.sub(r"\\s+", " ", desc)
                item["material_description"] = desc[:200]  # Limit length
            
            if "qty" in col_map and col_map["qty"] < len(row):
                qty_str = str(row[col_map["qty"]] or "").strip()
                qty_str = re.sub(r"[^\\d.]", "", qty_str)
                try:
                    item["qty"] = float(qty_str) if qty_str else 0
                except:
                    item["qty"] = 0
            
            if "uom" in col_map and col_map["uom"] < len(row):
                item["uom"] = str(row[col_map["uom"]] or "Each").strip()
            else:
                item["uom"] = "Each"
            
            if "unit_price" in col_map and col_map["unit_price"] < len(row):
                price_str = str(row[col_map["unit_price"]] or "").strip()
                # Extract number from price string
                match = re.search(r"[\\d,]+\\.?\\d*", price_str)
                if match:
                    price_str = match.group().replace(",", "")
                    try:
                        item["unit_price"] = float(price_str)
                    except:
                        item["unit_price"] = 0
                else:
                    item["unit_price"] = 0
            
            if "item_total" in col_map and col_map["item_total"] < len(row):
                total_str = str(row[col_map["item_total"]] or "").strip()
                total_str = re.sub(r"[^\\d.]", "", total_str)
                try:
                    item["item_total"] = float(total_str) if total_str else 0
                except:
                    item["item_total"] = 0
            
            # Only add if we have at least SKU and qty
            if item.get("sku") and item.get("qty", 0) > 0:
                # Calculate total if missing
                if not item.get("item_total") and item.get("qty") and item.get("unit_price"):
                    item["item_total"] = item["qty"] * item["unit_price"]
                items.append(item)
    
    return items


def extract_items_from_text(text):
    """Fallback: Extract items from raw text using pattern matching"""
    items = []
    lines = text.split("\\n")
    
    current_item = None
    line_num = 0
    
    for line in lines:
        line = line.strip()
        if not line:
            continue
        
        # Pattern: LINE_NUM SKU VENDOR_PN ...
        match = re.match(r"^(\\d+)\\s+([A-Z0-9\\-]{4,})\\s+", line, re.IGNORECASE)
        if match:
            if current_item and current_item.get("sku"):
                items.append(current_item)
            
            line_num = int(match.group(1))
            sku = match.group(2)
            current_item = {
                "line": line_num,
                "sku": sku,
                "material_description": "",
                "qty": 0,
                "unit_price": 0,
                "item_total": 0,
                "uom": "Each"
            }
            continue
        
        if current_item:
            # Extract Unit Price
            price_match = re.search(r"Unit\\s*Price\\s*:?\\s*([\\d,]+\\.?\\d*)", line, re.IGNORECASE)
            if price_match:
                try:
                    current_item["unit_price"] = float(price_match.group(1).replace(",", ""))
                except:
                    pass
            
            # Extract QTY
            qty_match = re.search(r"([\\d]+\\.?\\d*)\\s*Each", line, re.IGNORECASE)
            if qty_match:
                try:
                    current_item["qty"] = float(qty_match.group(1))
                except:
                    pass
            
            # Extract Item Total
            total_match = re.search(r"([\\d,]+\\.\\d{2})\\s*$", line)
            if total_match:
                try:
                    current_item["item_total"] = float(total_match.group(1).replace(",", ""))
                except:
                    pass
            
            # Extract Description
            desc_match = re.search(r"Item\\s+Detail\\s*:\\s*(.+?)(?:Supplier|Brand|Pack|$)", line, re.IGNORECASE)
            if desc_match:
                current_item["material_description"] = desc_match.group(1).strip()
    
    if current_item and current_item.get("sku"):
        items.append(current_item)
    
    return items


def main():
    if len(sys.argv) < 3:
        print("ERROR: Usage: python script.py <pdf_path> <email_id>")
        sys.exit(1)
    
    pdf_path = sys.argv[1]
    email_id = sys.argv[2]
    
    if not os.path.exists(pdf_path):
        print(f"ERROR: File not found: {pdf_path}")
        sys.exit(1)
    
    try:
        # Extract text
        if USE_PDFPLUMBER:
            extracted_text = extract_text_pdfplumber(pdf_path)
            tables = extract_tables_pdfplumber(pdf_path)
        else:
            extracted_text = extract_text_pypdf2(pdf_path)
            tables = []
        
        # Extract structured data
        po_number = extract_po_number(extracted_text)
        po_date = extract_po_date(extracted_text)
        
        # Extract items - prefer table extraction
        if tables and USE_PDFPLUMBER:
            items = extract_items_from_tables(tables, extracted_text)
        else:
            items = []
        
        # Fallback to text extraction if no items found
        if not items:
            items = extract_items_from_text(extracted_text)
        
        # Build structured data
        structured_data = {
            "po_number": po_number,
            "po_date": po_date,
            "extraction_date": datetime.now().isoformat(),
            "extraction_method": "pdfplumber" if USE_PDFPLUMBER else "pypdf2",
            "items": items,
            "totals": {
                "total_items": len(items),
                "total_qty": sum(item.get("qty", 0) for item in items),
                "total_amount": sum(item.get("item_total", 0) for item in items)
            }
        }
        
        # Save files
        temp_dir = tempfile.gettempdir()
        txt_file = os.path.join(temp_dir, f"email_{email_id}_extracted.txt")
        json_file = os.path.join(temp_dir, f"email_{email_id}_extracted.json")
        
        with open(txt_file, "w", encoding="utf-8") as f:
            f.write(extracted_text)
        
        json_data = {
            "filename": os.path.basename(pdf_path),
            "total_pages": extracted_text.count("--- PAGE"),
            "extracted_at": datetime.now().isoformat(),
            "content": {
                "full_text": extracted_text,
            },
            "structured_data": structured_data
        }
        
        with open(json_file, "w", encoding="utf-8") as f:
            json.dump(json_data, f, ensure_ascii=False, indent=2)
        
        # Output results
        print(f"TXT_FILE:{txt_file}")
        print(f"JSON_FILE:{json_file}")
        print(f"STRUCTURED_DATA:{json.dumps(structured_data)}")
        
    except Exception as e:
        print(f"ERROR: {e}")
        import traceback
        traceback.print_exc()
        sys.exit(1)


if __name__ == "__main__":
    main()
';

        // Ensure python directory exists
        $pythonDir = base_path('python');
        if (!is_dir($pythonDir)) {
            mkdir($pythonDir, 0755, true);
        }

        $scriptPath = base_path('python/pdf_processor.py');
        file_put_contents($scriptPath, $scriptContent);
        
        return $scriptPath;
    }
}