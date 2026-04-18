<?php

namespace App\Console\Commands;

use App\Models\Email;
use App\Services\PdfProcessorService;
use App\Services\SalesOrderService;
use App\Services\ExcelExportService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ReprocessFailedEmails extends Command
{
    protected $signature = 'email:reprocess-failed {--id= : Specific email ID to reprocess}';
    protected $description = 'Reprocess failed email PDFs';

    protected $pdfProcessorService;
    protected $salesOrderService;
    protected $excelExportService;

    public function __construct(
        PdfProcessorService $pdfProcessorService,
        SalesOrderService $salesOrderService,
        ExcelExportService $excelExportService
    ) {
        parent::__construct();
        $this->pdfProcessorService = $pdfProcessorService;
        $this->salesOrderService = $salesOrderService;
        $this->excelExportService = $excelExportService;
    }

    public function handle()
    {
        $this->info('🔄 Reprocessing Failed Emails...');
        $this->newLine();

        if ($this->option('id')) {
            // Reprocess specific email
            $email = Email::find($this->option('id'));
            
            if (!$email) {
                $this->error("Email ID {$this->option('id')} not found");
                return Command::FAILURE;
            }

            $this->reprocessEmail($email);

        } else {
            // Reprocess all failed emails
            $failedEmails = Email::where('status', 'failed')
                ->where('has_pdf', true)
                ->get();

            if ($failedEmails->isEmpty()) {
                $this->info('✅ No failed emails to reprocess');
                return Command::SUCCESS;
            }

            $this->info("Found {$failedEmails->count()} failed email(s)");
            $this->newLine();

            $processed = 0;
            $failed = 0;

            foreach ($failedEmails as $email) {
                $result = $this->reprocessEmail($email);
                
                if ($result) {
                    $processed++;
                } else {
                    $failed++;
                }
            }

            $this->newLine();
            $this->info('📊 Summary:');
            $this->table(
                ['Status', 'Count'],
                [
                    ['✅ Success', $processed],
                    ['❌ Failed', $failed],
                    ['📧 Total', $failedEmails->count()],
                ]
            );
        }

        return Command::SUCCESS;
    }

    protected function reprocessEmail(Email $email): bool
    {
        $this->line("Processing Email ID: {$email->id} - {$email->subject}");

        try {
            // Reset status to pending
            $email->update(['status' => 'pending']);

            // Delete old PDF processing if exists
            if ($email->pdfProcessing) {
                $this->line("  🗑️  Deleting old PDF processing record...");
                $email->pdfProcessing->delete();
            }

            // Check PDF file exists
            $pdfPath = storage_path('app/public/' . $email->pdf_path);
            if (!file_exists($pdfPath)) {
                $this->error("  ❌ PDF file not found: {$email->pdf_path}");
                $email->update(['status' => 'failed']);
                return false;
            }

            // Process PDF
            $this->line("  📄 Processing PDF...");
            $result = $this->pdfProcessorService->processPdf($email);

            if (!$result['success']) {
                $this->error("  ❌ PDF processing failed: " . ($result['message'] ?? 'Unknown error'));
                $email->update(['status' => 'failed']);
                return false;
            }

            $this->info("  ✅ PDF processed successfully");
            $pdfProcessing = $result['data'];

            // Create SO Draft
            $this->line("  📋 Creating SO Draft...");
            $soDraft = $this->salesOrderService->createDraftFromProcessing($pdfProcessing);

            if ($soDraft) {
                $this->info("  ✅ SO Draft created (ID: {$soDraft->id}, PO: {$soDraft->purch_no_c})");
                
                // Generate Excel
                try {
                    $this->line("  📊 Generating Excel...");
                    $excelPath = $this->excelExportService->exportToExcel($pdfProcessing);
                    if ($excelPath) {
                        $this->info("  ✅ Excel generated");
                    }
                } catch (\Exception $e) {
                    $this->warn("  ⚠️  Excel generation failed: {$e->getMessage()}");
                }

                return true;
            } else {
                $this->error("  ❌ SO Draft creation failed");
                return false;
            }

        } catch (\Exception $e) {
            $this->error("  ❌ Error: {$e->getMessage()}");
            
            Log::error('[ReprocessFailedEmails] Processing failed', [
                'email_id' => $email->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            $email->update(['status' => 'failed']);
            return false;
        } finally {
            $this->newLine();
        }
    }
}