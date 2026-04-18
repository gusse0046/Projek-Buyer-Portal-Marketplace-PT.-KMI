<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\EmailReaderService;

class FetchEmails extends Command
{
    protected $signature = 'email:fetch';
    protected $description = 'Fetch new emails from IMAP server';
    protected $emailReaderService;

    public function __construct(EmailReaderService $emailReaderService)
    {
        parent::__construct();
        $this->emailReaderService = $emailReaderService;
    }

    public function handle()
    {
        $this->info('Fetching new emails...');
        
        try {
            $result = $this->emailReaderService->fetchNewEmails();
            
            if ($result['success']) {
                $this->info("✅ Successfully processed {$result['processed_count']} new emails");
            } else {
                $this->error('❌ ' . $result['message']);
                return 1;
            }
            
        } catch (\Exception $e) {
            $this->error('❌ Error: ' . $e->getMessage());
            return 1;
        }
        
        return 0;
    }
}