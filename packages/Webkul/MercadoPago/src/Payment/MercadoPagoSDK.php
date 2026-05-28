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
     * Configure the Mercado Pago SDK with the given access token.
     */
    public function setAccessToken(string $token): void
    {
        $this->accessToken = $token;

        MercadoPagoSDKClient::setAccessToken($token);
    }

    /**
     * Submit a payment to Mercado Pago and return the saved payment entity.
     *
     * Returns the Mercado Pago Payment entity in production; typed loosely as
     * `object` so the SDK's manager-dependent setters can be bypassed in tests.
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
}
