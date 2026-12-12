<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Creates the original CI business tables that the Laravel app still relies on.
 *
 * These tables previously came from a manual SQL import, which meant a fresh
 * deployment (php artisan migrate) had no customer/invoice/inventory tables at
 * all. This migration recreates them, guarded so it is a safe no-op on
 * databases where the tables already exist.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('cust_master')) {
            Schema::create('cust_master', function (Blueprint $table) {
                $table->increments('customer_id');
                $table->string('customer_number', 500)->default('');
                $table->string('customer_name', 500)->default('');
                $table->string('status', 500)->default('');
                $table->string('class', 500)->default('');
                $table->string('sales_person', 500)->default('');
                $table->string('payment_term', 500)->default('');
                $table->string('tax_rate', 500)->default('');
                $table->string('tax_reg_number', 500)->default('');
                $table->string('cr_number', 30)->default('');
                $table->string('org_id', 30)->default('');
                $table->date('creation date')->nullable();
                $table->string('created by', 500)->default('');
                $table->date('updated date')->nullable();
                $table->string('updated by', 500)->default('');
            });
        }

        if (!Schema::hasTable('customer_site')) {
            Schema::create('customer_site', function (Blueprint $table) {
                $table->increments('customer_site_id');
                $table->unsignedInteger('customer_id')->index();
                $table->string('customer_side_number', 500)->default('');
                $table->string('customer_side_name', 500)->default('');
                $table->string('country', 500)->default('');
                $table->string('province', 500)->default('');
                $table->string('state', 500)->default('');
                $table->string('city', 500)->default('');
                $table->string('address1', 500)->default('');
                $table->string('address2', 500)->default('');
                $table->string('postal_code', 500)->default('');
                $table->string('phone_number', 500)->default('');
                $table->string('contact_person', 500)->default('');
                $table->string('email_address', 500)->default('');
                $table->string('status', 500)->default('');
                $table->string('org_id', 500)->default('');
            });
        }

        if (!Schema::hasTable('supplier_master')) {
            Schema::create('supplier_master', function (Blueprint $table) {
                $table->increments('supplier_id');
                $table->string('supplier_number', 50)->default('');
                $table->string('supplier_name', 50)->default('');
                $table->string('status', 50)->default('');
                $table->string('class', 50)->default('');
                $table->string('payment_term', 500)->default('');
                $table->string('tax_rate', 50)->default('');
                $table->string('tax_reg_number', 50)->default('');
                $table->string('cr_number', 50)->default('');
                $table->string('org_id', 50)->default('');
                $table->date('creation_date')->nullable();
                $table->string('created_by', 500)->default('');
                $table->date('updated_date')->nullable();
                $table->string('updated_by', 50)->default('');
            });
        }

        if (!Schema::hasTable('supplier_site')) {
            Schema::create('supplier_site', function (Blueprint $table) {
                $table->increments('supplier_site_id');
                $table->unsignedInteger('suplier_id')->index();
                $table->string('supplier_site_number', 50)->default('');
                $table->string('supplier_site_name', 500)->default('');
                $table->string('country', 50)->default('');
                $table->string('province', 50)->default('');
                $table->string('state', 50)->default('');
                $table->string('city', 50)->default('');
                $table->string('address1', 500)->default('');
                $table->string('address2', 500)->default('');
                $table->string('postal_code', 50)->default('');
                $table->string('phone_number', 50)->default('');
                $table->string('contact_person', 50)->default('');
                $table->string('email_address', 50)->default('');
                $table->string('status', 50)->default('');
                $table->string('org_id', 50)->default('');
            });
        }

        if (!Schema::hasTable('bank_deatails')) {
            Schema::create('bank_deatails', function (Blueprint $table) {
                $table->increments('bank_id');
                $table->string('bank_name', 500)->default('');
                $table->string('account_name', 500)->default('');
                $table->string('account_number', 500)->default('');
                $table->string('iban', 500)->default('');
                $table->string('swift_code', 500)->default('');
                $table->string('status', 500)->default('');
                $table->string('org_id', 50)->default('');
                $table->string('created_by', 500)->default('');
                $table->date('creation_date')->nullable();
                $table->string('updated_by', 500)->default('');
                $table->date('updated_date')->nullable();
            });
        }

        if (!Schema::hasTable('product')) {
            Schema::create('product', function (Blueprint $table) {
                $table->increments('item_id');
                $table->string('item_code', 50)->default('');
                $table->string('item_desc', 500)->default('');
                $table->string('type', 500)->default('');
                $table->string('uom', 50)->default('');
                $table->string('weight', 50)->default('');
                $table->string('unit_Price', 50)->default('');
                $table->string('min_stock', 50)->default('');
                $table->string('max_stock', 50)->default('');
                $table->string('status', 50)->default('');
                $table->string('category', 50)->default('');
                $table->string('org_id', 50)->default('');
                $table->string('created_by', 500)->default('');
                $table->string('updated_by', 500)->default('');
                $table->date('creation_date')->nullable();
                $table->date('updated_date')->nullable();
            });
        }

        if (!Schema::hasTable('item_transaction')) {
            Schema::create('item_transaction', function (Blueprint $table) {
                $table->increments('transaction_id');
                $table->string('transaction_type', 500)->default('');
                $table->string('transaction_source', 500)->default('');
                $table->string('item_code', 500)->default('');
                $table->string('item_id', 50)->default('');
                $table->string('item_quantity', 50)->default('');
                $table->string('unit_price', 50)->default('');
                $table->string('value', 500)->default('');
                $table->string('vat_rate', 50)->default('');
                $table->string('total_vat', 50)->default('');
                $table->string('total_value', 50)->default('');
                $table->string('uom', 50)->default('');
                $table->string('unit_weight', 50)->default('');
                $table->string('org_id', 50)->default('');
                $table->string('bank_id', 50)->default('');
                $table->date('creation_date')->nullable();
                $table->string('created_by', 50)->default('');
                $table->string('updated_date', 50)->default('');
                $table->string('updated_by', 50)->default('');
            });
        }

        if (!Schema::hasTable('invoice_master')) {
            Schema::create('invoice_master', function (Blueprint $table) {
                $table->increments('invoice_id');
                $table->string('invoice_number', 500)->default('');
                $table->date('invoice_date')->nullable();
                $table->date('due_date')->nullable();
                $table->string('soc_no', 500)->default('');
                $table->string('customer_number', 500)->default('');
                $table->string('customer_name', 500)->default('');
                $table->string('payment_term', 500)->default('');
                $table->string('vat_number', 500)->default('');
                $table->string('tax_reg_number', 500)->default('');
                $table->string('org_id', 500)->default('');
                $table->string('bank_name', 500)->default('');
                $table->string('account_number', 500)->default('');
                $table->string('iban', 500)->default('');
                $table->string('swift_code', 500)->default('');
            });
        }

        if (!Schema::hasTable('invoice_line')) {
            Schema::create('invoice_line', function (Blueprint $table) {
                $table->unsignedInteger('invoice_id')->index();
                $table->increments('invoice_line_id');
                $table->string('line_number', 500)->default('');
                $table->string('item_code', 500)->default('');
                $table->string('item_description', 500)->default('');
                $table->string('quantity', 50)->default('');
                $table->string('unit_price', 50)->default('');
                $table->string('extended_price', 50)->default('');
                $table->string('vat_rate', 50)->default('');
                $table->string('vat_amount', 50)->default('');
                $table->string('total', 50)->default('');
                $table->string('org_id', 50)->default('');
            });
        }

        if (!Schema::hasTable('payment_master')) {
            Schema::create('payment_master', function (Blueprint $table) {
                $table->increments('payment_id');
                $table->string('payment_number', 500)->default('');
                $table->string('payment_date', 500)->default('');
                $table->string('due_date', 500)->default('');
                $table->string('po_no', 50)->default('');
                $table->string('supplier_number', 50)->default('');
                $table->string('supplier_name', 500)->default('');
                $table->string('payment_term', 50)->default('');
                $table->string('vat_number', 50)->default('');
                $table->string('tax_reg_number', 50)->default('');
                $table->string('org_id', 50)->default('');
                $table->string('invoice_number', 50)->default('');
                $table->string('extended_price', 50)->default('');
                $table->string('vat_rate', 50)->default('');
                $table->string('vat_amount', 50)->default('');
                $table->string('total', 50)->default('');
            });
        }

        if (!Schema::hasTable('receipt')) {
            Schema::create('receipt', function (Blueprint $table) {
                $table->increments('receipt_id');
                $table->string('receipt_number', 50)->default('');
                $table->string('receipt_date', 50)->default('');
                $table->string('customer_name', 500)->default('');
                $table->string('invoice_number', 50)->default('');
                $table->string('receipt_type', 500)->default('');
                $table->string('bank_name', 500)->default('');
                $table->string('payment_term', 500)->default('');
                $table->string('vat_number', 50)->default('');
                $table->string('tax_reg_number', 500)->default('');
                $table->string('amount', 500)->default('');
                $table->string('currency', 500)->default('');
                $table->string('amount_sar', 500)->default('');
                $table->string('vat_rate', 50)->default('');
                $table->string('total_vat', 50)->default('');
                $table->string('total_amount', 50)->default('');
                $table->string('comments', 500)->default('');
                $table->string('org_id', 50)->default('');
                $table->string('created_by', 50)->default('');
                $table->string('updated_by', 50)->default('');
                $table->date('created_date')->nullable();
                $table->date('updated_date')->nullable();
            });
        }

        if (!Schema::hasTable('refund')) {
            Schema::create('refund', function (Blueprint $table) {
                $table->increments('refund_id');
                $table->string('refund_number', 50)->default('');
                $table->string('refund_date', 50)->default('');
                $table->string('customer_name', 500)->default('');
                $table->string('invoice_number', 50)->default('');
                $table->string('payment_type', 50)->default('');
                $table->string('bank_ name', 500)->default('');
                $table->string('account_name', 500)->default('');
                $table->string('account_number', 50)->default('');
                $table->string('iban', 50)->default('');
                $table->string('swift_code', 50)->default('');
                $table->string('amount', 50)->default('');
                $table->string('currency', 50)->default('');
                $table->string('comments', 500)->default('');
                $table->string('org_id', 50)->default('');
                $table->string('created_by', 50)->default('');
                $table->string('updated_by', 50)->default('');
                $table->date('creation_date')->nullable();
                $table->date('updated_date')->nullable();
            });
        }

        if (!Schema::hasTable('purchase_order_header')) {
            Schema::create('purchase_order_header', function (Blueprint $table) {
                $table->increments('po_header_id');
                $table->string('po_number', 50)->default('');
                $table->string('supplier_id', 50)->default('');
                $table->string('supplier_number', 50)->default('');
                $table->string('supplier_name', 500)->default('');
                $table->string('order_type', 50)->default('');
                $table->string('order_date', 50)->default('');
                $table->string('supplier_site_name', 50)->default('');
                $table->string('supplier_site_id', 50)->default('');
                $table->string('payment_term', 50)->default('');
                $table->string('status', 50)->default('');
                $table->string('currency', 50)->default('');
                $table->string('total_amount', 50)->default('');
                $table->string('tax_rate', 50)->default('');
                $table->string('tax_amount', 50)->default('');
                $table->string('total', 50)->default('');
                $table->string('org_id', 50)->default('');
            });
        }

        if (!Schema::hasTable('purchase_order_line')) {
            Schema::create('purchase_order_line', function (Blueprint $table) {
                $table->increments('po_line_id');
                $table->string('po_header_id', 50)->default('');
                $table->string('supplier_id', 50)->default('');
                $table->string('item_id', 50)->default('');
                $table->string('item_code', 50)->default('');
                $table->string('item_description', 500)->default('');
                $table->string('need_by_date', 50)->default('');
                $table->string('uom', 50)->default('');
                $table->string('quantity', 50)->default('');
                $table->string('unit_price', 50)->default('');
                $table->string('line_price', 50)->default('');
                $table->string('line_tax', 50)->default('');
                $table->string('line_total', 50)->default('');
                $table->string('status', 50)->default('');
                $table->string('org_id', 50)->default('');
            });
        }

        if (!Schema::hasTable('sales_order_header')) {
            Schema::create('sales_order_header', function (Blueprint $table) {
                $table->increments('soc_header_id');
                $table->integer('soc_number');
                $table->unsignedInteger('customer_id')->default(0);
                $table->string('customer_number', 500)->default('');
                $table->string('customer_name', 500)->default('');
                $table->string('customer_po', 500)->default('');
                $table->string('order_type', 500)->default('');
                $table->date('order_date')->nullable();
                $table->string('customer_site_name', 500)->default('');
                $table->unsignedInteger('customer_site_id')->default(0);
                $table->string('sale_person', 500)->default('');
                $table->string('status', 500)->default('');
                $table->string('currency', 500)->default('');
                $table->string('total_amount', 500)->default('');
                $table->string('tax_rate', 500)->default('');
                $table->string('tax_amount', 500)->default('');
                $table->string('total', 500)->default('');
                $table->string('org_id', 500)->default('');
            });
        }

        if (!Schema::hasTable('sales_order_line')) {
            Schema::create('sales_order_line', function (Blueprint $table) {
                $table->unsignedInteger('soc_header_id')->index();
                $table->increments('soc_line_Id');
                $table->unsignedInteger('customer_id')->default(0);
                $table->unsignedInteger('item_id')->default(0);
                $table->string('item_code', 500)->default('');
                $table->string('item_description', 500)->default('');
                $table->string('line_type', 500)->default('');
                $table->string('quantity', 500)->default('');
                $table->string('uom', 500)->default('');
                $table->string('unit_price', 500)->default('');
                $table->string('line_price', 500)->default('');
                $table->string('line_tax', 500)->default('');
                $table->string('line_total', 500)->default('');
                $table->string('request_date', 500)->default('');
                $table->string('schedule_ship_date', 500)->default('');
                $table->string('status', 500)->default('');
                $table->string('org_id', 500)->default('');
            });
        }
    }

    public function down(): void
    {
        foreach ([
            'sales_order_line', 'sales_order_header', 'purchase_order_line',
            'purchase_order_header', 'refund', 'receipt', 'payment_master',
            'invoice_line', 'invoice_master', 'item_transaction', 'product',
            'bank_deatails', 'supplier_site', 'supplier_master',
            'customer_site', 'cust_master',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
