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

    protected $casts = [
        'opening_balance' => 'decimal:2',
    ];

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

    public function openingSigned(): float
    {
        $amt = (float) ($this->opening_balance ?? 0);
        return strtoupper((string) ($this->opening_balance_type ?? 'Dr')) === 'Cr' ? -$amt : $amt;
    }

    public function balance(): float
    {
        return round($this->openingSigned() + $this->debitTotal() - $this->creditTotal(), 2);
    }
}
