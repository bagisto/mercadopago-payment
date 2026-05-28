<?php

use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Support\Facades\Route;
use Webkul\MercadoPago\Http\Controllers\MercadoPagoController;

Route::group(['middleware' => ['web']], function () {
    Route::controller(MercadoPagoController::class)
        ->prefix('mercadopago')
        ->group(function () {
            Route::get('redirect', 'redirect')->name('mercadopago.redirect');

            Route::get('cancel', 'cancel')->name('mercadopago.cancel');

            Route::post('create-order', 'createOrder')
                ->withoutMiddleware(VerifyCsrfToken::class)
                ->name('mercadopago.create-order');

            Route::post('process-payment-card', 'processPaymentCard')
                ->name('mercadopago.process-payment-card');
        });
});
