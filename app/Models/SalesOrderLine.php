<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SalesOrderLine extends Model
{
    protected $table = 'sales_order_line';

    protected $primaryKey = 'soc_line_Id';

    public $timestamps = false;

    protected $guarded = [];

    public function header()
    {
        return $this->belongsTo(SalesOrderHeader::class, 'soc_header_id', 'soc_header_id');
    }
}
