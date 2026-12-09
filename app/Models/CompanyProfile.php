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
    ];
}
