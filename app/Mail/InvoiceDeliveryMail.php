<?php

namespace App\Mail;

use App\Models\Invoice;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class InvoiceDeliveryMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     */
    public function __construct(
        public Invoice $invoice,
        public string $pdfContents,
        public string $pdfFilename,
    ) {}

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        $isEnglish = $this->invoice->document_language === 'en';

        return new Envelope(
            subject: $isEnglish
                ? 'Invoice '.$this->invoice->number.' from CV Nadia Karya Mandiri'
                : 'Invoice '.$this->invoice->number.' dari CV Nadia Karya Mandiri',
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        $isEnglish = $this->invoice->document_language === 'en';

        return new Content(
            view: 'emails.invoices.delivery',
            with: [
                'isEnglish' => $isEnglish,
                'invoiceNumber' => $this->invoice->number,
                'formattedTotal' => $isEnglish
                    ? 'IDR '.number_format($this->invoice->total, 0, '.', ',')
                    : 'Rp '.number_format($this->invoice->total, 0, ',', '.'),
                'dueDate' => $this->invoice->due_at?->format($isEnglish ? 'F j, Y' : 'd/m/Y'),
            ],
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [
            Attachment::fromData(fn (): string => $this->pdfContents, $this->pdfFilename)
                ->withMime('application/pdf'),
        ];
    }
}
