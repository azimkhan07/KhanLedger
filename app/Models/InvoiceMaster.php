<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InvoiceMaster extends Model
{
    protected $table = 'invoice_master';

    protected $primaryKey = 'invoice_id';

    public $timestamps = false;

    protected $guarded = [];

    public function lines()
    {
        return $this->hasMany(InvoiceLine::class, 'invoice_id', 'invoice_id');
    }
}
