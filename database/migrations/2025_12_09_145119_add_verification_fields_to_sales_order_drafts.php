<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * Menambahkan field baru untuk sistem ekstraksi PDF v2.0
     * CATATAN: buyer_name sudah ada dari migration sebelumnya (2025_12_09_041037)
     */
    public function up(): void
    {
        Schema::table('sales_order_drafts', function (Blueprint $table) {
            // extraction_warnings - untuk menyimpan warning dari proses ekstraksi
            if (!Schema::hasColumn('sales_order_drafts', 'extraction_warnings')) {
                $table->json('extraction_warnings')->nullable()->after('order_schedules');
            }
            
            // is_verified - flag apakah data sudah diverifikasi user
            if (!Schema::hasColumn('sales_order_drafts', 'is_verified')) {
                $table->boolean('is_verified')->default(false)->after('extraction_warnings');
            }
            
            // verified_at - waktu verifikasi
            if (!Schema::hasColumn('sales_order_drafts', 'verified_at')) {
                $table->timestamp('verified_at')->nullable()->after('is_verified');
            }
            
            // verified_by - user yang memverifikasi
            if (!Schema::hasColumn('sales_order_drafts', 'verified_by')) {
                $table->unsignedBigInteger('verified_by')->nullable()->after('verified_at');
            }
            
            // extracted_data - data ekstraksi format baru
            if (!Schema::hasColumn('sales_order_drafts', 'extracted_data')) {
                $table->json('extracted_data')->nullable()->after('verified_by');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sales_order_drafts', function (Blueprint $table) {
            $columns = ['extraction_warnings', 'is_verified', 'verified_at', 'verified_by', 'extracted_data'];
            
            foreach ($columns as $column) {
                if (Schema::hasColumn('sales_order_drafts', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};