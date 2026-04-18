<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\EmailReaderService;

class TestEmailConnection extends Command
{
    protected $signature = 'email:test-connection';
    protected $description = 'Test email connection and fetch sample emails';
    protected $emailReaderService;

    public function __construct(EmailReaderService $emailReaderService)
    {
        parent::__construct();
        $this->emailReaderService = $emailReaderService;
    }

    public function handle()
    {
        $this->info('Testing email connection...');
        
        try {
            $result = $this->emailReaderService->fetchNewEmails();
            
            if ($result['success']) {
                $this->info('✅ Connection successful!');
                $this->info("📧 Processed {$result['processed_count']} emails");
                
                // Show stats
                $stats = $this->emailReaderService->getEmailStats();
                $this->table(
                    ['Metric', 'Count'],
                    [
                        ['Total Emails', $stats['total_emails']],
                        ['Emails with PDF', $stats['emails_with_pdf']],
                        ['Processed PDFs', $stats['processed_pdfs']],
                        ['Pending Emails', $stats['pending_emails']],
                    ]
                );
                
            } else {
                $this->error('❌ Connection failed: ' . $result['message']);
                return 1;
            }
            
        } catch (\Exception $e) {
            $this->error('❌ Error: ' . $e->getMessage());
            return 1;
        }
        
        return 0;
    }
}