<?php

namespace App\Console\Commands;

use App\Models\Email;
use App\Models\PdfProcessing;
use App\Models\SalesOrderDraft;
use App\Services\EmailReaderService;
use App\Services\PdfProcessorService;
use App\Services\SalesOrderService;
use App\Services\ExcelExportService;
use Illuminate\Console\Command;

class DebugPdfProcessing extends Command
{
    protected $signature = 'debug:pdf-processing {email_id?}';
    protected $description = 'Debug PDF processing system';

    public function handle()
    {
        $emailId = $this->argument('email_id');

        $this->info('🔍 PDF Processing System Debug Report');
        $this->info('=====================================');
        $this->newLine();

        // 1. Check Services
        $this->checkServices();
        $this->newLine();

        // 2. Check Database Status
        $this->checkDatabaseStatus();
        $this->newLine();

        // 3. Check Pending Emails
        $this->checkPendingEmails();
        $this->newLine();

        // 4. Check Specific Email if provided
        if ($emailId) {
            $this->checkSpecificEmail($emailId);
        }

        // 5. Check File System
        $this->checkFileSystem();
        $this->newLine();

        // 6. Check Python Environment
        $this->checkPythonEnvironment();
        $this->newLine();

        $this->info('✅ Debug report completed');
    }

    protected function checkServices()
    {
        $this->info('📦 Checking Services...');

        try {
            $emailService = app(EmailReaderService::class);
            $this->line('  ✅ EmailReaderService: OK');
            
            // Check if it has dependencies
            $reflection = new \ReflectionClass($emailService);
            $constructor = $reflection->getConstructor();
            
            if ($constructor) {
                $params = $constructor->getParameters();
                $this->line('     Constructor parameters: ' . count($params));
                foreach ($params as $param) {
                    $this->line('       - ' . $param->getName() . ': ' . ($param->getType() ?? 'mixed'));
                }
            }

        } catch (\Exception $e) {
            $this->error('  ❌ EmailReaderService: ' . $e->getMessage());
        }

        try {
            $pdfService = app(PdfProcessorService::class);
            $this->line('  ✅ PdfProcessorService: OK');
        } catch (\Exception $e) {
            $this->error('  ❌ PdfProcessorService: ' . $e->getMessage());
        }

        try {
            $soService = app(SalesOrderService::class);
            $this->line('  ✅ SalesOrderService: OK');
        } catch (\Exception $e) {
            $this->error('  ❌ SalesOrderService: ' . $e->getMessage());
        }

        try {
            $excelService = app(ExcelExportService::class);
            $this->line('  ✅ ExcelExportService: OK');
        } catch (\Exception $e) {
            $this->error('  ❌ ExcelExportService: ' . $e->getMessage());
        }
    }

    protected function checkDatabaseStatus()
    {
        $this->info('🗄️  Checking Database Status...');

        $totalEmails = Email::count();
        $this->line("  📧 Total Emails: {$totalEmails}");

        $pendingEmails = Email::where('status', 'pending')->count();
        $this->line("  ⏳ Pending Emails: {$pendingEmails}");

        $processedEmails = Email::where('status', 'processed')->count();
        $this->line("  ✅ Processed Emails: {$processedEmails}");

        $failedEmails = Email::where('status', 'failed')->count();
        $this->line("  ❌ Failed Emails: {$failedEmails}");

        $pdfProcessings = PdfProcessing::count();
        $this->line("  📄 PDF Processings: {$pdfProcessings}");

        $soDrafts = SalesOrderDraft::count();
        $this->line("  📋 SO Drafts: {$soDrafts}");
    }

    protected function checkPendingEmails()
    {
        $this->info('⏳ Checking Pending Emails...');

        $pendingEmails = Email::where('status', 'pending')
            ->where('has_pdf', true)
            ->with('pdfProcessing')
            ->get();

        if ($pendingEmails->isEmpty()) {
            $this->line('  ✅ No pending emails found');
            return;
        }

        $this->line("  Found {$pendingEmails->count()} pending email(s):");
        
        foreach ($pendingEmails as $email) {
            $this->newLine();
            $this->line("  📧 Email ID: {$email->id}");
            $this->line("     Subject: {$email->subject}");
            $this->line("     Sender: {$email->sender_email}");
            $this->line("     PDF Path: {$email->pdf_path}");
            $this->line("     Has PdfProcessing: " . ($email->pdfProcessing ? 'YES (ID: ' . $email->pdfProcessing->id . ')' : 'NO'));
            
            if ($email->pdfProcessing) {
                $this->line("     PdfProcessing Status: {$email->pdfProcessing->status}");
                $this->line("     Has SO Draft: " . ($email->pdfProcessing->salesOrderDraft ? 'YES (ID: ' . $email->pdfProcessing->salesOrderDraft->id . ')' : 'NO'));
            }

            // Check PDF file
            $pdfPath = storage_path('app/public/' . $email->pdf_path);
            $pdfExists = file_exists($pdfPath);
            $this->line("     PDF File Exists: " . ($pdfExists ? '✅ YES' : '❌ NO'));
            
            if ($pdfExists) {
                $fileSize = filesize($pdfPath);
                $this->line("     PDF File Size: " . round($fileSize / 1024, 2) . ' KB');
            }
        }
    }

    protected function checkSpecificEmail($emailId)
    {
        $this->info("🔍 Detailed Check for Email ID: {$emailId}");

        $email = Email::with(['pdfProcessing.salesOrderDraft'])->find($emailId);

        if (!$email) {
            $this->error('  ❌ Email not found');
            return;
        }

        $this->line('  📧 Email Details:');
        $this->line('     ID: ' . $email->id);
        $this->line('     Subject: ' . $email->subject);
        $this->line('     Sender: ' . $email->sender_email);
        $this->line('     Status: ' . $email->status);
        $this->line('     Has PDF: ' . ($email->has_pdf ? 'YES' : 'NO'));
        $this->line('     PDF Filename: ' . ($email->pdf_filename ?? 'N/A'));
        $this->line('     PDF Path: ' . ($email->pdf_path ?? 'N/A'));
        $this->line('     Received At: ' . $email->received_at);

        // Check PDF file
        if ($email->has_pdf && $email->pdf_path) {
            $pdfPath = storage_path('app/public/' . $email->pdf_path);
            $pdfExists = file_exists($pdfPath);
            
            $this->newLine();
            $this->line('  📄 PDF File:');
            $this->line('     Full Path: ' . $pdfPath);
            $this->line('     Exists: ' . ($pdfExists ? '✅ YES' : '❌ NO'));
            
            if ($pdfExists) {
                $this->line('     Size: ' . round(filesize($pdfPath) / 1024, 2) . ' KB');
                $this->line('     Readable: ' . (is_readable($pdfPath) ? '✅ YES' : '❌ NO'));
            }
        }

        // Check PdfProcessing
        if ($email->pdfProcessing) {
            $this->newLine();
            $this->line('  📄 PDF Processing:');
            $this->line('     ID: ' . $email->pdfProcessing->id);
            $this->line('     Status: ' . $email->pdfProcessing->status);
            $this->line('     OCR Confidence: ' . ($email->pdfProcessing->ocr_confidence ?? 'N/A'));
            $this->line('     PDF Type: ' . ($email->pdfProcessing->pdf_type ?? 'N/A'));
            $this->line('     Extraction Version: ' . ($email->pdfProcessing->extraction_version ?? 'N/A'));
            $this->line('     Error: ' . ($email->pdfProcessing->error_message ?? 'None'));
            $this->line('     Processed At: ' . ($email->pdfProcessing->processed_at ?? 'N/A'));

            // Check structured data
            if ($email->pdfProcessing->structured_data) {
                $data = $email->pdfProcessing->structured_data;
                $this->line('     PO Number: ' . ($data['po_number'] ?? 'N/A'));
                $this->line('     Items Count: ' . count($data['items'] ?? []));
            }
        } else {
            $this->newLine();
            $this->warn('  ⚠️  No PDF Processing record found');
        }

        // Check SO Draft
        if ($email->pdfProcessing && $email->pdfProcessing->salesOrderDraft) {
            $draft = $email->pdfProcessing->salesOrderDraft;
            $this->newLine();
            $this->line('  📋 SO Draft:');
            $this->line('     ID: ' . $draft->id);
            $this->line('     Status: ' . $draft->status);
            $this->line('     PO Number: ' . ($draft->purch_no_c ?? 'N/A'));
            $this->line('     Buyer Name: ' . ($draft->buyer_name ?? 'N/A'));
            $this->line('     Plant: ' . ($draft->plant ?? 'N/A'));
            $this->line('     Order Type: ' . ($draft->order_type ?? 'N/A'));
            $this->line('     Is Verified: ' . ($draft->is_verified ? 'YES' : 'NO'));
            $this->line('     Items Count: ' . count($draft->order_items ?? []));
        } else {
            $this->newLine();
            $this->warn('  ⚠️  No SO Draft found');
        }

        // Test processing
        $this->newLine();
        if ($this->confirm('Do you want to try processing this email now?')) {
            $this->processEmailNow($email);
        }
    }

    protected function processEmailNow($email)
    {
        $this->info('  🔄 Processing email...');

        try {
            $pdfService = app(PdfProcessorService::class);
            $soService = app(SalesOrderService::class);
            $excelService = app(ExcelExportService::class);

            // Process PDF
            $this->line('     Step 1: Processing PDF...');
            $result = $pdfService->processPdf($email);

            if (!$result['success']) {
                $this->error('     ❌ PDF processing failed: ' . ($result['message'] ?? 'Unknown error'));
                return;
            }

            $this->info('     ✅ PDF processed successfully');
            $pdfProcessing = $result['data'];

            // Create SO Draft
            $this->line('     Step 2: Creating SO Draft...');
            $soDraft = $soService->createDraftFromProcessing($pdfProcessing);

            if ($soDraft) {
                $this->info('     ✅ SO Draft created (ID: ' . $soDraft->id . ')');
            } else {
                $this->error('     ❌ SO Draft creation failed');
            }

            // Generate Excel
            $this->line('     Step 3: Generating Excel...');
            try {
                $excelPath = $excelService->exportToExcel($pdfProcessing);
                if ($excelPath) {
                    $this->info('     ✅ Excel generated');
                }
            } catch (\Exception $e) {
                $this->warn('     ⚠️  Excel generation failed: ' . $e->getMessage());
            }

            $this->info('  ✅ Email processing completed!');

        } catch (\Exception $e) {
            $this->error('  ❌ Error: ' . $e->getMessage());
            $this->line('     Trace: ' . $e->getTraceAsString());
        }
    }

    protected function checkFileSystem()
    {
        $this->info('📁 Checking File System...');

        $pdfDir = storage_path('app/public/pdfs');
        $this->line("  PDF Directory: {$pdfDir}");
        $this->line("  Exists: " . (is_dir($pdfDir) ? '✅ YES' : '❌ NO'));
        
        if (is_dir($pdfDir)) {
            $this->line("  Writable: " . (is_writable($pdfDir) ? '✅ YES' : '❌ NO'));
            
            $files = glob($pdfDir . '/*.pdf');
            $this->line("  PDF Files Count: " . count($files));
        }
    }

    protected function checkPythonEnvironment()
    {
        $this->info('🐍 Checking Python Environment...');

        $pythonPath = base_path('venv/bin/python');
        $scriptPath = base_path('python/pdf_processor_v4_hybrid_ocr.py');

        $this->line("  Python Path: {$pythonPath}");
        $this->line("  Exists: " . (file_exists($pythonPath) ? '✅ YES' : '❌ NO'));

        $this->line("  Script Path: {$scriptPath}");
        $this->line("  Exists: " . (file_exists($scriptPath) ? '✅ YES' : '❌ NO'));

        // Try to execute Python
        if (file_exists($pythonPath)) {
            $output = [];
            $returnCode = 0;
            exec("{$pythonPath} --version 2>&1", $output, $returnCode);
            
            if ($returnCode === 0) {
                $this->line("  Python Version: " . implode(' ', $output));
            } else {
                $this->error("  ❌ Cannot execute Python");
            }
        }
    }
}