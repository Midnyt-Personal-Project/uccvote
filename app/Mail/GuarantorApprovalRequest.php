<?php

namespace App\Mail;

use App\Models\Nominee;
use App\Models\supporters;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Asks a guarantor (supporter) to accept or decline backing a nominee. Queued. */
class GuarantorApprovalRequest extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public supporters $supporter, public Nominee $nominee)
    {
        $this->onQueue(config('voting.notification_queue'));
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'UCC Elections: please confirm your guarantor approval');
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.guarantor-approval-request',
            with: [
                'confirmUrl' => route('guarantor.confirm', $this->supporter->confirmation_token),
                'declineUrl' => route('guarantor.decline', $this->supporter->confirmation_token),
            ],
        );
    }
}
