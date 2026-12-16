<?php

namespace Webkul\MercadoPago\Payment;

use MercadoPago\Payment as MercadoPagoPaymentSDK;
use MercadoPago\SDK as MercadoPagoSDKClient;

class MercadoPagoSDK
{
    /**
     * Access token currently configured on the Mercado Pago SDK.
     */
    protected string $accessToken = '';

    /**
     * Configure the Mercado Pago SDK with the given access token, once per token per request.
     */
    public function setAccessToken(string $token): void
    {
        if ($this->accessToken === $token) {
            return;
        }

        $this->accessToken = $token;

        MercadoPagoSDKClient::setAccessToken($token);
    }

    /**
     * Submit a payment to Mercado Pago and return the saved payment entity.
     */
    public function processPayment(array $paymentData): object
    {
        $payment = new MercadoPagoPaymentSDK;

        foreach ($paymentData as $key => $value) {
            $payment->{$key} = $value;
        }

        $payment->save();

        return $payment;
    }

    /**
     * Read a payment back from Mercado Pago, the only account of a payment the module trusts.
     */
    public function findPayment(string $paymentId): ?object
    {
        $payment = MercadoPagoPaymentSDK::find_by_id($paymentId);

        return $payment ?: null;
    }
}
