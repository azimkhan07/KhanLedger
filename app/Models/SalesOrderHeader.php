<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SalesOrderHeader extends Model
{
    protected $table = 'sales_order_header';

    protected $primaryKey = 'soc_header_id';

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'canceled_at' => 'datetime',
    ];

    public function lines()
    {
        return $this->hasMany(SalesOrderLine::class, 'soc_header_id', 'soc_header_id');
    }

    public function invoice()
    {
        return $this->hasOne(InvoiceMaster::class, 'soc_no', 'soc_number');
    }
}
