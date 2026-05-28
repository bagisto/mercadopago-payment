<?php

use Webkul\Checkout\Facades\Cart;
use Webkul\Core\Models\CoreConfig;
use Webkul\MercadoPago\Payment\MercadoPagoSDK;
use Webkul\Sales\Models\Invoice;
use Webkul\Sales\Models\Order;

beforeEach(function () {
    CoreConfig::query()->delete();

    app()->forgetInstance('core');

    CoreConfig::factory()->create([
        'code' => 'sales.payment_methods.mercadopago.active',
        'value' => '1',
        'channel_code' => 'default',
    ]);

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
});

afterEach(function () {
    Mockery::close();
});

it('redirects to cart when checkout cannot start without cart', function () {
    Cart::shouldReceive('getCart')->andReturn(null);

    $response = $this->get(route('mercadopago.redirect'));

    $response->assertRedirect(route('shop.checkout.cart.index'))
        ->assertSessionHas('error');
});

it('redirects to cart when the public key is not configured', function () {
    CoreConfig::query()->delete();

    app()->forgetInstance('core');

    CoreConfig::factory()->create([
        'code' => 'sales.payment_methods.mercadopago.active',
        'value' => '1',
        'channel_code' => 'default',
    ]);

    CoreConfig::factory()->create([
        'code' => 'sales.payment_methods.mercadopago.sandbox',
        'value' => '1',
        'channel_code' => 'default',
    ]);

    $cart = $this->createCartWithItems('mercadopago');

    Cart::shouldReceive('getCart')->andReturn($cart);

    $response = $this->get(route('mercadopago.redirect'));

    $response->assertRedirect(route('shop.checkout.cart.index'))
        ->assertSessionHas('error');
});

it('renders the mercadopago checkout redirect view for an active cart', function () {
    $cart = $this->createCartWithItems('mercadopago');

    Cart::shouldReceive('getCart')->andReturn($cart);

    $response = $this->get(route('mercadopago.redirect'));

    $response->assertOk()
        ->assertViewIs('mercadopago::checkout.redirect');
});

it('successfully creates the order and invoice after approved payment', function () {
    $cart = $this->createCartWithItems('mercadopago');

    Cart::shouldReceive('hasError')->once()->andReturn(false);
    Cart::shouldReceive('collectTotals')->once()->andReturnSelf();
    Cart::shouldReceive('getCart')->andReturn($cart);
    Cart::shouldReceive('deActivateCart')->once()->andReturnNull();

    $response = $this->post(route('mercadopago.create-order'));

    $response->assertOk()
        ->assertJson([
            'redirect' => true,
            'redirect_url' => route('shop.checkout.onepage.success'),
        ]);

    $order = Order::where('cart_id', $cart->id)->first();

    expect($order)->not->toBeNull()
        ->and($order->status)->toBe('processing')
        ->and($order->customer_id)->toBe($cart->customer_id);

    $invoice = Invoice::where('order_id', $order->id)->first();

    expect($invoice)->not->toBeNull()
        ->and($invoice->state)->toBe('paid');
});

it('returns cart redirect when cart has error', function () {
    Cart::shouldReceive('hasError')->andReturn(true);

    $response = $this->post(route('mercadopago.create-order'));

    $response->assertStatus(403)
        ->assertJson([
            'redirect_url' => route('shop.checkout.cart.index'),
        ]);
});

it('redirects to cart when payment is cancelled', function () {
    $response = $this->get(route('mercadopago.cancel'));

    $response->assertRedirect(route('shop.checkout.cart.index'))
        ->assertSessionHas('error');
});

it('processes mercadopago card payment with mocked SDK', function () {
    $mockPayment = (object) [
        'id' => 'mp_payment_123',
        'status' => 'approved',
        'status_detail' => 'accredited',
    ];

    $mockSDK = $this->mock(MercadoPagoSDK::class)->makePartial();
    $mockSDK->shouldReceive('setAccessToken')->once();
    $mockSDK->shouldReceive('processPayment')->once()->andReturn($mockPayment);

    $this->app->instance(MercadoPagoSDK::class, $mockSDK);

    $response = $this->postJson(route('mercadopago.process-payment-card'), [
        'transaction_amount' => 120.5,
        'token' => 'token_test_123',
        'payment_method_id' => 'visa',
        'issuer_id' => 12,
        'installments' => 1,
        'cardholderName' => 'John Doe',
        'payer' => [
            'email' => 'john@example.com',
            'identification' => [
                'type' => 'CPF',
                'number' => '12345678901',
            ],
        ],
    ]);

    $response->assertOk()
        ->assertJson([
            'id' => 'mp_payment_123',
            'status' => 'approved',
            'status_detail' => 'accredited',
        ]);
});

it('returns error when mercadopago card payment fails', function () {
    $mockSDK = $this->mock(MercadoPagoSDK::class)->makePartial();
    $mockSDK->shouldReceive('setAccessToken')->once();
    $mockSDK->shouldReceive('processPayment')
        ->once()
        ->andThrow(new Exception('Mocked payment failure'));

    $this->app->instance(MercadoPagoSDK::class, $mockSDK);

    $response = $this->postJson(route('mercadopago.process-payment-card'), [
        'transaction_amount' => 120.5,
        'token' => 'token_test_123',
        'payment_method_id' => 'visa',
        'issuer_id' => 12,
        'installments' => 1,
        'cardholderName' => 'John Doe',
        'payer' => [
            'email' => 'john@example.com',
            'identification' => [
                'type' => 'CPF',
                'number' => '12345678901',
            ],
        ],
    ]);

    $response->assertStatus(422)
        ->assertJson([
            'error' => 'Mocked payment failure',
        ]);
});
