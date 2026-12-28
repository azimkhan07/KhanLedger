# KhanLedger — Complete Order → Invoice → Payment → Accounting Flow

Ye doc demo aur account/ledger samajhne ke liye hai. Har step me clearly likha hai: **data kahan se aata hai, kahan save hota hai, aur kis module me kya dikhta hai.**

## 1. End-to-end Flow (ek line me)

```
Sales Order (Pending)
   │  Confirm button (Pending → Confirmed)
   ▼
Invoice (QR code) + Sales Voucher (Dr Accounts Receivable / Cr Sales)
   │  Pay / Collect Payment
   ▼
Payment (method-specific fields: UTR / Txn ID / Cash / Gateway status)
   │  Payment Completed
   ▼
Invoice auto-settled (Unpaid → Partial / Paid) + Receipt Voucher
   (Dr Contra Account / Cr Accounts Receivable)
   │
   ▼
Ledger / Day Book / Trial Balance / P&L / Balance Sheet / Cash Book / Tax Report
   + Customer Balances (customer-wise Pending/Collected + date-wise hisab)
```

## 2. Step-by-step Data Movement

| # | Action | UI / Route | Controller → Service | Tables likhe jate hain | Accounting entry |
|---|---|---|---|---|---|
| 1 | Sales Order banaye | `sales_order.create` → `POST api.sales-orders.store` | `SalesOrderController::store` → `SalesOrderService::create` | `soc_header` (`status = Pending`), `soc_line` | Abhi koi voucher nahi |
| 2 | Order Confirm kare | `sales_order.show` → `POST api.sales-orders.status` `{status: 'Confirmed'}` | `SalesOrderController::updateStatus` → `SalesOrderService::updateStatus` → `InvoiceService::createFromSalesOrder` | `soc_header.status = Confirmed`, `invoice_master`, `invoice_line`, `invoice_number = INV-<soc_number>` | Sales voucher: **Dr 1100 Accounts Receivable / Cr 4000 Sales** (+ tax liability) |
| 3 | Invoice dekhe / print / QR scan | `invoice_list.show`, `invoice_list/{id}/qr`, `invoice.print.a4`, `invoice.print.thermal` | `InvoiceController::show`, `InvoiceController::qr`, `InvoiceMaster::qrSvg()` | Read only (`invoice_master`, `invoice_line`, `payment_master`) | — |
| 4 | Payment collect kare | `payment.create?invoice=<invoice_number>` → `POST api.payments.store` | `PaymentController::store` → `PaymentService::create` | `payment_master` (`payment_number`, `payment_status`, `utr_number`, `transaction_id`, `gateway_status`, `reference_no`) | Sirf tab voucher jab `payment_status = Completed` |
| 5 | Gateway pending → completed | `payment.index` → `POST payment_list/{id}/complete` | `PaymentController::complete` → `PaymentService::complete` | `payment_master.payment_status = Completed`, `gateway_status = Success` | Ab receipt voucher post hota hai |
| 6 | Invoice status auto-update | `invoice.index`, `invoice.show` | `InvoiceMaster::paidAmount()` / `balanceDue()` / `paymentStatus()` | Read only: `payment_master` se completed receipts sum | — |
| 7 | Reports / Ledger | `accounting.*` | `AccountingController`, `CustomerBalanceController` | Read only: `voucher_master`, `voucher_entry`, `invoice_master`, `invoice_line`, `payment_master`, `account_master` | — |

> **Invoice me manual `Complete` button nahi hai.** Status har baar payments se calculate hota hai: `Paid` (collected >= invoice total), `Partial` (0 < collected < total), `Unpaid` (collected = 0).

## 3. Payment Methods aur Required Details

| Method | Extra field | Default `payment_status` | Voucher Contra Account | Voucher Entry (Receipt) |
|---|---|---|---|---|
| `Cash` | sirf amount | `Completed` | `1000 Cash` | Dr 1000 Cash / Cr 1100 Accounts Receivable |
| `Cash on Delivery (COD)` | sirf amount, status manual select | `Completed` (ya manual) | `1000 Cash` | Dr 1000 Cash / Cr 1100 Accounts Receivable |
| `UPI` | `utr_number` (UTR) | gateway `Success` → `Completed`, `Pending`/`Failed` → same | `1020 UPI / Digital Settlement` | Dr 1020 / Cr 1100 |
| `Card` | `transaction_id` | gateway status se | `1030 Card Settlement` | Dr 1030 / Cr 1100 |
| `Online Gateway` | `gateway_status` | gateway status se | `1040 Online Gateway Clearing` | Dr 1040 / Cr 1100 |
| `Bank Transfer` / `Cheque` | `reference_no` | `Completed` | `1010 Bank` | Dr 1010 / Cr 1100 |
| `Book / Khata` | sirf amount | `Pending` | — (voucher nahi) | — |
| `Monthly` | sirf amount | `Pending` | — (voucher nahi) | — |

**Rule:** Pending / Failed payment **voucher nahi banata** aur **invoice settle nahi karta**. `Complete` button dabane par payment Completed hota hai, phir voucher + invoice settlement dono automatic.

## 4. “Contra Account Voucher” ka matlab (important)

Is system me alag `Contra (CV)` voucher auto-generate **nahi** hota. Jo existing accounting flow hai usi ko follow karke **Receipt / Payment voucher with dynamic contra account** post hota hai:

- **Receipt (customer se paisa aaya):** `Dr <method ka contra account>` / `Cr 1100 Accounts Receivable`
- **Payment Out (supplier ko paisa gaya):** `Dr 2100 Accounts Payable` / `Cr <method ka contra account>`
- Voucher narration me `UTR: ...` ya `Txn ID: ...` ya `Ref: ...` automatic aa jata hai, isliye ledger me payment trace kar sakte hain.

### Voucher kab banega — monthly ya saal ke akhir me?

**Har Completed transaction ke time par turant** voucher post hota hai (real-time double entry). Monthly ya saal ke end par batch me voucher nahi bante.

**Financial Year (FY)** sirf reporting aur closing ke liye use hota hai:
- Report screens (Ledger, Day Book, P&L, Balance Sheet, Party Ledger, Cash Book, Tax Report) default date range us country ke FY se automatic set hota hai.
- Sidebar me active FY badge dikhta hai (jaise `FY 2026-27`).
- User chahe to `from` / `to` date se range badal sakta hai.
- Saal ke end me koi extra “year-end voucher” generate nahi hota; P&L closing balances/next FY me carry forward report calculation se dikhte hain.

## 5. Country-wise Financial Year

| Country code | Financial year start | Example FY for Dec 2026 |
|---|---|---|
| `IN` (India) | `01-04` (1 April) | `FY 2026-27` (01 Apr 2026 – 31 Mar 2027) |
| `PK` (Pakistan) | `01-07` (1 July) | `FY 2026-27` (01 Jul 2026 – 30 Jun 2027) |
| `GB` (UK) | `06-04` (6 April) | `FY 2026-27` (06 Apr 2026 – 05 Apr 2027) |
| `SA`, `AE`, `US`, `OTHER` | `01-01` (1 January) | `FY 2026` (01 Jan – 31 Dec 2026) |

Source: `config/countries.php` → `financial_year_start`, `countries.financial_year_start` column, `App\Support\CountryConfig::financialYearBounds()` / `reportRange()`.

## 6. Accounting Reports — kaunsa data kahan se aata hai

| Report | Data source | Kya dikhta hai |
|---|---|---|
| Chart of Accounts | `account_master` | Assets / Liabilities / Equity / Income / Expenses, opening/closing balances |
| Vouchers | `voucher_master`, `voucher_entry` | Har auto/manual voucher: Sales, Receipt, Payment, Purchase, Credit/Debit note |
| Ledger | `voucher_entry` + `account_master` | Account-wise debit/credit aur running balance, FY date range |
| Day Book | `voucher_master`, `voucher_entry` | Date-wise sab vouchers |
| Trial Balance | `voucher_entry` | Debit = Credit check |
| Profit & Loss | `voucher_entry` (Income/Expense accounts) | Revenue, expenses, net profit for FY range |
| Balance Sheet | `voucher_entry` (Asset/Liability/Equity) | Assets = Liabilities + Equity |
| Party Ledger | `invoice_master`, `payment_master`, `voucher_master` | Customer/supplier statement with opening/closing |
| Cash Book | `payment_master` (Cash) + `voucher_entry` | Cash in/out aur running balance |
| Tax Report | `invoice_master`, `invoice_line` (country-wise tax) | VAT/GST/CGST/SGST etc. breakdown |
| **Customer Balances** | `invoice_line` + `invoice_master` + completed `payment_master` | Customer-wise **Total Billed / Collected / Pending**; click par **date-wise hisab** with running balance |

## 7. Customer Balances (naya demo-friendly screen)

- Menu: **Accounting → Customer Balances** (`accounting.customer-balances`).
- Top cards: Total Billed, Total Collected (Completed payments only), Total Pending.
- Table: har customer ke liye Billed, Collected, Pending aur `Completed` / `Pending` badge.
- **Date-wise Hisab** button (`accounting.customer-balances.show`): us customer ki saari invoices aur payments date order me, method, UTR/Txn ID, status, billed, collected aur **running balance** ke saath.
- Pending `Book / Khata` / gateway payments detail me dikhte hain par Collected aur voucher me count **nahi** hote.

## 8. QR Code

- Invoice confirm hote hi generate hota hai (`App\Support\QrCode`, dependency-free SVG).
- Print (A4 + Thermal) aur Invoice detail page par dikhta hai; endpoint: `GET invoice_list/{id}/qr`.
- QR payload me `INV`, date, amount, currency aur `payment.create` link hota hai (180 bytes se truncate). Scan karne par payment screen khul sakta hai.

## 9. Demo Script (5 minute)

1. **Settings → Country** select karein (jaise India → FY `01-04`, ya Saudi → `01-01`). Sidebar me FY badge verify karein.
2. **Sales Order → New**: customer `CN-1001 / Test Customer`, 1 line `10 × 100`, tax 15% = total `1150`. Save → status **`Pending`**, abhi invoice nahi.
3. Order detail me **Confirm & Generate Invoice** dabayein → status **`Confirmed`**, invoice `INV-...` + QR generate, invoice status **`Unpaid`**, Sales voucher posting.
4. Invoice se **Collect Payment**:
   - `UPI` select → UTR `UTR4242424242`, gateway `Success`, amount `1150` → Save → payment `Completed`, invoice **`Paid`**, receipt voucher **Dr 1020 / Cr 1100**.
   - Ya `Card` + `transaction_id` + gateway `Pending` → payment `Pending`, invoice abhi `Unpaid`, voucher nahi; payment list se **Complete** dabayein → invoice `Paid` + voucher **Dr 1030 / Cr 1100**.
   - Ya `Cash` sirf amount `500` → invoice **`Partial`**, balance `650`; phir `Book / Khata` `650` → payment `Pending`, pending balance `650` dikhta hai.
5. **Accounting → Vouchers / Ledger / Cash Book / Day Book**: contra account (`Cash`/`UPI`/`Card`) aur `Accounts Receivable` entries verify karein.
6. **Accounting → Customer Balances**: `Test Customer` → Billed `1150`, Collected `500`, Pending `650`; **Date-wise Hisab** me dono din ke amounts aur running balance dekhein.
7. **Invoice print (A4/Thermal)**: QR + Payment Status + Collected/Balance Due line verify karein.
