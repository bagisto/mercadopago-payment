@php
    $cart = cart()->getCart();

    $publicKey = app(\Webkul\MercadoPago\Payment\MercadoPagoPayment::class)->getPublicKey();

    $localeMapping = [
        'es'    => 'es-AR',
        'pt_BR' => 'pt-BR',
    ];

    $currentLocale = app()->getLocale();

    $mercadoPagoLocale = $localeMapping[$currentLocale] ?? 'en-US';

    $isRtl = in_array($currentLocale, ['ar', 'fa', 'he']);

    $style = core()->getConfigData('sales.payment_methods.mercadopago.style') ?: 'default';
@endphp

<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ core()->getCurrentLocale()->direction }}">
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

        <div class="loader flex h-screen items-center justify-center">
            <span>@lang('mercadopago::app.redirect.loading')</span>
        </div>

        <section class="payment-form mt-20 hidden h-screen items-center justify-center {{ $isRtl ? 'rtl' : 'ltr' }}">
            <div class="container__payment">
                <div class="form-payment mt-20 m-auto max-w-md rounded-2xl border-2 border-gray-500 p-0 shadow-md">
                    <div id="paymentBrick_container"></div>
                </div>
            </div>
        </section>

        {!! view_render_event('bagisto.shop.mercadopago.redirect.after') !!}

        <script>
            (function () {
                const processPaymentUrl = @json(route('mercadopago.process-payment-card'));
                const createOrderUrl    = @json(route('mercadopago.create-order'));
                const cartRedirectUrl   = @json(route('shop.checkout.cart.index'));
                const successUrl        = @json(route('shop.checkout.onepage.success'));
                const csrfToken         = @json(csrf_token());
                const failureMessage    = @json(trans('mercadopago::app.response.payment-failed'));

                const mp = new MercadoPago(@json($publicKey), {
                    locale: @json($mercadoPagoLocale),
                });

                const bricksBuilder = mp.bricks();

                const redirectToCart = (message) => {
                    if (message) {
                        alert(message);
                    }

                    window.location.href = cartRedirectUrl;
                };

                const createOrder = () => {
                    fetch(createOrderUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-Token': csrfToken,
                            'Accept': 'application/json',
                        },
                    })
                    .then((response) => response.json())
                    .then((data) => {
                        window.location.href = data.redirect_url || successUrl;
                    })
                    .catch(() => redirectToCart(failureMessage));
                };

                const renderPaymentBrick = async () => {
                    const settings = {
                        initialization: {
                            amount: {{ $cart->grand_total }},
                        },

                        customization: {
                            paymentMethods: {
                                creditCard: 'all',
                                debitCard:  'all',
                            },

                            visual: {
                                style: {
                                    theme: @json($style),
                                },
                            },
                        },

                        callbacks: {
                            onReady: () => {
                                document.querySelector('.loader')?.remove();

                                const form = document.querySelector('.payment-form');

                                if (form) {
                                    form.classList.remove('hidden');
                                    form.classList.add('flex');
                                }
                            },

                            onSubmit: ({ selectedPaymentMethod, formData }) => {
                                formData.transaction_amount = {{ $cart->grand_total }};

                                return new Promise((resolve, reject) => {
                                    if (selectedPaymentMethod !== 'credit_card' && selectedPaymentMethod !== 'debit_card') {
                                        redirectToCart(failureMessage);

                                        return reject();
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
                                        if (response.status === 'approved') {
                                            resolve();

                                            createOrder();
                                        } else {
                                            reject();

                                            redirectToCart(failureMessage);
                                        }
                                    })
                                    .catch(() => {
                                        reject();

                                        redirectToCart(failureMessage);
                                    });
                                });
                            },

                            onError: () => {
                                redirectToCart(failureMessage);
                            },
                        },
                    };

                    window.paymentBrickController = await bricksBuilder.create(
                        'payment',
                        'paymentBrick_container',
                        settings
                    );
                };

                renderPaymentBrick();
            })();
        </script>
    </body>
</html>
