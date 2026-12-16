<?php

return [
    'title' => 'Mercado Pago',
    'description' => 'Pay securely using credit and debit cards via Mercado Pago.',

    'redirect' => [
        'loading' => 'Loading...',
        'amount-to-pay' => 'Amount to pay',
        'secure-payment' => 'Secure payment processed by Mercado Pago',
        'cancel' => 'Cancel and return to cart',
    ],

    'response' => [
        'configure-settings' => 'Please configure Mercado Pago Public Key and Access Token in the admin panel.',
        'payment-cancelled' => 'Mercado Pago payment has been cancelled.',
        'payment-failed' => 'Payment failed. Please try again.',
        'cart-not-found' => 'Your cart is no longer available. Please try again.',
        'payment-not-confirmed' => 'We could not confirm your payment with Mercado Pago. Your order has not been placed.',
        'order-not-placed' => 'Ihre Zahlung ist eingegangen, aber die Bestellung konnte nicht aufgegeben werden. Bitte kontaktieren Sie uns, bevor Sie erneut bezahlen.',
        'payment-pending' => 'Your payment is being reviewed by Mercado Pago. Your order will be placed once it is approved.',
        'payment-form-unavailable' => 'The Mercado Pago payment form could not be loaded. Please try again or choose another payment method.',
        'suspended-account' => 'Your account has been suspended.',
        'inactive-account' => 'Your account is not active.',
        'minimum-order' => 'The minimum order amount is :amount.',
        'payment-success' => 'Payment completed successfully.',
        'check-shipping-address' => 'Please check the shipping address.',
        'check-billing-address' => 'Please check the billing address.',
        'specify-shipping-method' => 'Please specify the shipping method.',
        'specify-payment-method' => 'Please specify the payment method.',
    ],

    'admin' => [
        'system' => [
            'title' => 'Mercado Pago',
            'status' => 'Status',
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
            'webhook-secret' => 'Webhook Secret',
            'webhook-secret-info' => 'The secret signature from your Mercado Pago dashboard webhook. When set, notifications must carry a matching signature. Notification URL: /mercadopago/webhook',
            'test-public-key' => 'Test Public Key',
            'test-public-key-info' => 'Applicable when sandbox mode is enabled.',
            'test-access-token' => 'Test Access Token',
            'test-access-token-info' => 'Applicable when sandbox mode is enabled.',
        ],
    ],
];
