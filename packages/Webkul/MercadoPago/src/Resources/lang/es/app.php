<?php

return [
    'title' => 'Mercado Pago',
    'description' => 'Paga de forma segura con tarjetas de crédito y débito mediante Mercado Pago.',

    'redirect' => [
        'loading' => 'Cargando...',
    ],

    'response' => [
        'configure-settings' => 'Configura la Clave Pública y el Token de Acceso de Mercado Pago en el panel de administración.',
        'payment-cancelled' => 'El pago con Mercado Pago ha sido cancelado.',
        'payment-failed' => 'El pago ha fallado. Por favor, inténtalo de nuevo.',
        'payment-success' => 'Pago completado con éxito.',
        'check-shipping-address' => 'Por favor, verifica la dirección de envío.',
        'check-billing-address' => 'Por favor, verifica la dirección de facturación.',
        'specify-shipping-method' => 'Por favor, especifica el método de envío.',
        'specify-payment-method' => 'Por favor, especifica el método de pago.',
    ],

    'admin' => [
        'system' => [
            'title' => 'Mercado Pago',
            'info' => 'Mercado Pago es una plataforma líder de pagos en América Latina, que ofrece pagos digitales seguros y eficientes.',
            'method-title' => 'Título',
            'description' => 'Descripción',
            'image' => 'Imagen del Método de Pago',
            'sandbox' => 'Modo Sandbox',
            'style' => 'Estilo del Checkout',
            'style-default' => 'Predeterminado',
            'style-dark' => 'Oscuro',
            'style-bootstrap' => 'Bootstrap',
            'style-flat' => 'Plano',
            'public-key' => 'Clave Pública',
            'public-key-info' => 'Aplicable cuando el modo sandbox está desactivado.',
            'access-token' => 'Token de Acceso',
            'access-token-info' => 'Aplicable cuando el modo sandbox está desactivado.',
            'test-public-key' => 'Clave Pública de Prueba',
            'test-public-key-info' => 'Aplicable cuando el modo sandbox está activado.',
            'test-access-token' => 'Token de Acceso de Prueba',
            'test-access-token-info' => 'Aplicable cuando el modo sandbox está activado.',
        ],
    ],
];
