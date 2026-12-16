@php
    $localeMapping = [
        'es'    => 'es-AR',
        'pt_BR' => 'pt-BR',
    ];

    $currentLocale = app()->getLocale();

    $mercadoPagoLocale = $localeMapping[$currentLocale] ?? 'en-US';

    $direction = core()->getCurrentLocale()->direction ?? 'ltr';

    $channel = core()->getCurrentChannel();

    $amount = $payment->getAmount($cart);

    $buyNow = $cart->is_buy_now ? ['buy_now' => cart()->buyNowToken($cart->id)] : [];
@endphp

<!DOCTYPE html>
<html lang="{{ $currentLocale }}" dir="{{ $direction }}">
    <head>
        <meta charset="UTF-8">

        <meta name="viewport" content="width=device-width, initial-scale=1.0">

        <title>@lang('mercadopago::app.title')</title>

        <link
            rel="icon"
            sizes="16x16"
            href="{{ core()->getCurrentChannel()->favicon_url ?? bagisto_asset('images/favicon.ico', 'shop') }}"
        >

        <script src="https://sdk.mercadopago.com/js/v2"></script>

        @bagistoVite(['src/Resources/assets/css/app.css'], 'mercadopago')
    </head>

    <body>
        {!! view_render_event('bagisto.shop.mercadopago.redirect.before') !!}

        <div class="loader mp-loader">
            <span class="mp-spinner"></span>

            <span>@lang('mercadopago::app.redirect.loading')</span>
        </div>

        <main class="payment-form mp-page" hidden>
            <header class="mp-header">
                @if ($channel->logo_url)
                    <img
                        src="{{ $channel->logo_url }}"
                        alt="{{ $channel->name }}"
                        class="mp-logo"
                    >
                @else
                    <p class="mp-store">{{ $channel->name }}</p>
                @endif

                <div class="mp-amount">
                    <span class="mp-amount__label">@lang('mercadopago::app.redirect.amount-to-pay')</span>

                    <span class="mp-amount__value">{{ core()->formatBasePrice($amount) }}</span>
                </div>
            </header>

            <div class="mp-card">
                <div id="paymentBrick_container"></div>
            </div>

            <footer class="mp-footer">
                <span class="mp-secure">@lang('mercadopago::app.redirect.secure-payment')</span>

                <a href="{{ route('mercadopago.cancel', $buyNow) }}" class="mp-cancel">
                    @lang('mercadopago::app.redirect.cancel')
                </a>
            </footer>
        </main>

        {!! view_render_event('bagisto.shop.mercadopago.redirect.after') !!}

        <script>
            (function () {
                const processPaymentUrl = @json(route('mercadopago.process_payment_card', $buyNow));
                const createOrderUrl    = @json(route('mercadopago.create_order', $buyNow));
                const cartRedirectUrl   = @json(route('shop.checkout.cart.index'));
                const successUrl        = @json(route('shop.checkout.onepage.success'));
                const csrfToken         = @json(csrf_token());
                const amount            = @json($amount);

                const messages = {
                    failed: @json(trans('mercadopago::app.response.payment-failed')),
                    pending: @json(trans('mercadopago::app.response.payment-pending')),
                    unavailable: @json(trans('mercadopago::app.response.payment-form-unavailable')),
                };

                const mp = new MercadoPago(@json($payment->getPublicKey()), {
                    locale: @json($mercadoPagoLocale),
                });

                const bricksBuilder = mp.bricks();

                const redirectTo = (url, message) => {
                    if (message) {
                        alert(message);
                    }

                    window.location.href = url || cartRedirectUrl;
                };

                const redirectToCart = (message) => redirectTo(cartRedirectUrl, message);

                const createOrder = () => {
                    fetch(createOrderUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-Token': csrfToken,
                            'Accept': 'application/json',
                        },
                    })
                    .then((response) => response.json().then((data) => ({ ok: response.ok, data })))
                    .then(({ ok, data }) => {
                        if (! ok) {
                            redirectTo(data.redirect_url, data.message || messages.failed);

                            return;
                        }

                        window.location.href = data.redirect_url || successUrl;
                    })
                    .catch(() => redirectToCart(messages.failed));
                };

                const renderPaymentBrick = async () => {
                    const settings = {
                        initialization: {
                            amount: amount,
                        },

                        customization: {
                            paymentMethods: {
                                creditCard: 'all',
                                debitCard:  'all',
                            },

                            visual: {
                                style: {
                                    theme: @json($payment->getStyle()),
                                },
                            },
                        },

                        callbacks: {
                            onReady: () => {
                                document.querySelector('.loader')?.remove();

                                const form = document.querySelector('.payment-form');

                                if (form) {
                                    form.hidden = false;
                                }
                            },

                            onSubmit: ({ selectedPaymentMethod, formData }) => {
                                return new Promise((resolve, reject) => {
                                    if (
                                        selectedPaymentMethod !== 'credit_card'
                                        && selectedPaymentMethod !== 'debit_card'
                                    ) {
                                        reject();

                                        redirectToCart(messages.failed);

                                        return;
                                    }

                                    fetch(processPaymentUrl, {
                                        method: 'POST',
                                        headers: {
                                            'Content-Type': 'application/json',
                                            'X-CSRF-Token': csrfToken,
                                            'Accept': 'application/json',
                                        },
                                        body: JSON.stringify(formData),
                                    })
                                    .then((response) => response.json())
                                    .then((response) => {
                                        if (response.redirect_url) {
                                            reject();

                                            redirectTo(response.redirect_url, response.message);

                                            return;
                                        }

                                        if (response.status === 'approved') {
                                            resolve();

                                            createOrder();

                                            return;
                                        }

                                        reject();

                                        redirectToCart(
                                            response.status === 'in_process' || response.status === 'pending'
                                                ? messages.pending
                                                : (response.message || messages.failed)
                                        );
                                    })
                                    .catch(() => {
                                        reject();

                                        redirectToCart(messages.failed);
                                    });
                                });
                            },

                            onError: () => {
                                redirectToCart(messages.failed);
                            },
                        },
                    };

                    window.paymentBrickController = await bricksBuilder.create(
                        'payment',
                        'paymentBrick_container',
                        settings
                    );
                };

                renderPaymentBrick().catch(() => redirectToCart(messages.unavailable));
            })();
        </script>
    </body>
</html>
