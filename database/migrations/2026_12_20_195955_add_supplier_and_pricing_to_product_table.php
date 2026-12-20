<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('product')) {
            return;
        }
        Schema::table('product', function (Blueprint $table) {
            if (! Schema::hasColumn('product', 'supplier_id')) {
                $table->unsignedBigInteger('supplier_id')->nullable()->after('item_code');
            }
            if (! Schema::hasColumn('product', 'purchase_price')) {
                $table->decimal('purchase_price', 14, 2)->nullable()->default(0)->after('unit_Price');
            }
            if (! Schema::hasColumn('product', 'gst_rate')) {
                $table->decimal('gst_rate', 5, 2)->nullable()->default(18)->after('purchase_price');
            }
            if (! Schema::hasColumn('product', 'sale_price')) {
                $table->decimal('sale_price', 14, 2)->nullable()->default(0)->after('gst_rate');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('product')) {
            return;
        }
        Schema::table('product', function (Blueprint $table) {
            $table->dropColumn(['supplier_id', 'purchase_price', 'gst_rate', 'sale_price']);
        });
    }
};
