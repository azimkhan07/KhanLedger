<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VendorBill extends Model
{
    protected $table = 'vendor_bills';
    protected $guarded = [];
    protected $casts = ['bill_date'=>'date','due_date'=>'date','subtotal'=>'decimal:2','tax_amount'=>'decimal:2','total'=>'decimal:2'];
}
