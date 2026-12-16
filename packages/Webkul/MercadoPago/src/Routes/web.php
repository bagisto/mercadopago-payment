<?php

use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Webkul\MercadoPago\Http\Controllers\MercadoPagoController;

Route::controller(MercadoPagoController::class)
    ->middleware(['web', 'cart.buy_now'])
    ->prefix('mercadopago')
    ->group(function () {
        Route::get('redirect', 'redirect')->name('mercadopago.redirect');

        Route::get('cancel', 'cancel')->name('mercadopago.cancel');

        Route::post('create-order', 'createOrder')->name('mercadopago.create_order');

        Route::post('process-payment-card', 'processPaymentCard')
            ->middleware('throttle:10,1')
            ->name('mercadopago.process_payment_card');

        Route::post('webhook', 'webhook')
            ->withoutMiddleware([
                StartSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
            ])
            ->name('mercadopago.webhook');
    });
