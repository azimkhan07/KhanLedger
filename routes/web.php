<?php

use App\Http\Controllers\AccountingController;
use App\Http\Controllers\AccountNoteController;
use App\Http\Controllers\Api\CustomerApiController;
use App\Http\Controllers\Api\InventoryApiController;
use App\Http\Controllers\Api\ProductApiController;
use App\Http\Controllers\Api\ReturnApiController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BrandSplashController;
use App\Http\Controllers\CustomerBalanceController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\LanguageManagementController;
use App\Http\Controllers\LogoutController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReturnController;
use App\Http\Controllers\SalesOrderController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\SuperAdminRegistrationController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\SystemHealthController;
use App\Http\Controllers\UserManagementController;
use App\Http\Controllers\VendorBillController;
use Illuminate\Support\Facades\Route;

Route::get('login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('login', [AuthController::class, 'login']);

// Public recovery registration — available only while no super admin exists.
Route::get('super-admin/register', [SuperAdminRegistrationController::class, 'show'])->name('super-admin.register');
Route::post('super-admin/register', [SuperAdminRegistrationController::class, 'store'])
    ->middleware('throttle:20,1')
    ->name('super-admin.register.store');

Route::middleware('auth:web,admin')->group(function () {
    Route::get('logout', LogoutController::class)->name('logout');
    Route::get('brand-welcome', [BrandSplashController::class, 'index'])->name('brand.splash');
    Route::get('brand-welcome/continue', [BrandSplashController::class, 'continue'])->name('brand.splash.continue');
    Route::get('language/{locale}', LanguageController::class)->name('language.switch');
    Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('profile', [ProfileController::class, 'update'])->name('profile.update');

    Route::middleware('module:dashboard')->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('search', [SearchController::class, 'index'])->name('search')->middleware('module:dashboard');
    });

    Route::middleware('module:settings')->group(function () {
        Route::get('settings', [SettingsController::class, 'edit'])->name('settings.edit');
        Route::put('settings', [SettingsController::class, 'update'])->name('settings.update');
        Route::middleware('super_admin')->group(function () {
            Route::put('settings/countries/active', [SettingsController::class, 'updateCountries'])->name('settings.countries.active');
            Route::post('settings/countries', [SettingsController::class, 'storeCountry'])->name('settings.countries.store');
            Route::delete('settings/countries/{code}', [SettingsController::class, 'deleteCountry'])->name('settings.countries.destroy');
            Route::get('settings/languages', [LanguageManagementController::class, 'index'])->name('settings.languages.index');
            Route::post('settings/languages', [LanguageManagementController::class, 'store'])->name('settings.languages.store');
            Route::put('settings/languages/{language}', [LanguageManagementController::class, 'update'])->name('settings.languages.update');
            Route::delete('settings/languages/{language}', [LanguageManagementController::class, 'destroy'])->name('settings.languages.destroy');
            Route::get('settings/languages/{language}/words', [LanguageManagementController::class, 'words'])->name('settings.languages.words');
            Route::post('settings/languages/{language}/words', [LanguageManagementController::class, 'saveWords'])->name('settings.languages.words.save');
            Route::get('settings/errors', [SystemHealthController::class, 'errors'])->name('settings.errors');
            Route::get('settings/errors/report', [SystemHealthController::class, 'report'])->name('settings.errors.report');
            Route::get('settings/errors/report/export', [SystemHealthController::class, 'exportReport'])->name('settings.errors.report.export');
            Route::post('settings/errors/{error}/fix', [SystemHealthController::class, 'markFixed'])->name('settings.errors.fix');
            Route::post('settings/errors/{error}/reopen', [SystemHealthController::class, 'reopen'])->name('settings.errors.reopen');
            Route::post('settings/errors/clear', [SystemHealthController::class, 'clearErrors'])->name('settings.errors.clear');
            Route::get('settings/audit-logs', [SystemHealthController::class, 'auditLogs'])->name('settings.audit');
            Route::get('settings/backup/config', [SystemHealthController::class, 'backupConfig'])->name('settings.config.backup');
        });
    });

    Route::middleware('module:users')->prefix('settings')->name('settings.')->group(function () {
        Route::get('shops', [ShopController::class, 'index'])->name('shops.index');
    Route::post('shops', [ShopController::class, 'store'])->name('shops.store');
    Route::put('shops/{shop}', [ShopController::class, 'update'])->name('shops.update');
    Route::get('users', [UserManagementController::class, 'index'])->name('users.index');
        Route::post('users', [UserManagementController::class, 'store'])->name('users.store');
        Route::put('users/{user}', [UserManagementController::class, 'update'])->name('users.update');
        Route::put('users/{user}/password', [UserManagementController::class, 'updatePassword'])->name('users.password');
        Route::put('modules', [UserManagementController::class, 'updateModuleVisibility'])->name('modules.update');
    });

    Route::middleware('module:notifications')->group(function () {
        Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::post('notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
        Route::post('notifications/clear', [NotificationController::class, 'clear'])->name('notifications.clear');
        Route::get('notifications/{id}/read', [NotificationController::class, 'read'])->name('notifications.read');
    });

    Route::middleware('module:customers')->prefix('customer')->group(function () {
        Route::get('customer_list', [CustomerController::class, 'index'])->name('customer.index');
        Route::get('customer_list/{id}', [CustomerController::class, 'show'])->name('customer.show');
        Route::get('add_customer', [CustomerController::class, 'create'])->name('customer.create');
        Route::post('add_customer', [CustomerController::class, 'store'])->name('customer.store');
    });

    Route::middleware('module:customers')->prefix('supplier')->group(function () {
        Route::get('supplier_list', [SupplierController::class, 'index'])->name('supplier.index');
        Route::get('supplier_list/{id}', [SupplierController::class, 'show'])->name('supplier.show');
        Route::get('add_supplier', [SupplierController::class, 'create'])->name('supplier.create');
        Route::post('add_supplier', [SupplierController::class, 'store'])->name('supplier.store');
    });

    Route::middleware('module:invoices')->prefix('invoice')->group(function () {
        Route::get('invoice_list', [InvoiceController::class, 'index'])->name('invoice.index');
        Route::get('approvals', [InvoiceController::class, 'approvals'])->name('invoice.approvals');
        Route::post('approvals/{id}', [InvoiceController::class, 'updateApproval'])->name('invoice.approval');
        Route::get('invoice_list/{id}', [InvoiceController::class, 'show'])->name('invoice.show');
        Route::get('invoice_list/{id}/qr', [InvoiceController::class, 'qr'])->name('invoice.qr');
        Route::get('add_invoice', [InvoiceController::class, 'create'])->name('invoice.create');
        Route::post('add_invoice', [InvoiceController::class, 'store'])->name('invoice.store');
        Route::get('invoice_list/{id}/print/a4', [InvoiceController::class, 'printA4'])->name('invoice.print.a4');
        Route::get('invoice_list/{id}/print/thermal', [InvoiceController::class, 'printThermal'])->name('invoice.print.thermal');
        Route::get('add_payment', [InvoiceController::class, 'create'])->name('invoice.add-payment');
    });

    Route::middleware('module:payments')->prefix('payment')->group(function () {
        Route::get('payment_list', [PaymentController::class, 'index'])->name('payment.index');
        Route::get('add_payment', [PaymentController::class, 'create'])->name('payment.create');
        Route::post('add_payment', [PaymentController::class, 'store'])->name('payment.store');
        Route::post('payment_list/{id}/complete', [PaymentController::class, 'complete'])->name('payment.complete');
    });

    Route::middleware('module:sales_orders')->prefix('salesorder')->group(function () {
        Route::get('sales_order_list', [SalesOrderController::class, 'index'])->name('sales-order.index');
        Route::get('sales_order_list/{id}', [SalesOrderController::class, 'show'])->name('sales-order.show');
        Route::get('add_sales_order', [SalesOrderController::class, 'create'])->name('sales-order.create');
        Route::post('add_sales_order', [SalesOrderController::class, 'store'])->name('sales-order.store');
        Route::post('sales_order_list/{id}/status', [SalesOrderController::class, 'updateStatus'])->name('sales-order.status');
        Route::post('sales_order_list/{id}/cancel', [SalesOrderController::class, 'cancel'])->name('sales-order.cancel');
    });

    Route::get('inventory_list', [InventoryController::class, 'index'])->name('inventory.index')->middleware('module:inventory');
    Route::get('return_list', [ReturnController::class, 'index'])->name('returns.index')->middleware('module:returns');

    Route::middleware('module:accounting')->prefix('accounting')->name('accounting.')->group(function () {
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
        Route::get('notes', [AccountNoteController::class, 'index'])->name('notes.index');
        Route::get('notes/create', [AccountNoteController::class, 'create'])->name('notes.create');
        Route::post('notes', [AccountNoteController::class, 'store'])->name('notes.store');
        Route::get('bills', [VendorBillController::class, 'index'])->name('bills.index');
        Route::get('bills/create', [VendorBillController::class, 'create'])->name('bills.create');
        Route::post('bills', [VendorBillController::class, 'store'])->name('bills.store');
        Route::get('trial-balance', [AccountingController::class, 'trialBalance'])->name('trial-balance');
        Route::get('day-book', [AccountingController::class, 'dayBook'])->name('day-book');
        Route::get('profit-loss', [AccountingController::class, 'profitAndLoss'])->name('profit-loss');
        Route::get('balance-sheet', [AccountingController::class, 'balanceSheet'])->name('balance-sheet');
        Route::get('party-ledger', [AccountingController::class, 'partyLedger'])->name('party-ledger');
        Route::get('customer-balances', [CustomerBalanceController::class, 'index'])->name('customer-balances');
        Route::get('customer-balances/{customer}', [CustomerBalanceController::class, 'show'])->name('customer-balances.show');
        Route::get('cash-book', [AccountingController::class, 'cashBook'])->name('cash-book');
        Route::get('tax-report', [AccountingController::class, 'taxReport'])->name('tax-report');
    });

    Route::prefix('api')->group(function () {
        Route::middleware('module:customers')->group(function () {
            Route::get('customers', [CustomerApiController::class, 'index'])->name('api.customers.index');
            Route::post('customers', [CustomerApiController::class, 'store'])->name('api.customers.store');
        });
        Route::middleware('module:inventory')->group(function () {
            Route::get('products', [ProductApiController::class, 'index'])->name('api.products.index');
            Route::post('products', [ProductApiController::class, 'store'])->name('api.products.store');
            Route::get('inventory', [InventoryApiController::class, 'index'])->name('api.inventory.index');
            Route::post('inventory/adjust', [InventoryApiController::class, 'adjust'])->name('api.inventory.adjust');
            Route::get('inventory/movements', [InventoryApiController::class, 'movements'])->name('api.inventory.movements');
        });
        Route::middleware('module:returns')->group(function () {
            Route::get('returns', [ReturnApiController::class, 'index'])->name('api.returns.index');
            Route::post('returns', [ReturnApiController::class, 'store'])->name('api.returns.store');
        });
        Route::middleware('module:invoices')->group(function () {
            Route::get('invoices', [InvoiceController::class, 'index'])->name('api.invoices.index');
            Route::post('invoices', [InvoiceController::class, 'store'])->name('api.invoices.store');
            Route::get('invoices/{id}', [InvoiceController::class, 'show'])->name('api.invoices.show');
        });
        Route::middleware('module:payments')->group(function () {
            Route::get('payments', [PaymentController::class, 'index'])->name('api.payments.index');
            Route::post('payments', [PaymentController::class, 'store'])->name('api.payments.store');
            Route::post('payments/{id}/complete', [PaymentController::class, 'complete'])->name('api.payments.complete');
        });
        Route::middleware('module:sales_orders')->group(function () {
            Route::get('sales-orders', [SalesOrderController::class, 'index'])->name('api.sales-orders.index');
            Route::post('sales-orders', [SalesOrderController::class, 'store'])->name('api.sales-orders.store');
            Route::get('sales-orders/{id}', [SalesOrderController::class, 'show'])->name('api.sales-orders.show');
            Route::post('sales-orders/{id}/status', [SalesOrderController::class, 'updateStatus'])->name('api.sales-orders.status');
            Route::post('sales-orders/{id}/cancel', [SalesOrderController::class, 'cancel'])->name('api.sales-orders.cancel');
        });
    });

    Route::prefix('SalesOrder')->middleware('module:sales_orders')->group(function () {
        Route::get('sales_order_list', [SalesOrderController::class, 'index']);
        Route::get('add_sales_order', [SalesOrderController::class, 'create']);
    });
});
