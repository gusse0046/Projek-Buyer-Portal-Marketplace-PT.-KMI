<?php

namespace App\Jobs;

use App\Models\Email;
use App\Services\PdfProcessorService;
use App\Services\SalesOrderService;
use App\Services\ExcelExportService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessPdfJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $email;

    /**
     * Create a new job instance.
     */
    public function __construct(Email $email)
    {
        $this->email = $email;
    }

    /**
     * Execute the job.
     */
    public function handle(
        PdfProcessorService $pdfProcessorService,
        SalesOrderService $salesOrderService,
        ExcelExportService $excelExportService
    ): void
    {
        try {
            Log::info('[ProcessPdfJob] Starting PDF processing', [
                'email_id' => $this->email->id,
                'pdf_path' => $this->email->pdf_path,
            ]);

            // Process PDF
            $result = $pdfProcessorService->processPdf($this->email);

            if (!$result['success']) {
                throw new \Exception('PDF processing failed: ' . ($result['message'] ?? 'Unknown error'));
            }

            $pdfProcessing = $result['data'];

            Log::info('[ProcessPdfJob] PDF processed successfully', [
                'email_id' => $this->email->id,
                'pdf_processing_id' => $pdfProcessing->id,
            ]);

            // Create SO Draft
            $soDraft = $salesOrderService->createDraftFromProcessing($pdfProcessing);

            if ($soDraft) {
                Log::info('[ProcessPdfJob] SO Draft created successfully', [
                    'email_id' => $this->email->id,
                    'draft_id' => $soDraft->id,
                    'po_number' => $soDraft->purch_no_c,
                ]);
            }

            // Generate Excel
            try {
                $excelPath = $excelExportService->exportToExcel($pdfProcessing);
                if ($excelPath) {
                    Log::info('[ProcessPdfJob] Excel generated', ['path' => $excelPath]);
                }
            } catch (\Exception $e) {
                Log::error('[ProcessPdfJob] Excel generation failed', ['error' => $e->getMessage()]);
            }

            Log::info('[ProcessPdfJob] Job completed successfully', [
                'email_id' => $this->email->id,
            ]);

        } catch (\Exception $e) {
            Log::error('[ProcessPdfJob] Job failed', [
                'email_id' => $this->email->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            // Update email status to failed
            $this->email->update(['status' => 'failed']);

            throw $e;
        }
    }
}