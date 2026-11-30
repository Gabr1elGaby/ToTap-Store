<?php

namespace App\Mail;

use App\Models\Transaction;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class TransactionProofMail extends Mailable
{
    use Queueable, SerializesModels;

    public $transaction;
    public $proofPath;
    public $note;

    public function __construct(Transaction $transaction, string $proofPath, ?string $note = null)
    {
        $this->transaction = $transaction;
        $this->proofPath = $proofPath;
        $this->note = $note;
    }

    public function build()
    {
        $gameName = $this->transaction->game->name ?? 'ToTap Store';
        $subject = "Bukti Pengiriman Pesanan: {$gameName} - {$this->transaction->id}";

        $mail = $this->subject($subject)
                    ->view('emails.transaction_proof');

        $absolute = public_path($this->proofPath);
        if (file_exists($absolute)) {
            $mail->attach($absolute);
        }

        return $mail;
    }
}
