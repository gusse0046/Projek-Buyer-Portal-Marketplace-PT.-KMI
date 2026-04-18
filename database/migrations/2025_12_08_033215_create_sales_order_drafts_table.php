<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales_order_drafts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('email_id')->constrained()->onDelete('cascade');
            $table->foreignId('pdf_processing_id')->constrained('pdf_processings')->onDelete('cascade');
            
            // ORDER_HEADER_IN fields
            $table->string('doc_type')->default('ZOR1');
            $table->string('sales_org')->default('1000');
            $table->string('distr_chan')->default('10');
            $table->string('division')->default('00');
            $table->string('sales_grp')->nullable();
            $table->string('sales_off')->nullable();
            $table->date('purch_date')->nullable();
            $table->string('incoterms1')->nullable();
            $table->string('incoterms2')->nullable();
            $table->string('pmnttrms')->nullable();
            $table->string('purch_no_c')->nullable(); // Customer PO Number
            
            // ORDER_PARTNERS (Sold-to Party)
            $table->string('partn_role')->default('AG');
            $table->string('partn_numb')->nullable(); // Customer Number
            
            // ORDER_ITEMS_IN (stored as JSON for multiple items)
            $table->json('order_items')->nullable();
            
            // ORDER_SCHEDULES_IN (stored as JSON)
            $table->json('order_schedules')->nullable();
            
            // SAP Response
            $table->string('sap_sales_document')->nullable(); // SO Number from SAP
            $table->json('sap_response')->nullable();
            $table->json('sap_errors')->nullable();
            
            // Status
            $table->enum('status', ['draft', 'ready', 'submitted', 'created', 'failed'])->default('draft');
            $table->text('notes')->nullable();
            
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('created_in_sap_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sales_order_drafts');
    }
};