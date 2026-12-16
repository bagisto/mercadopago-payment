<p align="center">
    <img src="https://bagisto.com/wp-content/themes/bagisto/images/logo.png" />
    <h2 align="center">Bagisto Mercado Pago</h2>
</p>

---

## 1. Introduction

Bagisto Mercado Pago adds Mercado Pago payment support to Bagisto checkout.

Features:

- Registers Mercado Pago as a Bagisto payment method.
- Redirects customers to a dedicated Mercado Pago checkout page.
- Renders Mercado Pago Bricks for secure card payment collection.
- Processes card payments through the Mercado Pago PHP SDK.
- Supports sandbox and production credentials from the admin configuration.
- Confirms every payment with Mercado Pago server-side before an order exists.
- Accepts Mercado Pago webhooks, so a payment approved after the customer leaves still becomes an order, with the notification's signature verified.
- Creates and invoices Bagisto orders, and records the Mercado Pago reference as an order transaction.
- Ships a `mercadopago:install` artisan command that publishes assets and reports exactly what still needs configuring.

> **Before going live:** the automated tests mock or stub Mercado Pago, and the maintainers have not verified this
> module against a live Mercado Pago account. Run through [Sandbox Testing](#7-sandbox-testing) with your own
> test credentials before accepting real payments.

## 2. Requirements

- **Bagisto**: v2.5.2
- **PHP**: 8.4 or higher
- A Mercado Pago account in a country where Mercado Pago operates

## 3. Installation

1. Copy the `packages` folder of this repository into your Bagisto project root, so the module sits at `packages/Webkul/MercadoPago`.

2. Add the PSR-4 autoload entry in the root `composer.json`:

    ```json
    "Webkul\\MercadoPago\\": "packages/Webkul/MercadoPago/src"
    ```

3. Register the service provider in `bootstrap/providers.php`:

    ```php
    Webkul\MercadoPago\Providers\MercadoPagoServiceProvider::class,
    ```

4. Add the PSR-4 test namespace in the root `composer.json` under `autoload-dev` (only needed to run this package's tests):

    ```json
    "Webkul\\MercadoPago\\Tests\\": "packages/Webkul/MercadoPago/tests"
    ```

5. Run the following commands from the project root:

    ```sh
    composer require mercadopago/dx-php:^2.6 --with-all-dependencies
    composer dump-autoload
    php artisan mercadopago:install
    ```

## 4. Automated Tests

No Mercado Pago credentials are needed for either suite.

### Pest (Unit + Feature)

From the Bagisto project root:

```sh
vendor/bin/pest --test-directory=packages/Webkul/MercadoPago/tests packages/Webkul/MercadoPago/tests
```

The package binds its own test case in `tests/Pest.php`, so only the `autoload-dev` namespace from the installation steps is required.

### Playwright (End-to-End)

Run against a running, seeded Bagisto store. The base URL comes from `APP_URL`, falling back to `BASE_URL`. The suite uses the shared helpers in Bagisto's own `tests/e2e-pw/helpers`, so the package must be inside a Bagisto project.

```sh
cd packages/Webkul/MercadoPago
npm install
npm run install:browsers
npm run test:e2e
```

The checkout specs stub the Mercado Pago SDK in the browser.

## 5. Credentials

Credentials are issued per Mercado Pago account, and Mercado Pago does not publish shared test keys. Generate them from your own developer dashboard, and never commit them to a repository.

### Generating credentials

1. Create a Mercado Pago account at the regional developer portal matching your country:

    | Country | Portal URL |
    |---|---|
    | Argentina | `https://www.mercadopago.com.ar/developers/panel/app` |
    | Brazil | `https://www.mercadopago.com.br/developers/panel/app` |
    | Mexico | `https://www.mercadopago.com.mx/developers/panel/app` |
    | Chile | `https://www.mercadopago.cl/developers/panel/app` |
    | Colombia | `https://www.mercadopago.com.co/developers/panel/app` |
    | Peru | `https://www.mercadopago.com.pe/developers/panel/app` |
    | Uruguay | `https://www.mercadopago.com.uy/developers/panel/app` |

2. Click **Create application**, name it (e.g. `<Your Store> Production`), choose:
    - Product: **Checkout Bricks**
    - Integration type: **Online payments**

3. Open the application. In the left sidebar, the **Credentials** section lists two tabs:
    - **Test credentials** — keys start with `TEST-…`. Use in sandbox mode.
    - **Production credentials** — keys start with `APP_USR-…`. Use when going live.

4. Each tab exposes:
    - **Public Key** → frontend, used by the Mercado Pago Brick SDK in the browser.
    - **Access Token** → backend, used by this package's server-side SDK wrapper.

### Admin field mapping

Open **Configure → Sales → Payment Methods → Mercado Pago** in the Bagisto admin panel and fill in:

| Mercado Pago dashboard | Bagisto admin field |
|---|---|
| Test Public Key (`TEST-…`) | Test Public Key |
| Test Access Token (`TEST-…`) | Test Access Token |
| Production Public Key (`APP_USR-…`) | Public Key |
| Production Access Token (`APP_USR-…`) | Access Token |
| Webhook secret signature | Webhook Secret (see §6) |

Set **Sandbox Mode = Yes** while validating with test credentials; set it to **No** before going live. Ensure **Active = Yes** so the method shows at checkout.

## 6. Webhook Setup (Strongly Recommended)

A card payment is not always approved while the customer is still on the page. Mercado Pago may return `pending` / `in_process` and approve it moments later, once the customer has gone.

Without a webhook that later approval never reaches the store: the money is taken and no order is ever created. Configure this before going live.

1. In the Mercado Pago dashboard, open **Your integrations → your application → Webhooks**.
2. Set the notification URL to:

    ```
    https://<your-store>/mercadopago/webhook
    ```

3. Subscribe to the **Payments** (`payment`) topic.
4. Copy the **secret signature** the dashboard shows and paste it into the Bagisto admin field **Webhook Secret**.

Notes:

- With a secret set, a notification whose `x-signature` does not verify is rejected with `401`.
- Left empty, unsigned notifications are accepted — the module still re-reads the payment from Mercado Pago before creating anything, so a forged notification cannot invent an order.
- The module also sends `notification_url` with each payment, but **omits it when the store's host is local or private** (`localhost`, a private IP, `.test`, `.local`), because Mercado Pago refuses a payment carrying a URL it cannot reach. A local development store therefore receives no webhooks; that is expected. Use a public tunnel if you need to test delivery locally.

### What the endpoint answers

| Situation | Status | `status` in the body |
|---|---|---|
| Order created from the notification | `200` | `order_created` |
| An order already existed for that cart | `200` | `order_already_exists` |
| Mercado Pago does not report the payment approved | `200` | `payment_not_approved` |
| Approved, but not for this cart or not for its amount | `200` | `payment_not_confirmed` |
| Notification is not about a payment | `200` | `ignored` |
| Signature did not verify | `401` | `unauthorized` |

Anything understood answers `200` so that Mercado Pago stops retrying a notification that is already settled, or that simply is not approved yet.

### Checking it is wired up

```sh
php artisan route:list --path=mercadopago
```

`mercadopago/webhook` should be listed as `POST`. The route deliberately runs without session and CSRF middleware, because Mercado Pago calls it server to server with no cookie — a response to it sets no cookies.

Mercado Pago's dashboard has a **Simulate notification** action on the webhook you configured; the delivery log there is the quickest way to confirm the store is reachable and the signature matches.

## 7. Sandbox Testing

With your test credentials saved in the admin and **Sandbox Mode** on, use the following to test checkout in the browser.

### Test cards (published by Mercado Pago)

Card numbers, CVVs, and expiry dates below are the **public test cards documented by Mercado Pago**. They are not credentials — they only work in combination with a valid sandbox access token.

| Brand | Number | CVV | Expiry |
|---|---|---|---|
| Visa | `4509 9535 6623 3704` | `123` | `11/30` |
| Mastercard | `5031 7557 3453 0604` | `123` | `11/30` |
| Amex | `3711 803032 57522` | `1234` | `11/30` |

### Forcing payment outcomes via cardholder name

| Cardholder name | Sandbox outcome |
|---|---|
| `APRO` | Approved |
| `OTHE` | Rejected (general error) |
| `CONT` | Pending |
| `CALL` | Rejected — call for authorization |
| `FUND` | Rejected — insufficient funds |
| `SECU` | Rejected — invalid security code |
| `EXPI` | Rejected — expired card |
| `FORM` | Rejected — form error |

### Test document numbers

- **CPF** (Brazil): `12345678909`
- **DNI** (Argentina): `12345678`

### Test buyer/seller accounts

For full end-to-end validation (including an actually-captured approved payment), Mercado Pago requires a **test seller account** (holds the app + credentials) and a **test buyer account** (used in the browser to pay). Create both by following the official docs page for your country, for example:

`https://www.mercadopago.com.ar/developers/en/docs/your-integrations/test/accounts`

## 8. Rebuilding Frontend Assets

The package ships a pre-built Vite output under `publishable/themes/mercadopago/build/`. To rebuild from source after editing any file under `src/Resources/assets/`:

```sh
cd packages/Webkul/MercadoPago
npm install
npm run build

# from the Bagisto project root
cd ../../..
php artisan vendor:publish --provider="Webkul\MercadoPago\Providers\MercadoPagoServiceProvider" --force
```

## 9. Official References

- Credentials: https://www.mercadopago.com.br/developers/en/docs/your-integrations/credentials
- Test accounts: https://www.mercadopago.com.ar/developers/en/docs/your-integrations/test/accounts
- Checkout Bricks test cards: https://www.mercadopago.com.br/developers/en/docs/checkout-bricks/additional-content/test-cards
- Webhooks (notification payload and `x-signature` validation): https://www.mercadopago.com.ar/developers/en/docs/your-integrations/notifications/webhooks
- IPN (the legacy `topic` / `id` notification form): https://www.mercadopago.com.ar/developers/en/docs/your-integrations/notifications/ipn
- PHP SDK: https://github.com/mercadopago/sdk-php
- Reference signature validator this module's implementation is checked against: `src/MercadoPago/Webhook/WebhookSignatureValidator.php` in the SDK above

## 10. License

Bagisto Mercado Pago is open-sourced software licensed under the [MIT License](LICENSE).

## 11. Support

For issues, questions or contributions, please contact the [Webkul Team](https://webkul.com/contacts/).
