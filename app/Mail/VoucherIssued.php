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
 * Sent to the voucher holder when a voucher is created.
 * Carries the code, password, election details and a PDF slip.
 *
 * Queued jobs are stored as JSON, which cannot hold raw PDF bytes, so the
 * slip is kept base64-encoded until the email is built. The job is encrypted
 * in the queue because it contains the voucher password.
 */
class VoucherIssued extends Mailable implements ShouldQueue, ShouldBeEncrypted
{
    use Queueable, SerializesModels;

    /** Base64 of the PDF slip, or null when it could not be generated. */
    public ?string $pdfBase64 = null;

    // Declared with defaults (not promoted) so jobs queued before these fields
    // existed still unserialize with sensible values.
    public string $schoolId = '';

    public ?string $expiresAt = null;

    public function __construct(
        public string $name,
        public string $email,
        public string $voucherCode,
        public string $password,
        public string $electionTitle,
        ?string $pdfData,
        public string $pdfName,
        string $schoolId = '',
        ?string $expiresAt = null,
    ) {
        $this->schoolId = $schoolId;
        $this->expiresAt = $expiresAt;
        $this->pdfBase64 = $pdfData === null || $pdfData === '' ? null : base64_encode($pdfData);
        $this->onQueue(config('voting.notification_queue'));
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: "UCC e-Vote: your nomination voucher — {$this->voucherCode}");
    }

    public function content(): Content
    {
        return new Content(view: 'emails.voucher-issued');
    }

    /** @return array<int, Attachment> */
    public function attachments(): array
    {
        if ($this->pdfBase64 === null) {
            return [];
        }

        return [
            Attachment::fromData(fn () => base64_decode($this->pdfBase64), $this->pdfName)->withMime('application/pdf'),
        ];
    }
}
