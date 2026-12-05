<?php

namespace App\Mail;

use App\Models\ResellerWithdrawal;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class WithdrawalProofMail extends Mailable
{
    use Queueable, SerializesModels;

    public $withdrawal;
    public $proofPath;

    public function __construct(ResellerWithdrawal $withdrawal, string $proofPath)
    {
        $this->withdrawal = $withdrawal;
        $this->proofPath = $proofPath;
    }

    public function build()
    {
        $mail = $this->subject('Penarikan Komisi Reseller Berhasil Dikirim - ToTap Store')
                    ->view('emails.withdrawal_proof');

        $absolute = public_path($this->proofPath);
        if (file_exists($absolute)) {
            $mail->attach($absolute);
        }

        return $mail;
    }
}
