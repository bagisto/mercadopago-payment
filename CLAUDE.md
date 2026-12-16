# CLAUDE.md

This file is the package-level AI-agent guide for `packages/Webkul/MercadoPago`.

Use it as the first source of truth before editing this module. It is focused only on the Mercado Pago package and avoids repository-wide guidance unless it directly affects this package.

Read it together with `AGENTS.md` in this directory, which holds the package's rules, its Bagisto 2.5.2 conventions and the payment flow contract.

## 1. Module Identity

- Package: `Webkul/MercadoPago`
- Namespace: `Webkul\MercadoPago`
- Type: Bagisto payment integration package
- Bagisto target: `2.5.2` (Laravel 13, PHP 8.4, Tailwind CSS 4)
- Composer package: `bagisto/mercadopago`
- SDK dependency: `mercadopago/dx-php` (`^2.6`)
- Main service provider: `Webkul\MercadoPago\Providers\MercadoPagoServiceProvider`
- Payment adapter: `Webkul\MercadoPago\Payment\MercadoPagoPayment`
- SDK wrapper: `Webkul\MercadoPago\Payment\MercadoPagoSDK`
- Main controller: `Webkul\MercadoPago\Http\Controllers\MercadoPagoController`

## 2. What This Module Does

This package adds the `mercadopago` payment method to Bagisto checkout.

Current responsibilities:

- Registers the Mercado Pago payment method in Bagisto.
- Adds admin configuration fields under `sales.payment_methods.mercadopago`.
- Loads a dedicated checkout redirect page at `/mercadopago/redirect`.
- Renders Mercado Pago Bricks on the frontend.
- Sends card payment data to the Mercado Pago PHP SDK.
- Confirms every payment with Mercado Pago server-side before creating an order.
- Accepts Mercado Pago webhook notifications, so a payment approved after the customer has left still becomes an order.
- Creates an invoice after order creation when the order can be invoiced.
- Publishes package frontend assets under `public/themes/mercadopago`.

## 3. What This Module Does Not Do

Do not assume these capabilities exist.

- No saved-card flow is implemented.
- No OAuth / Mercado Pago Connect flow is implemented.
- No admin DataGrid or admin-only routes/views ship with this module.
- No package migrations ship with this module.
- **No Concord `ModuleServiceProvider`, and no `config/concord.php` entry.** The package ships no models, enums, request types or migrations, so Concord registration would bind nothing - its only effect was to list the module in the DebugBar's module collector. It was removed deliberately; do not re-add it unless the package gains models or migrations that need binding.

## 4. Package Structure

```text
packages/Webkul/MercadoPago/
├── AGENTS.md                                # Agent rules for this package
├── CHANGELOG.md                             # Release notes for this package
├── CLAUDE.md                                # This AI/developer guide
├── composer.json                            # PHP package metadata and SDK dependency
├── package.json                             # Vite build, Playwright scripts and devDependencies
├── vite.config.js                           # Vite + @tailwindcss/vite build config targeting publishable/
├── publishable/
│   └── themes/mercadopago/build/            # Generated frontend build output; do not edit by hand
├── src/
│   ├── Config/
│   │   ├── bagisto-vite.php                 # Registers the package asset build with Bagisto Vite
│   │   ├── payment-methods.php              # Registers the `mercadopago` payment method
│   │   └── system.php                       # Admin system configuration fields
│   ├── Console/
│   │   └── Commands/
│   │       └── InstallCommand.php           # `php artisan mercadopago:install`
│   ├── Http/
│   │   └── Controllers/
│   │       └── MercadoPagoController.php    # Redirect flow, SDK payment, webhook, order + invoice creation
│   ├── Payment/
│   │   ├── MercadoPagoPayment.php           # Bagisto payment adapter (extends Webkul\Payment\Payment\Payment)
│   │   └── MercadoPagoSDK.php               # Thin wrapper around MercadoPago\SDK + MercadoPago\Payment
│   ├── Providers/
│   │   └── MercadoPagoServiceProvider.php   # Main package boot/register entry point
│   ├── Resources/
│   │   ├── assets/
│   │   │   ├── css/app.css                  # Tailwind CSS 4 entry for the redirect page (no preflight)
│   │   │   ├── fonts/icomoon.woff           # Icon font bundled with the payment UI
│   │   │   ├── images/                      # Mercado Pago branding assets
│   │   │   └── js/app.js                    # Vite asset tracker for images and fonts
│   │   ├── lang/                            # Package translations for shipped locales
│   │   ├── manifest.php                     # Package manifest (name + Bagisto version)
│   │   └── views/
│   │       └── checkout/
│   │           └── redirect.blade.php       # Redirect page that renders Mercado Pago Bricks
│   └── Routes/
│       └── web.php                          # Shop checkout/payment routes
└── tests/
    ├── Feature/MercadoPagoPaymentTest.php   # Controller + route feature tests
    ├── MercadoPagoTestCase.php              # Base test case using ProvidePaymentHelpers
    ├── Pest.php                             # Binds the test case to this package's own tests
    ├── Unit/MercadoPagoPaymentTest.php      # Payment class unit tests
    └── e2e-pw/                              # Playwright suite, laid out like core Shop's
        ├── pages/                           # Page objects: admin config, product, checkout, redirect
        ├── tests/                           # Endpoint guards and the guest checkout through the Brick
        └── utils/                           # env, paths, admin login (shared helpers via @shared/*)
```

## 5. Key Files And Responsibilities

### `src/Providers/MercadoPagoServiceProvider.php`

- Loads routes from `src/Routes/web.php`.
- Loads translations from `src/Resources/lang` under the `mercadopago` namespace.
- Loads views from `src/Resources/views` under the `mercadopago` namespace.
- Merges:
  - `Config/system.php` into `core`.
  - `Config/payment-methods.php` into `payment_methods`.
  - `Config/bagisto-vite.php` into `bagisto-vite.viters`.
- Publishes `publishable/themes/mercadopago` to `public/themes/mercadopago`.

### `src/Console/Commands/InstallCommand.php`

- Registers `php artisan mercadopago:install`, wired up from the main provider's `register()` behind a `runningInConsole()` guard, matching the core packages' pattern.
- Verifies the `mercadopago/dx-php` SDK is loadable, publishes the frontend build, runs `optimize:clear`, then reports credential and webhook readiness.
- Deliberately reports "not yet available at checkout" rather than a bare success when credentials are missing - they can only come from the merchant's own Mercado Pago account.
- `--skip-publish` leaves published assets alone.

### `src/Config/payment-methods.php`

- Registers the payment method code `mercadopago` and points Bagisto to `MercadoPagoPayment::class`.

### `src/Config/system.php`

- Defines the admin configuration fields under `sales.payment_methods.mercadopago`.
- Field shape follows the core payment-method convention: `channel_based` with `depends` on `active:1`, and no core `admin::app.*` translation keys.
- The `active` switch carries no validation, as in core: a switch always posts `0` or `1`, so `required` only drew an asterisk beside Status.
- The section's `sort` is `5`, the same as core PayPal Smart Button. It only decides where the section sits on the admin page; checkout order comes from `payment-methods.php`.
- Current keys:
  - `active`
  - `title`
  - `description`
  - `image`
  - `sandbox`
  - `style`
  - `public_key`
  - `access_token`
  - `webhook_secret`
  - `test_public_key`
  - `test_access_token`

### `src/Config/bagisto-vite.php`

- Registers the package asset build with Bagisto Vite.
- Points to:
  - hot file: `mercadopago-vite.hot`
  - build directory: `themes/mercadopago/build`
  - assets directory: `src/Resources/assets`

### `src/Routes/web.php`

- `GET /mercadopago/redirect` → `redirect` → `mercadopago.redirect`
- `GET /mercadopago/cancel` → `cancel` → `mercadopago.cancel`
- `POST /mercadopago/create-order` → `createOrder` → `mercadopago.create_order`
- `POST /mercadopago/process-payment-card` → `processPaymentCard` → `mercadopago.process_payment_card` (`throttle:10,1`)
- `POST /mercadopago/webhook` → `webhook` → `mercadopago.webhook` (no `StartSession` / `ShareErrorsFromSession` / `PreventRequestForgery` — server-to-server, no cookie)

### `src/Http/Controllers/MercadoPagoController.php`

- Extends `Webkul\Shop\Http\Controllers\Controller`.
- Injects `CartRepository`, `InvoiceRepository`, `OrderRepository`, `OrderTransactionRepository`, `MercadoPagoSDK`, `MercadoPagoPayment`.
- Carts are type-hinted with `Webkul\Checkout\Contracts\Cart`, as in core Stripe.
- `redirect()` — renders the Mercado Pago Brick view; redirects to cart unless there is a cart, the method is available (`isAvailable()`), and the cart is actually paying with `mercadopago`.
- `cancel()` — forgets the captured payment, flashes a localized message, redirects to cart.
- `processPaymentCard()` — validates the request, takes the amount and currency **from the cart**, tags the payment with `external_reference` = `cart_<id>`, submits it, remembers the returned payment id in the session, and returns `{id, status, status_detail}` or 422.
- `createOrder()` — reads the captured payment back from Mercado Pago (`approvedPayment()` plus `paymentSettlesCart()`) and only then places the order. Nothing the browser sends is trusted.
- `placeOrder()` — runs under `Cache::lock('mercadopago.order.<cart id>')` and returns the existing order if one already exists for the cart, so a retry cannot create a second order. Records the Mercado Pago reference on `payment.additional` and writes an `order_transactions` row.
- `validateOrder()` — mirrors the storefront's own `OnepageController::validateOrder()` checks (suspended / inactive customer, minimum order amount, addresses, shipping rate, and server-side payment-method availability).
- `webhook()` — settles a payment Mercado Pago approved after the customer left. Verifies the signature, re-reads the payment, and settles it against the cart named by `external_reference`. Answers 200 for anything understood (so Mercado Pago stops retrying), 401 for a bad signature.
- `notifiedPaymentId()` — reads the payment id from either documented shape. **The webhook body's top-level `id` is the notification id, not the payment id, and is never used.**
- `approvedPayment()` / `paymentSettlesCart()` — the shared confirmation used by both the browser path and the webhook: Mercado Pago must report `approved`, for this cart, for this amount.
- `settle()` — loads the cart by id and makes it current, because a notification arrives with no session. Deliberately does **not** apply the storefront checkout validation: the money is already taken, and refusing there would leave a paid customer with no order.

### `src/Payment/MercadoPagoPayment.php`

- Extends `Webkul\Payment\Payment\Payment` directly (no intermediate abstract class).
- Exposes:
  - `getRedirectUrl()`
  - `getTitle()` / `getDescription()`
  - `getImage()` — storage URL or default asset under `images/mercadopago-payment-icon.png`.
  - `isSandbox()`
  - `getPublicKey()` / `getAccessToken()` — returns the correct credential for the active mode.
  - `hasValidCredentials()` — both credentials for the active mode are filled.
  - `isAvailable()` — extends parent with credential validation.
  - `getStyle()` — the configured Brick theme, defaulting to `default`.
  - `getCurrency()` / `getCurrencyDecimal()` — the base currency the payment is charged in.
  - `getAmount()` — **the single source of the figure charged**, rounded `base_grand_total`.
  - `amountMatches()` — whether an amount Mercado Pago reports is what the cart is worth.
  - `getExternalReference()` / `parseCartId()` — the `cart_<id>` reference carried by the payment.
  - `getWebhookSecret()` — the secret Mercado Pago signs notifications with.
  - `getNotificationUrl()` — the webhook URL sent with a payment, or null on a host Mercado Pago could not reach (local / private / `.test` / `.local`), since it rejects a payment carrying one.
  - `verifyWebhookSignature()` — HMAC-SHA256 over `id:<data.id>;request-id:<x-request-id>;ts:<ts>;`, pairs with absent values omitted and the id signed verbatim. Matches Mercado Pago's own `WebhookSignatureValidator` and is cross-checked against that SDK's test vectors.

### `src/Payment/MercadoPagoSDK.php`

- Thin wrapper around `MercadoPago\SDK` and `MercadoPago\Payment`.
- `setAccessToken(string $token)` — configures the SDK with the given access token. The SDK resolves the merchant account over the network on first use, so the same token is only sent once per request.
- `processPayment(array $paymentData)` — builds a `MercadoPago\Payment`, assigns the fields, saves it, and returns it.
- `findPayment(string $paymentId)` — reads a payment back from Mercado Pago. This is the only account of a payment the module trusts.

### `src/Resources/views/checkout/redirect.blade.php`

- Resolves the Mercado Pago public key via `MercadoPagoPayment::getPublicKey()`.
- Loads the Mercado Pago JS SDK.
- Loads package CSS through `@bagistoVite`.
- Shows a loader while the Brick loads. The payment form carries the `hidden` attribute until the Brick's `onReady` callback removes it; `app.css` needs `.mp-page[hidden] { display: none; }` because `.mp-page` sets `display: flex`, which would otherwise override the attribute.
- Initializes `MercadoPago` Bricks with the configured style and the server-side amount (`MercadoPagoPayment::getAmount()`); the browser never supplies the amount.
- Submits card payment data to `mercadopago.process_payment_card`.
- On `approved` response, calls `mercadopago.create_order` and redirects to the response's `redirect_url` (or the success route).
- A `pending` / `in_process` response shows the under-review message rather than a generic failure.
- All user-facing strings are translated through `mercadopago::app.response.*`.
- Maps Bagisto locales to Mercado Pago-supported locales (currently `es` → `es-AR`, `pt_BR` → `pt-BR`, default `en-US`).

## 6. Checkout Flow

This is the most important runtime flow in the package.

1. Customer selects `mercadopago` during checkout.
2. Bagisto calls `MercadoPagoPayment::getRedirectUrl()`.
3. Customer lands on `mercadopago.redirect`.
4. `redirect.blade.php` initializes Mercado Pago Bricks in the browser.
5. The Brick submits card data to `mercadopago.process_payment_card`.
6. `processPaymentCard()` charges **the cart's own total** through the Mercado Pago SDK, tags the payment with `external_reference` = `cart_<id>`, remembers the payment id in the session, and returns the status.
7. If the payment status is `approved`, the frontend JS calls `mercadopago.create_order`.
8. `createOrder()` reads that payment back from Mercado Pago and places the order only if Mercado Pago itself reports it approved, for this cart, for this amount. It then invoices, records the transaction, deactivates the cart, and returns a JSON redirect to the success page.

If Mercado Pago does not approve the payment while the customer is still on the page (a `pending` or `in_process` outcome), no order is created there. The customer is told the payment is under review, and the order is created later by `mercadopago.webhook` when Mercado Pago approves it.

Important consequence:

- The browser drives the *sequence*, but it is not trusted for the *outcome*: the amount comes from the cart and the approval is re-read from Mercado Pago. A crafted request to `create-order` cannot produce an order, and a tampered amount cannot produce an under-charge.
- Order creation is idempotent per cart, so a retried or duplicated call settles on the order already placed.
- Changes to route names, Blade callbacks, SDK response handling, or `createOrder()` can break checkout quickly.

## 7. Configuration Notes

Admin configuration lives under:

- `sales.payment_methods.mercadopago.*`

Credential keys follow Mercado Pago terminology directly:

- `public_key` / `test_public_key` → used on the frontend by `new MercadoPago(publicKey, ...)`.
- `access_token` / `test_access_token` → used on the server to authenticate the PHP SDK.

The `sandbox` boolean decides whether the `test_*` or live credentials are used.

If you rename any of these keys, also update:

- `src/Config/system.php`
- `src/Payment/MercadoPagoPayment.php` (accessors)
- `tests/Unit/MercadoPagoPaymentTest.php` and `tests/Feature/MercadoPagoPaymentTest.php`
- Translation keys under `admin.system.*` in **all 23** shipped locales

## 8. Frontend Notes

- The checkout page is a dedicated redirect page, not an inline one-page checkout component.
- Package CSS is loaded through `@bagistoVite`.
- The external Mercado Pago JS SDK is loaded from `https://sdk.mercadopago.com/js/v2`.
- There is no runtime dependency on jQuery.
- `src/Resources/assets/js/app.js` is used only to track images and fonts for the Vite build output.
- Tailwind CSS 4 runs through `@tailwindcss/vite`; there is no `tailwind.config.js` or `postcss.config.*`. `app.css` imports Tailwind's `theme.css` and `utilities.css` layers but not preflight, because a global reset reaches inside the Brick and distorts it. The page shell gets its own scoped reset instead.
- The class scan is rooted at the package's `src/` with `source("../../../")`, the base core Admin and Shop use. The page styles itself with `mp-*` classes and sets its own font stack, so Tailwind 4's changed default font and border colour do not reach it.

## 9. Translation Status

The package ships translation folders for:

- `ar`, `bn`, `ca`, `de`, `en`, `es`, `fa`, `fr`, `he`, `hi_IN`, `id`, `it`, `ja`, `nl`, `pl`, `pt_BR`, `ro`, `ru`, `sin`, `tr`, `uk`, `zh_CN`.

`en` is the canonical file. If you add or rename translation keys, update every shipped locale file and run:

```sh
php artisan bagisto:translations:check
```

## 10. Known Risks

### 10.1 Webhook delivery is the merchant's to configure

- The webhook only fires if the merchant points Mercado Pago at `/mercadopago/webhook`, from their dashboard or via the `notification_url` the module sends with each payment. That URL is omitted automatically on a host Mercado Pago cannot reach, so **a local development store gets no notifications** — expected, not a fault.
- `webhook_secret` is optional. Left empty, notifications are accepted unsigned; because the module re-reads the payment from Mercado Pago before acting, an unsigned notification still cannot assert anything on its own. Setting it is strongly preferred in production.

### 10.2 Tight route and Blade coupling

- Route names are embedded in the checkout Blade view.
- Any rename requires synchronized updates in routes, controller, and Blade.

### 10.3 Generated build output

- Do not edit `publishable/themes/mercadopago/build/*` directly.
- Edit sources under `src/Resources/assets/*` and rebuild.
- `vendor:publish` copies files but never deletes them, so a rebuild leaves the previous hashed CSS in `public/themes/mercadopago/build/assets/`. Remove it, or delete the published folder before republishing.

### 10.4 Admin Payment Methods page and the DebugBar

- With `APP_DEBUG=true`, the DebugBar's cache collector copies the value of every cache hit. The Payment Methods configuration page reads cached config once per field, which takes it to about 366 MB and past a 128 MB `memory_limit` with a 500. The module's fields account for about 37 MB.
- `DEBUGBAR_OPTIONS_CACHE_VALUES=false` in `.env` brings the page to about 25 MB and keeps the DebugBar on. This is an environment setting, not a module change.

## 11. Safe Working Rules

- Prefer editing source files under `src/`.
- Do not edit generated build output directly.
- Verify the full payment flow when changing:
  - controller methods
  - `MercadoPagoPayment` accessors
  - route names
  - checkout Blade callbacks
  - config keys
- Keep payment approval, order creation, and invoice creation aligned in the same task.

## 12. Recommended Validation

### For PHP changes

- `vendor/bin/pint packages/Webkul/MercadoPago`
- `vendor/bin/pest --test-directory=packages/Webkul/MercadoPago/tests packages/Webkul/MercadoPago/tests`

  The package binds its own test case in `tests/Pest.php`, so the suite runs without an entry in the application's `tests/Pest.php`. It does still need the PSR-4 test namespace in the root `composer.json` (`Webkul\\MercadoPago\\Tests\\`). To run it through a named test suite instead, add `MercadoPago Unit Test` / `MercadoPago Feature Test` suites to the application's `phpunit.xml` — that file belongs to the application, not to this package.
- `php artisan optimize:clear` if config or provider behavior changed.
- `php artisan mercadopago:install` to re-publish assets and re-check configuration readiness.

### For translation changes

- `php artisan bagisto:translations:check`

### For frontend changes

- Rebuild assets from source instead of editing build output:
  ```sh
  cd packages/Webkul/MercadoPago
  npm install
  npm run build
  ```
- Re-publish the rebuilt output so local development uses the updated assets:
  ```sh
  php artisan vendor:publish --provider="Webkul\MercadoPago\Providers\MercadoPagoServiceProvider" --force
  ```
- Run the Playwright suite from the package directory against a running, seeded store. The base URL comes from `APP_URL`, falling back to `BASE_URL`, and the checkout specs stub the Mercado Pago SDK in the browser, so no real credentials or network calls are involved:
  ```sh
  cd packages/Webkul/MercadoPago
  npm install && npm run install:browsers
  npm run test:e2e
  ```
- Manually verify the checkout redirect page and Brick initialization.

## 13. Quick Reference

When debugging checkout, inspect these files first:

- `src/Payment/MercadoPagoPayment.php`
- `src/Routes/web.php`
- `src/Http/Controllers/MercadoPagoController.php`
- `src/Resources/views/checkout/redirect.blade.php`
- `src/Config/system.php`
- `src/Config/payment-methods.php`

When debugging assets, inspect:

- `vite.config.js`
- `src/Config/bagisto-vite.php`
- `src/Resources/assets/css/app.css`
- `src/Resources/assets/js/app.js`
- `publishable/themes/mercadopago/build/manifest.json`

## 14. Bottom Line

This module provides a redirect-based Mercado Pago card checkout for Bagisto 2.5.2. Every payment is confirmed with Mercado Pago server-side before an order is placed, and the webhook settles payments approved after the customer has left. Its main fragile area is the frontend-to-backend checkout coupling between the routes, the controller and the Brick callbacks in `redirect.blade.php`.

If you change one part of the payment flow, review the full chain before considering the task complete.
