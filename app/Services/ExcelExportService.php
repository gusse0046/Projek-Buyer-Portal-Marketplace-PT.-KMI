<?php

namespace App\Services;

use App\Models\PdfProcessing;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\File;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Font;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

class ExcelExportService
{
    /**
     * Export PDF processing results to Excel file
     * Maintains the same table structure as the original PDF
     */
    public function exportToExcel(PdfProcessing $pdfProcessing): ?string
    {
        try {
            $spreadsheet = new Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->setTitle('PO Data');

            $extractedText = $pdfProcessing->extracted_text ?? '';

            // Parse the extracted text into structured PO data
            $poData = $this->parsePOData($extractedText);
            
            // Build the Excel sheet
            $this->buildExcelSheet($sheet, $poData, $pdfProcessing);

            // Save the file
            $filename = 'extracted_data_' . $pdfProcessing->email_id . '_' . time() . '.xlsx';
            $filePath = 'processed/excel/' . $filename;
            
            // Create directory
            $fullDir = storage_path('app/public/processed/excel');
            if (!File::isDirectory($fullDir)) {
                File::makeDirectory($fullDir, 0755, true, true);
            }
            
            $fullPath = storage_path('app/public/' . $filePath);
            
            Log::info('Saving Excel to: ' . $fullPath);
            
            $writer = new Xlsx($spreadsheet);
            $writer->save($fullPath);

            // Update the processing record with excel path
            $pdfProcessing->update(['excel_file_path' => $filePath]);

            Log::info('Excel file exported successfully', ['path' => $filePath]);

            return $filePath;

        } catch (\Exception $e) {
            Log::error('Excel export error: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());
            return null;
        }
    }

    /**
     * Parse PO data from extracted text
     */
    protected function parsePOData(string $text): array
    {
        $data = [
            'header' => [],
            'items' => [],
            'totals' => [],
        ];

        $lines = explode("\n", $text);
        
        // Extract header information
        foreach ($lines as $line) {
            $line = trim($line);
            
            // Order Number
            if (preg_match('/Order\s*#[:\s]*(\d+)/i', $line, $matches)) {
                $data['header']['order_number'] = $matches[1];
            }
            // PO Date
            if (preg_match('/PO\s*Date[:\s]*(\d{1,2}\/\d{1,2}\/\d{2,4})/i', $line, $matches)) {
                $data['header']['po_date'] = $matches[1];
            }
            // Vendor
            if (preg_match('/Vendor\s*#[:\s]*(\d+)/i', $line, $matches)) {
                $data['header']['vendor'] = $matches[1];
            }
            // Requested Delivery Date
            if (preg_match('/Requested\s*Delivery\s*Date[:\s]*(\d{1,2}\/\d{1,2}\/\d{2,4})/i', $line, $matches)) {
                $data['header']['delivery_date'] = $matches[1];
            }
            // Requested Ship Date
            if (preg_match('/Requested\s*Ship\s*Date[:\s]*(\d{1,2}\/\d{1,2}\/\d{2,4})/i', $line, $matches)) {
                $data['header']['ship_date'] = $matches[1];
            }
            // Ship To
            if (preg_match('/Ship\s*To[:\s]*/i', $line)) {
                $data['header']['ship_to'] = $line;
            }
            // Total
            if (preg_match('/Purchase\s*Order\s*Total[:\s]*([\d,\.]+)/i', $line, $matches)) {
                $data['totals']['grand_total'] = $matches[1];
            }
            if (preg_match('/Merchandise\s*Total[:\s]*([\d,\.]+)/i', $line, $matches)) {
                $data['totals']['merchandise_total'] = $matches[1];
            }
        }

        // Extract line items - pattern for PO items
        // Format: LINE SKU VENDOR_PN UPC/GTIN DESCRIPTION UNIT_PRICE QTY UOM TOTAL
        $itemPattern = '/^(\d+)\s+([A-Z0-9]+)\s+([A-Z0-9\-\.]+)\s+(\d{12,14})\s+(.+?)\s+(?:Unit\s*Price[:\s]*)?(\d+[\.,]?\d*)\s+(\d+[\.,]?\d*)\s+(Each|EA|PCS|PC|M3|MT|KG|TON|L)\s+([\d,\.]+)/i';
        
        // Alternative simpler pattern
        $simplePattern = '/^(\d+)\s+(\S+)\s+(\S+)\s+(\d+)\s+(.+?)\s+(\d+[\.,]?\d*)\s+(\d+[\.,]?\d*)\s+(\w+)\s+([\d,\.]+)$/i';

        foreach ($lines as $line) {
            $line = trim($line);
            
            // Skip empty lines and headers
            if (empty($line) || stripos($line, 'LINE') === 0 || stripos($line, '---') === 0) {
                continue;
            }

            // Try to match line items
            if (preg_match($itemPattern, $line, $matches)) {
                $data['items'][] = [
                    'line' => $matches[1],
                    'sku' => $matches[2],
                    'vendor_pn' => $matches[3],
                    'upc_gtin' => $matches[4],
                    'description' => trim($matches[5]),
                    'unit_price' => $this->parseNumber($matches[6]),
                    'qty' => $this->parseNumber($matches[7]),
                    'uom' => $matches[8],
                    'item_total' => $this->parseNumber($matches[9]),
                ];
            }
        }

        // If no items found with complex pattern, try alternative parsing
        if (empty($data['items'])) {
            $data['items'] = $this->parseItemsAlternative($text);
        }

        return $data;
    }

    /**
     * Alternative method to parse items from PO text
     */
    protected function parseItemsAlternative(string $text): array
    {
        $items = [];
        
        // Pattern to find item blocks
        // Each item typically starts with a number followed by SKU
        $pattern = '/(\d+)\s+([A-Z0-9]+)\s+([A-Z0-9\-\.]+)\s+(\d{12,14})\s+Item\s*Detail[:\s]*(.+?)(?:Unit\s*Price[:\s]*)?([\d\.]+)\s+([\d\.]+)\s+(Each|EA|PCS|PC)\s+([\d,\.]+)/is';
        
        if (preg_match_all($pattern, $text, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $match) {
                $items[] = [
                    'line' => $match[1],
                    'sku' => $match[2],
                    'vendor_pn' => $match[3],
                    'upc_gtin' => $match[4],
                    'description' => trim($match[5]),
                    'unit_price' => $this->parseNumber($match[6]),
                    'qty' => $this->parseNumber($match[7]),
                    'uom' => $match[8],
                    'item_total' => $this->parseNumber($match[9]),
                ];
            }
        }

        // If still no items, try line by line parsing
        if (empty($items)) {
            $items = $this->parseItemsLineByLine($text);
        }

        return $items;
    }

    /**
     * Parse items line by line for complex formats
     */
    protected function parseItemsLineByLine(string $text): array
    {
        $items = [];
        $lines = explode("\n", $text);
        $currentItem = null;
        
        foreach ($lines as $line) {
            $line = trim($line);
            
            // Check if line starts with a number (line item number)
            if (preg_match('/^(\d+)\s+([A-Z0-9]+)\s+/', $line, $matches)) {
                // Save previous item
                if ($currentItem && isset($currentItem['line'])) {
                    $items[] = $currentItem;
                }
                
                // Start new item
                $currentItem = [
                    'line' => $matches[1],
                    'sku' => $matches[2],
                    'vendor_pn' => '',
                    'upc_gtin' => '',
                    'description' => '',
                    'unit_price' => 0,
                    'qty' => 0,
                    'uom' => 'Each',
                    'item_total' => 0,
                ];
                
                // Try to extract more data from this line
                $remaining = substr($line, strlen($matches[0]));
                
                // Look for UPC/GTIN (12-14 digit number)
                if (preg_match('/(\d{12,14})/', $remaining, $upcMatch)) {
                    $currentItem['upc_gtin'] = $upcMatch[1];
                }
                
                // Look for vendor part number
                if (preg_match('/([A-Z0-9\-\.]+)\s+\d{12,14}/', $remaining, $vpnMatch)) {
                    $currentItem['vendor_pn'] = $vpnMatch[1];
                }
            }
            
            // Check for Item Detail description
            if ($currentItem && preg_match('/Item\s*Detail[:\s]*(.+)/i', $line, $descMatch)) {
                $currentItem['description'] = trim($descMatch[1]);
            }
            
            // Check for Unit Price
            if ($currentItem && preg_match('/Unit\s*Price[:\s]*([\d,\.]+)/i', $line, $priceMatch)) {
                $currentItem['unit_price'] = $this->parseNumber($priceMatch[1]);
            }
            
            // Check for quantity and total at end of line
            if ($currentItem && preg_match('/([\d,\.]+)\s+(Each|EA|PCS|PC|M3|MT|KG)\s+([\d,\.]+)$/i', $line, $qtyMatch)) {
                $currentItem['qty'] = $this->parseNumber($qtyMatch[1]);
                $currentItem['uom'] = $qtyMatch[2];
                $currentItem['item_total'] = $this->parseNumber($qtyMatch[3]);
            }
        }
        
        // Don't forget last item
        if ($currentItem && isset($currentItem['line'])) {
            $items[] = $currentItem;
        }

        return $items;
    }

    /**
     * Parse number from string (handle comma as thousand separator)
     */
    protected function parseNumber(string $value): float
    {
        // Remove commas (thousand separator)
        $value = str_replace(',', '', $value);
        return floatval($value);
    }

    /**
     * Build the Excel sheet with PO data
     */
    protected function buildExcelSheet($sheet, array $data, PdfProcessing $pdfProcessing): void
    {
        $row = 1;

        // Title
        $sheet->setCellValue('A' . $row, 'Purchase Order Data');
        $sheet->getStyle('A' . $row)->getFont()->setBold(true)->setSize(16);
        $sheet->mergeCells('A' . $row . ':I' . $row);
        $row++;
        $row++;

        // Header Information
        $sheet->setCellValue('A' . $row, 'Order Information');
        $sheet->getStyle('A' . $row)->getFont()->setBold(true)->setSize(12);
        $row++;

        if (!empty($data['header'])) {
            foreach ($data['header'] as $key => $value) {
                $label = ucwords(str_replace('_', ' ', $key));
                $sheet->setCellValue('A' . $row, $label . ':');
                $sheet->setCellValue('B' . $row, $value);
                $sheet->getStyle('A' . $row)->getFont()->setBold(true);
                $row++;
            }
        }

        // Add email info
        $sheet->setCellValue('A' . $row, 'Email Subject:');
        $sheet->setCellValue('B' . $row, $pdfProcessing->email->subject ?? 'N/A');
        $sheet->getStyle('A' . $row)->getFont()->setBold(true);
        $row++;

        $sheet->setCellValue('A' . $row, 'PDF Filename:');
        $sheet->setCellValue('B' . $row, $pdfProcessing->email->pdf_filename ?? 'N/A');
        $sheet->getStyle('A' . $row)->getFont()->setBold(true);
        $row++;

        $sheet->setCellValue('A' . $row, 'Processed At:');
        $sheet->setCellValue('B' . $row, $pdfProcessing->processed_at ? $pdfProcessing->processed_at->format('d/m/Y H:i') : 'N/A');
        $sheet->getStyle('A' . $row)->getFont()->setBold(true);
        $row++;
        $row++;

        // Line Items Table
        $sheet->setCellValue('A' . $row, 'Line Items');
        $sheet->getStyle('A' . $row)->getFont()->setBold(true)->setSize(12);
        $row++;

        $startRow = $row;

        // Headers
        $headers = ['LINE', 'SKU', 'VENDOR PN', 'UPC/GTIN', 'DESCRIPTION', 'UNIT PRICE', 'QTY', 'UOM', 'ITEM TOTAL'];
        $col = 'A';
        foreach ($headers as $header) {
            $sheet->setCellValue($col . $row, $header);
            $col++;
        }
        
        // Style headers
        $sheet->getStyle('A' . $row . ':I' . $row)->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '10B981']
            ],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]
        ]);
        $row++;

        // Data rows
        if (!empty($data['items'])) {
            foreach ($data['items'] as $item) {
                $sheet->setCellValue('A' . $row, $item['line'] ?? '');
                $sheet->setCellValue('B' . $row, $item['sku'] ?? '');
                $sheet->setCellValue('C' . $row, $item['vendor_pn'] ?? '');
                $sheet->setCellValue('D' . $row, $item['upc_gtin'] ?? '');
                $sheet->setCellValue('E' . $row, $item['description'] ?? '');
                $sheet->setCellValue('F' . $row, $item['unit_price'] ?? 0);
                $sheet->setCellValue('G' . $row, $item['qty'] ?? 0);
                $sheet->setCellValue('H' . $row, $item['uom'] ?? '');
                $sheet->setCellValue('I' . $row, $item['item_total'] ?? 0);
                
                // Format numbers
                $sheet->getStyle('F' . $row)->getNumberFormat()->setFormatCode('#,##0.00');
                $sheet->getStyle('G' . $row)->getNumberFormat()->setFormatCode('#,##0.00');
                $sheet->getStyle('I' . $row)->getNumberFormat()->setFormatCode('#,##0.00');
                
                $row++;
            }
        } else {
            // No items found - show raw text
            $sheet->setCellValue('A' . $row, 'No structured items found. See raw text below.');
            $sheet->mergeCells('A' . $row . ':I' . $row);
            $row++;
        }

        $endRow = $row - 1;

        // Add borders to table
        if ($endRow >= $startRow) {
            $sheet->getStyle('A' . $startRow . ':I' . $endRow)->applyFromArray([
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => '000000']
                    ]
                ]
            ]);
        }

        $row++;

        // Totals
        if (!empty($data['totals'])) {
            foreach ($data['totals'] as $key => $value) {
                $label = ucwords(str_replace('_', ' ', $key));
                $sheet->setCellValue('H' . $row, $label . ':');
                $sheet->setCellValue('I' . $row, $value);
                $sheet->getStyle('H' . $row)->getFont()->setBold(true);
                $sheet->getStyle('I' . $row)->getFont()->setBold(true);
                $sheet->getStyle('I' . $row)->getNumberFormat()->setFormatCode('#,##0.00');
                $row++;
            }
        }

        // Auto-size columns
        $sheet->getColumnDimension('A')->setWidth(8);
        $sheet->getColumnDimension('B')->setWidth(18);
        $sheet->getColumnDimension('C')->setWidth(18);
        $sheet->getColumnDimension('D')->setWidth(16);
        $sheet->getColumnDimension('E')->setWidth(35);
        $sheet->getColumnDimension('F')->setWidth(12);
        $sheet->getColumnDimension('G')->setWidth(8);
        $sheet->getColumnDimension('H')->setWidth(8);
        $sheet->getColumnDimension('I')->setWidth(14);
    }

    /**
     * Get Excel file path for download
     */
    public function getExcelPath(PdfProcessing $pdfProcessing): ?string
    {
        // Check if excel file already exists
        if ($pdfProcessing->excel_file_path && Storage::exists('public/' . $pdfProcessing->excel_file_path)) {
            return $pdfProcessing->excel_file_path;
        }

        // Generate new excel file
        return $this->exportToExcel($pdfProcessing);
    }

    /**
     * Get parsed PO data for display in view
     */
    public function getParsedData(PdfProcessing $pdfProcessing): array
    {
        $extractedText = $pdfProcessing->extracted_text ?? '';
        return $this->parsePOData($extractedText);
    }
}