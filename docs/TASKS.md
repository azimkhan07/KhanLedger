# KhanLedger Task Tracker

## Completed
- [x] Rebrand to KhanLedger (config, UI, README, repo push)
- [x] Sales order/invoice/inventory/returns core flows
- [x] Inline sales-order status + auto invoice on completion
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
- [x] Fresh admin seeder (`admin@khanledger.com` / `admin123`)
- [x] Globalize forms (country-based tax/registration labels & fields, default country/currency in settings)
- [x] Country-wise tax/bank labels (SA VAT+SWIFT, IN GST CGST+SGST+IFSC etc.) on forms/prints

## In Progress
- [ ] Full receipt/payment flows linked to vouchers/parties (partial: payment receipt auto-posting done)

## Pending (Next)
- [ ] Purchase/GRN/vendor bills/payments
- [ ] Quotation -> SO -> delivery flow improvements
- [ ] Credit/debit notes
- [ ] Approvals/audit trail expansion
- [ ] Warehouse/stock ledger/valuation/FIFO/COGS
- [ ] Barcode/reorder
- [ ] Full roles/permissions matrix
- [ ] Backups/security hardening/QA
- [ ] Confirm access model for true multi-vendor/shop data separation (currently single deployment with super-admin visibility control)
- [ ] Party ledger: richer drill-down/statement export (current version basic)

## Completed (This Batch)
- [x] Party/customer-supplier ledgers (basic statement with opening/closing)
- [x] Bank/cash book (cash/bank accounts, running balance)
- [x] Tax report (country/rate-wise from invoices)
- [x] Opening/closing balances in accounts + ledger/report calculations
