<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\URL;

class BroadcastMail extends Mailable
{
    use Queueable, SerializesModels;

    public $broadcastSubject;
    public $broadcastBody;
    public $unsubscribeUrl;
    public $imageUrl;
    public $imageLink;

    public function __construct(string $subject, string $body, string $recipientEmail, ?string $imageUrl = null, ?string $imageLink = null)
    {
        $this->broadcastSubject = $subject;
        $this->broadcastBody = $body;
        $this->imageUrl = $imageUrl;
        $this->imageLink = $imageLink ?: 'https://totapstore.com';
        // Link bertanda tangan (signed URL) memakai APP_KEY, tanpa kedaluwarsa
        // supaya link di email lama tetap bisa dipakai pelanggan.
        $this->unsubscribeUrl = URL::signedRoute('unsubscribe.show', ['email' => strtolower($recipientEmail)]);
    }

    public function build()
    {
        return $this->subject($this->broadcastSubject)
            ->view('emails.broadcast')
            ->text('emails.broadcast_text');
    }
}
