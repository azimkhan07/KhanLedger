<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CustMaster extends Model
{
    protected $table = 'cust_master';

    protected $primaryKey = 'customer_id';

    public $timestamps = false;

    protected $guarded = [];

    public static function formatCustomerNumber(string $date, int $key): string
    {
        return 'CN'.date('dmY', strtotime($date)).$key;
    }

    public static function nextCustomerNumber(): string
    {
        return self::formatCustomerNumber(now()->toDateString(), ((int) static::max('customer_id')) + 1);
    }

    public function sites()
    {
        return $this->hasMany(CustomerSite::class, 'customer_id', 'customer_id');
    }

    public function countryConfig(): array
    {
        return \App\Support\CountryConfig::get($this->country_code ?? '');
    }
}
