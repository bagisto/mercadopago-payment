# CLAUDE.md

This file is the package-level AI-agent guide for `packages/Webkul/MercadoPago`.

Use it as the first source of truth before editing this module. It is focused only on the Mercado Pago package and avoids repository-wide guidance unless it directly affects this package.

## 1. Module Identity

- Package: `Webkul/MercadoPago`
- Namespace: `Webkul\MercadoPago`
- Type: Bagisto payment integration package
- Bagisto target: `2.4.2`
- Composer package: `bagisto/mercadopago`
- SDK dependency: `mercadopago/dx-php`
- Main service provider: `Webkul\MercadoPago\Providers\MercadoPagoServiceProvider`
- Module service provider: `Webkul\MercadoPago\Providers\ModuleServiceProvider`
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
- Creates the Bagisto order after an approved payment response.
- Creates an invoice after order creation when the order can be invoiced.
- Publishes package frontend assets under `public/themes/mercadopago`.

## 3. What This Module Does Not Do

Do not assume these capabilities exist.

- No webhook route or webhook handler exists.
- No server-side payment verification is performed before `createOrder()`; the controller trusts that the browser called it only after an approved SDK response.
- No saved-card flow is implemented.
- No OAuth / Mercado Pago Connect flow is implemented.
- No admin DataGrid or admin-only routes/views ship with this module.
- No package migrations ship with this module.

## 4. Package Structure

```text
packages/Webkul/MercadoPago/
├── AGENTS.md                                # Agent rules for this package
├── CHANGELOG.md                             # Release notes for this package
├── CLAUDE.md                                # This AI/developer guide
├── README.md                                # Installation and usage overview
├── composer.json                            # PHP package metadata and SDK dependency
├── package.json                             # Vite build scripts and frontend devDependencies
├── postcss.config.cjs                       # PostCSS (Tailwind + autoprefixer) config
├── tailwind.config.js                       # Tailwind source scanning config
├── vite.config.js                           # Vite build config targeting publishable/
├── publishable/
│   └── themes/mercadopago/build/            # Generated frontend build output; do not edit by hand
├── src/
│   ├── Config/
│   │   ├── bagisto-vite.php                 # Registers the package asset build with Bagisto Vite
│   │   ├── payment-methods.php              # Registers the `mercadopago` payment method
│   │   └── system.php                       # Admin system configuration fields
│   ├── Http/
│   │   └── Controllers/
│   │       └── MercadoPagoController.php    # Redirect flow, SDK payment, order + invoice creation
│   ├── Listeners/
│   │   └── InvoiceListener.php              # Updates order invoiced totals after invoice creation
│   ├── Payment/
│   │   ├── MercadoPagoPayment.php           # Bagisto payment adapter (extends Webkul\Payment\Payment\Payment)
│   │   └── MercadoPagoSDK.php               # Thin wrapper around MercadoPago\SDK + MercadoPago\Payment
│   ├── Providers/
│   │   ├── EventServiceProvider.php         # Registers the invoice event listener
│   │   ├── MercadoPagoServiceProvider.php   # Main package boot/register entry point
│   │   └── ModuleServiceProvider.php        # Konekt Concord module provider (no models)
│   ├── Resources/
│   │   ├── assets/
│   │   │   ├── css/app.css                  # Tailwind entry for the redirect page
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
    ├── Unit/MercadoPagoPaymentTest.php      # Payment class unit tests
    └── e2e-pw/                              # Playwright smoke tests
```

## 5. Key Files And Responsibilities

### `src/Providers/MercadoPagoServiceProvider.php`

- Loads routes from `src/Routes/web.php`.
- Loads translations from `src/Resources/lang` under the `mercadopago` namespace.
- Loads views from `src/Resources/views` under the `mercadopago` namespace.
- Registers `EventServiceProvider`.
- Merges:
  - `Config/system.php` into `core`.
  - `Config/payment-methods.php` into `payment_methods`.
  - `Config/bagisto-vite.php` into `bagisto-vite.viters`.
- Publishes `publishable/themes/mercadopago` to `public/themes/mercadopago`.

### `src/Providers/ModuleServiceProvider.php`

- Empty Konekt Concord module provider.
- Must be registered in root `config/concord.php` for Concord-aware features.

### `src/Providers/EventServiceProvider.php`

- Listens to `sales.invoice.save.after` and dispatches `InvoiceListener::afterInvoiceCreate`.

### `src/Config/payment-methods.php`

- Registers the payment method code `mercadopago` and points Bagisto to `MercadoPagoPayment::class`.

### `src/Config/system.php`

- Defines the admin configuration fields under `sales.payment_methods.mercadopago`.
- Current keys:
  - `active`
  - `title`
  - `description`
  - `image`
  - `sandbox`
  - `style`
  - `public_key`
  - `access_token`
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
- `POST /mercadopago/create-order` → `createOrder` → `mercadopago.create-order` (CSRF exempt)
- `POST /mercadopago/process-payment-card` → `processPaymentCard` → `mercadopago.process-payment-card`

### `src/Http/Controllers/MercadoPagoController.php`

- Extends `Webkul\Shop\Http\Controllers\Controller`.
- Injects `InvoiceRepository`, `OrderRepository`, `MercadoPagoSDK`, `MercadoPagoPayment`.
- `redirect()` — renders the Mercado Pago Brick view; redirects to cart if cart/credentials/method are not ready.
- `cancel()` — flashes a localized cancellation message and redirects to cart.
- `createOrder()` — collects totals, validates the cart, creates the order, forces status `processing`, creates invoice data when allowed, deactivates the cart, and returns a JSON redirect to the success page.
- `processPaymentCard()` — sets the SDK access token, submits the card payment, returns `{id, status, status_detail}` on success or 422 on failure.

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

### `src/Payment/MercadoPagoSDK.php`

- Thin wrapper around `MercadoPago\SDK` and `MercadoPago\Payment`.
- `setAccessToken(string $token)` — configures the SDK with the given access token.
- `processPayment(array $paymentData)` — builds a `MercadoPago\Payment`, assigns the fields, saves it, and returns it.

### `src/Listeners/InvoiceListener.php`

- `afterInvoiceCreate(\Webkul\Sales\Contracts\Invoice $invoice)` — updates the parent order's invoiced totals.

### `src/Resources/views/checkout/redirect.blade.php`

- Resolves the Mercado Pago public key via `MercadoPagoPayment::getPublicKey()`.
- Loads the Mercado Pago JS SDK.
- Loads package CSS through `@bagistoVite`.
- Initializes `MercadoPago` Bricks with the configured style and the cart grand total.
- Submits card payment data to `mercadopago.process-payment-card`.
- On `approved` response, calls `mercadopago.create-order` and redirects to the response's `redirect_url` (or the success route).
- All user-facing strings are translated through `mercadopago::app.response.*`.
- Maps Bagisto locales to Mercado Pago-supported locales (currently `es` → `es-AR`, `pt_BR` → `pt-BR`, default `en-US`).

## 6. Checkout Flow

This is the most important runtime flow in the package.

1. Customer selects `mercadopago` during checkout.
2. Bagisto calls `MercadoPagoPayment::getRedirectUrl()`.
3. Customer lands on `mercadopago.redirect`.
4. `redirect.blade.php` initializes Mercado Pago Bricks in the browser.
5. The Brick submits card data to `mercadopago.process-payment-card`.
6. `processPaymentCard()` creates the payment through the Mercado Pago SDK and returns the status.
7. If the payment status is `approved`, the frontend JS calls `mercadopago.create-order`.
8. `createOrder()` creates the Bagisto order, creates the invoice when possible, deactivates the cart, and returns a JSON redirect to the success page.

Important consequence:

- Payment approval and order creation are coupled through the frontend JavaScript in `redirect.blade.php`.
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
- Translation keys under `admin.system.*`

## 8. Frontend Notes

- The checkout page is a dedicated redirect page, not an inline one-page checkout component.
- Package CSS is loaded through `@bagistoVite`.
- The external Mercado Pago JS SDK is loaded from `https://sdk.mercadopago.com/js/v2`.
- There is no runtime dependency on jQuery.
- `src/Resources/assets/js/app.js` is used only to track images and fonts for the Vite build output.

## 9. Translation Status

The package ships translation folders for:

- `ar`, `bn`, `ca`, `de`, `en`, `es`, `fa`, `fr`, `he`, `hi_IN`, `id`, `it`, `ja`, `nl`, `pl`, `pt_BR`, `ro`, `ru`, `sin`, `tr`, `uk`, `zh_CN`.

`en` is the canonical file. If you add or rename translation keys, update every shipped locale file and run:

```sh
php artisan bagisto:translations:check
```

## 10. Known Risks

### 10.1 Weak server-side trust boundary

- `createOrder()` does not independently verify the payment with Mercado Pago; it assumes the frontend only calls it after an approved payment response.

### 10.2 Tight route and Blade coupling

- Route names are embedded in the checkout Blade view.
- Any rename requires synchronized updates in routes, controller, and Blade.

### 10.3 Generated build output

- Do not edit `publishable/themes/mercadopago/build/*` directly.
- Edit sources under `src/Resources/assets/*` and rebuild.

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
- `vendor/bin/pest --testsuite="MercadoPago Unit Test"`
- `vendor/bin/pest --testsuite="MercadoPago Feature Test"`
- `php artisan optimize:clear` if config or provider behavior changed.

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
- `tailwind.config.js`
- `postcss.config.cjs`
- `src/Config/bagisto-vite.php`
- `src/Resources/assets/css/app.css`
- `src/Resources/assets/js/app.js`
- `publishable/themes/mercadopago/build/manifest.json`

## 14. Bottom Line

This module provides a redirect-based Mercado Pago card checkout for Bagisto. Its main fragile areas are the frontend-to-backend checkout coupling and the absence of server-side payment verification.

If you change one part of the payment flow, review the full chain before considering the task complete.
