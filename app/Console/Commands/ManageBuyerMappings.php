<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\BuyerMapping;
use App\Models\SalesOrderDraft;

class ManageBuyerMappings extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'buyer:mapping {action=list} {--ocr= : OCR buyer name} {--sap= : SAP buyer name} {--code= : SAP customer code}';

    /**
     * The console command description.
     */
    protected $description = 'Manage buyer name mappings for OCR to SAP';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $action = $this->argument('action');

        switch ($action) {
            case 'list':
                $this->listMappings();
                break;
            
            case 'add':
                $this->addMapping();
                break;
            
            case 'test':
                $this->testMapping();
                break;
            
            case 'unmapped':
                $this->showUnmapped();
                break;
            
            case 'stats':
                $this->showStats();
                break;
            
            default:
                $this->error("Unknown action: {$action}");
                $this->info('Available actions: list, add, test, unmapped, stats');
        }

        return 0;
    }

    /**
     * List all buyer mappings
     */
    protected function listMappings()
    {
        $mappings = BuyerMapping::active()
            ->orderBy('usage_count', 'desc')
            ->get();

        if ($mappings->isEmpty()) {
            $this->warn('No buyer mappings found.');
            $this->info('Run: php artisan db:seed --class=BuyerMappingSeeder');
            return;
        }

        $this->info("Total mappings: " . $mappings->count());
        $this->newLine();

        $tableData = [];
        foreach ($mappings as $mapping) {
            $tableData[] = [
                'ID' => $mapping->id,
                'OCR Name' => substr($mapping->ocr_name, 0, 40),
                'SAP Name' => substr($mapping->sap_buyer_name, 0, 40),
                'Customer Code' => $mapping->sap_customer_code ?? '-',
                'Usage' => $mapping->usage_count,
                'Last Used' => $mapping->last_used_at ? $mapping->last_used_at->diffForHumans() : 'Never',
            ];
        }

        $this->table(
            ['ID', 'OCR Name', 'SAP Name', 'Customer Code', 'Usage', 'Last Used'],
            $tableData
        );
    }

    /**
     * Add new mapping
     */
    protected function addMapping()
    {
        $ocrName = $this->option('ocr');
        $sapName = $this->option('sap');
        $customerCode = $this->option('code');

        if (!$ocrName || !$sapName) {
            $this->error('Both --ocr and --sap options are required.');
            $this->info('Example: php artisan buyer:mapping add --ocr="Brunswick Billiards" --sap="BRUNSWICK BILLIARDS-LIFE FITNESS" --code="1000123"');
            return;
        }

        $mapping = BuyerMapping::createOrUpdateMapping($ocrName, $sapName, $customerCode);

        $this->info("✓ Mapping created/updated:");
        $this->table(
            ['Field', 'Value'],
            [
                ['OCR Name', $mapping->ocr_name],
                ['SAP Name', $mapping->sap_buyer_name],
                ['Customer Code', $mapping->sap_customer_code ?? '-'],
            ]
        );
    }

    /**
     * Test mapping with an OCR name
     */
    protected function testMapping()
    {
        $ocrName = $this->option('ocr');

        if (!$ocrName) {
            $this->error('--ocr option is required.');
            $this->info('Example: php artisan buyer:mapping test --ocr="Brunswick Billiards"');
            return;
        }

        $this->info("Testing OCR name: {$ocrName}");
        $this->newLine();

        $result = BuyerMapping::findSapBuyer($ocrName);

        if ($result) {
            $this->info("✓ Mapping found:");
            $this->table(
                ['Field', 'Value'],
                [
                    ['OCR Input', $ocrName],
                    ['SAP Buyer Name', $result['sap_buyer_name']],
                    ['Customer Code', $result['sap_customer_code'] ?? '-'],
                    ['Confidence', $result['confidence'] . '%'],
                    ['Match Type', $result['match_type']],
                ]
            );
        } else {
            $this->error("✗ No mapping found for: {$ocrName}");
            $this->newLine();
            $this->info("To add a mapping:");
            $this->info("php artisan buyer:mapping add --ocr=\"{$ocrName}\" --sap=\"CORRECT SAP NAME\"");
        }
    }

    /**
     * Show unmapped buyer names from recent drafts
     */
    protected function showUnmapped()
    {
        $this->info('Checking for unmapped buyer names in SO drafts...');
        $this->newLine();

        $unmapped = BuyerMapping::getUnmappedBuyers();

        if (empty($unmapped)) {
            $this->info('✓ All buyer names are mapped!');
            return;
        }

        $this->warn('Found ' . count($unmapped) . ' unmapped buyer names:');
        $this->newLine();

        foreach ($unmapped as $buyerName) {
            $this->line("• {$buyerName}");
        }

        $this->newLine();
        $this->info('To add mappings for these buyers:');
        $this->info('php artisan buyer:mapping add --ocr="BUYER NAME" --sap="SAP NAME"');
    }

    /**
     * Show usage statistics
     */
    protected function showStats()
    {
        $totalMappings = BuyerMapping::count();
        $activeMappings = BuyerMapping::active()->count();
        $usedMappings = BuyerMapping::where('usage_count', '>', 0)->count();
        $topMappings = BuyerMapping::active()
            ->orderBy('usage_count', 'desc')
            ->limit(5)
            ->get();

        $this->info('Buyer Mapping Statistics');
        $this->newLine();

        $this->table(
            ['Metric', 'Value'],
            [
                ['Total Mappings', $totalMappings],
                ['Active Mappings', $activeMappings],
                ['Used Mappings', $usedMappings],
                ['Unused Mappings', $activeMappings - $usedMappings],
            ]
        );

        if ($topMappings->isNotEmpty()) {
            $this->newLine();
            $this->info('Top 5 Most Used Mappings:');
            
            $tableData = [];
            foreach ($topMappings as $mapping) {
                $tableData[] = [
                    $mapping->sap_buyer_name,
                    $mapping->usage_count,
                    $mapping->last_used_at ? $mapping->last_used_at->diffForHumans() : 'Never',
                ];
            }

            $this->table(
                ['SAP Buyer Name', 'Usage Count', 'Last Used'],
                $tableData
            );
        }
    }
}