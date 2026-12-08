<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Voucher extends Model
{
    protected $guarded = [];

    protected $casts = [
        'voucher_date' => 'date',
        'audit_sent_at' => 'datetime',
        'total_amount' => 'decimal:2',
    ];

    public function entries()
    {
        return $this->hasMany(VoucherEntry::class)->orderBy('line_no');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
