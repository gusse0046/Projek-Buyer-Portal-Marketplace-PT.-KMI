<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Services\EmailReaderService;
use App\Services\PdfProcessorService;
use App\Services\SalesOrderService;
use App\Services\ExcelExportService;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Register EmailReaderService with dependency injection
        // This enables auto-processing of PDFs when emails are fetched
        $this->app->singleton(EmailReaderService::class, function ($app) {
            return new EmailReaderService(
                $app->make(PdfProcessorService::class),
                $app->make(SalesOrderService::class),
                $app->make(ExcelExportService::class)
            );
        });

        // Ensure other services are registered as singletons
        $this->app->singleton(PdfProcessorService::class);
        $this->app->singleton(SalesOrderService::class);
        $this->app->singleton(ExcelExportService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}