<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReturnHeader extends Model
{
    protected $table = 'returns';

    protected $guarded = [];

    public function items()
    {
        return $this->hasMany(ReturnItem::class, 'return_id');
    }

    public function salesOrder()
    {
        return $this->belongsTo(SalesOrderHeader::class, 'sales_order_id', 'soc_header_id');
    }
}
