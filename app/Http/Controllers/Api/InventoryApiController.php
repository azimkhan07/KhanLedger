<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Services\InventoryService;
use Illuminate\Http\Request;

class InventoryApiController extends Controller
{
    public function __construct(private InventoryService $inventory)
    {
    }

    public function index(Request $request)
    {
        $query = trim((string) $request->query('q', ''));
        $filter = (string) $request->query('filter', 'all');

        $allProducts = Product::with('inventory', 'supplier')
            ->when($query !== '', function ($builder) use ($query) {
                $builder->where(function ($inner) use ($query) {
                    $inner->where('item_code', 'like', '%'.$query.'%')
                        ->orWhere('serial_number', 'like', '%'.$query.'%')
                        ->orWhere('item_desc', 'like', '%'.$query.'%');
                });
            })
            ->orderBy('item_code')
            ->get()
            ->map(function ($product) {
                $inventory = $product->inventory;
                $quantity = (int) ($inventory->quantity ?? 0);
                $defective = (int) ($inventory->defective_quantity ?? 0);
                $min = (int) ($inventory->min_stock ?? $product->min_stock ?? 0);
                $max = (int) ($inventory->max_stock ?? $product->max_stock ?? 0);
                $price = (float) ($product->unit_Price ?? 0);

                $status = 'in_stock';
                if ($quantity <= 0) {
                    $status = 'out_of_stock';
                } elseif ($min > 0 && $quantity <= $min) {
                    $status = 'low_stock';
                }

                return [
                    'id' => $product->item_id,
                    'code' => $product->item_code,
                    'serial_number' => $product->serial_number ?? '',
                    'description' => $product->item_desc,
                    'uom' => $product->uom,
                    'supplier_name' => $product->supplier->supplier_name ?? '',
                    'purchase_price' => (float) ($product->purchase_price ?? 0),
                    'sale_price' => (float) ($product->sale_price ?? 0),
                    'gst_rate' => (float) ($product->gst_rate ?? 18),
                    'price' => $product->priceWithGst(),
                    'base_price' => $price,
                    'quantity' => $quantity,
                    'defective_quantity' => $defective,
                    'min_stock' => $min,
                    'max_stock' => $max,
                    'value' => round($quantity * $price, 2),
                    'status' => $status,
                ];
            });

        $meta = [
            'total_items' => $allProducts->count(),
            'total_quantity' => (int) $allProducts->sum('quantity'),
            'stock_value' => round((float) $allProducts->sum('value'), 2),
            'low_stock' => $allProducts->where('status', 'low_stock')->count(),
            'out_of_stock' => $allProducts->where('status', 'out_of_stock')->count(),
            'defective_quantity' => (int) $allProducts->sum('defective_quantity'),
        ];

        $products = $allProducts
            ->filter(function ($product) use ($filter) {
                return match ($filter) {
                    'low' => $product['status'] === 'low_stock',
                    'out' => $product['status'] === 'out_of_stock',
                    'defective' => $product['defective_quantity'] > 0,
                    default => true,
                };
            })
            ->values();

        return response()->json(['data' => $products, 'meta' => $meta]);
    }

    public function adjust(Request $request)
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer', 'exists:product,item_id'],
            'operation' => ['required', 'in:add,remove,set,defective_add,defective_remove'],
            'quantity' => ['required', 'integer', 'min:0'],
            'remark' => ['nullable', 'string', 'max:500'],
            'org_id' => ['nullable', 'string', 'max:50'],
        ]);

        $product = Product::findOrFail($data['product_id']);
        $orgId = $data['org_id'] ?? ($product->org_id ?? '');
        $userId = auth()->id();
        $remark = $data['remark'] ?? 'Manual inventory adjustment';
        $quantity = (int) $data['quantity'];

        $movement = match ($data['operation']) {
            'add' => $this->inventory->addStock($product->item_id, $quantity, $remark, $userId, $orgId),
            'remove' => $this->inventory->removeStock($product->item_id, $quantity, $remark, $userId, $orgId),
            'set' => $this->inventory->setStock($product->item_id, $quantity, $remark, $userId, $orgId),
            'defective_add' => $this->inventory->adjustDefective($product->item_id, $quantity, $remark, $userId, $orgId),
            'defective_remove' => $this->inventory->adjustDefective($product->item_id, -$quantity, $remark, $userId, $orgId),
        };

        $inventory = $this->inventory->stockFor($product->item_id, $orgId);

        return response()->json([
            'message' => 'Inventory updated for '.$product->item_code.'.',
            'data' => [
                'product_id' => $product->item_id,
                'quantity' => (int) $inventory->quantity,
                'defective_quantity' => (int) $inventory->defective_quantity,
                'movement_id' => $movement->id,
            ],
        ]);
    }

    public function movements(Request $request)
    {
        $movements = InventoryMovement::with('product')
            ->orderByDesc('id')
            ->limit(100)
            ->get()
            ->map(fn ($movement) => [
                'id' => $movement->id,
                'product_id' => $movement->product_id,
                'code' => $movement->product?->item_code,
                'description' => $movement->product?->item_desc,
                'type' => $movement->type,
                'quantity_change' => $movement->quantity_change,
                'quantity_after' => $movement->quantity_after,
                'defective_change' => $movement->defective_change,
                'defective_after' => $movement->defective_after,
                'remark' => $movement->remark,
                'status' => $movement->status,
                'reference_type' => $movement->reference_type,
                'reference_id' => $movement->reference_id,
                'created_at' => optional($movement->created_at)->format('Y-m-d H:i'),
            ]);

        return response()->json(['data' => $movements]);
    }
}
