<?php

namespace App\Console\Commands;

use App\Models\Email;
use App\Services\PdfProcessorService;
use App\Services\SalesOrderService;
use App\Services\ExcelExportService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class AutoProcessPendingPdfs extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'pdf:auto-process {--force : Force reprocess all}';

    /**
     * The console command description.
     */
    protected $description = 'Automatically process pending PDF emails and create SO Drafts';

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

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('🔄 Starting auto-process for pending PDFs...');
        Log::info('[AutoProcessPendingPdfs] Command started');

        // Get pending emails
        $query = Email::where('has_pdf', true)
            ->where('status', 'pending')
            ->whereDoesntHave('pdfProcessing');

        if ($this->option('force')) {
            $this->warn('⚠️  Force mode: reprocessing all emails with PDFs');
            $query = Email::where('has_pdf', true);
        }

        $pendingEmails = $query->get();

        $this->info("📧 Found {$pendingEmails->count()} pending email(s) to process");

        if ($pendingEmails->isEmpty()) {
            $this->info('✅ No pending emails to process');
            return Command::SUCCESS;
        }

        $processed = 0;
        $failed = 0;
        $skipped = 0;

        foreach ($pendingEmails as $email) {
            $this->line("Processing Email ID: {$email->id} - {$email->subject}");

            try {
                // Check if PDF file exists
                $pdfPath = storage_path('app/public/' . $email->pdf_path);
                if (!file_exists($pdfPath)) {
                    $this->error("  ❌ PDF file not found: {$email->pdf_path}");
                    $skipped++;
                    continue;
                }

                // Process PDF
                $this->line("  📄 Processing PDF...");
                $result = $this->pdfProcessorService->processPdf($email);

                if (!$result['success']) {
                    throw new \Exception($result['message'] ?? 'Processing failed');
                }

                $pdfProcessing = $result['data'];
                $this->info("  ✅ PDF processed (ID: {$pdfProcessing->id})");

                // Create SO Draft
                $this->line("  📋 Creating SO Draft...");
                $soDraft = $this->salesOrderService->createDraftFromProcessing($pdfProcessing);

                if ($soDraft) {
                    $this->info("  ✅ SO Draft created (ID: {$soDraft->id}, PO: {$soDraft->purch_no_c})");
                    
                    // Generate Excel
                    try {
                        $excelPath = $this->excelExportService->exportToExcel($pdfProcessing);
                        if ($excelPath) {
                            $this->info("  ✅ Excel generated");
                        }
                    } catch (\Exception $e) {
                        $this->warn("  ⚠️  Excel generation failed: {$e->getMessage()}");
                    }

                    $processed++;
                } else {
                    $this->error("  ❌ Failed to create SO Draft");
                    $failed++;
                }

            } catch (\Exception $e) {
                $this->error("  ❌ Error: {$e->getMessage()}");
                Log::error('[AutoProcessPendingPdfs] Processing failed', [
                    'email_id' => $email->id,
                    'error' => $e->getMessage(),
                ]);
                $failed++;
            }

            $this->newLine();
        }

        // Summary
        $this->newLine();
        $this->info('📊 Processing Summary:');
        $this->table(
            ['Status', 'Count'],
            [
                ['✅ Processed', $processed],
                ['❌ Failed', $failed],
                ['⏭️  Skipped', $skipped],
                ['📧 Total', $pendingEmails->count()],
            ]
        );

        Log::info('[AutoProcessPendingPdfs] Command completed', [
            'processed' => $processed,
            'failed' => $failed,
            'skipped' => $skipped,
        ]);

        return Command::SUCCESS;
    }
}