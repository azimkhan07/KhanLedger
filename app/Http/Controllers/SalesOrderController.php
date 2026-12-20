<?php

namespace App\Http\Controllers;

use App\Models\CustomerSite;
use App\Models\Product;
use App\Models\SalesOrderHeader;
use App\Services\NotificationService;
use App\Services\SalesOrderService;
use App\Support\CountryConfig;
use Illuminate\Http\Request;

class SalesOrderController extends Controller
{
    public function __construct(private SalesOrderService $salesOrders, private NotificationService $notifier)
    {
    }

    public function index(Request $request)
    {
        $orders = SalesOrderHeader::with('invoice')
            ->withSum('lines as line_total_sum', 'line_total')
            ->orderByDesc('soc_header_id')
            ->get();
        $statuses = ['Pending', 'Confirmed', 'Processing', 'Completed'];

        if ($request->expectsJson()) {
            return response()->json(['data' => $orders]);
        }

        return view('sales_order.index', compact('orders', 'statuses'));
    }

    public function create()
    {
        $sites = CustomerSite::orderBy('customer_side_name')->get();
        $products = Product::orderBy('item_code')->get();
        $productOptions = $products->map(fn ($product) => [
            'id' => $product->item_id,
            'code' => $product->item_code,
            'description' => $product->item_desc,
            'uom' => $product->uom,
            'price' => $product->sale_price ?: $product->unit_Price,
            'gst_rate' => $product->gst_rate ?: 18,
        ])->values();
        $preferences = auth()->user()->preferences ?? [];
        $nextSocNumber = SalesOrderHeader::nextSocNumber();
        $statuses = ['Pending', 'Confirmed', 'Processing', 'Completed'];
        $countries = CountryConfig::optionsFor(auth()->user());
        $selectedCountry = $preferences['country_code'] ?? ($preferences['default_country'] ?? 'OTHER');

        return view('sales_order.create', compact('sites', 'productOptions', 'preferences', 'nextSocNumber', 'statuses', 'countries', 'selectedCountry'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'soc_number' => ['required', 'string', 'max:100'],
            'customer_id' => ['nullable', 'integer'],
            'customer_number' => ['nullable', 'string', 'max:500'],
            'customer_name' => ['nullable', 'string', 'max:500'],
            'customer_po' => ['nullable', 'string', 'max:500'],
            'order_type' => ['nullable', 'string', 'max:500'],
            'order_date' => ['nullable', 'date'],
            'customer_site_name' => ['nullable', 'string', 'max:500'],
            'customer_site_id' => ['nullable', 'integer'],
            'sale_person' => ['nullable', 'string', 'max:500'],
            'status' => ['nullable', 'string', 'max:500'],
            'currency' => ['nullable', 'string', 'max:500'],
            'total_amount' => ['nullable', 'string', 'max:500'],
            'tax_rate' => ['nullable', 'string', 'max:500'],
            'tax_amount' => ['nullable', 'string', 'max:500'],
            'total' => ['nullable', 'string', 'max:500'],
            'org_id' => ['nullable', 'string', 'max:500'],
            'country_code' => ['nullable', 'string', 'max:10'],
            'lines' => ['nullable', 'array'],
            'lines.*.item_id' => ['nullable', 'integer'],
            'lines.*.quantity' => ['nullable', 'numeric'],
            'lines.*.item_code' => ['nullable', 'string', 'max:500'],
            'lines.*.item_description' => ['nullable', 'string', 'max:500'],
        ]);

        $order = $this->salesOrders->create($data, (array) $request->input('lines', []), auth()->id());
        $this->notifier->notifyUsers('sales_order.created', 'Sales Order Created', 'Sales order '.$order->soc_number.' created for '.($order->customer_name ?? 'customer').'.', [
            'url' => route('sales-order.show', $order->soc_header_id), 'icon' => 'clipboard', 'ref_type' => SalesOrderHeader::class, 'ref_id' => $order->soc_header_id,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Sales order '.$order->soc_number.' created successfully.',
                'order' => $order,
                'redirect' => route('sales-order.show', $order->soc_header_id),
            ], 201);
        }

        return redirect()
            ->route('sales-order.show', $order->soc_header_id)
            ->with('success', 'Sales order created successfully.');
    }

    public function updateStatus(Request $request, string $id)
    {
        $data = $request->validate([
            'status' => ['required', 'in:Pending,Confirmed,Processing,Completed'],
        ]);

        $order = $this->salesOrders->updateStatus((int) $id, $data['status']);
        $invoice = $order->invoice;
        $this->notifier->notifyUsers('sales_order.status', 'Sales Order Status Updated', 'Sales order '.$order->soc_number.' status: '.$order->status.'.'.($invoice ? ' Invoice '.$invoice->invoice_number.' created.' : ''), [
            'url' => route('sales-order.show', $order->soc_header_id), 'icon' => 'refresh-cw', 'ref_type' => SalesOrderHeader::class, 'ref_id' => $order->soc_header_id,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $invoice
                    ? 'Sales order marked Completed. Invoice '.$invoice->invoice_number.' is ready.'
                    : 'Sales order status updated to '.$order->status.'.',
                'order' => $order,
                'invoice' => $invoice,
                'invoice_url' => $invoice ? route('invoice.show', $invoice->invoice_id) : null,
            ]);
        }

        return back()->with('success', 'Sales order status updated.');
    }

    public function show(Request $request, string $id)
    {
        $order = $this->salesOrders->find((int) $id);

        if ($request->expectsJson()) {
            return response()->json(['data' => $order]);
        }

        return view('sales_order.show', compact('order'));
    }

    public function cancel(Request $request, string $id)
    {
        $data = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $order = $this->salesOrders->cancel($this->salesOrders->find((int) $id), $data['reason'] ?? null, auth()->id());
        $this->notifier->notifyUsers('sales_order.cancelled', 'Sales Order Cancelled', 'Sales order '.$order->soc_number.' cancelled. Stock restored.', [
            'url' => route('sales-order.show', $order->soc_header_id), 'icon' => 'x-circle', 'ref_type' => SalesOrderHeader::class, 'ref_id' => $order->soc_header_id,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Sales order '.$order->soc_number.' cancelled. Stock has been restored.',
                'order' => $order,
            ]);
        }

        return redirect()
            ->route('sales-order.show', $order->soc_header_id)
            ->with('success', 'Sales order cancelled and stock restored.');
    }
}
