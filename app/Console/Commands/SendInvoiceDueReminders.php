<?php

namespace App\Console\Commands;

use App\Mail\InvoiceDueReminderMail;
use App\Models\Invoice;
use App\Models\InvoiceReminder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

#[Signature('app:send-invoice-due-reminders')]
#[Description('Send reminders for issued invoices with a remaining balance')]
class SendInvoiceDueReminders extends Command
{
    public function handle(): int
    {
        $today = today();
        $reminderDates = [
            'three_days_before' => $today->copy()->addDays(3),
            'due_today' => $today,
        ];
        $failures = 0;

        foreach ($reminderDates as $reminderType => $reminderDate) {
            $invoices = Invoice::query()
                ->with('payments')
                ->where('status', 'issued')
                ->whereDate('due_at', $reminderDate)
                ->get();

            foreach ($invoices as $invoice) {
                if ($invoice->paymentState() === 'paid') {
                    continue;
                }

                $recipient = trim((string) data_get($invoice->customer_snapshot, 'email'));

                if (! filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
                    $this->line('Lewati invoice '.$invoice->number.': email penerima belum tersedia.');

                    continue;
                }

                /** @var array{reminder: InvoiceReminder, balanceDue: int}|null $dispatch */
                $dispatch = DB::transaction(function () use ($invoice, $reminderType, $reminderDate, $recipient): ?array {
                    $lockedInvoice = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);

                    if ($lockedInvoice->status !== 'issued') {
                        return null;
                    }

                    $balanceDue = $lockedInvoice->balanceDue();

                    if ($balanceDue === 0) {
                        return null;
                    }

                    $reminder = InvoiceReminder::query()
                        ->where('invoice_id', $lockedInvoice->id)
                        ->where('reminder_type', $reminderType)
                        ->lockForUpdate()
                        ->first();

                    if ($reminder && $reminder->status !== 'failed') {
                        return null;
                    }

                    if ($reminder) {
                        $reminder->update([
                            'recipient' => $recipient,
                            'sent_for' => $reminderDate,
                            'status' => 'pending',
                            'failure_code' => null,
                        ]);

                        return ['reminder' => $reminder, 'balanceDue' => $balanceDue];
                    }

                    $reminder = InvoiceReminder::query()->create([
                        'invoice_id' => $lockedInvoice->id,
                        'recipient' => $recipient,
                        'sent_for' => $reminderDate,
                        'reminder_type' => $reminderType,
                        'status' => 'pending',
                    ]);

                    return ['reminder' => $reminder, 'balanceDue' => $balanceDue];
                });

                if (! $dispatch) {
                    continue;
                }

                $reminder = $dispatch['reminder'];

                try {
                    Mail::to($recipient)->send(new InvoiceDueReminderMail(
                        invoice: $invoice,
                        balanceDue: $dispatch['balanceDue'],
                        reminderType: $reminderType,
                    ));
                } catch (TransportExceptionInterface $exception) {
                    $reminder->update([
                        'status' => 'failed',
                        'failure_code' => 'mail_transport_failed',
                    ]);
                    $this->error('Gagal mengirim pengingat untuk invoice '.$invoice->number.'. Periksa konfigurasi email.');
                    $failures++;

                    continue;
                }

                $reminder->update([
                    'status' => 'sent',
                    'sent_at' => now(),
                ]);
                $this->info('Pengingat terkirim untuk invoice '.$invoice->number.'.');
            }
        }

        return $failures === 0 ? self::SUCCESS : self::FAILURE;
    }
}
