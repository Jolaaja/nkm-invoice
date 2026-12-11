<?php

namespace App\Mail;

use App\Models\Invoice;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class InvoiceDueReminderMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Invoice $invoice,
        public int $balanceDue,
        public string $reminderType,
    ) {}

    public function envelope(): Envelope
    {
        $isEnglish = $this->invoice->document_language === 'en';

        return new Envelope(
            subject: $isEnglish
                ? 'Payment reminder for invoice '.$this->invoice->number
                : 'Pengingat pembayaran invoice '.$this->invoice->number,
        );
    }

    public function content(): Content
    {
        $isEnglish = $this->invoice->document_language === 'en';

        return new Content(
            view: 'emails.invoices.reminder',
            with: [
                'isEnglish' => $isEnglish,
                'invoiceNumber' => $this->invoice->number,
                'formattedBalanceDue' => $isEnglish
                    ? 'IDR '.number_format($this->balanceDue, 0, '.', ',')
                    : 'Rp '.number_format($this->balanceDue, 0, ',', '.'),
                'dueDate' => $this->invoice->due_at?->format($isEnglish ? 'F j, Y' : 'd/m/Y'),
                'isDueToday' => $this->reminderType === 'due_today',
            ],
        );
    }
}
