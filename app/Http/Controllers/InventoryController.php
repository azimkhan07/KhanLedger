<?php

namespace App\Http\Controllers;

use App\Models\SupplierMaster;

class InventoryController extends Controller
{
    public function index()
    {
        $suppliers = SupplierMaster::query()->orderBy('supplier_name')->get();

        return view('inventory.index', compact('suppliers'));
    }
}
