<?php

use Webkul\Core\Models\CoreConfig;
use Webkul\MercadoPago\Payment\MercadoPagoPayment;

beforeEach(function () {
    CoreConfig::query()->delete();

    app()->forgetInstance('core');

    $this->mercadoPago = app(MercadoPagoPayment::class);
});

it('returns the correct payment method code', function () {
    expect($this->mercadoPago->getCode())->toBe('mercadopago');
});

it('returns the payment method title from configuration', function () {
    CoreConfig::factory()->create([
        'code' => 'sales.payment_methods.mercadopago.title',
        'value' => 'Mercado Pago Payment Gateway',
        'channel_code' => 'default',
        'locale_code' => 'en',
    ]);

    app()->forgetInstance('core');

    expect($this->mercadoPago->getTitle())->toBe('Mercado Pago Payment Gateway');
});

it('returns the payment method description from configuration', function () {
    CoreConfig::factory()->create([
        'code' => 'sales.payment_methods.mercadopago.description',
        'value' => 'Pay securely using Mercado Pago',
        'channel_code' => 'default',
        'locale_code' => 'en',
    ]);

    app()->forgetInstance('core');

    expect($this->mercadoPago->getDescription())->toBe('Pay securely using Mercado Pago');
});

it('treats sandbox credentials as valid when both test keys are filled', function () {
    CoreConfig::factory()->create([
        'code' => 'sales.payment_methods.mercadopago.sandbox',
        'value' => '1',
        'channel_code' => 'default',
    ]);

    CoreConfig::factory()->create([
        'code' => 'sales.payment_methods.mercadopago.test_public_key',
        'value' => 'TEST-public-key',
        'channel_code' => 'default',
    ]);

    CoreConfig::factory()->create([
        'code' => 'sales.payment_methods.mercadopago.test_access_token',
        'value' => 'TEST-access-token',
        'channel_code' => 'default',
    ]);

    app()->forgetInstance('core');

    expect($this->mercadoPago->hasValidCredentials())->toBeTrue();
});

it('treats production credentials as valid when both live keys are filled', function () {
    CoreConfig::factory()->create([
        'code' => 'sales.payment_methods.mercadopago.sandbox',
        'value' => '0',
        'channel_code' => 'default',
    ]);

    CoreConfig::factory()->create([
        'code' => 'sales.payment_methods.mercadopago.public_key',
        'value' => 'APP_USR-public-key',
        'channel_code' => 'default',
    ]);

    CoreConfig::factory()->create([
        'code' => 'sales.payment_methods.mercadopago.access_token',
        'value' => 'APP_USR-access-token',
        'channel_code' => 'default',
    ]);

    app()->forgetInstance('core');

    expect($this->mercadoPago->hasValidCredentials())->toBeTrue();
});

it('returns false if sandbox public key is missing', function () {
    CoreConfig::factory()->create([
        'code' => 'sales.payment_methods.mercadopago.sandbox',
        'value' => '1',
        'channel_code' => 'default',
    ]);

    CoreConfig::factory()->create([
        'code' => 'sales.payment_methods.mercadopago.test_public_key',
        'value' => '',
        'channel_code' => 'default',
    ]);

    CoreConfig::factory()->create([
        'code' => 'sales.payment_methods.mercadopago.test_access_token',
        'value' => 'TEST-access-token',
        'channel_code' => 'default',
    ]);

    app()->forgetInstance('core');

    expect($this->mercadoPago->hasValidCredentials())->toBeFalse();
});

it('returns false if sandbox access token is missing', function () {
    CoreConfig::factory()->create([
        'code' => 'sales.payment_methods.mercadopago.sandbox',
        'value' => '1',
        'channel_code' => 'default',
    ]);

    CoreConfig::factory()->create([
        'code' => 'sales.payment_methods.mercadopago.test_public_key',
        'value' => 'TEST-public-key',
        'channel_code' => 'default',
    ]);

    CoreConfig::factory()->create([
        'code' => 'sales.payment_methods.mercadopago.test_access_token',
        'value' => '',
        'channel_code' => 'default',
    ]);

    app()->forgetInstance('core');

    expect($this->mercadoPago->hasValidCredentials())->toBeFalse();
});

it('returns false if production public key is missing', function () {
    CoreConfig::factory()->create([
        'code' => 'sales.payment_methods.mercadopago.sandbox',
        'value' => '0',
        'channel_code' => 'default',
    ]);

    CoreConfig::factory()->create([
        'code' => 'sales.payment_methods.mercadopago.public_key',
        'value' => '',
        'channel_code' => 'default',
    ]);

    CoreConfig::factory()->create([
        'code' => 'sales.payment_methods.mercadopago.access_token',
        'value' => 'APP_USR-access-token',
        'channel_code' => 'default',
    ]);

    app()->forgetInstance('core');

    expect($this->mercadoPago->hasValidCredentials())->toBeFalse();
});

it('returns false if production access token is missing', function () {
    CoreConfig::factory()->create([
        'code' => 'sales.payment_methods.mercadopago.sandbox',
        'value' => '0',
        'channel_code' => 'default',
    ]);

    CoreConfig::factory()->create([
        'code' => 'sales.payment_methods.mercadopago.public_key',
        'value' => 'APP_USR-public-key',
        'channel_code' => 'default',
    ]);

    CoreConfig::factory()->create([
        'code' => 'sales.payment_methods.mercadopago.access_token',
        'value' => '',
        'channel_code' => 'default',
    ]);

    app()->forgetInstance('core');

    expect($this->mercadoPago->hasValidCredentials())->toBeFalse();
});
