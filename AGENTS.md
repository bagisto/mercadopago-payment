# MercadoPago Module - AGENTS Guidance

## Plugin Overview

This package adds a Mercado Pago payment method to Bagisto checkout using a redirect-based payment page, Mercado Pago Bricks on the frontend, and the Mercado Pago PHP SDK on the backend.

Target: Bagisto `2.5.2` — Laravel 13, PHP 8.4, Pest 5, Tailwind CSS 4, Vite 6.

Primary responsibilities:

- Register the `mercadopago` payment method in Bagisto.
- Redirect checkout to a dedicated Mercado Pago payment page.
- Render the Mercado Pago Brick-based card payment UI.
- Process card payment payloads through the Mercado Pago PHP SDK.
- Confirm every payment with Mercado Pago server-side before creating an order.
- Settle payments approved after the customer has left through the Mercado Pago webhook.
- Create and invoice Bagisto orders after approved payment.
- Publish package frontend assets under `public/themes/mercadopago`.

## Bagisto Integration Points

- Main entry point: `bootstrap/providers.php` registers `Webkul\MercadoPago\Providers\MercadoPagoServiceProvider`.
- PSR-4 autoload: the root `composer.json` maps `Webkul\\MercadoPago\\` to `packages/Webkul/MercadoPago/src` and `Webkul\\MercadoPago\\Tests\\` to `packages/Webkul/MercadoPago/tests`.
- No Concord `ModuleServiceProvider`: the package ships no models, so there is nothing to register in `config/concord.php` (core PhonePe follows the same pattern).
- Service provider responsibilities:
  - Loads routes from `src/Routes/web.php`.
  - Loads translations from `src/Resources/lang` under the `mercadopago` namespace.
  - Loads views from `src/Resources/views` under the `mercadopago` namespace.
  - Merges package config into:
    - `core` via `src/Config/system.php`
    - `payment_methods` via `src/Config/payment-methods.php`
    - `bagisto-vite.viters` via `src/Config/bagisto-vite.php`
  - Registers `php artisan mercadopago:install` when running in the console.
  - Publishes built assets from `publishable/themes/mercadopago` to `public/themes/mercadopago`.
- Extends Bagisto through:
  - payment-method registration
  - checkout redirect flow
  - Blade view for shop checkout
  - admin system configuration fields
  - asset publishing for the `mercadopago` theme build

## Folder Structure

```text
packages/Webkul/MercadoPago/
├── AGENTS.md                                # Agent rules for this package
├── CHANGELOG.md                             # Package release notes
├── CLAUDE.md                                # Package-level Claude guidance
├── composer.json                            # Package autoloading and Mercado Pago PHP SDK dependency
├── package.json                             # Vite build, Playwright scripts and devDependencies
├── vite.config.js                           # Vite + @tailwindcss/vite build config targeting publishable/
├── publishable/
│   └── themes/mercadopago/build/            # Published Vite build output and manifest
├── src/
│   ├── Config/
│   │   ├── bagisto-vite.php                 # Registers the package asset build with Bagisto Vite
│   │   ├── payment-methods.php              # Registers the `mercadopago` payment method
│   │   └── system.php                       # Admin system configuration under sales payment methods
│   ├── Console/
│   │   └── Commands/
│   │       └── InstallCommand.php           # `php artisan mercadopago:install`
│   ├── Http/
│   │   └── Controllers/
│   │       └── MercadoPagoController.php    # Redirect flow, SDK payment, webhook, order + invoice creation
│   ├── Payment/
│   │   ├── MercadoPagoPayment.php           # Bagisto payment adapter
│   │   └── MercadoPagoSDK.php               # Thin wrapper around the Mercado Pago PHP SDK
│   ├── Providers/
│   │   └── MercadoPagoServiceProvider.php   # Main package boot/register entry point
│   ├── Resources/
│   │   ├── assets/
│   │   │   ├── css/
│   │   │   │   └── app.css                  # Tailwind CSS 4 entry used by the payment page
│   │   │   ├── fonts/
│   │   │   │   └── icomoon.woff             # Icon font bundled with the payment UI
│   │   │   ├── images/
│   │   │   │   ├── mercadopago-payment-icon.png # Default payment-method image shown by Bagisto
│   │   │   │   └── mercadopago.svg          # Mercado Pago branding asset
│   │   │   └── js/
│   │   │       └── app.js                   # Vite asset tracker for images and fonts
│   │   ├── lang/                            # Translations for all 23 Bagisto locales
│   │   ├── manifest.php                     # Package name + Bagisto version
│   │   └── views/
│   │       └── checkout/
│   │           └── redirect.blade.php       # Redirect page that renders Mercado Pago Bricks
│   └── Routes/
│       └── web.php                          # Shop checkout/payment routes
└── tests/
    ├── Feature/MercadoPagoPaymentTest.php   # Controller, route and webhook feature tests
    ├── Unit/MercadoPagoPaymentTest.php      # Payment class unit tests
    ├── MercadoPagoTestCase.php              # Base test case
    ├── Pest.php                             # Binds the test case to this package's own tests
    └── e2e-pw/                              # Playwright suite, laid out like core Shop's
        ├── pages/                           # Page objects (admin config, product, checkout, redirect)
        ├── tests/                           # Specs
        └── utils/                           # env, paths, admin login; shared helpers via @shared/*
```

## Critical Rules - Never Violate

- NEVER hand-edit files under `publishable/themes/mercadopago/build/`; rebuild assets from source instead.
- ALWAYS keep `src/Config/system.php`, `src/Config/payment-methods.php`, and runtime payment behavior aligned in the same task.
- ALWAYS keep route names, controller methods, and Blade JavaScript endpoints in sync — they are coupled through `redirect.blade.php`.
- ALWAYS treat checkout, payment approval, order creation, and invoice creation as one fragile flow and verify changes across that full path.
- ALWAYS keep the credential accessors in `MercadoPagoPayment` (`getPublicKey`, `getAccessToken`) in sync with the field names declared in `src/Config/system.php`.
- NEVER trust the browser for the outcome of a payment: the amount comes from the cart and the approval is re-read from Mercado Pago.
- Config values may be cached; document any config change that requires `php artisan optimize:clear` or `php artisan config:clear`.
- Do not add business logic to Blade templates when it can live in PHP classes.
- Do not introduce admin-side features without also adding the required admin route, controller, view, and DataGrid pieces consistently.
- Prefer working inside `packages/Webkul/MercadoPago/`; only touch root registration files when the task clearly requires it.
- Keep translations synchronized: running `php artisan bagisto:translations:check` must pass for MercadoPago.

## Bagisto 2.5.2 Conventions

- **Route names are snake_case** (`mercadopago.create_order`); URL paths keep their hyphens (`/mercadopago/create-order`).
- **Translation keys are kebab-case** (`mercadopago::app.response.payment-not-confirmed`), in all 23 locales.
- **Request forgery middleware is `PreventRequestForgery`.** Laravel 13 kept `VerifyCsrfToken` only as a subclass, and excluding the subclass leaves the parent running, so the webhook route must exclude `PreventRequestForgery` itself.
- **No implicitly nullable parameters** on PHP 8.4: write `?string $value = null`, never `string $value = null`.
- **Type-hint carts with `Webkul\Checkout\Contracts\Cart`**, as core Stripe does.
- **Tailwind CSS 4:** no `tailwind.config.js` or `postcss.config.*`. `app.css` imports Tailwind's theme and utilities layers but not preflight, because a global reset distorts the Brick. The class scan is rooted at the package's `src/` with `source("../../../")`, as in core Admin and Shop.
- **Admin config fields follow the core payment-method shape:** `channel_based`, `depends` on `active:1`, and no validation on the Status switch.
- **Coding standards** (`bagisto-coding-standards` skill): no class docblocks; one docblock of at most two lines on every method and property; no comments inside method bodies; members ordered constants → properties → constructor → public → protected → private; multi-clause conditions split with the operator leading each line.

## Standard Payment Flow Contract

- Route `mercadopago.redirect` (GET) renders the Brick page only when:
  - there is a cart,
  - the payment method is available (`isAvailable()`: active, with both credentials for the active mode),
  - and the cart is paying with `mercadopago`.
- Route `mercadopago.process_payment_card` (POST, `throttle:10,1`) charges the cart's own total and returns `{id, status, status_detail}`, or a 422 JSON error when the cart is unusable or the SDK call fails.
- Route `mercadopago.create_order` (POST) places an order only after reading the payment back from Mercado Pago and confirming it is `approved`, for this cart, for this amount and currency. Anything else returns 403 with a `redirect_url` to the cart.
- Route `mercadopago.cancel` (GET) forgets the captured payment, flashes a translated error and redirects to the cart.
- Route `mercadopago.webhook` (POST, no session or request forgery check) verifies the signature, re-reads the payment and settles it against the cart named by `external_reference`. It answers 200 for anything understood and 401 for a signature that does not hold.

## After Every Task

- Add an entry to `packages/Webkul/MercadoPago/CHANGELOG.md`, following the Bagisto changelog format (`bagisto-git-workflow` skill):
  - Entries sit under the release heading, `- ` prefixed, with a blank line between them.
  - Each entry is prose for the person upgrading, at most two lines, stating the user-visible effect. The cause belongs in the commit message.
  - Example: `- Fixed the payment form showing beneath the loading spinner while the Mercado Pago form loads.`
- Run the smallest relevant verification command, usually:
  - `vendor/bin/pint packages/Webkul/MercadoPago`
  - `vendor/bin/pest --test-directory=packages/Webkul/MercadoPago/tests packages/Webkul/MercadoPago/tests`
- If a view, route, JS or CSS changed, run the Playwright suite against a running, seeded store:
  ```sh
  cd packages/Webkul/MercadoPago
  npm install && npm run install:browsers
  npm run test:e2e
  ```
- If config or provider files changed, run:
  - `php artisan optimize:clear`
- If translation keys changed, run:
  - `php artisan bagisto:translations:check`
- If frontend assets changed, rebuild from source before releasing:
  ```sh
  cd packages/Webkul/MercadoPago
  npm install
  npm run build
  php artisan vendor:publish --provider="Webkul\MercadoPago\Providers\MercadoPagoServiceProvider" --force
  ```

## Architecture & Development Standards (Permanent Rules)

### Design Pattern (Must Follow)

- Keep the controller focused on orchestration (HTTP → repositories → SDK), not on accumulating helper logic.
- Put payment-method logic in `MercadoPagoPayment`; put SDK interaction in `MercadoPagoSDK`.
- Reuse Bagisto repositories already injected here: `CartRepository`, `OrderRepository`, `InvoiceRepository` and `OrderTransactionRepository`.
- Prefer extending `Webkul\Payment\Payment\Payment` directly over introducing intermediate abstract classes.

Reference:

- `packages/Webkul/MercadoPago/src/Http/Controllers/MercadoPagoController.php`
- `packages/Webkul/MercadoPago/src/Payment/MercadoPagoPayment.php`
- `packages/Webkul/MercadoPago/src/Payment/MercadoPagoSDK.php`
- `packages/Webkul/Stripe/src/Http/Controllers/StripeController.php` — the core 2.5 reference for order placement under a cache lock
- `packages/Webkul/Sales/src/Repositories/OrderRepository.php`
- `packages/Webkul/Sales/src/Repositories/InvoiceRepository.php`

### Checkout Flow Standards

- Keep `src/Payment/MercadoPagoPayment.php`, `src/Routes/web.php`, `src/Http/Controllers/MercadoPagoController.php`, and `src/Resources/views/checkout/redirect.blade.php` aligned in the same task.
- When changing frontend payment submission, verify the backend payload shape expected by `processPaymentCard`.
- When changing order creation, verify cart deactivation, order status updates, invoicing, and success redirect behavior together.
- Never log card tokens or raw request payloads; log only the exception message and report to the error handler.

### UI Layout Rules

- Checkout UI should preserve the redirect-page flow and Mercado Pago Brick initialization.
- The payment form carries the `hidden` attribute until the Brick's `onReady` callback; keep the `.mp-page[hidden]` rule in `app.css`, since `.mp-page` sets `display: flex`.
- Do not reintroduce jQuery or other browser libraries; the page uses vanilla JS + the Mercado Pago SDK.
- All user-facing strings on the checkout page must be translated via `mercadopago::app.*`.

Reference:

- `packages/Webkul/MercadoPago/src/Resources/views/checkout/redirect.blade.php`

### Playwright Rules

- Follow the `bagisto-playwright-testing` skill: no comments anywhere under `tests/e2e-pw/`, every locator in a page object, lower-case test titles, and a file declaring a class named after it.
- A test owns its state: the checkout spec creates its own product and restores the MercadoPago and guest-checkout settings it changes.
- The checkout specs stub `https://sdk.mercadopago.com/js/v2` in the browser, so they need no real credentials and make no calls to Mercado Pago.

### Fragile Areas

- Payment Brick initialization and callback handling in `src/Resources/views/checkout/redirect.blade.php`.
- Order creation and automatic invoicing in `src/Http/Controllers/MercadoPagoController.php`.
- The webhook route's middleware exclusions in `src/Routes/web.php`.
- Credential key naming across:
  - `public_key`
  - `access_token`
  - `test_public_key`
  - `test_access_token`

### Maintainability Rules

- Write modular, reusable code; do not copy payment logic into views.
- Keep admin concerns and shop checkout concerns clearly separated.
- Document risks when a task touches payment approval, cart/order lifecycle, config keys, or SDK behavior.
- If you add new locales or translation keys, keep every shipped locale folder synchronized.

## Goal

Ensure all future work in `Webkul/MercadoPago`:

- Follows Bagisto and Laravel conventions for Bagisto `2.5.2` (Laravel 13, PHP 8.4, Tailwind CSS 4).
- Preserves checkout, payment, order, and invoice stability.
- Keeps payment configuration, routes, controller logic, and frontend Brick behavior aligned.
- Can be installed and developed independently as a standalone Bagisto payment package.
