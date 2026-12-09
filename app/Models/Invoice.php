<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\AsArrayObject;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    protected $fillable = [
        'number',
        'status',
        'payment_status',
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
}
