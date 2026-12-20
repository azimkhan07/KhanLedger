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
        'purchase_price' => 'float',
        'sale_price' => 'float',
        'gst_rate' => 'float',
    ];

    public function supplier()
    {
        return $this->belongsTo(SupplierMaster::class, 'supplier_id', 'supplier_id');
    }

    public function priceWithGst(): float
    {
        $basePrice = (float) ($this->sale_price ?? 0);
        if ($basePrice <= 0) {
            return (float) ($this->unit_Price ?? 0);
        }

        $rate = (float) ($this->gst_rate ?? 18);

        return round($basePrice * (1 + $rate / 100), 2);
    }

    public function inventory()
    {
        return $this->hasOne(Inventory::class, 'product_id', 'item_id');
    }
}
