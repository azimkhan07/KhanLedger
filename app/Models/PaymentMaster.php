<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentMaster extends Model
{
    protected $table = 'payment_master';

    protected $primaryKey = 'payment_id';

    public $timestamps = false;

    protected $guarded = [];
}
