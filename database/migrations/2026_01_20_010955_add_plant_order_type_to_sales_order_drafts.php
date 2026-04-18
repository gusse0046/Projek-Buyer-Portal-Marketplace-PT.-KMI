<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * Menambahkan kolom PLANT dan ORDER_TYPE sesuai perubahan RFC Z_FM_CREATE_SO
     */
    public function up(): void
    {
        Schema::table('sales_order_drafts', function (Blueprint $table) {
            // Kolom PLANT - untuk menentukan lokasi pabrik
            // Values: 'SURABAYA' (Plant 2000) atau 'SEMARANG' (Plant 3000)
            $table->string('plant', 20)->nullable()->default('SURABAYA')->after('doc_type');
            
            // Kolom ORDER_TYPE - untuk menentukan tipe order
            // Values: 'EXPORT' (Doc Type ZOR1, Distr Chan 10) atau 'LOCAL' (Doc Type ZOR3, Distr Chan 20)
            $table->string('order_type', 20)->nullable()->default('EXPORT')->after('plant');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sales_order_drafts', function (Blueprint $table) {
            $table->dropColumn(['plant', 'order_type']);
        });
    }
};