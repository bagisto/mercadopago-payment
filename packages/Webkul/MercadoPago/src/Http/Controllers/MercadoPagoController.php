<?php

namespace Webkul\MercadoPago\Http\Controllers;

use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;
use Webkul\CartRule\Exceptions\CouponUsageLimitExceededException;
use Webkul\Checkout\Contracts\Cart as CartContract;
use Webkul\Checkout\Facades\Cart;
use Webkul\Checkout\Repositories\CartRepository;
use Webkul\MercadoPago\Payment\MercadoPagoPayment;
use Webkul\MercadoPago\Payment\MercadoPagoSDK;
use Webkul\Payment\Facades\Payment;
use Webkul\Sales\Contracts\Order as OrderContract;
use Webkul\Sales\Models\Order;
use Webkul\Sales\Repositories\InvoiceRepository;
use Webkul\Sales\Repositories\OrderRepository;
use Webkul\Sales\Repositories\OrderTransactionRepository;
use Webkul\Sales\Transformers\OrderResource;
use Webkul\Shop\Http\Controllers\Controller;

class MercadoPagoController extends Controller
{
    /**
     * Session key prefix holding the id of the payment captured for each cart, keyed by cart id.
     */
    public const PAYMENT_SESSION_KEY = 'mercadopago_payment_id';

    /**
     * Create a new controller instance.
     */
    public function __construct(
        protected CartRepository $cartRepository,
        protected InvoiceRepository $invoiceRepository,
        protected OrderRepository $orderRepository,
        protected OrderTransactionRepository $orderTransactionRepository,
        protected MercadoPagoSDK $mercadoPagoSDK,
        protected MercadoPagoPayment $mercadoPagoPayment,
    ) {}

    /**
     * Render the Mercado Pago redirect/checkout page.
     */
    public function redirect(): View|RedirectResponse
    {
        $cart = Cart::getCart();

        if (! $cart) {
            session()->flash('error', trans('mercadopago::app.response.cart-not-found'));

            return redirect()->route('shop.checkout.cart.index');
        }

        if (Cart::hasError()) {
            return redirect()->route('shop.checkout.cart.index');
        }

        if (Cart::requiresSignInToCheckout()) {
            return redirect()->route('shop.checkout.onepage.index', request()->only('buy_now'));
        }

        if (! $this->mercadoPagoPayment->isAvailable()) {
            session()->flash('error', trans('mercadopago::app.response.configure-settings'));

            return redirect()->route('shop.checkout.cart.index');
        }

        if ($cart->payment?->method !== $this->mercadoPagoPayment->getCode()) {
            session()->flash('error', trans('mercadopago::app.response.specify-payment-method'));

            return redirect()->route('shop.checkout.cart.index');
        }

        return view('mercadopago::checkout.redirect', [
            'cart' => $cart,
            'payment' => $this->mercadoPagoPayment,
        ]);
    }

    /**
     * Handle payment cancellation.
     */
    public function cancel(): RedirectResponse
    {
        if ($cart = Cart::getCart()) {
            session()->forget($this->paymentSessionKey($cart->id));
        }

        session()->flash('error', trans('mercadopago::app.response.payment-cancelled'));

        return redirect()->route('shop.checkout.cart.index');
    }

    /**
     * Process a card payment through the Mercado Pago SDK, charging the cart's own total.
     */
    public function processPaymentCard(Request $request): JsonResponse
    {
        $cart = Cart::getCart();

        if (
            ! $cart
            || ! $this->mercadoPagoPayment->isAvailable()
            || $cart->payment?->method !== $this->mercadoPagoPayment->getCode()
        ) {
            return response()->json([
                'message' => trans('mercadopago::app.response.cart-not-found'),
            ], 422);
        }

        if (Cart::hasError()) {
            return response()->json([
                'redirect_url' => route('shop.checkout.cart.index'),
            ], 422);
        }

        if (Cart::requiresSignInToCheckout()) {
            return response()->json([
                'redirect_url' => route('shop.checkout.onepage.index', $request->only('buy_now')),
            ], 422);
        }

        core()->setCurrentCurrency($cart->cart_currency_code);

        Cart::collectTotals();

        $cart = Cart::getCart();

        try {
            $this->validateOrder();
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'redirect_url' => route('shop.checkout.cart.index'),
            ], 422);
        }

        $validated = $request->validate([
            'token' => ['required', 'string'],
            'payment_method_id' => ['required', 'string'],
            'installments' => ['nullable', 'integer', 'min:1'],
            'issuer_id' => ['nullable'],
            'cardholderName' => ['nullable', 'string'],
            'payer.email' => ['nullable', 'email'],
            'payer.identification.type' => ['nullable', 'string'],
            'payer.identification.number' => ['nullable', 'string'],
        ]);

        try {
            $this->mercadoPagoSDK->setAccessToken($this->mercadoPagoPayment->getAccessToken());

            $payment = $this->mercadoPagoSDK->processPayment([
                'transaction_amount' => $this->mercadoPagoPayment->getAmount($cart),
                'token' => $validated['token'],
                'description' => core()->getCurrentChannel()->name,
                'installments' => (int) ($validated['installments'] ?? 1),
                'payment_method_id' => $validated['payment_method_id'],
                'issuer_id' => (int) ($validated['issuer_id'] ?? 0),
                'external_reference' => $this->mercadoPagoPayment->getExternalReference($cart),
                'notification_url' => $this->mercadoPagoPayment->getNotificationUrl(),
                'payer' => [
                    'email' => $validated['payer']['email'] ?? $cart->customer_email,
                    'identification' => [
                        'type' => $validated['payer']['identification']['type'] ?? null,
                        'number' => $validated['payer']['identification']['number'] ?? null,
                    ],
                    'first_name' => $validated['cardholderName'] ?? null,
                ],
            ]);

            if (! empty($payment->id)) {
                session()->put($this->paymentSessionKey($cart->id), (string) $payment->id);
            }

            return response()->json([
                'id' => $payment->id,
                'status' => $payment->status,
                'status_detail' => $payment->status_detail,
            ]);
        } catch (\Exception $e) {
            report($e);

            return response()->json([
                'message' => trans('mercadopago::app.response.payment-failed'),
            ], 422);
        }
    }

    /**
     * Create the order once Mercado Pago itself confirms the captured payment for this cart.
     */
    public function createOrder(): JsonResponse
    {
        $cart = Cart::getCart();

        if (! $cart) {
            return response()->json([
                'message' => trans('mercadopago::app.response.cart-not-found'),
                'redirect_url' => route('shop.checkout.cart.index'),
            ], 403);
        }

        if (Cart::hasError()) {
            return response()->json([
                'redirect_url' => route('shop.checkout.cart.index'),
            ], 403);
        }

        $payment = $this->approvedPayment(session($this->paymentSessionKey($cart->id)));

        if (
            ! $payment
            || ! $this->paymentSettlesCart($payment, $cart)
        ) {
            return response()->json([
                'message' => trans('mercadopago::app.response.payment-not-confirmed'),
                'redirect_url' => route('shop.checkout.cart.index'),
            ], 403);
        }

        core()->setCurrentCurrency($cart->cart_currency_code);

        Cart::collectTotals();

        try {
            $this->validateOrder();
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'redirect_url' => route('shop.checkout.cart.index'),
            ], 403);
        }

        try {
            $order = $this->placeOrder(Cart::getCart(), $payment);
        } catch (CouponUsageLimitExceededException|LockTimeoutException $e) {
            report($e);

            return response()->json([
                'message' => trans('mercadopago::app.response.order-not-placed'),
                'redirect_url' => route('shop.checkout.cart.index'),
            ], 409);
        }

        if (! $order) {
            return response()->json([
                'message' => trans('mercadopago::app.response.payment-not-confirmed'),
                'redirect_url' => route('shop.checkout.cart.index'),
            ], 403);
        }

        session()->forget($this->paymentSessionKey($cart->id));

        session()->flash('order_id', $order->id);

        return response()->json([
            'redirect' => true,
            'redirect_url' => route('shop.checkout.onepage.success'),
        ]);
    }

    /**
     * Settle a payment Mercado Pago approved after the customer left; answers 200 for anything
     * understood so it is not retried, and 401 for a signature that does not hold.
     */
    public function webhook(Request $request): JsonResponse
    {
        try {
            $paymentId = $this->notifiedPaymentId($request);

            if (! $paymentId) {
                return response()->json(['status' => 'ignored'], 200);
            }

            if (! $this->mercadoPagoPayment->verifyWebhookSignature(
                $request->header('x-signature'),
                $request->header('x-request-id'),
                $paymentId
            )) {
                return response()->json(['status' => 'unauthorized'], 401);
            }

            $payment = $this->approvedPayment($paymentId);

            if (! $payment) {
                return response()->json(['status' => 'payment_not_approved'], 200);
            }

            $cartId = $this->mercadoPagoPayment->parseCartId($payment->external_reference ?? null);

            if (! $cartId) {
                return response()->json(['status' => 'cart_not_found'], 200);
            }

            if ($order = $this->orderRepository->findOneWhere(['cart_id' => $cartId])) {
                return response()->json([
                    'status' => 'order_already_exists',
                    'order_id' => $order->id,
                ], 200);
            }

            $order = $this->settle($cartId, $payment);

            if (! $order) {
                return response()->json(['status' => 'payment_not_confirmed'], 200);
            }

            return response()->json([
                'status' => 'order_created',
                'order_id' => $order->id,
            ], 200);
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['status' => 'error'], 500);
        }
    }

    /**
     * Get the session key holding the payment captured for the given cart.
     */
    protected function paymentSessionKey(int $cartId): string
    {
        return self::PAYMENT_SESSION_KEY.'.'.$cartId;
    }

    /**
     * Read the payment id from a webhook's `data.id` or an IPN's `id`; the body's top-level `id`
     * names the notification, not the payment, and is never read.
     */
    protected function notifiedPaymentId(Request $request): ?string
    {
        if ($topic = $request->query('topic')) {
            if ($topic !== 'payment') {
                return null;
            }

            $id = $request->query('id');

            return $id ? (string) $id : null;
        }

        $type = $request->input('type');

        if (
            $type
            && $type !== 'payment'
        ) {
            return null;
        }

        $id = $request->input('data.id')
            ?? $request->query('data_id')
            ?? $request->input('data_id');

        return $id ? (string) $id : null;
    }

    /**
     * Read a payment back from Mercado Pago, and return it only if Mercado Pago approved it.
     */
    protected function approvedPayment(?string $paymentId): ?object
    {
        $accessToken = $this->mercadoPagoPayment->getAccessToken();

        if (
            ! $paymentId
            || ! $accessToken
        ) {
            return null;
        }

        try {
            $this->mercadoPagoSDK->setAccessToken($accessToken);

            $payment = $this->mercadoPagoSDK->findPayment($paymentId);
        } catch (\Exception $e) {
            report($e);

            return null;
        }

        return ($payment->status ?? null) === 'approved' ? $payment : null;
    }

    /**
     * Check that an approved payment names this cart, for the amount and currency it is worth.
     */
    protected function paymentSettlesCart(object $payment, CartContract $cart): bool
    {
        if ($this->mercadoPagoPayment->parseCartId($payment->external_reference ?? null) !== $cart->id) {
            return false;
        }

        if (! $this->mercadoPagoPayment->amountMatches($cart, $payment->transaction_amount ?? null)) {
            return false;
        }

        $currency = $payment->currency_id ?? null;

        return ! $currency
            || strtoupper((string) $currency) === $this->mercadoPagoPayment->getCurrency($cart);
    }

    /**
     * Settle a confirmed payment against its cart outside any session, skipping checkout validation
     * because the money is already taken.
     */
    protected function settle(int $cartId, object $payment): ?OrderContract
    {
        $cart = $this->cartRepository->find($cartId);

        if (
            ! $cart
            || (
                ! $cart->is_active
                && ! $cart->is_buy_now
            )
        ) {
            return null;
        }

        Cart::setCart($cart);

        core()->setCurrentCurrency($cart->cart_currency_code);

        Cart::collectTotals();

        $cart = Cart::getCart();

        if (
            ! $cart
            || ! $this->paymentSettlesCart($payment, $cart)
        ) {
            return null;
        }

        return $this->placeOrder($cart, $payment);
    }

    /**
     * Turn a confirmed payment into an order once, however many times it is reported.
     */
    protected function placeOrder(CartContract $cart, object $payment): ?OrderContract
    {
        return Cache::lock('mercadopago.order.'.$cart->id, 30)->block(10, function () use ($cart, $payment) {
            if ($order = $this->orderRepository->findOneWhere(['cart_id' => $cart->id])) {
                return $order;
            }

            $data = (new OrderResource($cart))->jsonSerialize();

            $data['payment']['additional'] = [
                'mercadopago_payment_id' => (string) $payment->id,
                'mercadopago_status' => $payment->status,
                'mercadopago_status_detail' => $payment->status_detail ?? null,
            ];

            $order = $this->orderRepository->create($data);

            $this->orderRepository->update(['status' => Order::STATUS_PROCESSING], $order->id);

            if ($order->canInvoice()) {
                $invoice = $this->invoiceRepository->create($this->prepareInvoiceData($order));

                $this->orderTransactionRepository->create([
                    'transaction_id' => (string) $payment->id,
                    'status' => $payment->status,
                    'type' => $order->payment->method,
                    'payment_method' => $order->payment->method,
                    'order_id' => $order->id,
                    'invoice_id' => $invoice->id,
                    'amount' => $order->base_grand_total,
                    'data' => json_encode([
                        'id' => $payment->id,
                        'status' => $payment->status,
                        'status_detail' => $payment->status_detail ?? null,
                        'transaction_amount' => $payment->transaction_amount ?? null,
                        'currency_id' => $payment->currency_id ?? null,
                        'external_reference' => $payment->external_reference ?? null,
                        'payment_method_id' => $payment->payment_method_id ?? null,
                    ]),
                ]);
            }

            Cart::deActivateCart();

            return $order;
        });
    }

    /**
     * Prepare invoice data for order invoicing.
     */
    protected function prepareInvoiceData(OrderContract $order): array
    {
        $invoiceData = ['order_id' => $order->id];

        foreach ($order->items as $item) {
            $invoiceData['invoice']['items'][$item->id] = $item->qty_to_invoice;
        }

        return $invoiceData;
    }

    /**
     * Validate the cart with the same checks the storefront checkout applies.
     *
     * @throws \Exception
     */
    protected function validateOrder(): void
    {
        $cart = Cart::getCart();

        $customer = auth()->guard('customer')->user();

        if ($customer?->is_suspended) {
            throw new \Exception(trans('mercadopago::app.response.suspended-account'));
        }

        if (
            $customer
            && ! $customer->status
        ) {
            throw new \Exception(trans('mercadopago::app.response.inactive-account'));
        }

        if (! Cart::haveMinimumOrderAmount()) {
            throw new \Exception(trans('mercadopago::app.response.minimum-order', [
                'amount' => core()->currency(
                    core()->getConfigData('sales.order_settings.minimum_order.minimum_order_amount') ?: 0
                ),
            ]));
        }

        if (
            $cart->haveStockableItems()
            && ! $cart->shipping_address
        ) {
            throw new \Exception(trans('mercadopago::app.response.check-shipping-address'));
        }

        if (! $cart->billing_address) {
            throw new \Exception(trans('mercadopago::app.response.check-billing-address'));
        }

        if (
            $cart->haveStockableItems()
            && ! $cart->selected_shipping_rate
        ) {
            throw new \Exception(trans('mercadopago::app.response.specify-shipping-method'));
        }

        if ($cart->payment?->method !== $this->mercadoPagoPayment->getCode()) {
            throw new \Exception(trans('mercadopago::app.response.specify-payment-method'));
        }

        if (! $this->isPaymentMethodAvailable($cart->payment->method)) {
            throw new \Exception(trans('mercadopago::app.response.specify-payment-method'));
        }
    }

    /**
     * Check the payment method is one the server actually offers for this cart.
     */
    protected function isPaymentMethodAvailable(?string $method): bool
    {
        if (! $method) {
            return false;
        }

        return collect(Payment::getSupportedPaymentMethods()['payment_methods'] ?? [])
            ->contains('method', $method);
    }
}
