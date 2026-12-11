<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AccountNote extends Model
{
    protected $table = 'account_notes';
    protected $guarded = [];

    protected $casts = [
        'note_date' => 'date',
        'amount' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'total' => 'decimal:2',
    ];
}
