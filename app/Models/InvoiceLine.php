<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InvoiceLine extends Model
{
    protected $table = 'invoice_line';

    protected $primaryKey = 'invoice_line_id';

    public $timestamps = false;

    protected $guarded = [];

    public function invoice()
    {
        return $this->belongsTo(InvoiceMaster::class, 'invoice_id', 'invoice_id');
    }
}
