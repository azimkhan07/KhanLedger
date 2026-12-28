# KhanLedger — Marketing Plan (Weekly 2–3 Customers + Portfolio & Ads)

> All-in-one reference: product flow `docs/ACCOUNTING_FLOW.md`, India rates `docs/PRICING_INDIA.md`, overseas rates `docs/PRICING_INTERNATIONAL.md`.

## 0. Fresh Start (Demo Store Ready)

Database abhi **clean** hai: `DatabaseSeeder` me koi seeded admin/user/notification/demo data nahi. Fresh install par:
1. `.env` me MySQL + `SUPER_ADMIN_RECOVERY_TOKEN` set karein.
2. `php artisan migrate` chalayein (sirf config data: countries, COA, languages aaega; koi customer/invoice/order nahi).
3. `/super-admin/register?token=<TOKEN>` se **super admin khud create** karein (sirf pehli baar, uske baad link band ho jata hai).
4. Super admin → Shop Owner create → demo store ready. 5-min demo script: `docs/ACCOUNTING_FLOW.md` section 9.

## 1. Kin Log Ko Sell Karein (Target Customers)

| Segment | Kaun | Pain point (jo hum solve karte hain) | Plan / Ticket |
|---|---|---|---|
| **Distributors & Wholesalers** (India #1) | FMCG, electrical, hardware, pharma, auto-parts distributors | Order→Invoice→UPI/RTGS payment→khata Excel/register me alag-alag; customer-wise pending hisab din me nahi milta | Growth ₹65,000 |
| **Exporters / Trading firms** | Multi-country buyers, USD/SAR/AED invoicing | Alag country ka FY/tax/bank label aur payment reconciliation ka jhanjhat | Growth / Enterprise ₹65k–₹1.5L |
| **Manufacturing SMEs** | Small factories, job-work units | Sales order confirm→invoice→payment aur accounting alag tools me double entry | Growth ₹65,000 |
| **Retail / Shop chains** | Multi-branch traders | Cash/UPI/Card din ka hisab aur contra settlement ledger me nahi aa pata | Starter ₹25,000 |
| **CA / Bookkeeper firms** (channel + client dono) | Chartered accountants, tax consultants | Client ka order-to-cash data clean chahe to unka audit/GST WORK easy ho | Partner referral (₹5,000 / 10% commission) |
| **GCC / UK / US / PK SMEs** (overseas) | Saudi/UAE traders, UK/US importers, Pakistani distributors | ZATCA/VAT/MTD/sales-tax ke saath apne country ka FY aur payment ledger ek hi jagah | $1,499–$4,000+ |
| **Service / Project firms** | Contractors, agencies, equipment rental | COD/Book-Khata/Monthly payment modes aur date-wise customer statement | Starter / Growth |

**Sabse jaldi close hone wala segment:** Distributor/wholesaler jiska **UPI + Cash + Khata** mix hai aur jo roz customer-wise "kitna pending hai?" puchta hai.

## 2. Kyo Humara Software Bikega (USP — dusro se alag)

1. **Order-to-Cash ek hi line me**: `Pending → Confirmed → QR Invoice → UPI/Card/Cash Payment → auto Receipt Voucher → Ledger`. Zero double entry.
2. **Country-wise Financial Year core me**: India Apr–Mar, Pakistan Jul–Jun, UK 6 Apr–5 Apr, Saudi/US Jan–Dec → har report ka default range + sidebar badge automatic.
3. **Payment audit trail ledger me**: UTR / Txn ID / gateway status payment me + voucher narration me; contra account method ke hisab se (`Cash / Bank / UPI / Card / Gateway Clearing`) → bank reconciliation seedhi.
4. **Sachcha credit/gateway hisaab**: `Book / Khata`, `Monthly`, gateway `Pending` par invoice open + **koi voucher nahi**; sirf `Completed` par settle.
5. **Customer Balances + date-wise hisab**: Billed / Collected / Pending + din-wise running balance; pending khata collected me count nahi.
6. **QR har invoice + A4/Thermal print** par payment link ke saath.
7. **Lightweight + 1-year bug-free guarantee** + transparent new-dev rate card (heavy ERP ka cost nahi).

## 3. Weekly 2–3 Customer Ka Aasan System (Repeatable)

**Daily 45–60 min ka kaam, har hafte 2–3 close.**

| Din | Kya karna hai | Target |
|---|---|---|
| **Mon** | 10 local CAs + 10 distributors/wholesalers ko 60-sec WhatsApp demo video + 2-line message bhejein | 20 outreach |
| **Tue** | 3 discovery calls (15 min each): country, FY, payment modes, khata flow poochhein | 3 calls |
| **Wed** | Unhi 3 ko **apne numbers se** 10-min live demo (1 sample order → QR invoice → UPI UTR → Customer Balance) | 3 demos |
| **Thu** | 7-day hosted sandbox (sample data) + 3-tier proposal + 1-year free bug-fix line | 2–3 proposals |
| **Fri** | Follow-up, 50% advance collect, aur har client se 2 referrals mangein | 1–2 close + referrals |

**WhatsApp / Cold message template (copy-paste):**
> Namaste [Name] ji, main KhanLedger ka [Aapka Naam] hoon. Distributors ke liye ek hi software: **Sales Order Pending → Confirm → QR Invoice → UPI/Card/Cash Payment → automatic Ledger + Customer-wise Pending Hisab**. Country ka Financial Year bhi apne hisab se (India Apr–Mar / Saudi Jan–Dec). 60-sec demo: [LINK]. Agar 15-min call suit kare to aapke apne 1 invoice se chala ke dikha dunga. **Year-1 bug-fix free.**

**Math:** 20 outreach/week → ~4–6 replies → 3 demos → 1–2 direct close + CA referral se 1 extra = **2–3 customer/week**. 4 hafte me ~8–12 paying clients.

** Discovery call ke 3 sawal:** (1) Order se invoice tak abhi kaun kaun si file/app use karte hain? (2) UPI/Card/Cash/Khata ka ratio kya hai? (3) Customer-wise pending hisab kitni der me nikalta hai? — inhi jawabon se demo personalized hota hai.

## 4. "KhanLedger Book / Portfolio + Pricing Cards + Gateway" Plan — Kaisa Hai?

**Verdict: Haan, bilkul kar sakte hain — par 2 phase me. Abhi Phase 1 launch karein, gateway Phase 2 me.**

Kyoon:
- Ads aur WhatsApp traffic ko **abhi** ek public page chahiye jahan pricing cards, features, demo video aur **contact/WhatsApp lead form** ho. Ye bina gateway ke chal jata hai aur aaj se leads dega.
- Live payment gateway (Razorpay/Stripe) abhi integrated nahi hai (client-specific paid add-on hai). Uske bina "Buy Now" button dikhana aur uspe ad chalana trust break karega.
- Jobber-style "direct online checkout" tabhi mature hoga jab automated onboarding + gateway webhook + receipt/invoice generation ready ho.

### Phase 1 (Abhi — 3–5 din me launch kar sakte hain)
Public portfolio/landing page (login ke bahar, `/` ya `/portfolio`):
1. **Hero:** "Order se Payment tak + Country-wise Ledger — ek hi system" + 60-sec demo button + WhatsApp CTA.
2. **Flow visual:** `Pending → Confirmed + QR → UPI/Card/Cash → Auto Voucher → Customer Balances` (screenshots).
3. **Feature/Portfolio cards:** QR invoice, UTR/Txn ID audit trail, Country FY badge, Customer date-wise hisab, A4/Thermal print, Accounting reports.
4. **Pricing cards:** India `₹25k / ₹65k / ₹1.5L+` aur International `$599–899 / $1,499–2,499 / $4,000+`; **Year-1 bug-fix free** badge + "New dev on request".
5. **Contact / Lead form:** Name, Phone/WhatsApp, Business type, Country, Message → save to DB + WhatsApp/email notification + "Book 15-min Demo" CTA.
6. **Trust strip:** 39 automated tests, data-flow docs, 1-year bug-free guarantee, demo video.
7. **Meta Pixel + Google Tag + conversion event** (`Lead` / `DemoBooked`) already se setup.

### Phase 2 (Gateway checkout — baad me, paid add-on)
- Razorpay (India) / Stripe (overseas) se plan checkout: payment → auto invoice + super-admin/shop-owner onboarding email.
- Isme ~₹15k–₹25k / $400–$900 development + gateway KYC/domain verification lagta hai.
- Tab tak **"Request Demo / Get Quote"** CTA se leads bhejein, manually proposal + 50% advance collect karein — faster aur zyada convert karta hai.

## 5. Meta & Google Ads — Haan, is page par chal sakte hain

Landing/portfolio page bante hi ads possible hain (Public page + Pixel + Lead form hona zaroori hai):

| Platform | Setup | Budget (India start) | Target |
|---|---|---|---|
| **Meta (FB/IG)** | Lead form ad ya WhatsApp click-to-chat + 60-sec demo reel | ₹300–₹500/day | 25–45 saal, business owners, "distributor/wholesaler/export" interests, city + 25 km |
| **Google Search** | High-intent keywords only | ₹200–₹400/day | *"billing software for distributors"*, *"GST invoice payment ledger software"*, *"order to cash software India"* |
| **Google / Meta (Overseas)** | Localized page (SA VAT / UK MTD / US sales tax) | $10–$20/day | Country-targeted CPA/bookkeeper + SME owner keywords |

**Tracking:** Meta Pixel `PageView + Lead`, Google Tag `conversion = DemoBooked`, aur har lead ka source (`meta` / `google` / `whatsapp` / `referral`) contact form me save. Target: ₹10k–₹18k/month ad spend → 15–25 leads → 3–5 demos → 2–3 close.

**Rule:** Pehle 2 hafte organic WhatsApp + CA outreach se demo/close validate karein, phir ads budget badhayein — ads tabhi pay karte hain jab pipeline already convert raha ho.

## 6. Quick Checklist (Aaj se kya karein)

- [ ] Fresh DB migrate + `/super-admin/register?token=...` se super admin banayein.
- [ ] Demo store me 1 sample order→invoice→UPI payment→Customer Balance chalayein aur 60-sec video record karein.
- [ ] Phase 1 portfolio/landing page (pricing cards + contact form + Pixel) banwayein.
- [ ] Mon se 20 WhatsApp/day + 3 demos/week + 7-day sandbox chalayein.
- [ ] 2 hafte baad Meta/Google ads on karein; gateway checkout Phase 2 me add karein.
