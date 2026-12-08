<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Account extends Model
{
    public const TYPES = [
        'asset' => 'Asset',
        'liability' => 'Liability',
        'equity' => 'Equity',
        'income' => 'Income',
        'expense' => 'Expense',
    ];

    protected $guarded = [];

    public function entries()
    {
        return $this->hasMany(VoucherEntry::class);
    }

    public function debitTotal(): float
    {
        return (float) $this->entries()->sum('debit');
    }

    public function creditTotal(): float
    {
        return (float) $this->entries()->sum('credit');
    }

    public function balance(): float
    {
        return round($this->debitTotal() - $this->creditTotal(), 2);
    }
}
