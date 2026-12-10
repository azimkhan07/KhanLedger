<?php

namespace App\Services;

use App\Models\Inventory;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\SalesOrderHeader;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class InventoryService
{
    public function stockFor(int $productId, ?string $orgId = null): Inventory
    {
        $inventory = Inventory::firstOrCreate(
            ['product_id' => $productId],
            ['quantity' => 0, 'defective_quantity' => 0, 'org_id' => $orgId]
        );

        return $inventory;
    }

    public function move(
        int $productId,
        string $type,
        int $quantityChange = 0,
        int $defectiveChange = 0,
        ?string $remark = null,
        ?string $referenceType = null,
        ?string $referenceId = null,
        ?string $status = null,
        ?int $userId = null,
        ?string $orgId = null
    ): InventoryMovement {
        return DB::transaction(function () use (
            $productId,
            $type,
            $quantityChange,
            $defectiveChange,
            $remark,
            $referenceType,
            $referenceId,
            $status,
            $userId,
            $orgId
        ) {
            $this->stockFor($productId, $orgId);

            $inventory = Inventory::where('product_id', $productId)->lockForUpdate()->firstOrFail();
            $quantityBefore = (int) $inventory->quantity;
            $defectiveBefore = (int) $inventory->defective_quantity;
            $quantityAfter = $quantityBefore + $quantityChange;
            $defectiveAfter = $defectiveBefore + $defectiveChange;

            if ($quantityAfter < 0) {
                throw ValidationException::withMessages([
                    'quantity' => 'Insufficient stock. Available quantity is '.$quantityBefore.'.',
                ]);
            }

            if ($defectiveAfter < 0) {
                throw ValidationException::withMessages([
                    'defective_quantity' => 'Defective quantity cannot be negative.',
                ]);
            }

            $inventory->update([
                'quantity' => $quantityAfter,
                'defective_quantity' => $defectiveAfter,
                'org_id' => $inventory->org_id ?: $orgId,
            ]);

            $movement = InventoryMovement::create([
                'product_id' => $productId,
                'type' => $type,
                'quantity_before' => $quantityBefore,
                'quantity_change' => $quantityChange,
                'quantity_after' => $quantityAfter,
                'defective_before' => $defectiveBefore,
                'defective_change' => $defectiveChange,
                'defective_after' => $defectiveAfter,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'remark' => $remark,
                'status' => $status,
                'user_id' => $userId,
                'org_id' => $orgId,
            ]);

            $this->maybeNotifyLowStock($inventory->fresh() ?? $inventory, $quantityBefore, $quantityAfter);
            return $movement;
        });
    }

    public function addStock(int $productId, int $quantity, ?string $remark = null, ?int $userId = null, ?string $orgId = null): InventoryMovement
    {
        return $this->move($productId, 'add', $quantity, 0, $remark, 'manual', null, 'completed', $userId, $orgId);
    }

    public function removeStock(int $productId, int $quantity, ?string $remark = null, ?int $userId = null, ?string $orgId = null): InventoryMovement
    {
        return $this->move($productId, 'remove', -abs($quantity), 0, $remark, 'manual', null, 'completed', $userId, $orgId);
    }

    public function setStock(int $productId, int $quantity, ?string $remark = null, ?int $userId = null, ?string $orgId = null): InventoryMovement
    {
        $inventory = $this->stockFor($productId, $orgId);

        return $this->move($productId, 'adjust', $quantity - (int) $inventory->quantity, 0, $remark, 'manual', null, 'completed', $userId, $orgId);
    }

    public function adjustDefective(int $productId, int $quantity, ?string $remark = null, ?int $userId = null, ?string $orgId = null): InventoryMovement
    {
        return $this->move($productId, 'defective_adjust', 0, $quantity, $remark, 'manual', null, 'defective', $userId, $orgId);
    }

    public function deductForSalesOrder(SalesOrderHeader $order, ?int $userId = null): void
    {
        foreach ($order->lines as $line) {
            $productId = (int) $line->item_id;
            $quantity = (int) $line->quantity;

            if ($productId <= 0 || $quantity <= 0) {
                continue;
            }

            try {
                $this->move(
                    $productId,
                    'sale',
                    -$quantity,
                    0,
                    'Sales order '.$order->soc_number,
                    'sales_order',
                    (string) $order->soc_header_id,
                    'completed',
                    $userId,
                    $order->org_id
                );
            } catch (ValidationException $exception) {
                $product = Product::find($productId);
                $name = $product ? $product->item_code.' - '.$product->item_desc : 'Product #'.$productId;

                throw ValidationException::withMessages([
                    'quantity' => 'Insufficient stock for '.$name.'.',
                ]);
            }
        }
    }

    public function restoreForSalesOrder(SalesOrderHeader $order, ?int $userId = null): void
    {
        foreach ($order->lines as $line) {
            $productId = (int) $line->item_id;
            $quantity = (int) $line->quantity;

            if ($productId <= 0 || $quantity <= 0) {
                continue;
            }

            $this->move(
                $productId,
                'sale_cancel',
                $quantity,
                0,
                'Cancelled sales order '.$order->soc_number,
                'sales_order',
                (string) $order->soc_header_id,
                'cancelled',
                $userId,
                $order->org_id
            );
        }
    }

    public function syncProduct(Product $product, int $quantity = 0, int $defectiveQuantity = 0, ?string $orgId = null): Inventory
    {
        return Inventory::updateOrCreate(
            ['product_id' => $product->item_id],
            [
                'quantity' => $quantity,
                'defective_quantity' => $defectiveQuantity,
                'min_stock' => (int) ($product->min_stock ?? 0),
                'max_stock' => (int) ($product->max_stock ?? 0),
                'org_id' => $orgId ?: $product->org_id,
            ]
        );
    }

    private function maybeNotifyLowStock(Inventory $inventory, int $before, int $after): void
    {
        $min = (int) ($inventory->min_stock ?? 0);
        if ($min <= 0) return;
        $crossedLow = $after <= $min && $before > $min;
        $crossedOut = $after <= 0 && $before > 0;
        if (!$crossedLow && !$crossedOut) return;
        try {
            $product = Product::find($inventory->product_id);
            $name = $product ? ($product->item_code.' - '.$product->item_desc) : ('Product #'.$inventory->product_id);
            $subject = $crossedOut ? 'Stock Out Alert' : 'Low Stock Alert';
            $msg = $name.' stock is '.($crossedOut ? 'OUT' : 'LOW').". Qty: {$after} (Min: {$min}).";
            app(\App\Services\NotificationService::class)->notifyUsers('inventory.low_stock', $subject, $msg, [
                'icon' => 'alert-triangle',
                'url' => route('inventory.index'),
                'ref_type' => Inventory::class,
                'ref_id' => $inventory->id,
            ]);
        } catch (\Throwable $e) {
            Log::warning('Low stock notify failed: '.$e->getMessage());
        }
    }
}
