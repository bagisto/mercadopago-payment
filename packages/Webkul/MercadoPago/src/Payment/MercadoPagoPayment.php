<?php

namespace Webkul\MercadoPago\Payment;

use Illuminate\Support\Facades\Storage;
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
        return ! empty($this->getPublicKey()) && ! empty($this->getAccessToken());
    }

    /**
     * Check if the payment method is available for the current cart.
     */
    public function isAvailable(): bool
    {
        return parent::isAvailable() && $this->hasValidCredentials();
    }
}
