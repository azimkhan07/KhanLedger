<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SalesOrderHeader extends Model
{
    protected $table = 'sales_order_header';

    protected $primaryKey = 'soc_header_id';

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'canceled_at' => 'datetime',
    ];

    public static function formatSocNumber(string $date, int $key): string
    {
        return 'ON'.date('dmY', strtotime($date)).$key;
    }

    public static function nextSocNumber(): string
    {
        return self::formatSocNumber(now()->toDateString(), ((int) static::max('soc_header_id')) + 1);
    }

    public function lines()
    {
        return $this->hasMany(SalesOrderLine::class, 'soc_header_id', 'soc_header_id');
    }

    public function invoice()
    {
        return $this->hasOne(InvoiceMaster::class, 'soc_no', 'soc_number');
    }
}
