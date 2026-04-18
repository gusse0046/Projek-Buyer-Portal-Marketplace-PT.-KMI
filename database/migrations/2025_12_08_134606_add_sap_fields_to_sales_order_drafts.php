<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('sales_order_drafts', function (Blueprint $table) {
            // Only add columns that don't already exist
            if (!Schema::hasColumn('sales_order_drafts', 'sap_so_number')) {
                $table->string('sap_so_number')->nullable()->after('status');
            }
            if (!Schema::hasColumn('sales_order_drafts', 'sap_error_message')) {
                $table->text('sap_error_message')->nullable()->after('sap_so_number');
            }
            // submitted_at already exists in original migration, so skip it
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sales_order_drafts', function (Blueprint $table) {
            if (Schema::hasColumn('sales_order_drafts', 'sap_so_number')) {
                $table->dropColumn('sap_so_number');
            }
            if (Schema::hasColumn('sales_order_drafts', 'sap_error_message')) {
                $table->dropColumn('sap_error_message');
            }
        });
    }
};