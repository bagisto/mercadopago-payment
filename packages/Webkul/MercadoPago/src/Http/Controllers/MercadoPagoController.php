<?php

namespace Webkul\MercadoPago\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Webkul\Checkout\Facades\Cart;
use Webkul\MercadoPago\Payment\MercadoPagoPayment;
use Webkul\MercadoPago\Payment\MercadoPagoSDK;
use Webkul\Sales\Repositories\InvoiceRepository;
use Webkul\Sales\Repositories\OrderRepository;
use Webkul\Sales\Transformers\OrderResource;
use Webkul\Shop\Http\Controllers\Controller;

class MercadoPagoController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(
        protected InvoiceRepository $invoiceRepository,
        protected OrderRepository $orderRepository,
        protected MercadoPagoSDK $mercadoPagoSDK,
        protected MercadoPagoPayment $mercadoPagoPayment,
    ) {}

    /**
     * Render the Mercado Pago redirect/checkout page.
     */
    public function redirect(): View|RedirectResponse
    {
        if (
            empty(cart()->getCart())
            || empty($this->mercadoPagoPayment->getPublicKey())
            || ! core()->getConfigData('sales.payment_methods.mercadopago.active')
        ) {
            session()->flash('error', trans('mercadopago::app.response.configure-settings'));

            return redirect()->route('shop.checkout.cart.index');
        }

        return view('mercadopago::checkout.redirect');
    }

    /**
     * Handle payment cancellation.
     */
    public function cancel(): RedirectResponse
    {
        session()->flash('error', trans('mercadopago::app.response.payment-cancelled'));

        return redirect()->route('shop.checkout.cart.index');
    }

    /**
     * Create a Bagisto order once an approved Mercado Pago payment has been captured.
     */
    public function createOrder(): JsonResponse
    {
        if (Cart::hasError()) {
            return response()->json([
                'redirect_url' => route('shop.checkout.cart.index'),
            ], 403);
        }

        Cart::collectTotals();

        $this->validateOrder();

        $cart = Cart::getCart();

        $data = (new OrderResource($cart))->jsonSerialize();

        $order = $this->orderRepository->create($data);

        $this->orderRepository->update(['status' => 'processing'], $order->id);

        if ($order->canInvoice()) {
            $this->invoiceRepository->create($this->prepareInvoiceData($order));
        }

        Cart::deActivateCart();

        session()->flash('order_id', $order->id);

        return response()->json([
            'redirect' => true,
            'redirect_url' => route('shop.checkout.onepage.success'),
        ]);
    }

    /**
     * Process a card payment through the Mercado Pago SDK.
     */
    public function processPaymentCard(Request $request): JsonResponse
    {
        try {
            $this->mercadoPagoSDK->setAccessToken($this->mercadoPagoPayment->getAccessToken());

            $payment = $this->mercadoPagoSDK->processPayment([
                'transaction_amount' => (float) $request->input('transaction_amount'),
                'token' => $request->input('token'),
                'description' => $request->input('description', core()->getCurrentChannel()->name),
                'installments' => (int) $request->input('installments', 1),
                'payment_method_id' => $request->input('payment_method_id'),
                'issuer_id' => (int) $request->input('issuer_id'),
                'payer' => [
                    'email' => $request->input('payer.email'),
                    'identification' => [
                        'type' => $request->input('payer.identification.type'),
                        'number' => $request->input('payer.identification.number'),
                    ],
                    'first_name' => $request->input('cardholderName'),
                ],
            ]);

            return response()->json([
                'id' => $payment->id,
                'status' => $payment->status,
                'status_detail' => $payment->status_detail,
            ]);
        } catch (\Exception $e) {
            report($e);

            Log::error('Mercado Pago payment processing failed.', [
                'message' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => trans('mercadopago::app.response.payment-failed'),
                'error' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Prepare invoice data for order invoicing.
     */
    protected function prepareInvoiceData($order): array
    {
        $invoiceData = ['order_id' => $order->id];

        foreach ($order->items as $item) {
            $invoiceData['invoice']['items'][$item->id] = $item->qty_to_invoice;
        }

        return $invoiceData;
    }

    /**
     * Validate the cart before creating an order.
     *
     * @throws \Exception
     */
    protected function validateOrder(): void
    {
        $cart = Cart::getCart();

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

        if (! $cart->payment) {
            throw new \Exception(trans('mercadopago::app.response.specify-payment-method'));
        }
    }
}
