<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class AccountInvitationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public string $activationUrl, public string $recipientName)
    {
    }

    public function build(): self
    {
        return $this->subject('Activation de votre compte SamaSanté AI')
            ->view('emails.account_invitation');
    }
}
