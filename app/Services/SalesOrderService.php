<?php

namespace App\Services;

use App\Models\SalesOrderHeader;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SalesOrderService
{
    public function __construct(
        private InventoryService $inventory,
        private InvoiceService $invoices
    ) {
    }

    public function create(array $data, array $lines, ?int $userId = null): SalesOrderHeader
    {
        return DB::transaction(function () use ($data, $lines, $userId) {
            $headerId = DB::table('sales_order_header')->insertGetId([
                'soc_number' => $data['soc_number'] ?: 'PENDING',
                'customer_id' => $data['customer_id'] ?? 0,
                'customer_number' => $data['customer_number'] ?? '',
                'customer_name' => $data['customer_name'] ?? '',
                'customer_po' => $data['customer_po'] ?? '',
                'order_type' => $data['order_type'] ?? '',
                'order_date' => $data['order_date'] ?? now()->toDateString(),
                'customer_site_name' => $data['customer_site_name'] ?? '',
                'customer_site_id' => $data['customer_site_id'] ?? 0,
                'sale_person' => $data['sale_person'] ?? '',
                'status' => 'Pending',
                'currency' => $data['currency'] ?? '',
                'total_amount' => $data['total_amount'] ?? '',
                'tax_rate' => $data['tax_rate'] ?? '',
                'tax_amount' => $data['tax_amount'] ?? '',
                'total' => $data['total'] ?? '',
                'org_id' => $data['org_id'] ?? '',
                'country_code' => $data['country_code'] ?? '',
            ], 'soc_header_id');

            DB::table('sales_order_header')
                ->where('soc_header_id', $headerId)
                ->update([
                    'soc_number' => SalesOrderHeader::formatSocNumber(
                        $data['order_date'] ?? now()->toDateString(),
                        (int) $headerId
                    ),
                ]);

            foreach ($lines as $line) {
                if (blank($line['item_description'] ?? null) && blank($line['item_code'] ?? null)) {
                    continue;
                }

                DB::table('sales_order_line')->insert([
                    'soc_header_id' => $headerId,
                    'customer_id' => $data['customer_id'] ?? 0,
                    'item_id' => (int) ($line['item_id'] ?? 0),
                    'item_code' => $line['item_code'] ?? '',
                    'item_description' => $line['item_description'] ?? '',
                    'line_type' => $line['line_type'] ?? '',
                    'quantity' => $line['quantity'] ?? '',
                    'uom' => $line['uom'] ?? '',
                    'unit_price' => $line['unit_price'] ?? '',
                    'line_price' => $line['line_price'] ?? '',
                    'line_tax' => $line['line_tax'] ?? '',
                    'line_total' => $line['line_total'] ?? '',
                    'request_date' => $line['request_date'] ?? '',
                    'schedule_ship_date' => $line['schedule_ship_date'] ?? '',
                    'status' => $line['status'] ?? '',
                    'org_id' => $data['org_id'] ?? '',
                ]);
            }

            $order = SalesOrderHeader::with('lines')->findOrFail($headerId);
            $this->inventory->deductForSalesOrder($order, $userId);

            if (strcasecmp((string) $order->status, 'Confirmed') === 0 || strcasecmp((string) $order->status, 'Completed') === 0) {
                $this->invoices->createFromSalesOrder($order);
            }

            return $order;
        });
    }

    public function cancel(SalesOrderHeader $order, ?string $reason = null, ?int $userId = null): SalesOrderHeader
    {
        return DB::transaction(function () use ($order, $reason, $userId) {
            $locked = SalesOrderHeader::whereKey($order->soc_header_id)->lockForUpdate()->firstOrFail();
            $locked->load('lines');

            if ($locked->canceled_at || in_array(strtolower((string) $locked->status), ['cancelled', 'canceled'], true)) {
                throw ValidationException::withMessages([
                    'status' => 'This sales order is already cancelled.',
                ]);
            }

            $this->inventory->restoreForSalesOrder($locked, $userId);

            $locked->update([
                'status' => 'Cancelled',
                'canceled_at' => now(),
                'cancel_reason' => $reason,
            ]);

            return $locked->fresh('lines');
        });
    }

    public function updateStatus(int $id, string $status): SalesOrderHeader
    {
        return DB::transaction(function () use ($id, $status) {
            $order = SalesOrderHeader::with('lines')->lockForUpdate()->findOrFail($id);

            if (in_array(strtolower((string) $order->status), ['cancelled', 'canceled'], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Cancelled sales orders cannot be updated.',
                ]);
            }

            $order->update(['status' => $status]);

            if (in_array($status, ['Confirmed', 'Completed'], true)) {
                $this->invoices->createFromSalesOrder($order);
            }

            return $order->fresh(['lines', 'invoice']);
        });
    }

    public function find(int $id): SalesOrderHeader
    {
        return SalesOrderHeader::with('lines', 'invoice')->findOrFail($id);
    }
}
