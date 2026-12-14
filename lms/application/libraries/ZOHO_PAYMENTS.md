# Zoho Payments — implementation notes

This doc is the source of truth for the storefront's Zoho Pay (hosted-checkout)
integration. It mirrors the official Zoho Payments docs current as of
2026-05-11 and is what `Zoho_payments.php` actually implements.

References:
- Hosted Payment Page flow: <https://www.zoho.com/in/payments/developerdocs/web-integration/hosted-payment-page/>
- Payment Session API: <https://www.zoho.com/in/payments/api/v1/payment-session/>
- OAuth: <https://www.zoho.com/in/payments/api/v1/oauth/>
- Signature verification: <https://www.zoho.com/in/payments/developerdocs/signature-verification/>
- Webhooks: <https://www.zoho.com/in/payments/developerdocs/webhooks/configure/>

## Region matrix

| Region | Accounts domain                | Payments host                  | Hosted page root                                |
|--------|--------------------------------|--------------------------------|-------------------------------------------------|
| India  | `https://accounts.zoho.in`     | `https://payments.zoho.in`     | `https://payments.zoho.in/hostedpages/{key}`    |
| US     | `https://accounts.zoho.com`    | `https://payments.zoho.com`    | `https://payments.zoho.com/hostedpages/{key}`   |
| EU     | `https://accounts.zoho.eu`     | `https://payments.zoho.eu`     | `https://payments.zoho.eu/hostedpages/{key}`    |

Both domains MUST belong to the same region — Zoho rejects cross-region tokens.

## OAuth — getting the refresh token

A refresh token is **permanent** unless explicitly revoked, and a Zoho user can
hold a maximum of **20** of them at any time. The 21st silently revokes the
oldest.

### Step 1 — Self Client

1. Open `https://api-console.<region>/` (e.g. `api-console.zoho.in`).
2. Click **Add Client → Self Client → Create Now**.
3. Copy the **Client ID** and **Client Secret** into the admin panel
   (Admin → Zoho Payments) and click **Save changes**.

### Step 2 — Authorisation code (3-min validity)

1. In the same Self Client, open the **Generate Code** tab.
2. Scope (paste exactly):
   ```
   ZohoPay.payments.CREATE,ZohoPay.payments.READ,ZohoPay.refunds.CREATE,ZohoPay.refunds.READ
   ```
3. Time duration: **10 minutes** (we exchange immediately, but the buffer is
   useful if the admin pastes slowly).
4. Description: any short string (e.g. `nexedu storefront`).
5. Click **CREATE** → copy the long code that appears.

### Step 3 — Exchange the code (we do this for you)

The admin UI has a yellow **Generate refresh token** card. Paste the code there
and click **Exchange code**. Under the hood the controller posts to:

```
POST {accounts_domain}/oauth/v2/token
Content-Type: application/x-www-form-urlencoded

code={code}&client_id={cid}&client_secret={secret}&grant_type=authorization_code
```

Zoho replies with:

```json
{
  "access_token":  "1000.xxxx....",
  "refresh_token": "1000.yyyy....",
  "expires_in":    3600,
  "api_domain":    "https://www.zohoapis.in",
  "token_type":    "Bearer"
}
```

We persist `refresh_token`, `access_token` and `expires_at` into
`general_settings` (keys `zoho_refresh_token`, `zoho_access_token`,
`zoho_access_token_expires_at`).

### Step 4 — Refresh on demand (automatic)

Access tokens expire in 60 minutes. `Zoho_payments::ensure_access_token()`
checks the cache and POSTs to the same `/oauth/v2/token` endpoint with
`grant_type=refresh_token` whenever the cached token is missing or has < 60s of
life left.

### Common errors

| Error                       | Cause                                                         |
|-----------------------------|---------------------------------------------------------------|
| `invalid_code`              | Code older than 3 min — generate a fresh one.                 |
| `invalid_client`            | Wrong Client ID / Secret, or region mismatch.                 |
| `invalid grant`             | Refresh token revoked — regenerate.                           |
| `Zoho returned non-JSON`    | Hostinger PHP can't reach Zoho. Whitelist `*.zoho.in`.        |

## Payment Session API

```
POST {payments_host}/api/v1/paymentsessions?account_id={merchant_id}
Authorization: Zoho-oauthtoken {access_token}
Content-Type: application/json

{
  "amount": "499.00",
  "currency": "INR",
  "description": "Order NEX-2026-12345",
  "invoice_number": "NEX-2026-12345",
  "reference_number": "NEX-2026-12345",
  "max_retry_count": 3,
  "meta_data": [
    { "key": "order_no", "value": "NEX-2026-12345" }
  ],
  "configurations": {
    "hosted_page_parameters": {
      "success_url": "https://www.example.com/return?o=NEX-2026-12345",
      "failure_url": "https://www.example.com/cancel?o=NEX-2026-12345",
      "description": "Order NEX-2026-12345",
      "name":  "Buyer Name",
      "email": "buyer@example.com",
      "phone": "9876543210",
      "phone_country_code": "IN",
      "udf1":  "NEX-2026-12345"
    }
  }
}
```

Zoho responds with:

```json
{
  "code": 0,
  "message": "success",
  "payments_session": {
    "payments_session_id": "9324000001068001",
    "access_key": "8VMvUrsh2WdUpkwGaiM4SAfPrP-RgbD3s2OFZ-Y0Uw",
    "amount": "499.00",
    "currency": "INR",
    "expiry_time": 1774940446
  }
}
```

The buyer is then redirected to:

```
{payments_host}/hostedpages/{access_key}
```

Sessions expire after 15 minutes and allow up to 5 attempts (we set 3).

### Required vs optional fields

| Field                                                | Required? | Notes                                |
|------------------------------------------------------|-----------|--------------------------------------|
| `amount`, `currency`, `description`                  | Yes       | `description` ≤ 500 chars            |
| `configurations.hosted_page_parameters.success_url`  | Yes       | HTTPS                                |
| `configurations.hosted_page_parameters.failure_url`  | Yes       | HTTPS                                |
| `configurations.hosted_page_parameters.description`  | Yes       | Shown to buyer                       |
| `meta_data`                                          | No (≤5)   | No PII                               |
| `invoice_number` / `reference_number`                | No        | ≤ 50 chars                           |
| `max_retry_count`                                    | No        | 1..5, default 1 for hosted pages     |

## Return-URL signature (verify on every redirect)

Zoho appends `signature` to the success/failure URL. To verify, build the
message string with **`.` (dot)** as the separator, in this exact order, using
empty strings for absent fields:

```
payments_session_id.payment_session_status.payment_id.payment_status.amount.mandate_id.udf1.udf2.udf3.udf4.udf5
```

Then `hmac_sha256(message, signing_key)` should equal the lowercase `signature`
parameter.

The signing key lives at **Zoho Payments → Settings → Developer Space →
Signing Key**. Save it in the admin under "Return-URL signing key"
(`zoho_signing_key`).

`Zoho_payments::verify_return_signature()` does this for you.

## Webhook signature

Zoho sends `X-Zoho-Webhook-Signature` containing the HMAC-SHA256 of the raw
POST body, keyed with the **webhook signing secret** (Settings → Developer
Space → Webhooks). Always verify before trusting the payload.

The endpoint we expose is:

```
POST https://{lms_host}/api/v1/zoho/webhook
```

`Zoho_payments::verify_webhook($raw_body, $headers)` computes
`hash_hmac('sha256', $body, $secret)` and compares it via `hash_equals` to the
header value.

Configure the webhook in the Zoho dashboard for at least these events:

- `payment.success`
- `payment.captured`
- `payment.failed`
- `payment_session.completed`

## Confirm endpoint (return-URL safety net)

```
GET /api/v1/zoho/confirm?o=<order_no>&payments_session_id=...&payment_id=...&payment_session_status=succeeded&signature=...
```

Implementation: `application/controllers/api/v1/Zoho.php::confirm()`.

The storefront `/return` page calls this immediately after the buyer lands so
the order is reconciled even if webhooks lag. It re-verifies the signature and
runs `Order_model::mark_paid` + `apply_post_payment` exactly the same way the
webhook handler does. Both paths are idempotent — `mark_paid` no-ops on
already-paid orders.

## Settings keys (general_settings)

| Key                                | Purpose                                            |
|------------------------------------|----------------------------------------------------|
| `storefront_payment_gateway`       | `zoho` to make Zoho the active checkout gateway.   |
| `zoho_client_id`                   | OAuth client ID (Self Client).                     |
| `zoho_client_secret`               | OAuth client secret.                               |
| `zoho_refresh_token`               | Permanent refresh token.                           |
| `zoho_account_id`                  | Merchant account ID (Settings → API).              |
| `zoho_accounts_domain`             | `https://accounts.zoho.{in,com,eu}`.               |
| `zoho_api_domain` / `..._host`     | `https://payments.zoho.{in,com,eu}`.               |
| `zoho_payments_webhook_secret`     | Secret used to sign webhook bodies.                |
| `zoho_signing_key`                 | Signing key used for return-URL HMAC.              |
| `zoho_access_token`                | (Cached) — auto-managed.                           |
| `zoho_access_token_expires_at`     | (Cached) — auto-managed.                           |
