<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * Menambahkan field untuk sistem ekstraksi PDF v2.0
     */
    public function up(): void
    {
        Schema::table('pdf_processings', function (Blueprint $table) {
            // structured_data - data ekstraksi terstruktur format baru
            if (!Schema::hasColumn('pdf_processings', 'structured_data')) {
                $table->json('structured_data')->nullable()->after('extracted_json');
            }
            
            // ocr_confidence - tingkat kepercayaan OCR (0-100)
            if (!Schema::hasColumn('pdf_processings', 'ocr_confidence')) {
                $table->tinyInteger('ocr_confidence')->nullable()->after('structured_data');
            }
            
            // pdf_type - jenis PDF (digital/scanned/mixed/unknown)
            if (!Schema::hasColumn('pdf_processings', 'pdf_type')) {
                $table->string('pdf_type', 20)->default('unknown')->after('ocr_confidence');
            }
            
            // extraction_warnings - warning dari proses ekstraksi
            if (!Schema::hasColumn('pdf_processings', 'extraction_warnings')) {
                $table->json('extraction_warnings')->nullable()->after('pdf_type');
            }
            
            // extraction_version - versi algoritma ekstraksi
            if (!Schema::hasColumn('pdf_processings', 'extraction_version')) {
                $table->string('extraction_version', 10)->default('2.0')->after('extraction_warnings');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pdf_processings', function (Blueprint $table) {
            $columns = ['structured_data', 'ocr_confidence', 'pdf_type', 'extraction_warnings', 'extraction_version'];
            
            foreach ($columns as $column) {
                if (Schema::hasColumn('pdf_processings', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};