<?php

return [
    'title' => 'Mercado Pago',
    'description' => 'Pay securely using credit and debit cards via Mercado Pago.',

    'redirect' => [
        'loading' => 'Loading...',
    ],

    'response' => [
        'configure-settings' => 'Please configure Mercado Pago Public Key and Access Token in the admin panel.',
        'payment-cancelled' => 'Mercado Pago payment has been cancelled.',
        'payment-failed' => 'Payment failed. Please try again.',
        'payment-success' => 'Payment completed successfully.',
        'check-shipping-address' => 'Please check the shipping address.',
        'check-billing-address' => 'Please check the billing address.',
        'specify-shipping-method' => 'Please specify the shipping method.',
        'specify-payment-method' => 'Please specify the payment method.',
    ],

    'admin' => [
        'system' => [
            'title' => 'Mercado Pago',
            'info' => 'Mercado Pago is a leading payment platform in Latin America, offering secure and efficient digital payments.',
            'method-title' => 'Title',
            'description' => 'Description',
            'image' => 'Payment Method Image',
            'sandbox' => 'Sandbox Mode',
            'style' => 'Checkout Style',
            'style-default' => 'Default',
            'style-dark' => 'Dark',
            'style-bootstrap' => 'Bootstrap',
            'style-flat' => 'Flat',
            'public-key' => 'Public Key',
            'public-key-info' => 'Applicable when sandbox mode is disabled.',
            'access-token' => 'Access Token',
            'access-token-info' => 'Applicable when sandbox mode is disabled.',
            'test-public-key' => 'Test Public Key',
            'test-public-key-info' => 'Applicable when sandbox mode is enabled.',
            'test-access-token' => 'Test Access Token',
            'test-access-token-info' => 'Applicable when sandbox mode is enabled.',
        ],
    ],
];
