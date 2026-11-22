<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Sign-in details for staff (new account or password reset) and candidates.
 * Queued and encrypted in the queue: the plain password exists only in this
 * email and the one-time screen message.
 *
 * Candidate emails also carry the nomination voucher as a PDF attachment,
 * kept base64-encoded because queued jobs are stored as JSON.
 */
class AccountCredentials extends Mailable implements ShouldQueue, ShouldBeEncrypted
{
    use Queueable, SerializesModels;

    /** Base64 of the attached PDF, or null for no attachment. */
    public ?string $attachmentBase64;

    public function __construct(
        public string $name,
        public string $role,
        public string $username,
        public string $password,
        public string $loginUrl,
        public string $reason = 'Your account has been created.',
        public ?string $note = null,
        ?string $attachmentData = null,
        public ?string $attachmentName = null,
    ) {
        $this->attachmentBase64 = $attachmentData === null || $attachmentData === '' ? null : base64_encode($attachmentData);
        $this->onQueue(config('voting.notification_queue'));
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: "UCC e-Vote: your {$this->role} sign-in details");
    }

    public function content(): Content
    {
        return new Content(view: 'emails.account-credentials');
    }

    /** @return array<int, Attachment> */
    public function attachments(): array
    {
        if ($this->attachmentBase64 === null) {
            return [];
        }

        return [
            Attachment::fromData(fn () => base64_decode($this->attachmentBase64), $this->attachmentName ?: 'nomination-voucher.pdf')
                ->withMime('application/pdf'),
        ];
    }
}
