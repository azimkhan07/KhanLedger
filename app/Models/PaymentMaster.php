<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentMaster extends Model
{
    protected $table = 'payment_master';

    protected $primaryKey = 'payment_id';

    public $timestamps = false;

    protected $guarded = [];

    public function isCompleted(): bool
    {
        $status = strtolower((string) ($this->payment_status ?? 'Completed'));

        return in_array($status, ['completed', 'collected', 'success', 'paid'], true);
    }

    public function isReceipt(): bool
    {
        return strtolower((string) ($this->payment_type ?? 'receipt')) !== 'payment';
    }

    public function referenceDetail(): ?string
    {
        if (! empty($this->utr_number)) {
            return 'UTR: '.$this->utr_number;
        }
        if (! empty($this->transaction_id)) {
            return 'Txn ID: '.$this->transaction_id;
        }
        if (! empty($this->reference_no)) {
            return 'Ref: '.$this->reference_no;
        }

        return null;
    }
}
