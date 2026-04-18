<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;

class Email extends Model
{
    protected $fillable = [
        'sender_email',
        'sender_name',
        'subject',
        'body',
        'message_id',
        'received_at',
        'has_pdf',
        'pdf_filename',
        'pdf_path',
        'is_processed',
        'status'
    ];

    protected $casts = [
        'received_at' => 'datetime',
        'has_pdf' => 'boolean',
        'is_processed' => 'boolean',
    ];

    public function pdfProcessing(): HasOne
    {
        return $this->hasOne(PdfProcessing::class);
    }

    public function salesOrderDraft(): HasOne
    {
        return $this->hasOne(SalesOrderDraft::class);
    }

    /**
     * PERUBAHAN: Scope ini tidak lagi digunakan karena menerima semua sender
     * Tetap disimpan untuk backward compatibility jika diperlukan di masa depan
     * 
     * Jika ingin membatasi sender tertentu, update array $allowedEmails
     */
    public function scopeFromAllowedSenders($query)
    {
        // PERUBAHAN: Return semua email tanpa filter sender
        // Jika ingin membatasi, uncomment dan isi array di bawah:
        // $allowedEmails = [
        //     'buyer1@example.com',
        //     'buyer2@example.com', 
        // ];
        // return $query->whereIn('sender_email', $allowedEmails);
        
        return $query; // Return all emails
    }

    public function scopeWithPdf($query)
    {
        return $query->where('has_pdf', true);
    }

    public function scopeProcessed($query)
    {
        return $query->where('is_processed', true);
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }
}