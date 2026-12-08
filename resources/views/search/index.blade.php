@extends('layouts.app')

@section('title', __('ui.search_results').' - KhanLedger')

@section('content')
    <div class="page-header">
        <div class="row align-items-center">
            <div class="col">
                <h3 class="page-title">{{ __('ui.search_results') }}</h3>
                <p class="text-muted mb-0">
                    @if ($q !== '')
                        {{ $total }} result(s) for "{{ $q }}"
                    @else
                        {{ __('ui.search_placeholder') }}
                    @endif
                </p>
            </div>
        </div>
    </div>

    @if ($q !== '' && $total === 0)
        <div class="card">
            <div class="card-body text-center text-muted">{{ __('ui.no_results') }}</div>
        </div>
    @endif

    <div class="row">
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">{{ __('ui.customers') }} ({{ $results['customers']->count() }})</h5>
                </div>
                <div class="card-body">
                    @forelse ($results['customers'] as $customer)
                        <a href="{{ route('customer.show', $customer->customer_id) }}"
                            class="d-block mb-2">
                            <strong>{{ $customer->customer_name }}</strong>
                            <span class="text-muted">({{ $customer->customer_number }})</span>
                        </a>
                    @empty
                        <span class="text-muted">{{ __('ui.no_results') }}</span>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">{{ __('ui.invoices') }} ({{ $results['invoices']->count() }})</h5>
                </div>
                <div class="card-body">
                    @forelse ($results['invoices'] as $invoice)
                        <a href="{{ route('invoice.show', $invoice->invoice_id) }}" class="d-block mb-2">
                            <strong>{{ $invoice->invoice_number }}</strong>
                            <span class="text-muted">{{ $invoice->customer_name }}</span>
                        </a>
                    @empty
                        <span class="text-muted">{{ __('ui.no_results') }}</span>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">{{ __('ui.sales_orders') }}
                        ({{ $results['sales_orders']->count() }})</h5>
                </div>
                <div class="card-body">
                    @forelse ($results['sales_orders'] as $order)
                        <a href="{{ route('sales-order.index') }}" class="d-block mb-2">
                            <strong>{{ $order->soc_number }}</strong>
                            <span class="text-muted">{{ $order->customer_name }}</span>
                        </a>
                    @empty
                        <span class="text-muted">{{ __('ui.no_results') }}</span>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">{{ __('ui.payments') }} ({{ $results['payments']->count() }})</h5>
                </div>
                <div class="card-body">
                    @forelse ($results['payments'] as $payment)
                        <a href="{{ route('payment.index') }}" class="d-block mb-2">
                            <strong>{{ $payment->payment_number }}</strong>
                            <span class="text-muted">{{ $payment->supplier_name }}</span>
                        </a>
                    @empty
                        <span class="text-muted">{{ __('ui.no_results') }}</span>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection
