<?php

use Webkul\Checkout\Facades\Cart;
use Webkul\Core\Models\CoreConfig;
use Webkul\MercadoPago\Http\Controllers\MercadoPagoController;
use Webkul\MercadoPago\Payment\MercadoPagoSDK;
use Webkul\Sales\Models\Invoice;
use Webkul\Sales\Models\Order;

beforeEach(function () {
    CoreConfig::query()->delete();

    app()->forgetInstance('core');

    foreach ([
        'active' => '1',
        'sandbox' => '1',
        'test_public_key' => 'TEST-public-key',
        'test_access_token' => 'TEST-access-token',
    ] as $field => $value) {
        CoreConfig::factory()->create([
            'code' => 'sales.payment_methods.mercadopago.'.$field,
            'value' => $value,
            'channel_code' => 'default',
        ]);
    }

    app()->forgetInstance('core');
});

afterEach(function () {
    Mockery::close();
});

/**
 * Stand in for a payment Mercado Pago reports back for the given cart.
 */
function mercadoPagoPayment($cart, array $overrides = [])
{
    return (object) array_merge([
        'id' => 'mp_payment_123',
        'status' => 'approved',
        'status_detail' => 'accredited',
        'transaction_amount' => round((float) $cart->base_grand_total, 2),
        'currency_id' => strtoupper($cart->base_currency_code ?: core()->getBaseCurrencyCode()),
        'external_reference' => 'cart_'.$cart->id,
        'payment_method_id' => 'visa',
    ], $overrides);
}

/**
 * Register an SDK double that returns the given payment when the module reads it back.
 */
function mockMercadoPagoSDK($processed = null, $found = null)
{
    $mock = Mockery::mock(MercadoPagoSDK::class);

    $mock->shouldReceive('setAccessToken')->andReturnNull();

    if ($processed !== null) {
        $mock->shouldReceive('processPayment')->andReturn($processed);
    }

    if ($found !== null) {
        $mock->shouldReceive('findPayment')->andReturn($found);
    }

    app()->instance(MercadoPagoSDK::class, $mock);

    return $mock;
}

it('redirects to cart when checkout cannot start without cart', function () {
    Cart::shouldReceive('getCart')->andReturn(null);
    Cart::shouldReceive('hasError')->andReturn(false);
    Cart::shouldReceive('requiresSignInToCheckout')->andReturn(false);

    $response = $this->get(route('mercadopago.redirect'));

    $response->assertRedirect(route('shop.checkout.cart.index'))
        ->assertSessionHas('error');
});

it('redirects to cart when the credentials are not configured', function () {
    CoreConfig::query()->delete();

    app()->forgetInstance('core');

    CoreConfig::factory()->create([
        'code' => 'sales.payment_methods.mercadopago.active',
        'value' => '1',
        'channel_code' => 'default',
    ]);

    app()->forgetInstance('core');

    $cart = $this->createCartWithItems('mercadopago');

    Cart::shouldReceive('getCart')->andReturn($cart);

    Cart::shouldReceive('hasError')->andReturn(false);

    Cart::shouldReceive('requiresSignInToCheckout')->andReturn(false);

    $response = $this->get(route('mercadopago.redirect'));

    $response->assertRedirect(route('shop.checkout.cart.index'))
        ->assertSessionHas('error');
});

it('renders the mercadopago checkout redirect view for an active cart', function () {
    $cart = $this->createCartWithItems('mercadopago');

    Cart::shouldReceive('getCart')->andReturn($cart);

    Cart::shouldReceive('hasError')->andReturn(false);

    Cart::shouldReceive('requiresSignInToCheckout')->andReturn(false);

    $response = $this->get(route('mercadopago.redirect'));

    $response->assertOk()
        ->assertViewIs('mercadopago::checkout.redirect');
});

it('redirects to cart when the cart is not paying with mercadopago', function () {
    $cart = $this->createCartWithItems('cashondelivery');

    Cart::shouldReceive('getCart')->andReturn($cart);

    Cart::shouldReceive('hasError')->andReturn(false);

    Cart::shouldReceive('requiresSignInToCheckout')->andReturn(false);

    $response = $this->get(route('mercadopago.redirect'));

    $response->assertRedirect(route('shop.checkout.cart.index'))
        ->assertSessionHas('error');
});

it('creates the order and invoice once mercadopago confirms the payment', function () {
    $cart = $this->createCartWithItems('mercadopago');

    mockMercadoPagoSDK(null, mercadoPagoPayment($cart));

    Cart::shouldReceive('hasError')->andReturn(false);
    Cart::shouldReceive('collectTotals')->andReturnSelf();
    Cart::shouldReceive('getCart')->andReturn($cart);
    Cart::shouldReceive('requiresSignInToCheckout')->andReturn(false);
    Cart::shouldReceive('haveMinimumOrderAmount')->andReturn(true);
    Cart::shouldReceive('deActivateCart')->andReturnNull();
    Cart::shouldReceive('removeBuyNowItemsFromBasket')->andReturnNull();

    $response = $this->withSession([MercadoPagoController::PAYMENT_SESSION_KEY.'.'.$cart->id => 'mp_payment_123'])
        ->post(route('mercadopago.create_order'));

    $response->assertOk()
        ->assertJson([
            'redirect' => true,
            'redirect_url' => route('shop.checkout.onepage.success'),
        ]);

    $order = Order::where('cart_id', $cart->id)->first();

    expect($order)->not->toBeNull()
        ->and($order->status)->toBe('processing')
        ->and($order->payment->additional['mercadopago_payment_id'])->toBe('mp_payment_123');

    $invoice = Invoice::where('order_id', $order->id)->first();

    expect($invoice)->not->toBeNull()
        ->and($invoice->state)->toBe('paid');

    $this->assertDatabaseHas('order_transactions', [
        'order_id' => $order->id,
        'transaction_id' => 'mp_payment_123',
        'payment_method' => 'mercadopago',
    ]);
});

it('refuses to create an order when no payment was captured', function () {
    $cart = $this->createCartWithItems('mercadopago');

    Cart::shouldReceive('hasError')->andReturn(false);
    Cart::shouldReceive('getCart')->andReturn($cart);
    Cart::shouldReceive('requiresSignInToCheckout')->andReturn(false);

    $response = $this->post(route('mercadopago.create_order'));

    $response->assertStatus(403);

    expect(Order::where('cart_id', $cart->id)->first())->toBeNull();
});

it('refuses to create an order when mercadopago does not report the payment approved', function () {
    $cart = $this->createCartWithItems('mercadopago');

    mockMercadoPagoSDK(null, mercadoPagoPayment($cart, ['status' => 'rejected']));

    Cart::shouldReceive('hasError')->andReturn(false);
    Cart::shouldReceive('getCart')->andReturn($cart);
    Cart::shouldReceive('requiresSignInToCheckout')->andReturn(false);

    $response = $this->withSession([MercadoPagoController::PAYMENT_SESSION_KEY.'.'.$cart->id => 'mp_payment_123'])
        ->post(route('mercadopago.create_order'));

    $response->assertStatus(403);

    expect(Order::where('cart_id', $cart->id)->first())->toBeNull();
});

it('refuses to create an order when the captured amount is not what the cart is worth', function () {
    $cart = $this->createCartWithItems('mercadopago');

    mockMercadoPagoSDK(null, mercadoPagoPayment($cart, ['transaction_amount' => 0.01]));

    Cart::shouldReceive('hasError')->andReturn(false);
    Cart::shouldReceive('getCart')->andReturn($cart);
    Cart::shouldReceive('requiresSignInToCheckout')->andReturn(false);

    $response = $this->withSession([MercadoPagoController::PAYMENT_SESSION_KEY.'.'.$cart->id => 'mp_payment_123'])
        ->post(route('mercadopago.create_order'));

    $response->assertStatus(403);

    expect(Order::where('cart_id', $cart->id)->first())->toBeNull();
});

it('refuses to create an order when the payment belongs to another cart', function () {
    $cart = $this->createCartWithItems('mercadopago');

    mockMercadoPagoSDK(null, mercadoPagoPayment($cart, ['external_reference' => 'cart_'.($cart->id + 1)]));

    Cart::shouldReceive('hasError')->andReturn(false);
    Cart::shouldReceive('getCart')->andReturn($cart);
    Cart::shouldReceive('requiresSignInToCheckout')->andReturn(false);

    $response = $this->withSession([MercadoPagoController::PAYMENT_SESSION_KEY.'.'.$cart->id => 'mp_payment_123'])
        ->post(route('mercadopago.create_order'));

    $response->assertStatus(403);

    expect(Order::where('cart_id', $cart->id)->first())->toBeNull();
});

it('does not place a second order for a cart already ordered', function () {
    $cart = $this->createCartWithItems('mercadopago');

    mockMercadoPagoSDK(null, mercadoPagoPayment($cart));

    Cart::shouldReceive('hasError')->andReturn(false);
    Cart::shouldReceive('collectTotals')->andReturnSelf();
    Cart::shouldReceive('getCart')->andReturn($cart);
    Cart::shouldReceive('requiresSignInToCheckout')->andReturn(false);
    Cart::shouldReceive('haveMinimumOrderAmount')->andReturn(true);
    Cart::shouldReceive('deActivateCart')->andReturnNull();
    Cart::shouldReceive('removeBuyNowItemsFromBasket')->andReturnNull();

    $this->withSession([MercadoPagoController::PAYMENT_SESSION_KEY.'.'.$cart->id => 'mp_payment_123'])
        ->post(route('mercadopago.create_order'))
        ->assertOk();

    $this->withSession([MercadoPagoController::PAYMENT_SESSION_KEY.'.'.$cart->id => 'mp_payment_123'])
        ->post(route('mercadopago.create_order'))
        ->assertOk();

    expect(Order::where('cart_id', $cart->id)->count())->toBe(1);
});

it('returns cart redirect when cart has error', function () {
    $cart = $this->createCartWithItems('mercadopago');

    Cart::shouldReceive('getCart')->andReturn($cart);
    Cart::shouldReceive('hasError')->andReturn(true);

    $response = $this->post(route('mercadopago.create_order'));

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

it('charges the cart total rather than the amount the browser asks for', function () {
    $cart = $this->createCartWithItems('mercadopago');

    Cart::shouldReceive('getCart')->andReturn($cart);

    Cart::shouldReceive('hasError')->andReturn(false);

    Cart::shouldReceive('requiresSignInToCheckout')->andReturn(false);

    Cart::shouldReceive('collectTotals')->andReturnSelf();

    Cart::shouldReceive('haveMinimumOrderAmount')->andReturn(true);

    $captured = null;

    $mock = Mockery::mock(MercadoPagoSDK::class);
    $mock->shouldReceive('setAccessToken')->andReturnNull();
    $mock->shouldReceive('processPayment')
        ->andReturnUsing(function ($data) use (&$captured, $cart) {
            $captured = $data;

            return mercadoPagoPayment($cart);
        });

    app()->instance(MercadoPagoSDK::class, $mock);

    $this->postJson(route('mercadopago.process_payment_card'), [
        'transaction_amount' => 0.01,
        'token' => 'token_test_123',
        'payment_method_id' => 'visa',
        'issuer_id' => 12,
        'installments' => 1,
        'cardholderName' => 'John Doe',
        'payer' => [
            'email' => 'john@example.com',
            'identification' => ['type' => 'CPF', 'number' => '12345678901'],
        ],
    ])->assertOk();

    expect($captured['transaction_amount'])->toBe(round((float) $cart->base_grand_total, 2))
        ->and($captured['external_reference'])->toBe('cart_'.$cart->id);
});

it('processes mercadopago card payment with mocked SDK', function () {
    $cart = $this->createCartWithItems('mercadopago');

    Cart::shouldReceive('getCart')->andReturn($cart);

    Cart::shouldReceive('hasError')->andReturn(false);

    Cart::shouldReceive('requiresSignInToCheckout')->andReturn(false);

    Cart::shouldReceive('collectTotals')->andReturnSelf();

    Cart::shouldReceive('haveMinimumOrderAmount')->andReturn(true);

    mockMercadoPagoSDK(mercadoPagoPayment($cart));

    $response = $this->postJson(route('mercadopago.process_payment_card'), [
        'token' => 'token_test_123',
        'payment_method_id' => 'visa',
        'issuer_id' => 12,
        'installments' => 1,
        'cardholderName' => 'John Doe',
        'payer' => [
            'email' => 'john@example.com',
            'identification' => ['type' => 'CPF', 'number' => '12345678901'],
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
    $cart = $this->createCartWithItems('mercadopago');

    Cart::shouldReceive('getCart')->andReturn($cart);

    Cart::shouldReceive('hasError')->andReturn(false);

    Cart::shouldReceive('requiresSignInToCheckout')->andReturn(false);

    Cart::shouldReceive('collectTotals')->andReturnSelf();

    Cart::shouldReceive('haveMinimumOrderAmount')->andReturn(true);

    $mock = Mockery::mock(MercadoPagoSDK::class);
    $mock->shouldReceive('setAccessToken')->andReturnNull();
    $mock->shouldReceive('processPayment')->andThrow(new Exception('Mocked payment failure'));

    app()->instance(MercadoPagoSDK::class, $mock);

    $response = $this->postJson(route('mercadopago.process_payment_card'), [
        'token' => 'token_test_123',
        'payment_method_id' => 'visa',
        'issuer_id' => 12,
        'installments' => 1,
        'cardholderName' => 'John Doe',
        'payer' => [
            'email' => 'john@example.com',
            'identification' => ['type' => 'CPF', 'number' => '12345678901'],
        ],
    ]);

    $response->assertStatus(422);

    expect($response->json('error'))->toBeNull();
});

it('rejects a card payment request that is missing the card token', function () {
    $cart = $this->createCartWithItems('mercadopago');

    Cart::shouldReceive('getCart')->andReturn($cart);

    Cart::shouldReceive('hasError')->andReturn(false);

    Cart::shouldReceive('requiresSignInToCheckout')->andReturn(false);

    Cart::shouldReceive('collectTotals')->andReturnSelf();

    Cart::shouldReceive('haveMinimumOrderAmount')->andReturn(true);

    $this->postJson(route('mercadopago.process_payment_card'), [
        'payment_method_id' => 'visa',
    ])->assertStatus(422);
});

it('does not charge the card when the cart has an error', function () {
    $cart = $this->createCartWithItems('mercadopago');

    Cart::shouldReceive('getCart')->andReturn($cart);

    Cart::shouldReceive('hasError')->andReturn(true);

    $mock = Mockery::mock(MercadoPagoSDK::class);
    $mock->shouldNotReceive('processPayment');

    app()->instance(MercadoPagoSDK::class, $mock);

    $this->postJson(route('mercadopago.process_payment_card'), [
        'token' => 'token_test_123',
        'payment_method_id' => 'visa',
    ])->assertStatus(422)
        ->assertJson(['redirect_url' => route('shop.checkout.cart.index')]);
});

it('does not settle a cart with a payment captured for another cart', function () {
    $cart = $this->createCartWithItems('mercadopago');

    mockMercadoPagoSDK(null, mercadoPagoPayment($cart));

    Cart::shouldReceive('getCart')->andReturn($cart);
    Cart::shouldReceive('hasError')->andReturn(false);

    $this->withSession([MercadoPagoController::PAYMENT_SESSION_KEY.'.'.($cart->id + 1) => 'mp_payment_123'])
        ->post(route('mercadopago.create_order'))
        ->assertStatus(403);

    expect(Order::where('cart_id', $cart->id)->first())->toBeNull();
});

/**
 * Sign a notification the way Mercado Pago documents it:
 * HMAC-SHA256 of `id:<data.id>;request-id:<x-request-id>;ts:<ts>;` keyed with the webhook secret.
 */
function mercadoPagoSignature(string $dataId, string $requestId, string $ts, string $secret): string
{
    $hash = hash_hmac('sha256', 'id:'.$dataId.';request-id:'.$requestId.';ts:'.$ts.';', $secret);

    return "ts={$ts},v1={$hash}";
}

it('creates the order from a webhook when the customer never came back', function () {
    $cart = $this->createCartWithItems('mercadopago');

    mockMercadoPagoSDK(null, mercadoPagoPayment($cart));

    $response = $this->postJson(route('mercadopago.webhook'), [
        'type' => 'payment',
        'action' => 'payment.created',
        'data' => ['id' => 'mp_payment_123'],
    ]);

    $response->assertOk()->assertJsonPath('status', 'order_created');

    $order = Order::where('cart_id', $cart->id)->first();

    expect($order)->not->toBeNull()
        ->and($order->status)->toBe('processing')
        ->and($order->payment->additional['mercadopago_payment_id'])->toBe('mp_payment_123');

    $this->assertDatabaseHas('order_transactions', [
        'order_id' => $order->id,
        'transaction_id' => 'mp_payment_123',
    ]);
});

it('accepts the legacy ipn shape', function () {
    $cart = $this->createCartWithItems('mercadopago');

    mockMercadoPagoSDK(null, mercadoPagoPayment($cart));

    $this->postJson(route('mercadopago.webhook').'?topic=payment&id=mp_payment_123')
        ->assertOk()
        ->assertJsonPath('status', 'order_created');

    expect(Order::where('cart_id', $cart->id)->count())->toBe(1);
});

it('reads the payment id from the data.id url parameter php rewrites to data_id', function () {
    $cart = $this->createCartWithItems('mercadopago');

    mockMercadoPagoSDK(null, mercadoPagoPayment($cart));

    $this->postJson(route('mercadopago.webhook').'?data.id=mp_payment_123&type=payment')
        ->assertOk()
        ->assertJsonPath('status', 'order_created');

    expect(Order::where('cart_id', $cart->id)->count())->toBe(1);
});

it('never mistakes the notification id for the payment id', function () {
    $cart = $this->createCartWithItems('mercadopago');

    mockMercadoPagoSDK(null, mercadoPagoPayment($cart));

    $this->postJson(route('mercadopago.webhook'), [
        'id' => 12345,
        'type' => 'payment',
        'action' => 'payment.created',
    ])->assertOk()->assertJsonPath('status', 'ignored');

    expect(Order::where('cart_id', $cart->id)->first())->toBeNull();
});

it('ignores notifications that are not about a payment', function () {
    $cart = $this->createCartWithItems('mercadopago');

    $this->postJson(route('mercadopago.webhook'), [
        'type' => 'merchant_order',
        'data' => ['id' => 'mo_1'],
    ])->assertOk()->assertJsonPath('status', 'ignored');

    expect(Order::where('cart_id', $cart->id)->first())->toBeNull();
});

it('does not create an order from a webhook for a payment that is not approved', function () {
    $cart = $this->createCartWithItems('mercadopago');

    mockMercadoPagoSDK(null, mercadoPagoPayment($cart, ['status' => 'in_process']));

    $this->postJson(route('mercadopago.webhook'), [
        'type' => 'payment',
        'data' => ['id' => 'mp_payment_123'],
    ])->assertOk()->assertJsonPath('status', 'payment_not_approved');

    expect(Order::where('cart_id', $cart->id)->first())->toBeNull();
});

it('does not create an order from a webhook when the captured amount is wrong', function () {
    $cart = $this->createCartWithItems('mercadopago');

    mockMercadoPagoSDK(null, mercadoPagoPayment($cart, ['transaction_amount' => 0.01]));

    $this->postJson(route('mercadopago.webhook'), [
        'type' => 'payment',
        'data' => ['id' => 'mp_payment_123'],
    ])->assertOk()->assertJsonPath('status', 'payment_not_confirmed');

    expect(Order::where('cart_id', $cart->id)->first())->toBeNull();
});

it('reports the existing order instead of placing a second one', function () {
    $cart = $this->createCartWithItems('mercadopago');

    mockMercadoPagoSDK(null, mercadoPagoPayment($cart));

    $this->postJson(route('mercadopago.webhook'), [
        'type' => 'payment',
        'data' => ['id' => 'mp_payment_123'],
    ])->assertOk()->assertJsonPath('status', 'order_created');

    $this->postJson(route('mercadopago.webhook'), [
        'type' => 'payment',
        'data' => ['id' => 'mp_payment_123'],
    ])->assertOk()->assertJsonPath('status', 'order_already_exists');

    expect(Order::where('cart_id', $cart->id)->count())->toBe(1);
});

it('rejects a webhook whose signature does not hold when a secret is configured', function () {
    CoreConfig::factory()->create([
        'code' => 'sales.payment_methods.mercadopago.webhook_secret',
        'value' => 'a-secret',
        'channel_code' => 'default',
    ]);

    app()->forgetInstance('core');

    $cart = $this->createCartWithItems('mercadopago');

    mockMercadoPagoSDK(null, mercadoPagoPayment($cart));

    $this->withHeaders([
        'x-signature' => mercadoPagoSignature('mp_payment_123', 'req-1', '1742505638683', 'the-wrong-secret'),
        'x-request-id' => 'req-1',
    ])->postJson(route('mercadopago.webhook').'?data.id=mp_payment_123', [
        'type' => 'payment',
        'data' => ['id' => 'mp_payment_123'],
    ])->assertStatus(401);

    expect(Order::where('cart_id', $cart->id)->first())->toBeNull();
});

it('accepts a webhook carrying a signature that holds', function () {
    CoreConfig::factory()->create([
        'code' => 'sales.payment_methods.mercadopago.webhook_secret',
        'value' => 'a-secret',
        'channel_code' => 'default',
    ]);

    app()->forgetInstance('core');

    $cart = $this->createCartWithItems('mercadopago');

    mockMercadoPagoSDK(null, mercadoPagoPayment($cart));

    $this->withHeaders([
        'x-signature' => mercadoPagoSignature('mp_payment_123', 'req-1', '1742505638683', 'a-secret'),
        'x-request-id' => 'req-1',
    ])->postJson(route('mercadopago.webhook').'?data.id=mp_payment_123', [
        'type' => 'payment',
        'data' => ['id' => 'mp_payment_123'],
    ])->assertOk()->assertJsonPath('status', 'order_created');

    expect(Order::where('cart_id', $cart->id)->count())->toBe(1);
});

it('does not settle a webhook against a cart that is no longer active', function () {
    $cart = $this->createCartWithItems('mercadopago');

    $cart->update(['is_active' => 0]);

    mockMercadoPagoSDK(null, mercadoPagoPayment($cart));

    $this->postJson(route('mercadopago.webhook'), [
        'type' => 'payment',
        'data' => ['id' => 'mp_payment_123'],
    ])->assertOk()->assertJsonPath('status', 'payment_not_confirmed');

    expect(Order::where('cart_id', $cart->id)->first())->toBeNull();
});

it('installs the module and reports it available once credentials are configured', function () {
    $this->artisan('mercadopago:install', ['--skip-publish' => true])
        ->expectsOutputToContain('Installing Mercado Pago.')
        ->assertSuccessful();
});

it('reports the module as not yet available when credentials are missing', function () {
    CoreConfig::query()->delete();

    app()->forgetInstance('core');

    CoreConfig::factory()->create([
        'code' => 'sales.payment_methods.mercadopago.active',
        'value' => '1',
        'channel_code' => 'default',
    ]);

    app()->forgetInstance('core');

    $this->artisan('mercadopago:install', ['--skip-publish' => true])
        ->expectsOutputToContain('not yet available at checkout')
        ->assertSuccessful();
});
