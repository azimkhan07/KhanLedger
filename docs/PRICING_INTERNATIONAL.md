# KhanLedger — International Pricing, Maintenance & Go-to-Market Plan

> Demo/data-flow reference: `docs/ACCOUNTING_FLOW.md`. India alag rate card: `docs/PRICING_INDIA.md`.

## 1. Product Readiness for Overseas Demo

| Capability | Status |
|---|---|
| Sales Order `Pending` (default) → `Confirmed` → QR Invoice | Ready |
| Dynamic invoice status (`Unpaid`/`Partial`/`Paid`), no manual Complete | Ready |
| UPI → UTR, Card → Transaction ID, Cash/COD → amount only | Ready |
| Gateway status driven payment + manual COD status | Ready via `gateway_status` + Complete action; **live Stripe/PayPal/Cashfree API & webhooks = paid add-on** |
| `Book / Khata`, `Monthly` credit payment modes | Ready (Pending, no voucher/settlement) |
| Completed payment auto-settles invoice + Receipt voucher with method-based contra account | Ready |
| Country-wise financial year defaults (`IN 01-04`, `PK 01-07`, `GB 06-04`, `SA/AE/US/OTHER 01-01`) | Ready |
| Customer Balances + date-wise statement | Ready |
| Ledger, Day Book, Trial Balance, P&L, Balance Sheet, Party Ledger, Cash Book, Tax Report | Ready |
| QR on invoice + A4/Thermal print | Ready (invoice/payment-link payload); **`upi://pay` / ZATCA QR = paid add-on** |

**Verdict:** Ready for international **demo, pilot and sandbox** immediately after `php artisan migrate` on a hosted MySQL server. Country-specific statutory compliance and gateway integrations are scoped per client as paid development.

## 2. International Pricing (USD, One-time License + Implementation)

| Plan | Target Client | One-time Fee (USD) | Scope |
|---|---|---|---|
| **Starter** | Small trader / single-entity SME | **$599 – $899** | 3 users, 1 country, Orders → QR Invoice → Payments → Ledger + Customer Balances |
| **Growth** (Recommended) | Distributor / exporter / multi-currency SME | **$1,499 – $2,499** | 10 users, multi-country FY/tax config, inventory + returns, full accounting suite, 2 onboarding sessions |
| **Enterprise** | Multi-branch / multi-entity / API & compliance | **$4,000+** | Unlimited users, branches, live gateway API, e-invoicing (ZATCA / PEPPOL / IRN), ERP/accounting sync, custom reports, SLA |

> Subscription alternative: Starter **$29/mo**, Growth **$79/mo**, Enterprise **$199/mo** (annual billing), includes hosting + upgrades + bug fixes.
> Indicative conversions: £450–£1,900 / €500–€2,200 / SAR 2,200–9,000 / AED 2,200–9,000.

## 3. Maintenance & New Development Policy (International)

- **Year 1:** Bug fixes **FREE** for the delivered scope. Any new feature or client-specific change is **chargeable**.
- **Annual Maintenance (from Year 2):**
  - Starter: **$150 / year**
  - Growth: **$400 / year**
  - Enterprise: **$1,000 – $1,500 / year** (with response SLA)
  - Covers: bug fixes, Laravel/PHP security patches, minor UI fixes, quarterly health check. **Does not include new features.**
- **New Development:** **$35 – $60 / hour** or fixed quote:
  - Stripe / PayPal / PayTabs / Tap / Cashfree gateway + webhook: **$400 – $900**
  - Country e-invoicing pack (ZATCA Phase 2 / PEPPOL / GST IRN): **$800 – $2,500+**
  - QuickBooks / Xero / Tally / Odoo sync: **$700 – $2,000**
  - WhatsApp / SMS / Email notification provider: **$250 – $500**
  - Extra country FY + tax/bank label pack: **$200 – $300**
- **Client bears:** cloud hosting, domain/SSL, gateway transaction fees, local tax filing/CA fees.
- **Terms:** 50% upfront, 50% on demo/UAT sign-off; AMC billed annually in advance.

## 4. International Marketing & Customer Engagement

**Positioning (one line):** *"Order-to-Cash + Country-Wise Ledger in one lightweight system — without the cost of a full ERP."*
Avoid competing as "another accounting tool"; sell the **Sales Order → QR Invoice → Payment Collection → Reconciled Ledger** chain with country fiscal-year accuracy.

**Target segments:** SMEs and distributors in GCC (SA/AE), UK, US, Pakistan, Australia, and South-East Asia who run multi-country invoicing and manual payment reconciliation.

**Channels:**
1. **Accountant / Bookkeeper partners (highest conversion):** CPA/chartered accountant firms and bookkeeping agencies — offer a partner demo + 10% referral commission or 1 free AMC year per client.
2. **LinkedIn + Loom:** 60–90 second Loom demo (Pending → Confirm → QR → UPI/Card → Customer Balance), targeted posts 2–3x/week: *"How to reconcile card/UPI settlements into your ledger automatically"*, *"FY 2026-27 defaults for IN / PK / GB / SA"*.
3. **Marketplaces & directories:** Upwork, Clutch, Fiverr Pro listings for *"Laravel invoicing & accounting customization / multi-country billing"*; software directories (Capterra, G2, SoftwareAdvice) once live.
4. **Localized landing pages & SEO:** one page per region with its own FY + tax labels — *"VAT + ZATCA-ready invoicing Saudi Arabia"*, *"MTD-ready invoice & payment ledger UK"*, *"Sales-tax aware order-to-cash US"*.
5. **Cold outreach to exporters/importers:** short email with a personalized 90-sec demo using their country's FY badge and currency, CTA = free 15-min "Order-to-Cash review".

**Engagement funnel:**
```
Lead → 15-min discovery (country, FY, payment methods, chart of accounts)
     → 10-min tailored demo (their country + their sample numbers)
     → 7-day hosted sandbox with sample data
     → Proposal (3 tiers + 1-year free bug fixes + new-dev rate card + written scope)
     → 50% deposit → Setup + 2 training calls → Go-live
     → Monthly check-in → Year-2 AMC renewal / referral ask
```

**Trust assets:** 39 automated tests passing, `docs/ACCOUNTING_FLOW.md` data-flow documentation, sandbox link, recorded demo, clear written scope + 1-year bug-free guarantee.

**Demo script:** `docs/ACCOUNTING_FLOW.md` section 9. For overseas prospects start with Step 1 switching country (show `FY 2026-27` for IN/PK/GB vs calendar FY for SA/US), then UPI/Card gateway pending→Complete, then Customer Balances date-wise hisab.
