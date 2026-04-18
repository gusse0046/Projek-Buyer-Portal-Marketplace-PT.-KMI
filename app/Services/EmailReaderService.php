<?php

namespace App\Services;

use App\Models\Email;
use Webklex\IMAP\Facades\Client;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class EmailReaderService
{
    /**
     * PERUBAHAN: Hapus pembatasan sender - terima dari semua email
     * Jika ingin membatasi sender tertentu, uncomment dan isi array ini
     */
    // protected $allowedSenders = [];

    /**
     * Keywords yang menandakan email berisi PO
     * Email akan diproses jika subject/filename mengandung salah satu keyword ini
     */
    protected $poKeywords = [
        // English
        'purchase order',
        'po ',
        'po#',
        'po-',
        'p.o.',
        'order #',
        'order#',
        'order confirmation',
        'sales order',
        'buyer order',
        // Indonesian
        'pesanan pembelian',
        'pesanan',
        // Common PO patterns
        'po1',
        'po2',
        'po3',
        'po4',
        'po5',
        'po6',
        'po7',
        'po8',
        'po9',
        'po0',
    ];

    /**
     * Keywords yang menandakan email BUKAN PO (exclusion)
     */
    protected $excludeKeywords = [
        'invoice',
        'receipt',
        'payment receipt',
        'shipping notification',
        'tracking number',
        'delivered',
        'newsletter',
        'promo',
        'promotion',
        'subscribe',
        'unsubscribe',
        'password reset',
        'verification code',
    ];

    public function fetchNewEmails()
    {
        try {
            $client = Client::account('default');
            $client->connect();

            $folder = $client->getFolder('INBOX');
            $messages = $folder->messages()->unseen()->since(Carbon::now()->subDays(7))->get();

            $processedCount = 0;
            $skippedCount = 0;

            foreach ($messages as $message) {
                $senderEmail = $message->getFrom()[0]->mail ?? '';
                
                // PERUBAHAN: Hapus pengecekan allowedSenders
                // Sekarang menerima email dari semua pengirim
                // Jika ingin membatasi, uncomment kode di bawah:
                // if (!empty($this->allowedSenders) && !in_array($senderEmail, $this->allowedSenders)) {
                //     continue;
                // }

                // Check if email already exists
                $existingEmail = Email::where('message_id', $message->getMessageId())->first();
                if ($existingEmail) {
                    continue;
                }

                // Check if email contains PO
                $subject = $message->getSubject() ?? '';
                $attachments = $message->getAttachments();
                $pdfFilename = $this->getPdfFilename($attachments);

                // PERUBAHAN: Skip email yang tidak punya PDF attachment
                if (!$pdfFilename) {
                    Log::info('Email skipped - No PDF attachment', [
                        'subject' => $subject,
                        'sender' => $senderEmail,
                    ]);
                    $message->setFlag('Seen');
                    $skippedCount++;
                    continue;
                }

                // Validate if this is a PO email (check subject AND filename)
                $isPOEmail = $this->isPurchaseOrderEmail($subject, $pdfFilename);
                
                if (!$isPOEmail) {
                    Log::info('Email skipped - Not a PO email', [
                        'subject' => $subject,
                        'pdf_filename' => $pdfFilename,
                        'sender' => $senderEmail,
                    ]);
                    
                    // Mark as read but don't save to database
                    $message->setFlag('Seen');
                    $skippedCount++;
                    continue;
                }

                // Process email (it's a PO)
                $this->processEmail($message);
                $processedCount++;
            }

            $client->disconnect();

            return [
                'success' => true,
                'processed_count' => $processedCount,
                'skipped_count' => $skippedCount,
                'message' => "Processed {$processedCount} PO emails, skipped {$skippedCount} non-PO emails"
            ];

        } catch (\Exception $e) {
            Log::error('Email fetch error: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Error fetching emails: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Check if email is a Purchase Order based on subject and PDF filename
     */
    protected function isPurchaseOrderEmail(?string $subject, ?string $pdfFilename): bool
    {
        $subject = strtolower($subject ?? '');
        $pdfFilename = strtolower($pdfFilename ?? '');
        
        // First, check exclusion keywords
        foreach ($this->excludeKeywords as $exclude) {
            if (strpos($subject, $exclude) !== false) {
                Log::debug('Email excluded by keyword', ['keyword' => $exclude, 'subject' => $subject]);
                return false;
            }
        }

        // Check if subject contains PO keywords
        foreach ($this->poKeywords as $keyword) {
            if (strpos($subject, strtolower($keyword)) !== false) {
                Log::debug('Email matched by subject', ['keyword' => $keyword, 'subject' => $subject]);
                return true;
            }
        }

        // Check if PDF filename contains PO keywords
        if ($pdfFilename) {
            foreach ($this->poKeywords as $keyword) {
                if (strpos($pdfFilename, strtolower($keyword)) !== false) {
                    Log::debug('Email matched by PDF filename', ['keyword' => $keyword, 'filename' => $pdfFilename]);
                    return true;
                }
            }

            // Check if filename contains PO number pattern (e.g., PO1597036.pdf, 1597036_PO.pdf)
            if (preg_match('/\b(po|order)[_\-\s]?\d{4,}/i', $pdfFilename)) {
                Log::debug('Email matched by PO number in filename', ['filename' => $pdfFilename]);
                return true;
            }
            
            // Check if filename is just numbers (common for PO files like 1597036.pdf)
            if (preg_match('/^\d{6,}\.pdf$/i', $pdfFilename)) {
                Log::debug('Email matched by numeric filename', ['filename' => $pdfFilename]);
                return true;
            }
        }

        // Check if subject contains order number pattern
        if (preg_match('/\b(order|po)[#:\s_\-]*\d{4,}/i', $subject)) {
            Log::debug('Email matched by order number in subject', ['subject' => $subject]);
            return true;
        }

        return false;
    }

    /**
     * Get PDF filename from attachments
     */
    protected function getPdfFilename($attachments): ?string
    {
        foreach ($attachments as $attachment) {
            if (strtolower(pathinfo($attachment->name, PATHINFO_EXTENSION)) === 'pdf') {
                return $attachment->name;
            }
        }
        return null;
    }

    protected function processEmail($message)
    {
        try {
            $senderEmail = $message->getFrom()[0]->mail ?? '';
            $senderName = $message->getFrom()[0]->personal ?? '';
            $subject = $message->getSubject();
            $messageId = $message->getMessageId();
            $receivedAt = $message->getDate();

            $htmlBody = $message->getHTMLBody();
            $textBody = $message->getTextBody();
            $body = $this->cleanEmailBody($htmlBody, $textBody);

            $hasPdf = false;
            $pdfFilename = null;
            $pdfPath = null;

            $attachments = $message->getAttachments();

            foreach ($attachments as $attachment) {
                if (strtolower(pathinfo($attachment->name, PATHINFO_EXTENSION)) === 'pdf') {
                    $hasPdf = true;
                    $pdfFilename = $attachment->name;
                    $pdfPath = $this->savePdfFile($attachment, $messageId);
                    break;
                }
            }

            $email = Email::create([
                'sender_email' => $senderEmail,
                'sender_name' => $senderName,
                'subject' => $subject,
                'body' => $body,
                'message_id' => $messageId,
                'received_at' => Carbon::parse($receivedAt),
                'has_pdf' => $hasPdf,
                'pdf_filename' => $pdfFilename,
                'pdf_path' => $pdfPath,
                'status' => $hasPdf ? 'pending' : 'completed'
            ]);

            $message->setFlag('Seen');

            Log::info('PO Email saved successfully', [
                'email_id' => $email->id,
                'subject' => $subject,
                'sender' => $senderEmail,
                'has_pdf' => $hasPdf,
            ]);

            return $email;

        } catch (\Exception $e) {
            Log::error('Email processing error: ' . $e->getMessage());
            throw $e;
        }
    }

    protected function cleanEmailBody($htmlBody, $textBody)
    {
        if (!empty($textBody) && trim($textBody) != '') {
            return trim($textBody);
        }

        if (!empty($htmlBody)) {
            $cleaned = $htmlBody;
            $cleaned = preg_replace('/<div[^>]*>\s*<br\s*\/?>\s*<\/div>/i', '', $cleaned);
            $cleaned = preg_replace('/<div[^>]*>\s*<\/div>/i', '', $cleaned);
            $cleaned = preg_replace('/<br\s*\/?>/i', "\n", $cleaned);
            $cleaned = strip_tags($cleaned);
            $cleaned = trim($cleaned);
            
            if (!empty($cleaned) && strlen($cleaned) > 3) {
                return $cleaned;
            }
            
            if (!empty($htmlBody)) {
                return '[Email contains HTML formatting only - no text content]';
            }
        }

        return '[No message content]';
    }

    protected function savePdfFile($attachment, $messageId)
    {
        try {
            $safeMessageId = preg_replace('/[^a-zA-Z0-9_-]/', '_', $messageId);
            $safeFilename = preg_replace('/[^a-zA-Z0-9._-]/', '_', $attachment->name);
            
            $filename = 'pdfs/' . $safeMessageId . '_' . $safeFilename;
            
            Storage::makeDirectory('public/pdfs');
            Storage::put('public/' . $filename, $attachment->content);
            
            Log::info('PDF saved to: ' . storage_path('app/public/' . $filename));
            
            return $filename;

        } catch (\Exception $e) {
            Log::error('PDF save error: ' . $e->getMessage());
            throw $e;
        }
    }

    public function getEmailStats()
    {
        // PERUBAHAN: Hapus filter fromAllowedSenders karena sekarang menerima semua
        return [
            'total_emails' => Email::count(),
            'emails_with_pdf' => Email::withPdf()->count(),
            'processed_pdfs' => Email::processed()->count(),
            'pending_emails' => Email::pending()->count(),
        ];
    }
}