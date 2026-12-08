<?php

use App\Http\Controllers\AccountingController;
use App\Http\Controllers\Api\CustomerApiController;
use App\Http\Controllers\Api\InventoryApiController;
use App\Http\Controllers\Api\ProductApiController;
use App\Http\Controllers\Api\ReturnApiController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\LogoutController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReturnController;
use App\Http\Controllers\SalesOrderController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SettingsController;
use Illuminate\Support\Facades\Route;

Route::get('login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('login', [AuthController::class, 'login']);

Route::middleware('auth')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('logout', LogoutController::class)->name('logout');
    Route::get('language/{locale}', LanguageController::class)->name('language.switch');
    Route::get('search', [SearchController::class, 'index'])->name('search');
    Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('settings', [SettingsController::class, 'edit'])->name('settings.edit');
    Route::put('settings', [SettingsController::class, 'update'])->name('settings.update');
    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::post('notifications/clear', [NotificationController::class, 'clear'])->name('notifications.clear');
    Route::get('notifications/{id}/read', [NotificationController::class, 'read'])->name('notifications.read');

    Route::prefix('customer')->group(function () {
        Route::get('customer_list', [CustomerController::class, 'index'])->name('customer.index');
        Route::get('customer_list/{id}', [CustomerController::class, 'show'])->name('customer.show');
        Route::get('add_customer', [CustomerController::class, 'create'])->name('customer.create');
        Route::post('add_customer', [CustomerController::class, 'store'])->name('customer.store');
    });

    Route::prefix('invoice')->group(function () {
        Route::get('invoice_list', [InvoiceController::class, 'index'])->name('invoice.index');
        Route::get('invoice_list/{id}', [InvoiceController::class, 'show'])->name('invoice.show');
        Route::get('add_invoice', [InvoiceController::class, 'create'])->name('invoice.create');
        Route::post('add_invoice', [InvoiceController::class, 'store'])->name('invoice.store');
        Route::get('invoice_list/{id}/print/a4', [InvoiceController::class, 'printA4'])->name('invoice.print.a4');
        Route::get('invoice_list/{id}/print/thermal', [InvoiceController::class, 'printThermal'])->name('invoice.print.thermal');
        Route::get('add_payment', [InvoiceController::class, 'create'])->name('invoice.add-payment');
    });

    Route::prefix('payment')->group(function () {
        Route::get('payment_list', [PaymentController::class, 'index'])->name('payment.index');
        Route::get('add_payment', [PaymentController::class, 'create'])->name('payment.create');
        Route::post('add_payment', [PaymentController::class, 'store'])->name('payment.store');
    });

    Route::prefix('salesorder')->group(function () {
        Route::get('sales_order_list', [SalesOrderController::class, 'index'])->name('sales-order.index');
        Route::get('sales_order_list/{id}', [SalesOrderController::class, 'show'])->name('sales-order.show');
        Route::get('add_sales_order', [SalesOrderController::class, 'create'])->name('sales-order.create');
        Route::post('add_sales_order', [SalesOrderController::class, 'store'])->name('sales-order.store');
        Route::post('sales_order_list/{id}/status', [SalesOrderController::class, 'updateStatus'])->name('sales-order.status');
        Route::post('sales_order_list/{id}/cancel', [SalesOrderController::class, 'cancel'])->name('sales-order.cancel');
    });

    Route::get('inventory_list', [InventoryController::class, 'index'])->name('inventory.index');
    Route::get('return_list', [ReturnController::class, 'index'])->name('returns.index');

    Route::prefix('accounting')->name('accounting.')->group(function () {
        Route::get('accounts', [AccountingController::class, 'accounts'])->name('accounts');
        Route::post('accounts', [AccountingController::class, 'storeAccount'])->name('accounts.store');
        Route::get('accounts/{id}/ledger', [AccountingController::class, 'ledger'])->name('ledger');
        Route::get('vouchers', [AccountingController::class, 'vouchers'])->name('vouchers');
        Route::get('vouchers/create', [AccountingController::class, 'createVoucher'])->name('vouchers.create');
        Route::post('vouchers', [AccountingController::class, 'storeVoucher'])->name('vouchers.store');
        Route::get('vouchers/{id}', [AccountingController::class, 'showVoucher'])->name('vouchers.show');
        Route::get('vouchers/{id}/print', [AccountingController::class, 'printVoucher'])->name('vouchers.print');
        Route::get('vouchers/{id}/download', [AccountingController::class, 'downloadVoucher'])->name('vouchers.download');
        Route::post('vouchers/{id}/audit', [AccountingController::class, 'auditVoucher'])->name('vouchers.audit');
        Route::get('audit/download', [AccountingController::class, 'downloadAudit'])->name('audit.download');
        Route::get('trial-balance', [AccountingController::class, 'trialBalance'])->name('trial-balance');
        Route::get('day-book', [AccountingController::class, 'dayBook'])->name('day-book');
    });

    Route::prefix('api')->group(function () {
        Route::get('customers', [CustomerApiController::class, 'index'])->name('api.customers.index');
        Route::post('customers', [CustomerApiController::class, 'store'])->name('api.customers.store');
        Route::get('products', [ProductApiController::class, 'index'])->name('api.products.index');
        Route::post('products', [ProductApiController::class, 'store'])->name('api.products.store');
        Route::get('inventory', [InventoryApiController::class, 'index'])->name('api.inventory.index');
        Route::post('inventory/adjust', [InventoryApiController::class, 'adjust'])->name('api.inventory.adjust');
        Route::get('inventory/movements', [InventoryApiController::class, 'movements'])->name('api.inventory.movements');
        Route::get('returns', [ReturnApiController::class, 'index'])->name('api.returns.index');
        Route::post('returns', [ReturnApiController::class, 'store'])->name('api.returns.store');
        Route::get('invoices', [InvoiceController::class, 'index'])->name('api.invoices.index');
        Route::post('invoices', [InvoiceController::class, 'store'])->name('api.invoices.store');
        Route::get('invoices/{id}', [InvoiceController::class, 'show'])->name('api.invoices.show');
        Route::get('payments', [PaymentController::class, 'index'])->name('api.payments.index');
        Route::post('payments', [PaymentController::class, 'store'])->name('api.payments.store');
        Route::get('sales-orders', [SalesOrderController::class, 'index'])->name('api.sales-orders.index');
        Route::post('sales-orders', [SalesOrderController::class, 'store'])->name('api.sales-orders.store');
        Route::get('sales-orders/{id}', [SalesOrderController::class, 'show'])->name('api.sales-orders.show');
        Route::post('sales-orders/{id}/status', [SalesOrderController::class, 'updateStatus'])->name('api.sales-orders.status');
        Route::post('sales-orders/{id}/cancel', [SalesOrderController::class, 'cancel'])->name('api.sales-orders.cancel');
    });

    Route::prefix('SalesOrder')->group(function () {
        Route::get('sales_order_list', [SalesOrderController::class, 'index']);
        Route::get('add_sales_order', [SalesOrderController::class, 'create']);
    });
});
