# KhanLedger Task Tracker

## Completed
- [x] Rebrand to KhanLedger (config, UI, README, repo push)
- [x] Sales order/invoice/inventory/returns core flows
- [x] Sales-order Pending → Confirmed + QR invoice + dynamic payment collection/settlement
- [x] Inventory summary/value/low-stock/defective handling
- [x] Accounting foundation: COA, vouchers, double-entry validation, ledger, day book, trial balance
- [x] Auto voucher posting for sales invoices
- [x] Voucher/audit CSV + PDF export
- [x] Dashboard yearly revenue chart
- [x] Super-admin role/access foundation (users, status, permissions)
- [x] Super-admin module hide/show + user access UI
- [x] Inactive user login block
- [x] Payment receipt auto-posting to accounting
- [x] Profit & Loss report
- [x] Balance Sheet report
- [x] Fresh DB with no seeded data; first super admin via `/super-admin/register?token=...` recovery link
- [x] Globalize forms (country-based tax/registration labels & fields, default country/currency in settings)
- [x] Country-wise tax/bank labels (SA VAT+SWIFT, IN GST CGST+SGST+IFSC etc.) on forms/prints
- [x] Party/customer-supplier ledgers (basic statement with opening/closing)
- [x] Bank/cash book (cash/bank accounts, running balance)
- [x] Tax report (country/rate-wise from invoices)
- [x] Opening/closing balances in accounts + ledger/report calculations
- [x] Country admin controls (active countries, custom country add, flags) + navbar flags
- [x] Superadmin branding (app name/logo) + system error log view/clear
- [x] Notification hooks/logs (app + mail/SMS hook points for order/payment/inventory/return)
- [x] Payment In/Out (receipt vs supplier payment) + voucher posting
- [x] Supplier master (basic CRUD)
- [x] Credit/Debit notes (basic) + voucher posting
- [x] Vendor bills (basic) + payable posting + pay-from-bill link
- [x] Supplier ledger includes bills + payments (payable balance)
- [x] Superadmin access limited to system controls (no client business modules)
- [x] Superadmin audit trail view + config backup JSON download
- [x] Staff role added (admin assigns module permissions per staff user)
- [x] Basic invoice approvals screen/status (pending/approved/rejected)
- [x] Fresh-install migrations for legacy business tables (cust/supplier/product/invoice/payment/sales order/bank/sites/purchase/receipt/refund) so `php artisan migrate` works on an empty DB
- [x] Automated page smoke tests (all client + super-admin routes) and fixed credit/debit note create page (`Customer` model bug)

## In Progress
- [ ] Final QA/polish for marketing demo (manual UI pass)

## Pending (Next - market ready / client-specific later)
- [x] **Run pending migrations on deploy/DB** — `php artisan migrate` now creates legacy tables + all app tables on a fresh DB (verified via migrations in tests)
- [ ] Purchase/GRN (goods receipt) flow + stock-in from purchase
- [ ] Vendor bill payment status (paid/partial/unpaid) auto-calc
- [ ] Quotation -> Sales Order -> Delivery/Invoice flow improvements
- [ ] Credit/debit note print/PDF + link to invoice/bill
- [ ] Approvals/audit trail expansion (roles, approve/reject permissions, more entities)
- [ ] Warehouse/stock ledger/valuation/FIFO/COGS
- [ ] Barcode/reorder alerts + reorder workflow
- [ ] Full roles/permissions matrix (admin-defined roles/presets for staff)
- [ ] Backups/security hardening/QA (backup schedule, rate limits, validation hardening, smoke tests)
- [ ] Confirm access model for true multi-vendor/shop data separation (currently single deployment with super-admin visibility control)
- [ ] Party ledger: richer drill-down/statement export
- [ ] Dashboard polish for owner/staff (role-based widgets, quick actions)
