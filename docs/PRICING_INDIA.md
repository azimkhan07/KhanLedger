# KhanLedger — India Pricing, Maintenance & Marketing Plan

> Product scope aur demo flow ke liye pehle `docs/ACCOUNTING_FLOW.md` dekhein.

## 1. Kya ready hai (India demo ke liye)

| Client ne maanga tha | Status |
|---|---|
| Sales Order `Pending` default → `Confirmed` par QR invoice | Ready |
| Invoice me manual `Complete` nahi, status dynamic (`Unpaid`/`Partial`/`Paid`) | Ready |
| UPI → UTR, Card → Transaction ID, Cash/COD → sirf amount | Ready |
| Gateway status use hona + COD manual select | Ready (`gateway_status` field + Complete button); **live gateway API/webhook client-specific add-on** |
| `Book / Khata`, `Monthly` payment modes | Ready (Pending, no voucher, no settlement) |
| Completed payment → invoice auto-settle + Receipt voucher with dynamic contra account | Ready |
| Country-wise financial year (`IN` = 1 Apr – 31 Mar), FY badge + report ranges | Ready |
| Customer-wise Total Billed / Collected / Pending + date-wise hisab | Ready |
| Ledger, Day Book, Trial Balance, P&L, Balance Sheet, Party Ledger, Cash Book, Tax Report | Ready |
| QR code on invoice detail + A4/Thermal prints | Ready (invoice + payment-link payload); **UPI `upi://pay` deep-link client-specific add-on** |

**Verdict:** Demo / sandbox / pilot client ke liye abhi launch kar sakte hain. Production me `php artisan migrate` + hosting setup chahiye (local MySQL abhi down hai). Baaki jo bhi custom changes honge (gateway API, UPI deep link, GST IRN, Tally sync, extra roles), wo **per-client paid development** me rahenge.

## 2. India Selling Price (One-time License + Implementation)

| Plan | Target Customer | One-time Fee (INR) | Users / Scope |
|---|---|---|---|
| **Starter** | Chhote trader / retailer / 1 company | **₹25,000** | 3 users, 1 country (`IN`), Sales→Invoice→Payment→Accounting, QR, Customer Balances |
| **Growth** (Recommended) | Distributor / exporter / wholesale | **₹65,000** | 10 users, multi-country config, inventory + returns, full accounting reports, custom COA, 2 training sessions |
| **Business / Enterprise** | Multi-branch / multi-company / API needs | **₹1,50,000+** | Unlimited users, branches, live payment gateway, GST/e-invoice IRN, Tally/ERP sync, custom reports, SLA |

> SaaS option (agar subscription model chahie): Starter **₹999/mo**, Growth **₹2,499/mo**, Enterprise **₹5,999/mo** (billed yearly). Isme hosting + upgrades + bug fixes shamil.

## 3. Maintenance & New Development Policy (India)

- **Year 1:** Bug fix **FREE** (jo bhi implemented scope me bug aaye, fix karenge). New feature / new requirement **chargeable**.
- **Year 2 se Annual Maintenance (AMC):**
  - Starter: **₹6,000 / year**
  - Growth: **₹15,000 / year**
  - Enterprise: **₹35,000 / year** (response SLA ke saath)
  - AMC me: bug fixes, Laravel/PHP security patches, minor UI fixes, quarterly health check. **New development nahi.**
- **New Development charges:**
  - Per-hour: **₹1,500 – ₹2,500 / hr**
  - Ya fixed quote per feature, jaise: Live Razorpay/Cashfree webhook `₹15,000–₹25,000`, UPI `upi://pay` QR `₹8,000`, GST IRN/e-invoice `₹25,000+`, Tally export `₹20,000+`, WhatsApp/SMS alerts `₹10,000`, extra country FY/tax pack `₹7,500`.
- **Client se alag:** Server/domain/SSL, payment gateway transaction fees, CA/statutory filing, data entry — ye client khud bear karega.
- **Payment terms:** 50% advance, 50% delivery/demo approval par; AMC advance yearly.

## 4. India Marketing & Customer Engagement (kaise engage karein)

**Positioning (ek line):** *"Order se Payment tak + Country-wise Ledger — ek hi system, CA-approved hisaab."* Accounting software crowded hai; isko **Order-to-Cash + Payment + Ledger** ke naam se sell karein.

**Target customer:** Distributors, wholesalers, exporters, manufacturing SMEs, construction/trading firms jo order→invoice→payment→khata Excel/registry me rakhte hain.

**Channels (India):**
1. **CA / Accountant channel partners** (sabse strong): local CAs ko 10–15 min demo dein, unke clients ko recommend karne par **₹5,000 referral** ya free AMC month. CA ka "hisab sahi hai" word sabse zyada convert karta hai.
2. **WhatsApp Business + 90-sec demo video**: pending→confirm→QR→UPI UTR→Customer Balance ka screen-record, PDF brochure ke saath bhejein.
3. **LinkedIn India**: "GST billing + payment collection + ledger for distributors" posts, 2–3 posts/week, DMS to SME owners.
4. **Local SEO / listings**: IndiaMart, Justdial, Google Business Profile — keywords: *"billing aur payment tracking software for distributors"*, *"multi-country invoice ledger software"*.
5. **Trade associations / industry bodies**: local chamber of commerce, exporter association me 10-min demo camp.

**Engagement funnel:**
```
Lead → 15-min discovery (country, FY, payment modes, khata flow)
     → 10-min personalized demo (client ke apne numbers se 1 sample invoice)
     → 7-day sandbox / trial (sample data pre-loaded)
     → Proposal (3 tiers + 1-year free bug fix + clear new-dev rate card)
     → 50% advance → Setup + 2 training sessions → Go-live
     → Monthly check-in → Year-2 AMC renewal
```

**Trust builders:** 39 automated tests passing, `docs/ACCOUNTING_FLOW.md` data-flow doc, live demo link, "Year 1 bug-free guarantee", written scope doc (scope creep rokne ke liye).

**Demo script:** `docs/ACCOUNTING_FLOW.md` section 9 ka 5-minute script follow karein — India me Step 1 me `IN` select karke `FY 2026-27` badge dikhayein, Step 4 me UPI UTR + Cash Partial + Book/Khata dikhayein.
