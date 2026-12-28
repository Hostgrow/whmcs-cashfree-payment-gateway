# Cashfree Payment Gateway for WHMCS

**A WHMCS payment gateway module to accept UPI, cards, netbanking and wallets on WHMCS invoices through Cashfree Payments (PG API `2023-08-01`). Built by HOSTGROW.**

![WHMCS](https://img.shields.io/badge/WHMCS-8.x-1f6feb)
![PHP](https://img.shields.io/badge/PHP-7.4%2B-777bb4)
![Version](https://img.shields.io/badge/version-1.0.0-16a34a)
![Currency](https://img.shields.io/badge/currency-INR-f59e0b)

Upload the files, activate **Cashfree** in WHMCS, paste your Cashfree credentials, and your clients can pay invoices with Cashfree. You don't need to edit any code.

> **Download:** get `whmcs-cashfree-payment-gateway-v1.0.0.zip` from the **Releases** page of this repository, extract it in your WHMCS root folder, then follow Installation below. The module is free (MIT); you only need your own Cashfree merchant account.
>
> **More free WHMCS payment gateways by HOSTGROW:** [Razorpay](https://github.com/Hostgrow/whmcs-razorpay-payment-gateway), [PhonePe](https://github.com/Hostgrow/whmcs-phonepe-payment-gateway), [PayU](https://github.com/Hostgrow/whmcs-payu-payment-gateway), [Instamojo](https://github.com/Hostgrow/whmcs-instamojo-payment-gateway), [Stripe](https://github.com/Hostgrow/whmcs-stripe-payment-gateway), [PayPal](https://github.com/Hostgrow/whmcs-paypal-payment-gateway), [Paytm](https://github.com/Hostgrow/whmcs-paytm-payment-gateway), [CCAvenue](https://github.com/Hostgrow/whmcs-ccavenue-payment-gateway). Also see [WABA by Hostgrow for WHMCS](https://github.com/Hostgrow/hostgrowwaba-whmcs) and [HOSTGROW SMS for WHMCS](https://github.com/Hostgrow/hostgrowsms-whmcs).

---

## Contents

1. [Features](#features)
2. [How it works](#how-it-works)
3. [Requirements](#requirements)
4. [Installation](#installation)
5. [Configuration](#configuration)
6. [Getting your Cashfree credentials](#getting-your-cashfree-credentials)
7. [Currency](#currency)
8. [Test payment](#test-payment)
9. [Going live](#going-live)
10. [What the customer sees](#what-the-customer-sees)
11. [How payments are verified](#how-payments-are-verified)
12. [No duplicate payments](#no-duplicate-payments)
13. [Logs](#logs)
14. [Cashfree API used](#cashfree-api-used)
15. [File structure](#file-structure)
16. [Security](#security)
17. [Troubleshooting](#troubleshooting)
18. [Upgrading, deactivating and removing](#upgrading-deactivating-and-removing)
19. [FAQ](#faq)
20. [Changelog](#changelog)
21. [Support](#support)
22. [License](#license)

---

## Features

- **Pay Now button on every invoice.** Clients click **Pay Now (Cashfree)** on the invoice page. Cashfree checkout opens from a secure page of your WHMCS site using the Cashfree JS SDK v3.
- **Amount always comes from WHMCS.** Only the invoice ID leaves the browser. The module reads the balance from WHMCS on the server, so the amount cannot be changed by the customer.
- **Server-side verification.** The payment is confirmed with Cashfree before the invoice is marked paid (see [How payments are verified](#how-payments-are-verified)).
- **Amount and currency check.** If the paid amount does not match the invoice balance, nothing is applied and the log says *Amount Mismatch*.
- **No duplicate payments.** The same transaction is never applied twice, even if the customer refreshes the page.
- **Works with "Convert To For Processing".** Bill clients in any WHMCS currency and charge in the gateway currency.
- **Clear result pages in English.** *Payment Successful*, *Payment Failed* or *Payment Pending*, then an automatic redirect to the client area.
- **Test mode for safe testing**, and separate live credentials.
- **Full logging.** Every result in the Gateway Transaction Log; every API call in the Module Log with secrets masked.
- **Plays well with other gateways.** Each gateway is a separate module and they can all be active together.
- **Shows in Apps & Integrations** with its name, description and developer (from `whmcs.json`).

---

## How it works

```mermaid
sequenceDiagram
    participant C as Customer browser
    participant W as WHMCS
    participant M as Module (pay.php)
    participant G as Cashfree
    participant CB as Module (callback)
    W->>M: POST pay.php (invoice ID only)
    M->>G: POST /pg/orders (amount from the invoice)
    G-->>M: payment_session_id
    M->>C: Page that opens Cashfree checkout
    C->>G: Customer pays
    G->>CB: Customer returns: callback?order_id=INV…
    CB->>G: GET /pg/orders/{id} and /pg/orders/{id}/payments
    CB->>W: addInvoicePayment() → invoice Paid
```

1. The client opens an unpaid invoice whose payment method is **Cashfree** and clicks **Pay Now (Cashfree)**.
2. The browser posts only the **invoice ID** to `pay.php`. The module checks that the invoice is unpaid, uses this payment method and belongs to the signed-in client.
3. The module reads the **balance** from WHMCS, converts it if *Convert To For Processing* is set, and starts the payment with Cashfree.
4. The client pays on Cashfree.
5. Cashfree sends the client back to the module's callback file. The module **verifies the payment with Cashfree** and checks the amount.
6. The module calls WHMCS `addInvoicePayment()`. WHMCS marks the invoice paid and runs its usual steps: service activation, emails and receipts.
7. The client sees a result page and is sent to the client area (`clientarea.php`).

---

## Requirements

| Item | Needed |
|---|---|
| WHMCS | 8.x |
| PHP | 7.4 or newer, with the **cURL**, **OpenSSL** and **JSON** extensions |
| WHMCS System URL | Public **HTTPS** address (System Settings → General Settings → *WHMCS System URL*). All return URLs are built from it. |
| Outgoing HTTPS | WHMCS server → Cashfree API (port 443) |
| Cashfree account | Active merchant account with API credentials |

---

## Installation

1. **Download** the latest release zip from the **Releases** page, or clone this repository.
2. **Upload** the `modules` folder into your WHMCS root folder (where `configuration.php` is). The files go here:

   ```
   <your-whmcs>/modules/gateways/cashfree.php
   <your-whmcs>/modules/gateways/cashfree/
   <your-whmcs>/modules/gateways/callback/cashfree.php
   ```

   If you use the release zip, extract it in the WHMCS root folder. It already contains `modules/gateways/…`. No existing WHMCS file is replaced.

3. In WHMCS admin open **System Settings → Payment Gateways** (WHMCS 7: *Setup → Payments → Payment Gateways*).
4. Open the **All Payment Gateways** tab and click **Cashfree**. It moves to *Manage Existing Gateways*.
5. Fill in the settings (next section) and click **Save Changes**.
6. Make a small test invoice, open it in the client area and pay it (see [Test payment](#test-payment)).

---

## Configuration

Go to **System Settings → Payment Gateways → Manage Existing Gateways → Cashfree**.

| Setting | Required | What to enter |
|---|---|---|
| **Show on Order Form** | No | WHMCS setting. Tick to offer the gateway at checkout. |
| **Display Name** | Yes | The name clients see, e.g. `Cashfree` or `UPI / Cards (Cashfree)`. |
| **App ID (Client ID)** | Yes | Cashfree Merchant Dashboard → **Developers → API Keys**. |
| **Secret Key** | Yes | Shown with the App ID. |
| **Test Mode (Sandbox)** | — | Tick to use `sandbox.cashfree.com`. Untick for `api.cashfree.com`. |
| **Convert To For Processing** | If needed | WHMCS setting. See [Currency](#currency). |

**Test Mode ticked = sandbox, unticked = production.** Sandbox and production keys are different.

---

## Getting your Cashfree credentials

1. Sign in to the Cashfree Merchant Dashboard.
2. Choose **Test** or **Production** environment.
3. Open **Developers → API Keys** and copy the **App ID** and **Secret Key**.

Keep the secret values private. They are stored in the WHMCS gateway settings and are masked in the Module Log.

---

## Currency

**INR only.** If some clients are billed in another currency, set **Convert To For Processing = INR** for this gateway.

How conversion works:

- In the gateway settings, **Convert To For Processing** picks the currency sent to the gateway.
- The module converts the invoice balance with the WHMCS exchange rate (System Settings → Currencies).
- After a verified payment, the **full invoice balance** is applied in the client's own currency.
- If an invoice is not in INR and no conversion is set, the client sees *"This payment method accepts payments in INR only…"* and the reason is written to **Utilities → Logs → Activity Log**.

---

## Test payment

1. Put **Test Mode** on and enter test credentials in the gateway settings.
2. Create a small invoice for a test client (Billing → Create Invoice), with this gateway as the payment method.
3. Log in as the client (or use *Login as Client*), open the invoice and click **Pay Now (Cashfree)**.
4. Use the test cards and test UPI IDs from the Cashfree documentation in sandbox mode.
5. You should see **Payment Successful**, and the invoice should be **Paid**.
6. Check **Billing → Gateway Transaction Log**: there should be a *Success* row.

---

## Going live

- [ ] Test Mode is **off** and **live** credentials are saved
- [ ] WHMCS System URL is your public **https://** address
- [ ] Your WHMCS domain is whitelisted in the Cashfree dashboard (Developers → Whitelisting).
- [ ] Client profiles have a phone number. Cashfree requires one; the module sends the last 10 digits, or `9999999999` if the profile has none.
- [ ] A small real payment works and the invoice is marked paid (refund it afterwards in the gateway dashboard)
- [ ] Module debug logging is switched off again (Utilities → Logs → Module Log)

---

## What the customer sees

| When | What the client sees |
|---|---|
| Invoice page | A **Pay Now (Cashfree)** button. |
| Starting the payment | Cashfree checkout opens from a secure page of your WHMCS site using the Cashfree JS SDK v3. |
| Paid and verified | **Payment Successful** page, then redirect to the client area. |
| Failed, cancelled or amount mismatch | **Payment Failed** page, with a note to contact support if money was debited. |
| Not final yet | **Payment Pending** page. The invoice is updated when the payment is confirmed. |
| Problem before payment starts | **Unable to Start Payment** page with a short reason and a **Back to Client Area** button. Details for the admin go to the Activity Log. |

Result pages redirect after 5 seconds to `{WHMCS System URL}clientarea.php`, for example `https://billing.example.com/clientarea.php`.

---

## How payments are verified

The invoice is marked paid only when every check passes:

1. The return URL is **not trusted**. The module calls the Cashfree **Get Order API** with your keys.
2. `order_status` must be `PAID`. The successful payment's `cf_payment_id` is used as the transaction ID.
3. The **order amount** must equal the invoice balance.

Order IDs look like `INV147T179727609838`: `INV` + WHMCS invoice ID + `T` + time. You can search for them in the gateway dashboard.

---

## No duplicate payments

Before applying a payment, the module checks whether the Cashfree transaction ID is already recorded in WHMCS. If it is, nothing is added. This protects you when the customer refreshes the result page, presses Back, or the gateway calls the callback more than once.

If a payment arrives for an invoice that is already paid (for example the client paid twice in two tabs), it is **not** applied and the log shows *Paid But Invoice Not Unpaid* so you can refund or credit it.

---

## Logs

| Where | What it shows |
|---|---|
| **Billing → Gateway Transaction Log** | Result of every callback (statuses below). |
| **Utilities → Logs → Module Log** | Every Cashfree API request and response. Turn on *Enable Debug Logging* first. Secrets are masked. |
| **Utilities → Logs → Activity Log** | Why a payment could not start (missing keys, wrong currency …). |

Gateway Transaction Log statuses:

| Status | Meaning |
|---|---|
| `Success` | Order paid and applied. |
| `Not Paid: ACTIVE` | The customer returned without paying (order still open). |
| `Not Paid: …` | Any other non-paid order status. |
| `Error: invalid order id` | The return URL did not contain a valid order ID. |
| `Amount Mismatch` | Paid amount or currency differs from the invoice balance. Nothing was applied. |
| `Paid But Invoice Not Unpaid` | Payment received for an invoice that is no longer unpaid. Review and refund or credit. |

---

## Cashfree API used

| Purpose | Method and URL |
|---|---|
| Create order | `POST https://api.cashfree.com/pg/orders` |
| Get order | `GET https://api.cashfree.com/pg/orders/{order_id}` |
| Get payments | `GET https://api.cashfree.com/pg/orders/{order_id}/payments` |
| Sandbox base | `https://sandbox.cashfree.com/pg` |
| JS SDK | `https://sdk.cashfree.com/js/v3/cashfree.js` |

URLs that the module gives to the gateway (you don't need to enter them anywhere unless noted):

| URL | Address |
|---|---|
| Return URL (set automatically) | `https://YOUR-WHMCS/modules/gateways/callback/cashfree.php?order_id=…` |

---

## File structure

```
modules/gateways/
├── cashfree.php                # Settings, "Pay Now" button, gateway helpers
├── cashfree/
│   ├── pay.php             # Starts the payment (amount from the invoice)
│   ├── pg_helper.php       # Shared helper: invoice lookup, currency, apply payment, pages, logging
│   └── whmcs.json          # Module metadata for Apps & Integrations
└── callback/
    └── cashfree.php            # Receives the result from Cashfree, verifies it, marks the invoice paid
```

`pg_helper.php` is the same in every HOSTGROW gateway module, so you can install several of them together.

---

## Security

- **Amount from the server:** the browser sends only the invoice ID. The amount is never read from the browser.
- **Verified with Cashfree:** a return URL or posted status is never trusted on its own.
- **Owner check:** a signed-in client cannot start a payment for another client's invoice.
- **Payment method check:** a payment can start only for invoices that use this gateway.
- **Constant-time comparison** for signatures and hashes (`hash_equals`).
- **Secrets masked** in the Module Log.
- **Output escaping** on every page the module shows.
- **HTTPS** for every API call, with connect and request timeouts.

---

## Troubleshooting

Look at **Billing → Gateway Transaction Log** first, then the **Module Log** with debug logging on.

| Message / symptom | Meaning | Fix |
|---|---|---|
| *Module Not Activated* | The gateway is not activated. | Activate it in Payment Gateways. |
| *This payment method is not selected for this invoice* | The invoice uses another payment method. | Choose this method on the invoice page, or change it on the invoice in admin. |
| *This payment method is not configured yet* | Credentials are missing. | See Activity Log for which field, and fill it in. |
| *Unable to create the Cashfree order: authentication Failed* | Wrong App ID / Secret, or sandbox keys in production (or the other way round). | Match the keys to the Test Mode setting. |
| *Unable to create the Cashfree order: … phone …* | Client phone number invalid. | Fix the phone number on the client profile. |
| Checkout shows a domain error | Domain not whitelisted. | Whitelist your WHMCS domain in Cashfree. |
| *Amount Mismatch* in the log | The invoice changed between the start and the end of the payment, or the exchange rate changed. | Compare amounts in the log and add the payment by hand. |
| Callback returns 403 / 404 | Firewall, ModSecurity or Cloudflare blocks the callback, or the file was not uploaded. | Check `modules/gateways/callback/cashfree.php` exists and is not blocked. |
| Testing on localhost | The gateway cannot reach localhost. | Test on a public HTTPS domain (or a tunnel such as cloudflared). |

---

## Upgrading, deactivating and removing

- **Upgrade:** replace the files in `modules/gateways/` with the new release. Settings are kept.
- **Deactivate:** System Settings → Payment Gateways → Manage Existing Gateways → **Cashfree** → *Deactivate*. WHMCS asks which gateway should take over its invoices.
- **Remove completely:** deactivate, then delete `modules/gateways/cashfree.php`, the `modules/gateways/cashfree/` folder and `modules/gateways/callback/cashfree.php`.

---

## FAQ

**Does it store card or bank details?**  
No. The client pays on Cashfree. WHMCS and this module never see card numbers or bank logins.

**Does it receive Cashfree webhooks?**  
No. Version 1.0 confirms the payment when the customer returns, using the Get Order API.

**Will a client be charged twice if they refresh the page?**  
No. See [No duplicate payments](#no-duplicate-payments).

**Does it support refunds from WHMCS?**  
Not in version 1.0. Refund in the Cashfree dashboard and record it in WHMCS.

**Does it support automatic recurring charges?**  
No. Clients pay each invoice. WHMCS emails a payment link for each new invoice as usual.

---

## Changelog

### 1.0.0
- First public release: Cashfree payments for WHMCS invoices, server-side verification, amount check, duplicate protection, currency conversion, English result pages with redirect to the client area, Gateway / Module / Activity logging, Apps & Integrations metadata.

---

## Support

- Website: [hostgrow.in](https://hostgrow.in/)
- Phone / WhatsApp: +91 79054 45686
- Bugs and feature requests: open an issue in this repository. Include your WHMCS and PHP versions, and the matching row from the Gateway Transaction Log (hide names, emails, phone numbers and keys).

Cashfree account questions (activation, KYC, settlements, whitelisting) are handled by Cashfree support.

---

## License

Released under the [MIT License](LICENSE). You can use, change and share it freely.

Cashfree is a trademark of its owner. This module is not made or endorsed by Cashfree.
