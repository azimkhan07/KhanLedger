<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Country extends Model
{
    protected $fillable = [
        'code',
        'name',
        'currency',
        'tax_mode',
        'tax_rate_label',
        'tax_id_label',
        'tax_no_label',
        'business_id_label',
        'bank_code_label',
        'bank_account_label',
        'flag',
        'tax_components',
        'active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'tax_components' => 'array',
            'active' => 'boolean',
        ];
    }
}
