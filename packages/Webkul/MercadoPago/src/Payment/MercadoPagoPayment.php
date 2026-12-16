<?php

namespace Webkul\MercadoPago\Payment;

use Illuminate\Support\Facades\Storage;
use Webkul\Checkout\Contracts\Cart as CartContract;
use Webkul\Payment\Payment\Payment;

class MercadoPagoPayment extends Payment
{
    /**
     * Payment method code.
     *
     * @var string
     */
    protected $code = 'mercadopago';

    /**
     * Get redirect URL for the Mercado Pago checkout page.
     */
    public function getRedirectUrl(): string
    {
        return route('mercadopago.redirect');
    }

    /**
     * Get payment method title from configuration.
     */
    public function getTitle(): string
    {
        return $this->getConfigData('title') ?? trans('mercadopago::app.title');
    }

    /**
     * Get payment method description from configuration.
     */
    public function getDescription(): string
    {
        return $this->getConfigData('description') ?? trans('mercadopago::app.description');
    }

    /**
     * Get payment method image/logo.
     */
    public function getImage(): string
    {
        $url = $this->getConfigData('image');

        return $url
            ? Storage::url($url)
            : bagisto_asset('images/mercadopago-payment-icon.png', 'mercadopago');
    }

    /**
     * Get the checkout style configured for the Mercado Pago Brick.
     */
    public function getStyle(): string
    {
        return $this->getConfigData('style') ?: 'default';
    }

    /**
     * Determine if the gateway is running in sandbox mode.
     */
    public function isSandbox(): bool
    {
        return (bool) $this->getConfigData('sandbox');
    }

    /**
     * Get the public key used on the frontend for Mercado Pago Bricks.
     */
    public function getPublicKey(): ?string
    {
        return $this->isSandbox()
            ? $this->getConfigData('test_public_key')
            : $this->getConfigData('public_key');
    }

    /**
     * Get the access token used on the server for Mercado Pago API calls.
     */
    public function getAccessToken(): ?string
    {
        return $this->isSandbox()
            ? $this->getConfigData('test_access_token')
            : $this->getConfigData('access_token');
    }

    /**
     * Determine whether both credentials required for the active mode are configured.
     */
    public function hasValidCredentials(): bool
    {
        return ! empty($this->getPublicKey())
            && ! empty($this->getAccessToken());
    }

    /**
     * Check if the payment method is available for the current cart.
     */
    public function isAvailable(): bool
    {
        return parent::isAvailable()
            && $this->hasValidCredentials();
    }

    /**
     * Get the secret Mercado Pago signs webhook notifications with.
     */
    public function getWebhookSecret(): ?string
    {
        return $this->getConfigData('webhook_secret');
    }

    /**
     * Get the URL Mercado Pago should notify, or null on a local or private host it cannot reach,
     * since Mercado Pago refuses a payment carrying an unresolvable `notification_url`.
     */
    public function getNotificationUrl(): ?string
    {
        $url = route('mercadopago.webhook');

        $host = parse_url($url, PHP_URL_HOST);

        if (! $host) {
            return null;
        }

        if (in_array($host, ['localhost', '127.0.0.1', '::1'], true)) {
            return null;
        }

        if (
            filter_var($host, FILTER_VALIDATE_IP)
            && ! filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)
        ) {
            return null;
        }

        if (
            str_ends_with($host, '.local')
            || str_ends_with($host, '.test')
        ) {
            return null;
        }

        return $url;
    }

    /**
     * Check a webhook's `x-signature` HMAC against the configured secret; passes when no secret is
     * set, as a notification only prompts a re-read of the payment from Mercado Pago.
     */
    public function verifyWebhookSignature(?string $signature, ?string $requestId, ?string $dataId): bool
    {
        $secret = $this->getWebhookSecret();

        if (empty($secret)) {
            return true;
        }

        $signature = $this->normalizeSignaturePart($signature);
        $requestId = $this->normalizeSignaturePart($requestId);
        $dataId = $this->normalizeSignaturePart($dataId);

        if (! $signature) {
            return false;
        }

        $timestamp = null;

        $hashes = [];

        foreach (explode(',', $signature) as $part) {
            $pieces = explode('=', $part, 2);

            if (count($pieces) !== 2) {
                continue;
            }

            $key = strtolower(trim($pieces[0]));

            $value = trim($pieces[1]);

            if (
                $key === ''
                || $value === ''
            ) {
                continue;
            }

            if ($key === 'ts') {
                $timestamp = $value;
            } elseif (preg_match('/^v\d+$/', $key)) {
                $hashes[$key] = $value;
            }
        }

        if (
            ! $timestamp
            || ! ctype_digit($timestamp)
            || empty($hashes['v1'])
        ) {
            return false;
        }

        $parts = [];

        if ($dataId !== null) {
            $parts[] = 'id:'.$dataId;
        }

        if ($requestId !== null) {
            $parts[] = 'request-id:'.$requestId;
        }

        $parts[] = 'ts:'.$timestamp;

        return hash_equals(
            hash_hmac('sha256', implode(';', $parts).';', $secret),
            $hashes['v1']
        );
    }

    /**
     * Get the currency the payment is charged in, the base currency the order is recorded against.
     */
    public function getCurrency(CartContract $cart): string
    {
        return strtoupper($cart->base_currency_code ?: core()->getBaseCurrencyCode());
    }

    /**
     * Get the number of decimals the given currency is charged with.
     */
    public function getCurrencyDecimal(?string $currencyCode = null): int
    {
        if ($currencyCode) {
            $currency = core()->getAllCurrencies()->firstWhere('code', strtoupper($currencyCode));

            if ($currency) {
                return $currency->decimal ?? 2;
            }
        }

        return core()->getBaseCurrency()?->decimal ?? 2;
    }

    /**
     * Get the amount to charge for the given cart, the single source of the figure charged.
     */
    public function getAmount(CartContract $cart): float
    {
        return round(
            (float) $cart->base_grand_total,
            $this->getCurrencyDecimal($this->getCurrency($cart))
        );
    }

    /**
     * Check that an amount reported by Mercado Pago is the amount the cart is worth.
     */
    public function amountMatches(CartContract $cart, mixed $amount): bool
    {
        if (! is_numeric($amount)) {
            return false;
        }

        $decimal = $this->getCurrencyDecimal($this->getCurrency($cart));

        return round((float) $amount, $decimal) === $this->getAmount($cart);
    }

    /**
     * Build the reference Mercado Pago carries for the cart being paid for.
     */
    public function getExternalReference(CartContract $cart): string
    {
        return 'cart_'.$cart->id;
    }

    /**
     * Read the cart id back out of a Mercado Pago external reference.
     */
    public function parseCartId(?string $reference): ?int
    {
        if (
            ! $reference
            || ! str_starts_with($reference, 'cart_')
        ) {
            return null;
        }

        $cartId = substr($reference, strlen('cart_'));

        return ctype_digit($cartId) ? (int) $cartId : null;
    }

    /**
     * Trim a signature input down to a non-empty string, or nothing when it is absent.
     */
    protected function normalizeSignaturePart(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }
}
