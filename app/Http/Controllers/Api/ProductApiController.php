<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\InventoryService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProductApiController extends Controller
{
    public function __construct(private InventoryService $inventory)
    {
    }

    public function index(Request $request)
    {
        $query = trim((string) $request->query('q', ''));
        $products = Product::with('inventory')
            ->when($query !== '', function ($builder) use ($query) {
                $builder->where(function ($inner) use ($query) {
                    $inner->where('item_code', 'like', '%'.$query.'%')
                        ->orWhere('serial_number', 'like', '%'.$query.'%')
                        ->orWhere('item_desc', 'like', '%'.$query.'%');
                });
            })
            ->orderBy('item_code')
            ->limit(50)
            ->get();

        return response()->json([
            'data' => $products->map(fn ($product) => [
                'id' => $product->item_id,
                'code' => $product->item_code,
                'serial_number' => $product->serial_number ?? '',
                'description' => $product->item_desc,
                'uom' => $product->uom,
                'price' => $product->unit_Price,
                'quantity' => (int) ($product->inventory->quantity ?? 0),
                'defective_quantity' => (int) ($product->inventory->defective_quantity ?? 0),
                'min_stock' => (int) ($product->inventory->min_stock ?? $product->min_stock),
                'max_stock' => (int) ($product->inventory->max_stock ?? $product->max_stock),
            ]),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'item_code' => ['nullable', 'string', 'max:50', Rule::unique('product', 'item_code')],
            'serial_number' => ['nullable', 'string', 'max:100'],
            'item_desc' => ['required', 'string', 'max:500'],
            'uom' => ['nullable', 'string', 'max:50'],
            'unit_price' => ['nullable', 'numeric', 'min:0'],
            'min_stock' => ['nullable', 'integer', 'min:0'],
            'max_stock' => ['nullable', 'integer', 'min:0'],
            'quantity' => ['nullable', 'integer', 'min:0'],
            'defective_quantity' => ['nullable', 'integer', 'min:0'],
            'org_id' => ['nullable', 'string', 'max:50'],
        ]);

        $serial = trim((string) ($data['serial_number'] ?? ''));
        $code = trim((string) ($data['item_code'] ?? ''));
        if ($code === '' && $serial !== '') {
            $code = $serial;
        }
        if ($code === '') {
            return response()->json(['message' => 'Item code or serial number is required.'], 422);
        }
        $data['item_code'] = $code;
        $data['serial_number'] = $serial;

        $preferences = auth()->user()->preferences ?? [];
        $orgId = $data['org_id'] ?? ($preferences['org_id'] ?? '');
        $now = now()->toDateString();

        $product = Product::create([
            'item_code' => $data['item_code'],
            'serial_number' => $data['serial_number'] ?? '',
            'item_desc' => $data['item_desc'],
            'type' => 'product',
            'uom' => $data['uom'] ?? '',
            'weight' => '',
            'unit_Price' => $data['unit_price'] ?? 0,
            'min_stock' => $data['min_stock'] ?? 0,
            'max_stock' => $data['max_stock'] ?? 0,
            'status' => 'Active',
            'category' => '',
            'org_id' => $orgId,
            'created_by' => (string) auth()->id(),
            'updated_by' => (string) auth()->id(),
            'creation_date' => $now,
            'updated_date' => $now,
        ]);

        $inventory = $this->inventory->syncProduct($product, 0, 0, $orgId);

        if ((int) ($data['quantity'] ?? 0) > 0) {
            $this->inventory->addStock($product->item_id, (int) $data['quantity'], 'Initial stock', auth()->id(), $orgId);
        }

        if ((int) ($data['defective_quantity'] ?? 0) > 0) {
            $this->inventory->adjustDefective($product->item_id, (int) $data['defective_quantity'], 'Initial defective stock', auth()->id(), $orgId);
        }

        $inventory = $this->inventory->stockFor($product->item_id, $orgId);

        return response()->json([
            'message' => 'Product '.$product->item_code.' added.',
            'data' => [
                'id' => $product->item_id,
                'code' => $product->item_code,
                'serial_number' => $product->serial_number ?? '',
                'description' => $product->item_desc,
                'uom' => $product->uom,
                'price' => $product->unit_Price,
                'quantity' => (int) $inventory->quantity,
                'defective_quantity' => (int) $inventory->defective_quantity,
            ],
        ], 201);
    }
}
