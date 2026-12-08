<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReturnItem extends Model
{
    protected $table = 'return_items';

    protected $guarded = [];

    public function header()
    {
        return $this->belongsTo(ReturnHeader::class, 'return_id');
    }
}
