# MercadoPago Module - AGENTS Guidance

## Plugin Overview

This package adds a Mercado Pago payment method to Bagisto checkout using a redirect-based payment page, Mercado Pago Bricks on the frontend, and the Mercado Pago PHP SDK on the backend.

Primary responsibilities:

- Register the `mercadopago` payment method in Bagisto.
- Redirect checkout to a dedicated Mercado Pago payment page.
- Render the Mercado Pago Brick-based card payment UI.
- Process card payment payloads through the Mercado Pago PHP SDK.
- Create and invoice Bagisto orders after approved payment.
- Publish package frontend assets under `public/themes/mercadopago`.

## Bagisto Integration Points

- Main entry point: `bootstrap/providers.php` registers `Webkul\MercadoPago\Providers\MercadoPagoServiceProvider`.
- Konekt Concord module: `config/concord.php` registers `Webkul\MercadoPago\Providers\ModuleServiceProvider`.
- PSR-4 autoload: `composer.json` maps `Webkul\\MercadoPago\\` to `packages/Webkul/MercadoPago/src`.
- Service provider responsibilities:
  - Loads routes from `src/Routes/web.php`.
  - Loads translations from `src/Resources/lang` under the `mercadopago` namespace.
  - Loads views from `src/Resources/views` under the `mercadopago` namespace.
  - Registers `EventServiceProvider`.
  - Merges package config into:
    - `core` via `src/Config/system.php`
    - `payment_methods` via `src/Config/payment-methods.php`
    - `bagisto-vite.viters` via `src/Config/bagisto-vite.php`
  - Publishes built assets from `publishable/themes/mercadopago` to `public/themes/mercadopago`.
- Listens to Bagisto events:
  - `sales.invoice.save.after`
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
├── CHANGELOG.md                             # Package change history
├── CLAUDE.md                                # Package-level Claude guidance
├── README.md                                # Package installation and usage notes
├── composer.json                            # Package autoloading and Mercado Pago PHP SDK dependency
├── package.json                             # Vite build scripts and frontend devDependencies
├── postcss.config.cjs                       # PostCSS (Tailwind + autoprefixer) config
├── tailwind.config.js                       # Tailwind source scanning config
├── vite.config.js                           # Vite build config targeting publishable/
├── publishable/
│   └── themes/mercadopago/build/            # Published Vite build output and manifest
└── src/
    ├── Config/
    │   ├── bagisto-vite.php                 # Registers the package asset build with Bagisto Vite
    │   ├── payment-methods.php              # Registers the `mercadopago` payment method
    │   └── system.php                       # Admin system configuration under sales payment methods
    ├── Http/
    │   └── Controllers/
    │       └── MercadoPagoController.php    # Redirect flow, SDK payment, order + invoice creation
    ├── Listeners/
    │   └── InvoiceListener.php              # Updates order invoiced totals after invoice creation
    ├── Payment/
    │   ├── MercadoPagoPayment.php           # Bagisto payment adapter
    │   └── MercadoPagoSDK.php               # Thin wrapper around the Mercado Pago PHP SDK
    ├── Providers/
    │   ├── EventServiceProvider.php         # Package event listener registration
    │   ├── MercadoPagoServiceProvider.php   # Main package boot/register entry point
    │   └── ModuleServiceProvider.php        # Konekt Concord module provider
    ├── Resources/
    │   ├── assets/
    │   │   ├── css/
    │   │   │   └── app.css                  # Tailwind entry used by the payment page
    │   │   ├── fonts/
    │   │   │   └── icomoon.woff             # Icon font bundled with the payment UI
    │   │   ├── images/
    │   │   │   ├── mercadopago-payment-icon.png # Default payment-method image shown by Bagisto
    │   │   │   └── mercadopago.svg          # Mercado Pago branding asset
    │   │   └── js/
    │   │       └── app.js                   # Vite asset tracker for images and fonts
    │   ├── lang/                            # Package translations for shipped locale folders
    │   ├── manifest.php                     # Package name + Bagisto version
    │   └── views/
    │       └── checkout/
    │           └── redirect.blade.php       # Redirect page that renders Mercado Pago Bricks
    └── Routes/
        └── web.php                          # Shop checkout/payment routes
```

## Critical Rules - Never Violate

- NEVER hand-edit files under `publishable/themes/mercadopago/build/`; rebuild assets from source instead.
- ALWAYS keep `src/Config/system.php`, `src/Config/payment-methods.php`, and runtime payment behavior aligned in the same task.
- ALWAYS keep route names, controller methods, and Blade JavaScript endpoints in sync — they are coupled through `redirect.blade.php`.
- ALWAYS treat checkout, payment approval, order creation, and invoice creation as one fragile flow and verify changes across that full path.
- ALWAYS keep the credential accessors in `MercadoPagoPayment` (`getPublicKey`, `getAccessToken`) in sync with the field names declared in `src/Config/system.php`.
- Config values may be cached; document any config change that requires `php artisan optimize:clear` or `php artisan config:clear`.
- Do not add business logic to Blade templates when it can live in PHP classes.
- Do not introduce admin-side features without also adding the required admin route, controller, view, and DataGrid pieces consistently.
- Prefer working inside `packages/Webkul/MercadoPago/`; only touch root registration files when the task clearly requires it.
- Keep translations synchronized: running `php artisan bagisto:translations:check` must pass for MercadoPago.

## Standard Payment Flow Contract

- Route `mercadopago.redirect` (GET) must render the Brick page only when:
  - the cart is not empty,
  - the payment method is active,
  - and the configured public key for the active mode is present.
- Route `mercadopago.process-payment-card` (POST) must return `{id, status, status_detail}` for approved payments and a 422 JSON error for failures.
- Route `mercadopago.create-order` (POST, CSRF-exempt) must only be reached after an approved SDK response.
- Route `mercadopago.cancel` (GET) must flash a translated error and redirect to the cart.

## After Every Task

- Append a one-line summary to `packages/Webkul/MercadoPago/CHANGELOG.md`.
  - Format: `[YYYY-MM-DD] <type>: <description>`
  - Example: `[2026-04-23] refactor: aligned MercadoPago module with Bagisto 2.4.2 payment conventions`
- Update `packages/Webkul/MercadoPago/README.md` for any feature addition, route change, config change, or installation change.
- Run the smallest relevant verification command, usually:
  - `vendor/bin/pint packages/Webkul/MercadoPago`
  - `vendor/bin/pest --testsuite="MercadoPago Unit Test"`
  - `vendor/bin/pest --testsuite="MercadoPago Feature Test"`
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
- Reuse Bagisto repositories already injected here, especially `OrderRepository` and `InvoiceRepository`.
- Prefer extending `Webkul\Payment\Payment\Payment` directly over introducing intermediate abstract classes.

Reference:

- `packages/Webkul/MercadoPago/src/Http/Controllers/MercadoPagoController.php`
- `packages/Webkul/MercadoPago/src/Payment/MercadoPagoPayment.php`
- `packages/Webkul/MercadoPago/src/Payment/MercadoPagoSDK.php`
- `packages/Webkul/Sales/src/Repositories/OrderRepository.php`
- `packages/Webkul/Sales/src/Repositories/InvoiceRepository.php`

### Checkout Flow Standards

- Keep `src/Payment/MercadoPagoPayment.php`, `src/Routes/web.php`, `src/Http/Controllers/MercadoPagoController.php`, and `src/Resources/views/checkout/redirect.blade.php` aligned in the same task.
- When changing frontend payment submission, verify the backend payload shape expected by `processPaymentCard`.
- When changing order creation, verify cart deactivation, order status updates, invoicing, and success redirect behavior together.
- Never log card tokens or raw request payloads; log only the exception message and report to the error handler.

### UI Layout Rules

- Checkout UI should preserve the redirect-page flow and Mercado Pago Brick initialization.
- Do not reintroduce jQuery or other browser libraries; the page uses vanilla JS + the Mercado Pago SDK.
- All user-facing strings on the checkout page must be translated via `mercadopago::app.*`.

Reference:

- `packages/Webkul/MercadoPago/src/Resources/views/checkout/redirect.blade.php`

### Fragile Areas

- Payment Brick initialization and callback handling in `src/Resources/views/checkout/redirect.blade.php`.
- Order creation and automatic invoicing in `src/Http/Controllers/MercadoPagoController.php`.
- The event-driven invoiced-total update in `src/Listeners/InvoiceListener.php`.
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

- Follows Bagisto and Laravel conventions for Bagisto `2.4.2`.
- Preserves checkout, payment, order, and invoice stability.
- Keeps payment configuration, routes, controller logic, and frontend Brick behavior aligned.
- Can be installed and developed independently as a standalone Bagisto payment package.
