<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $table = 'product';

    protected $primaryKey = 'item_id';

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'unit_Price' => 'float',
    ];

    public function inventory()
    {
        return $this->hasOne(Inventory::class, 'product_id', 'item_id');
    }
}
