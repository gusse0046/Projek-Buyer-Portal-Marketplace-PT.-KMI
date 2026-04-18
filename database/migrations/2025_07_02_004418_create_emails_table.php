<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('emails', function (Blueprint $table) {
            $table->id();
            $table->string('sender_email');
            $table->string('sender_name')->nullable();
            $table->string('subject');
            $table->text('body');
            $table->string('message_id')->unique();
            $table->timestamp('received_at');
            $table->boolean('has_pdf')->default(false);
            $table->string('pdf_filename')->nullable();
            $table->string('pdf_path')->nullable();
            $table->boolean('is_processed')->default(false);
            $table->enum('status', ['pending', 'processing', 'completed', 'failed'])->default('pending');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('emails');
    }
};