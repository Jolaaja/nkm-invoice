<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\AsArrayObject;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Invoice extends Model
{
    private const LEGACY_PAID_STATUSES = ['lunas', 'dibayar', 'paid', 'paid in full', 'fully paid', 'settled'];

    protected $fillable = [
        'number',
        'status',
        'payment_status',
        'discount_type',
        'discount_value',
        'discount_amount',
        'tax_rate',
        'tax_amount',
        'template',
        'document_language',
        'invoice_category',
        'created_by',
        'issued_by',
        'customer_id',
        'replaces_invoice_id',
        'issued_at',
        'due_at',
        'purchase_order_number',
        'payment_terms',
        'notes',
        'subtotal',
        'total',
        'customer_snapshot',
        'company_snapshot',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'issued_at' => 'date',
            'due_at' => 'date',
            'published_at' => 'datetime',
            'subtotal' => 'integer',
            'total' => 'integer',
            'discount_value' => 'decimal:2',
            'discount_amount' => 'integer',
            'tax_rate' => 'decimal:2',
            'tax_amount' => 'integer',
            'customer_snapshot' => AsArrayObject::class,
            'company_snapshot' => AsArrayObject::class,
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function replaces(): BelongsTo
    {
        return $this->belongsTo(self::class, 'replaces_invoice_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class)->orderBy('position');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(InvoiceActivity::class)->latest();
    }

    public function changeRequests(): HasMany
    {
        return $this->hasMany(InvoiceChangeRequest::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(InvoicePayment::class)->orderBy('paid_at')->orderBy('id');
    }

    public function reminders(): HasMany
    {
        return $this->hasMany(InvoiceReminder::class)->latest();
    }

    public function scopeIssuedWithBalanceDue(Builder $query): Builder
    {
        return $query
            ->where('status', 'issued')
            ->where(function (Builder $query): void {
                $query->whereNull('payment_status')
                    ->orWhereNotIn(DB::raw('LOWER(TRIM(payment_status))'), self::LEGACY_PAID_STATUSES);
            })
            ->whereRaw('total > (SELECT COALESCE(SUM(invoice_payments.amount), 0) FROM invoice_payments WHERE invoice_payments.invoice_id = invoices.id)');
    }

    public function totalPaid(): int
    {
        if ($this->relationLoaded('payments')) {
            return (int) $this->payments->sum('amount');
        }

        return (int) ($this->payments_sum_amount ?? $this->payments()->sum('amount'));
    }

    public function balanceDue(): int
    {
        if ($this->hasLegacyPaidStatus()) {
            return 0;
        }

        return max(0, $this->total - $this->totalPaid());
    }

    public function paymentState(): string
    {
        if ($this->hasLegacyPaidStatus() || $this->totalPaid() >= $this->total) {
            return 'paid';
        }

        return $this->totalPaid() > 0 ? 'partially_paid' : 'unpaid';
    }

    public function isPastDue(): bool
    {
        if ($this->status !== 'issued' || ! $this->due_at || ! $this->due_at->lt(today())) {
            return false;
        }

        return $this->paymentState() !== 'paid';
    }

    public function hasLegacyPaidStatus(): bool
    {
        return in_array(mb_strtolower(trim((string) $this->payment_status)), self::LEGACY_PAID_STATUSES, true);
    }
}
