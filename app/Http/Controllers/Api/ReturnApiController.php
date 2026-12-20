<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CustMaster;
use App\Models\Product;
use App\Models\ReturnHeader;
use App\Models\SalesOrderHeader;
use App\Services\InventoryService;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReturnApiController extends Controller
{
    public function __construct(private InventoryService $inventory, private NotificationService $notifier)
    {
    }

    public function index(Request $request)
    {
        $status = (string) $request->query('status', 'all');

        $returns = ReturnHeader::with('items')
            ->when($status === 'restocked', fn ($builder) => $builder->whereIn('status', ['restocked', 'wrong_item', 'exchange', 'other']))
            ->when($status === 'defective', fn ($builder) => $builder->where('status', 'defective'))
            ->when($status === 'closed', fn ($builder) => $builder->where('status', 'closed'))
            ->orderByDesc('id')
            ->limit(100)
            ->get();

        return response()->json([
            'data' => $returns->map(fn ($return) => [
                'id' => $return->id,
                'return_number' => $return->return_number,
                'sales_order_id' => $return->sales_order_id,
                'customer_name' => $return->customer_name,
                'reason' => $return->reason,
                'status' => $return->status,
                'disposition' => $return->status === 'defective' ? 'defective' : ($return->status === 'closed' ? 'closed' : 'restocked'),
                'remark' => $return->remark,
                'total_quantity' => (int) $return->total_quantity,
                'created_at' => optional($return->created_at)->format('Y-m-d H:i'),
                'items' => $return->items->map(fn ($item) => [
                    'product_id' => $item->product_id,
                    'item_code' => $item->item_code,
                    'item_description' => $item->item_description,
                    'quantity' => (int) $item->quantity,
                    'reason' => $item->reason,
                    'status' => $item->status,
                    'unit_price' => $item->unit_price,
                    'line_total' => $item->line_total,
                ]),
            ]),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'sales_order_id' => ['nullable', 'integer', 'exists:sales_order_header,soc_header_id'],
            'customer_id' => ['nullable', 'integer'],
            'customer_name' => ['nullable', 'string', 'max:500'],
            'reason' => ['required', 'in:defective,wrong_item,other'],
            'remark' => ['nullable', 'string', 'max:1000'],
            'org_id' => ['nullable', 'string', 'max:50'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:product,item_id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.unit_price' => ['nullable', 'numeric', 'min:0'],
        ]);

        $disposition = $data['reason'] === 'defective' ? 'defective' : 'restocked';

        $preferences = auth()->user()->preferences ?? [];
        $orgId = $data['org_id'] ?? ($preferences['org_id'] ?? '');
        $salesOrder = !empty($data['sales_order_id'])
            ? SalesOrderHeader::find($data['sales_order_id'])
            : null;

        $customerId = $data['customer_id'] ?? ($salesOrder->customer_id ?? null);
        $customerName = $data['customer_name'] ?? ($salesOrder->customer_name ?? null);

        if (!$customerName && $customerId) {
            $customerName = CustMaster::where('customer_id', $customerId)->value('customer_name');
        }

        $return = DB::transaction(function () use ($data, $orgId, $salesOrder, $customerId, $customerName, $disposition) {
            $returnId = DB::table('returns')->insertGetId([
                'return_number' => 'TEMP-'.uniqid(),
                'sales_order_id' => $salesOrder?->soc_header_id,
                'customer_id' => $customerId ?? 0,
                'customer_name' => $customerName ?? '',
                'reason' => $data['reason'],
                'status' => $disposition,
                'remark' => $data['remark'] ?? '',
                'total_quantity' => 0,
                'user_id' => auth()->id(),
                'org_id' => $orgId,
            ]);

            $totalQuantity = 0;

            foreach ($data['items'] as $item) {
                $product = Product::findOrFail($item['product_id']);
                $quantity = (int) $item['quantity'];
                $unitPrice = (float) ($item['unit_price'] ?? $product->unit_Price ?? 0);
                $lineTotal = $quantity * $unitPrice;
                $totalQuantity += $quantity;

                DB::table('return_items')->insert([
                    'return_id' => $returnId,
                    'product_id' => $product->item_id,
                    'item_code' => $product->item_code,
                    'item_description' => $product->item_desc,
                    'quantity' => $quantity,
                    'reason' => $data['reason'],
                    'status' => $disposition,
                    'unit_price' => $unitPrice,
                    'line_total' => $lineTotal,
                ]);

                if ($disposition === 'defective') {
                    $this->inventory->move(
                        $product->item_id,
                        'return',
                        0,
                        $quantity,
                        $data['remark'] ?? 'Customer return (defective)',
                        'return',
                        (string) $returnId,
                        'defective',
                        auth()->id(),
                        $orgId
                    );
                } else {
                    $this->inventory->move(
                        $product->item_id,
                        'return',
                        $quantity,
                        0,
                        $data['remark'] ?? 'Customer return (restocked)',
                        'return',
                        (string) $returnId,
                        'restocked',
                        auth()->id(),
                        $orgId
                    );
                }
            }

            DB::table('returns')->where('id', $returnId)->update([
                'return_number' => 'RET-'.str_pad((string) $returnId, 5, '0', STR_PAD_LEFT),
                'total_quantity' => $totalQuantity,
            ]);

            return ReturnHeader::with('items')->findOrFail($returnId);
        });

        $msg = $disposition === 'defective'
            ? 'Return '.$return->return_number.' saved in defective items.'
            : 'Return '.$return->return_number.' saved and stock updated.';
        $this->notifier->notifyUsers('return.created', 'Return Created', 'Return '.$return->return_number.' recorded ('.$disposition.').', [
            'url' => route('returns.index'), 'icon' => 'rotate-ccw', 'ref_type' => ReturnHeader::class, 'ref_id' => $return->id,
        ]);

        return response()->json([
            'message' => $msg,
            'data' => $return,
        ], 201);
    }
}
