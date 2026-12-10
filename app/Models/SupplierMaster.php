<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SupplierMaster extends Model
{
    protected $table = 'supplier_master';
    protected $primaryKey = 'supplier_id';
    public $timestamps = false;
    protected $guarded = [];

    public function sites()
    {
        return $this->hasMany(SupplierSite::class, 'suplier_id', 'supplier_id');
    }
}
