<?php

use Webkul\MercadoPago\Payment\MercadoPagoPayment;

return [
    'mercadopago' => [
        'code' => 'mercadopago',
        'title' => 'Mercado Pago',
        'description' => 'Mercado Pago',
        'class' => MercadoPagoPayment::class,
        'active' => true,
        'sandbox' => true,
        'sort' => 5,
    ],
];
