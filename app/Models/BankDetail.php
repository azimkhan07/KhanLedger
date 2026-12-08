<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BankDetail extends Model
{
    protected $table = 'bank_deatails';

    protected $primaryKey = 'bank_id';

    public $timestamps = false;

    protected $guarded = [];
}
