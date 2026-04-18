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
            $table->string('buyer_name', 200)->nullable()->after('partn_numb');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sales_order_drafts', function (Blueprint $table) {
            $table->dropColumn('buyer_name');
        });
    }
};