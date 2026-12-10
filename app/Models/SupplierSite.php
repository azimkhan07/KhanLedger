<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SupplierSite extends Model
{
    protected $table = 'supplier_site';
    protected $primaryKey = 'supplier_site_id';
    public $timestamps = false;
    protected $guarded = [];
}
