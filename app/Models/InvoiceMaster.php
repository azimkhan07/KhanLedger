<?php

namespace App\Models;

use App\Support\QrCode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Route;

class InvoiceMaster extends Model
{
    protected $table = 'invoice_master';

    protected $primaryKey = 'invoice_id';

    public $timestamps = false;

    protected $guarded = [];

    public function lines()
    {
        return $this->hasMany(InvoiceLine::class, 'invoice_id', 'invoice_id');
    }

    public function payments()
    {
        return $this->hasMany(PaymentMaster::class, 'invoice_number', 'invoice_number')
            ->where(function ($query) {
                $query->where('payment_type', 'receipt')->orWhereNull('payment_type');
            });
    }

    public function computedTotal(): float
    {
        return round((float) $this->lines->sum(fn ($line) => (float) $line->total), 2);
    }

    public function paidAmount(): float
    {
        return round((float) $this->payments->filter(fn ($payment) => $payment->isCompleted())->sum('total'), 2);
    }

    public function balanceDue(): float
    {
        return round(max(0, $this->computedTotal() - $this->paidAmount()), 2);
    }

    public function paymentStatus(): string
    {
        $total = $this->computedTotal();
        $paid = $this->paidAmount();

        if ($total <= 0 || $paid <= 0) {
            return 'Unpaid';
        }

        return $paid + 0.009 >= $total ? 'Paid' : 'Partial';
    }

    public function getPaidAmountAttribute(): float
    {
        return $this->paidAmount();
    }

    public function getBalanceDueAttribute(): float
    {
        return $this->balanceDue();
    }

    public function getPaymentStatusAttribute(): string
    {
        return $this->paymentStatus();
    }

    public function qrPayload(): string
    {
        $payUrl = Route::has('payment.create')
            ? route('payment.create', ['invoice' => $this->invoice_number])
            : '';

        return QrCode::payload([
            'INV' => $this->invoice_number,
            'DT' => $this->invoice_date,
            'AMT' => number_format($this->computedTotal(), 2, '.', ''),
            'CU' => $this->customer_name,
            'PAY' => $payUrl,
        ]);
    }

    public function qrSvg(int $size = 160): string
    {
        return QrCode::svg($this->qrPayload(), $size);
    }
}
