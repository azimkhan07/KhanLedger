<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CustomerSite extends Model
{
    protected $table = 'customer_site';

    protected $primaryKey = 'customer_site_id';

    public $timestamps = false;

    protected $guarded = [];

    public function customer()
    {
        return $this->belongsTo(CustMaster::class, 'customer_id', 'customer_id');
    }
}
