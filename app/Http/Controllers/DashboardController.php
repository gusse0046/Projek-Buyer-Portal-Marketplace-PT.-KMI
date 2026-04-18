<?php

namespace App\Http\Controllers;

use App\Models\Email;
use App\Models\PdfProcessing;
use App\Models\SalesOrderDraft;
use App\Services\EmailReaderService;
use App\Services\PdfProcessorService;
use App\Services\SalesOrderService;
use App\Services\ExcelExportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class DashboardController extends Controller
{
    protected $emailReaderService;
    protected $pdfProcessorService;
    protected $salesOrderService;
    protected $excelExportService;

    public function __construct(
        EmailReaderService $emailReaderService, 
        PdfProcessorService $pdfProcessorService,
        SalesOrderService $salesOrderService,
        ExcelExportService $excelExportService
    ) {
        $this->emailReaderService = $emailReaderService;
        $this->pdfProcessorService = $pdfProcessorService;
        $this->salesOrderService = $salesOrderService;
        $this->excelExportService = $excelExportService;
    }

    /**
     * Dashboard index - menampilkan daftar email dan stats
     * 
     * Updated Stats Logic:
     * - total_emails: Total semua email dari allowed senders
     * - pending_emails: Email yang sudah di-OCR tapi BELUM create SO (has SO Draft but no SAP SO Number)
     * - processed_pdfs: Email yang sudah BERHASIL create SO (has SAP SO Number)
     */
    public function index()
    {
        // Total Emails dari allowed senders
        $totalEmails = Email::fromAllowedSenders()->count();
        
        // Pending: Sudah ada SO Draft tapi belum create SO (no SAP SO Number)
        // Join dengan sales_order_drafts dan filter yang sap_so_number NULL
        $pendingEmails = Email::fromAllowedSenders()
            ->whereHas('pdfProcessing.salesOrderDraft', function($query) {
                $query->whereNull('sap_so_number')
                      ->orWhere('sap_so_number', '');
            })
            ->count();
        
        // Processed: Sudah berhasil create SO (has SAP SO Number)
        $processedEmails = Email::fromAllowedSenders()
            ->whereHas('pdfProcessing.salesOrderDraft', function($query) {
                $query->whereNotNull('sap_so_number')
                      ->where('sap_so_number', '!=', '');
            })
            ->count();
        
        $stats = [
            'total_emails' => $totalEmails,
            'pending_emails' => $pendingEmails,
            'processed_pdfs' => $processedEmails,
        ];
        
        $emails = Email::fromAllowedSenders()
            ->with(['pdfProcessing.salesOrderDraft'])
            ->orderBy('received_at', 'desc')
            ->paginate(20);

        return view('dashboard', compact('emails', 'stats'));
    }

    /**
     * Fetch new emails from IMAP
     */
    public function fetchEmails()
    {
        $result = $this->emailReaderService->fetchNewEmails();
        return response()->json($result);
    }

    /**
     * Show email detail
     */
    public function showEmail(Email $email)
    {
        // Check if email is from allowed senders
        if (!in_array($email->sender_email, ['agussafii102@gmail.com', 'it03.kmi@gmail.com', 'mulia2ahmad22@gmail.com'])) {
            abort(403, 'Unauthorized email sender');
        }

        $email->load(['pdfProcessing', 'pdfProcessing.salesOrderDraft']);
        
        // Get SO draft if exists
        $soDraft = null;
        if ($email->pdfProcessing) {
            $soDraft = SalesOrderDraft::where('pdf_processing_id', $email->pdfProcessing->id)->first();
        }
        
        // Get extraction warnings
        $extractionWarnings = [];
        if ($email->pdfProcessing && !empty($email->pdfProcessing->extraction_warnings)) {
            $extractionWarnings = $email->pdfProcessing->extraction_warnings;
        }
        
        return view('emails.show', compact('email', 'soDraft', 'extractionWarnings'));
    }

    /**
     * Process PDF from email - dengan format data baru
     */
    public function processPdf(Email $email)
    {
        try {
            Log::info('Processing PDF for Email ID: ' . $email->id);
            
            $result = $this->pdfProcessorService->processPdf($email);
            
            Log::info('PDF Processing Result: ', $result);
            
            // If processing successful, create SO draft automatically
            if ($result['success'] && isset($result['data'])) {
                $pdfProcessing = $result['data'];
                
                // Create Sales Order Draft with new format
                $soDraft = $this->salesOrderService->createDraftFromProcessing($pdfProcessing);
                
                if ($soDraft) {
                    Log::info('Sales Order Draft created', [
                        'draft_id' => $soDraft->id,
                        'has_warnings' => $soDraft->hasExtractionWarnings(),
                    ]);
                    $result['so_draft'] = $soDraft;
                    $result['extraction_warnings'] = $pdfProcessing->extraction_warnings ?? [];
                    
                    // Set message based on warnings
                    if (!empty($result['extraction_warnings'])) {
                        $result['message'] = 'PDF processed with warnings. Please review and complete manual fields.';
                    } else {
                        $result['message'] = 'PDF processed successfully. Please complete manual fields before submission.';
                    }
                }
                
                // Generate Excel file
                $excelPath = $this->excelExportService->exportToExcel($pdfProcessing);
                if ($excelPath) {
                    $result['excel_path'] = $excelPath;
                }
            }
            
            // Always return JSON response for AJAX requests
            if (request()->wantsJson() || request()->ajax()) {
                return response()->json([
                    'success' => $result['success'],
                    'message' => $result['message'] ?? ($result['success'] ? 'PDF processing started successfully' : 'Failed to process PDF'),
                    'data' => $result['data'] ?? null,
                    'so_draft' => $result['so_draft'] ?? null,
                    'extraction_warnings' => $result['extraction_warnings'] ?? [],
                ]);
            }
            
            // For non-AJAX requests
            if ($result['success']) {
                return redirect()->back()->with('success', $result['message']);
            } else {
                return redirect()->back()->with('error', $result['message']);
            }
            
        } catch (\Exception $e) {
            Log::error('Error in processPdf controller: ' . $e->getMessage());
            
            if (request()->wantsJson() || request()->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'An error occurred: ' . $e->getMessage()
                ], 500);
            }
            
            return redirect()->back()->with('error', 'An error occurred: ' . $e->getMessage());
        }
    }

    /**
     * Download extracted files or PDF
     */
    public function downloadFile(Request $request, $type, $id)
    {
        // Handle PDF download dari Email
        if ($type === 'pdf') {
            $email = Email::findOrFail($id);
            
            if (!$email->has_pdf || !$email->pdf_path) {
                abort(404, 'PDF not found');
            }
            
            // Try different path formats
            $possiblePaths = [
                'public/' . $email->pdf_path,
                $email->pdf_path,
                'public/pdfs/' . basename($email->pdf_path),
            ];
            
            $filePath = null;
            foreach ($possiblePaths as $path) {
                if (Storage::exists($path)) {
                    $filePath = $path;
                    break;
                }
            }
            
            if (!$filePath) {
                Log::error('PDF file not found. Tried paths: ' . implode(', ', $possiblePaths));
                abort(404, 'PDF file not found on server');
            }
            
            $filename = $email->pdf_filename ?: 'document.pdf';
            $mimeType = 'application/pdf';
            
            // Check if inline preview requested
            if ($request->get('inline')) {
                return Response::make(Storage::get($filePath), 200, [
                    'Content-Type' => $mimeType,
                    'Content-Disposition' => 'inline; filename="' . $filename . '"',
                ]);
            }
            
            return Storage::download($filePath, $filename, [
                'Content-Type' => $mimeType,
            ]);
        }
        
        // Handle TXT/JSON download dari PdfProcessing
        if (in_array($type, ['txt', 'json'])) {
            $pdfProcessing = PdfProcessing::findOrFail($id);
            
            $filePathField = $type . '_file_path';
            $filePath = $pdfProcessing->$filePathField;
            
            if (!$filePath || !file_exists($filePath)) {
                abort(404, strtoupper($type) . ' file not found');
            }
            
            $filename = basename($filePath);
            $mimeType = $type === 'txt' ? 'text/plain' : 'application/json';
            
            return Response::download($filePath, $filename, [
                'Content-Type' => $mimeType,
            ]);
        }
        
        // Handle Excel download
        if ($type === 'excel') {
            $pdfProcessing = PdfProcessing::findOrFail($id);
            
            if (!$pdfProcessing->excel_file_path || !Storage::exists('public/' . $pdfProcessing->excel_file_path)) {
                abort(404, 'Excel file not found');
            }
            
            $filename = basename($pdfProcessing->excel_file_path);
            
            return Storage::download('public/' . $pdfProcessing->excel_file_path, $filename, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ]);
        }
        
        abort(404, 'Invalid file type');
    }

    /**
     * Refresh emails list via AJAX
     */
    public function refreshEmails()
    {
        try {
            $result = $this->emailReaderService->fetchNewEmails();
            
            // Get updated stats with new logic
            $totalEmails = Email::fromAllowedSenders()->count();
            
            $pendingEmails = Email::fromAllowedSenders()
                ->whereHas('pdfProcessing.salesOrderDraft', function($query) {
                    $query->whereNull('sap_so_number')
                          ->orWhere('sap_so_number', '');
                })
                ->count();
            
            $processedEmails = Email::fromAllowedSenders()
                ->whereHas('pdfProcessing.salesOrderDraft', function($query) {
                    $query->whereNotNull('sap_so_number')
                          ->where('sap_so_number', '!=', '');
                })
                ->count();
            
            $stats = [
                'total_emails' => $totalEmails,
                'pending_emails' => $pendingEmails,
                'processed_pdfs' => $processedEmails,
            ];
            
            return response()->json([
                'success' => true,
                'message' => $result['message'] ?? 'Emails refreshed successfully',
                'stats' => $stats,
                'processed_count' => $result['processed_count'] ?? 0,
                'skipped_count' => $result['skipped_count'] ?? 0,
            ]);
            
        } catch (\Exception $e) {
            Log::error('Error refreshing emails: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error refreshing emails: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Delete email and related data
     */
    public function deleteEmail(Email $email)
    {
        try {
            // Delete PDF file if exists
            if ($email->has_pdf && $email->pdf_path) {
                $possiblePaths = [
                    'public/' . $email->pdf_path,
                    $email->pdf_path,
                ];
                
                foreach ($possiblePaths as $path) {
                    if (Storage::exists($path)) {
                        Storage::delete($path);
                        break;
                    }
                }
            }
            
            // Delete related PdfProcessing (will cascade to SalesOrderDraft)
            if ($email->pdfProcessing) {
                // Delete extracted files
                if ($email->pdfProcessing->txt_file_path && file_exists($email->pdfProcessing->txt_file_path)) {
                    unlink($email->pdfProcessing->txt_file_path);
                }
                if ($email->pdfProcessing->json_file_path && file_exists($email->pdfProcessing->json_file_path)) {
                    unlink($email->pdfProcessing->json_file_path);
                }
                if ($email->pdfProcessing->excel_file_path) {
                    Storage::delete('public/' . $email->pdfProcessing->excel_file_path);
                }
                
                $email->pdfProcessing->delete();
            }
            
            $email->delete();

            return response()->json([
                'success' => true,
                'message' => 'Email deleted successfully'
            ]);

        } catch (\Exception $e) {
            Log::error('Error deleting email: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error deleting email: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Show Sales Order Draft details
     */
    public function showSoDraft(SalesOrderDraft $soDraft)
    {
        $soDraft->load(['email', 'pdfProcessing']);
        
        // Get formatted extracted data
        $extractedData = $soDraft->getFormattedExtractedData();
        
        // Get validation errors
        $validationErrors = $soDraft->getValidationErrors();
        
        return view('so-drafts.show', compact('soDraft', 'extractedData', 'validationErrors'));
    }

    /**
     * Update Sales Order Draft - dengan validasi field manual
     * 
     * UPDATED: Menambahkan field plant dan order_type
     * doc_type sekarang auto dari order_type
     */
    public function updateSoDraft(Request $request, SalesOrderDraft $soDraft)
    {
        try {
            $validated = $request->validate([
                // Manual input fields (WAJIB untuk submit)
                'buyer_name' => 'nullable|string|max:100',
                'doc_type' => 'nullable|string|max:10',
                // ============================================
                // BARU: Field PLANT dan ORDER_TYPE
                // ============================================
                'plant' => 'nullable|string|in:SURABAYA,SEMARANG',
                'order_type' => 'nullable|string|in:EXPORT,LOCAL',
                // Auto-extracted but editable
                'purch_no_c' => 'nullable|string|max:50',
                'purch_date' => 'nullable|date',
                // SAP fields
                'sales_org' => 'nullable|string|max:10',
                'distr_chan' => 'nullable|string|max:10',
                'division' => 'nullable|string|max:10',
                'sales_grp' => 'nullable|string|max:10',
                'sales_off' => 'nullable|string|max:10',
                'incoterms1' => 'nullable|string|max:10',
                'incoterms2' => 'nullable|string|max:50',
                'pmnttrms' => 'nullable|string|max:10',
                'partn_numb' => 'nullable|string|max:20',
                // Items - hanya LINE, SKU, dan QTY
                'items' => 'nullable|array',
                'items.*.line' => 'nullable|string',
                'items.*.sku' => 'nullable|string',
                'items.*.qty' => 'nullable|numeric',
                'items.*.description' => 'nullable|string',
                'items.*.uom' => 'nullable|string',
                'items.*.unit_price' => 'nullable|numeric',
                'items.*.item_total' => 'nullable|numeric',
            ]);

            // Auto-set doc_type berdasarkan order_type jika order_type diisi
            if (!empty($validated['order_type'])) {
                $validated['doc_type'] = ($validated['order_type'] === 'EXPORT') ? 'ZOR1' : 'ZOR3';
            }

            $soDraft = $this->salesOrderService->updateDraft($soDraft, $validated);

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Sales Order draft updated successfully',
                    'data' => $soDraft,
                    'validation_errors' => $soDraft->getValidationErrors(),
                ]);
            }

            return redirect()->back()->with('success', 'Sales Order draft updated successfully');

        } catch (\Exception $e) {
            Log::error('Error updating SO draft: ' . $e->getMessage());
            
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error updating draft: ' . $e->getMessage()
                ], 500);
            }

            return redirect()->back()->with('error', 'Error updating draft: ' . $e->getMessage());
        }
    }

    /**
     * Verify SO Draft - mark as verified by user
     * 
     * UPDATED: Menambahkan validasi plant dan order_type
     * doc_type sekarang auto dari order_type
     */
    public function verifySoDraft(Request $request, SalesOrderDraft $soDraft)
    {
        try {
            // Validasi field manual wajib sebelum verify
            // UPDATED: Hanya buyer_name, plant, order_type - doc_type auto
            $request->validate([
                'buyer_name' => 'required|string|max:100',
                'plant' => 'required|string|in:SURABAYA,SEMARANG',
                'order_type' => 'required|string|in:EXPORT,LOCAL',
            ]);

            // Auto-calculate doc_type berdasarkan order_type
            $orderType = strtoupper($request->input('order_type'));
            $docType = ($orderType === 'EXPORT') ? 'ZOR1' : 'ZOR3';

            // Update field manual
            $soDraft->update([
                'buyer_name' => $request->input('buyer_name'),
                'plant' => strtoupper($request->input('plant')),
                'order_type' => $orderType,
                'doc_type' => $docType,  // Auto-set doc_type
            ]);

            // Verify draft
            $soDraft = $this->salesOrderService->verifyDraft($soDraft);

            return response()->json([
                'success' => true,
                'message' => 'Sales Order draft verified successfully',
                'data' => $soDraft,
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed: Buyer Name, Plant, and Order Type are required',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            Log::error('Error verifying SO draft: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Mark SO Draft as ready for SAP submission
     */
    public function markSoDraftReady(SalesOrderDraft $soDraft)
    {
        try {
            // Check if already verified
            if (!$soDraft->is_verified) {
                return response()->json([
                    'success' => false,
                    'message' => 'Draft must be verified before marking as ready',
                    'validation_errors' => $soDraft->getValidationErrors(),
                ], 422);
            }

            $soDraft = $this->salesOrderService->markAsReady($soDraft);

            return response()->json([
                'success' => true,
                'message' => 'Sales Order draft marked as ready for submission',
                'data' => $soDraft
            ]);

        } catch (\Exception $e) {
            Log::error('Error marking SO draft as ready: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get extraction preview - untuk menampilkan preview hasil ekstraksi
     */
    public function getExtractionPreview(Email $email)
    {
        try {
            if (!$email->pdfProcessing || $email->pdfProcessing->status !== 'completed') {
                return response()->json([
                    'success' => false,
                    'message' => 'PDF has not been processed yet'
                ], 404);
            }

            $pdfProcessing = $email->pdfProcessing;
            $structuredData = $pdfProcessing->getStructuredData();
            
            return response()->json([
                'success' => true,
                'data' => [
                    'po_number' => $structuredData['po_number'] ?? '',
                    'items' => $structuredData['items'] ?? [],
                    'totals' => $structuredData['totals'] ?? [],
                    'ocr_confidence' => $pdfProcessing->ocr_confidence,
                    'ocr_confidence_level' => $pdfProcessing->getOcrConfidenceLevel(),
                    'pdf_type' => $pdfProcessing->pdf_type,
                    'extraction_warnings' => $pdfProcessing->extraction_warnings ?? [],
                    'extraction_version' => $pdfProcessing->extraction_version,
                ],
            ]);

        } catch (\Exception $e) {
            Log::error('Error getting extraction preview: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }
}