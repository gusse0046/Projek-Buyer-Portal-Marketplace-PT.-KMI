<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * CONSOLIDATED UPDATES - Hanya ALTER TABLE
     * Menggabungkan semua update migration menjadi satu
     * Version: 6.0
     * Date: 2026-02-02
     */
    public function up(): void
    {
        // ============================================
        // USERS TABLE - Add role and buyer_name
        // ============================================
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'role')) {
                $table->string('role')->default('admin')->after('password');
            }
            if (!Schema::hasColumn('users', 'buyer_name')) {
                $table->string('buyer_name')->nullable()->after('name');
            }
        });

        // ============================================
        // PDF_PROCESSINGS TABLE - Add all new fields
        // ============================================
        Schema::table('pdf_processings', function (Blueprint $table) {
            // Excel file path
            if (!Schema::hasColumn('pdf_processings', 'excel_file_path')) {
                $table->string('excel_file_path')->nullable()->after('json_file_path');
            }
            
            // Structured data (v2.0+)
            if (!Schema::hasColumn('pdf_processings', 'structured_data')) {
                $table->json('structured_data')->nullable()->after('extracted_json');
            }
            
            // OCR metadata
            if (!Schema::hasColumn('pdf_processings', 'ocr_confidence')) {
                $table->integer('ocr_confidence')->nullable()->after('structured_data');
            }
            
            if (!Schema::hasColumn('pdf_processings', 'pdf_type')) {
                $table->string('pdf_type', 50)->default('digital')->after('ocr_confidence');
            }
            
            if (!Schema::hasColumn('pdf_processings', 'extraction_warnings')) {
                $table->json('extraction_warnings')->nullable()->after('pdf_type');
            }
            
            if (!Schema::hasColumn('pdf_processings', 'extraction_version')) {
                $table->string('extraction_version', 20)->default('6.0')->after('extraction_warnings');
            }
            
            // Template-based extraction (v6.0)
            if (!Schema::hasColumn('pdf_processings', 'buyer_name')) {
                $table->string('buyer_name', 100)->nullable()->after('extraction_version');
            }
            
            if (!Schema::hasColumn('pdf_processings', 'template_used')) {
                $table->string('template_used', 50)->nullable()->after('buyer_name');
            }
            
            if (!Schema::hasColumn('pdf_processings', 'template_description')) {
                $table->string('template_description', 200)->nullable()->after('template_used');
            }
        });

        // ============================================
        // SALES_ORDER_DRAFTS TABLE - Add all new fields
        // ============================================
        Schema::table('sales_order_drafts', function (Blueprint $table) {
            // Buyer name (manual input)
            if (!Schema::hasColumn('sales_order_drafts', 'buyer_name')) {
                $table->string('buyer_name', 200)->nullable()->after('partn_numb');
            }
            
            // Buyer user link
            if (!Schema::hasColumn('sales_order_drafts', 'buyer_user_id')) {
                $table->unsignedBigInteger('buyer_user_id')->nullable()->after('pdf_processing_id');
                $table->foreign('buyer_user_id')->references('id')->on('users')->onDelete('set null');
                $table->index('buyer_user_id');
            }
            
            // Plant and Order Type (for new RFC)
            if (!Schema::hasColumn('sales_order_drafts', 'plant')) {
                $table->string('plant', 20)->default('SURABAYA')->after('doc_type');
            }
            
            if (!Schema::hasColumn('sales_order_drafts', 'order_type')) {
                $table->string('order_type', 20)->default('EXPORT')->after('plant');
            }
            
            // Extraction metadata
            if (!Schema::hasColumn('sales_order_drafts', 'extraction_warnings')) {
                $table->json('extraction_warnings')->nullable()->after('order_schedules');
            }
            
            if (!Schema::hasColumn('sales_order_drafts', 'extracted_data')) {
                $table->json('extracted_data')->nullable()->after('extraction_warnings');
            }
            
            // Verification fields
            if (!Schema::hasColumn('sales_order_drafts', 'is_verified')) {
                $table->boolean('is_verified')->default(false)->after('extracted_data');
            }
            
            if (!Schema::hasColumn('sales_order_drafts', 'verified_at')) {
                $table->timestamp('verified_at')->nullable()->after('is_verified');
            }
            
            if (!Schema::hasColumn('sales_order_drafts', 'verified_by')) {
                $table->unsignedBigInteger('verified_by')->nullable()->after('verified_at');
            }
            
            // SAP fields
            if (!Schema::hasColumn('sales_order_drafts', 'sap_so_number')) {
                $table->string('sap_so_number')->nullable()->after('status');
            }
            
            if (!Schema::hasColumn('sales_order_drafts', 'sap_error_message')) {
                $table->text('sap_error_message')->nullable()->after('sap_errors');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Remove columns in reverse order
        Schema::table('sales_order_drafts', function (Blueprint $table) {
            $columns = [
                'sap_error_message',
                'sap_so_number',
                'verified_by',
                'verified_at',
                'is_verified',
                'extracted_data',
                'extraction_warnings',
                'order_type',
                'plant',
                'buyer_name',
            ];
            
            // Drop foreign key first
            if (Schema::hasColumn('sales_order_drafts', 'buyer_user_id')) {
                $table->dropForeign(['buyer_user_id']);
                $table->dropIndex(['buyer_user_id']);
                $table->dropColumn('buyer_user_id');
            }
            
            foreach ($columns as $column) {
                if (Schema::hasColumn('sales_order_drafts', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        Schema::table('pdf_processings', function (Blueprint $table) {
            $columns = [
                'template_description',
                'template_used',
                'buyer_name',
                'extraction_version',
                'extraction_warnings',
                'pdf_type',
                'ocr_confidence',
                'structured_data',
                'excel_file_path',
            ];
            
            foreach ($columns as $column) {
                if (Schema::hasColumn('pdf_processings', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'buyer_name')) {
                $table->dropColumn('buyer_name');
            }
            if (Schema::hasColumn('users', 'role')) {
                $table->dropColumn('role');
            }
        });
    }
};