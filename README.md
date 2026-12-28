# KhanLedger

KhanLedger is a Laravel-based Accounting, ERP, and Inventory Management system designed for small shops and growing businesses. It brings sales, invoicing, inventory, returns, vouchers, ledgers, and audit exports into one clean, fast dashboard.

## Short Description

A complete business management web app for billing, stock, accounting, and audit-ready voucher tracking.

## Core Modules

- **Dashboard**: business stats and year-wise revenue graph.
- **Customers**: customer master and quick search/add flow.
- **Sales Orders**: create/manage orders as `Pending`, confirm to generate QR invoice; payment collection settles invoice automatically.
- **Invoices**: invoice creation, detail view, A4/thermal print.
- **Payments**: payment records linked to invoices.
- **Inventory**: stock tracking, low-stock/defective visibility, movement history.
- **Returns**: return entries with stock impact.
- **Accounting**: chart of accounts, ledgers, vouchers (Sales/Purchase/Receipt/Payment/Contra/Journal), double-entry validation (Dr = Cr), audit status, CSV/PDF export.

## Role & Access Plan (In Progress)

- **Super Admin**: full system access, global settings, module/feature hide-show control, user/shop access management.
- **Shop Owner Admin**: business operations access as configured by Super Admin.
- **Staff Users**: permission-based access (planned).

> Current build includes admin authentication and module foundation; full role/permission matrix is the next implementation phase.

## Tech Stack

- **Backend**: Laravel 12, PHP 8.2+
- **Database**: MySQL (legacy business tables supported), migrations for app/accounting tables
- **Frontend**: Blade, Bootstrap, jQuery, Axios, Vite
- **PDF/Exports**: DomPDF (PDF), CSV exports
- **Testing**: PHPUnit feature tests

## Project Process

1. **Requirement & Flow Mapping**: mapped sales, inventory, and accounting workflows.
2. **Foundation Setup**: Laravel app structure, auth, dashboard, master modules.
3. **Business Operations**: customer, sales order, invoice, payment, return flows.
4. **Inventory Management**: stock movement, adjustments, low-stock/defective tracking.
5. **Accounting Layer**: accounts, ledgers, vouchers, double-entry posting, audit logs/export.
6. **UI/UX Refinement**: compact responsive screens, faster AJAX actions.
7. **Testing & Stabilization**: feature tests and smoke checks.
8. **Next Phases**: permissions, reports, purchase/GRN, valuation/COGS, production hardening.

## Local Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
npm install
npm run build
php artisan serve
```

## Fresh Install & Super Admin Registration

Fresh database me koi seeded admin/user/demo data nahi hota. `.env` me `SUPER_ADMIN_RECOVERY_TOKEN` set karein, phir browser me open karein:

`/super-admin/register?token=<SUPER_ADMIN_RECOVERY_TOKEN>`

Yeh link sirf tab kaam karta hai jab abhi tak koi super admin create na hua ho.

## Useful Commands

```bash
php artisan test
php artisan view:cache
php artisan route:list
```

## Development Notes

- A fresh database can be created with `php artisan migrate` — legacy business tables (customers, suppliers, products, invoices, payments, sales orders, bank/details) are now created by migrations, so no manual SQL import is required.
- Do **not** run `php artisan migrate:fresh` on existing business data (it drops all tables and their data).
- Use `php artisan migrate` for incremental schema updates.
- Voucher posting enforces balanced entries (total debit must equal total credit).

## Status

KhanLedger is an active MVP with working sales/inventory/accounting foundations. Advanced ERP controls (full permission matrix, accounting reports, purchase/GRN, valuation/COGS, backups/hardening) are planned next.

