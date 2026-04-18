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
        // Add role column to users table if not exists
        if (!Schema::hasColumn('users', 'role')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('role')->default('admin')->after('password'); // admin, buyer
            });
        }

        // Add buyer_name to users for matching
        if (!Schema::hasColumn('users', 'buyer_name')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('buyer_name')->nullable()->after('name');
            });
        }

        // Add buyer_user_id to sales_order_drafts for linking to buyer
        if (!Schema::hasColumn('sales_order_drafts', 'buyer_user_id')) {
            Schema::table('sales_order_drafts', function (Blueprint $table) {
                $table->unsignedBigInteger('buyer_user_id')->nullable()->after('buyer_name');
                $table->foreign('buyer_user_id')->references('id')->on('users')->onDelete('set null');
                $table->index('buyer_user_id');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sales_order_drafts', function (Blueprint $table) {
            $table->dropForeign(['buyer_user_id']);
            $table->dropColumn('buyer_user_id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'buyer_name']);
        });
    }
};