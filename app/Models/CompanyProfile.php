<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CompanyProfile extends Model
{
    public const DEFAULT_BUSINESS_DESCRIPTION = 'OPERASIONAL TAMBANG | KEUANGAN | LOGISTIK';

    protected $fillable = [
        'name',
        'business_description',
        'address',
        'email',
        'phone',
        'website',
        'logo_path',
        'payment_instructions',
        'tax_id',
        'business_registration_number',
        'bank_name',
        'bank_account_number',
        'bank_account_name',
        'invoice_number_prefix',
        'invoice_number_padding',
    ];
}
