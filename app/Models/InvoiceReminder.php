<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceReminder extends Model
{
    protected $fillable = [
        'invoice_id',
        'recipient',
        'sent_for',
        'reminder_type',
        'status',
        'sent_at',
        'failure_code',
    ];

    protected function casts(): array
    {
        return [
            'sent_for' => 'date',
            'sent_at' => 'datetime',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }
}
