<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * BUYER MAPPINGS TABLE
     * Purpose: Map OCR-detected buyer names to correct SAP buyer names
     * 
     * Example:
     * OCR Result: "Brunswick Billiards-Life Fitness" 
     * → Maps to SAP: "BRUNSWICK BILLIARDS-LIFE FITNESS"
     * → SAP Customer Code: "1000000123"
     */
    public function up(): void
    {
        Schema::create('buyer_mappings', function (Blueprint $table) {
            $table->id();
            
            // OCR name variations (case-insensitive search)
            $table->string('ocr_name', 255)->unique();
            
            // Correct SAP buyer name (MUST match SAP master data)
            $table->string('sap_buyer_name', 255);
            
            // SAP customer code (optional, for PARTN_NUMB)
            $table->string('sap_customer_code', 50)->nullable();
            
            // Additional mapping metadata
            $table->integer('confidence_threshold')->default(80); // For fuzzy matching
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            
            // Tracking
            $table->integer('usage_count')->default(0); // How many times this mapping was used
            $table->timestamp('last_used_at')->nullable();
            
            $table->timestamps();
            
            // Indexes
            $table->index('sap_buyer_name');
            $table->index('is_active');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('buyer_mappings');
    }
};