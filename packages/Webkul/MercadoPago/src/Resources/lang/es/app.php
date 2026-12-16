<?php

return [
    'title' => 'Mercado Pago',
    'description' => 'Paga de forma segura con tarjetas de crédito y débito mediante Mercado Pago.',

    'redirect' => [
        'loading' => 'Cargando...',
        'amount-to-pay' => 'Importe a pagar',
        'secure-payment' => 'Pago seguro procesado por Mercado Pago',
        'cancel' => 'Cancelar y volver al carrito',
    ],

    'response' => [
        'configure-settings' => 'Configura la Clave Pública y el Token de Acceso de Mercado Pago en el panel de administración.',
        'payment-cancelled' => 'El pago con Mercado Pago ha sido cancelado.',
        'payment-failed' => 'El pago ha fallado. Por favor, inténtalo de nuevo.',
        'cart-not-found' => 'Tu carrito ya no está disponible. Por favor, inténtalo de nuevo.',
        'payment-not-confirmed' => 'No pudimos confirmar tu pago con Mercado Pago. Tu pedido no se ha realizado.',
        'order-not-placed' => 'Hemos recibido tu pago, pero no se pudo realizar el pedido. Contáctanos antes de volver a pagar.',
        'payment-pending' => 'Mercado Pago está revisando tu pago. Tu pedido se realizará cuando sea aprobado.',
        'payment-form-unavailable' => 'No se pudo cargar el formulario de pago de Mercado Pago. Inténtalo de nuevo o elige otro método de pago.',
        'suspended-account' => 'Tu cuenta ha sido suspendida.',
        'inactive-account' => 'Tu cuenta no está activa.',
        'minimum-order' => 'El importe mínimo del pedido es :amount.',
        'payment-success' => 'Pago completado con éxito.',
        'check-shipping-address' => 'Por favor, verifica la dirección de envío.',
        'check-billing-address' => 'Por favor, verifica la dirección de facturación.',
        'specify-shipping-method' => 'Por favor, especifica el método de envío.',
        'specify-payment-method' => 'Por favor, especifica el método de pago.',
    ],

    'admin' => [
        'system' => [
            'title' => 'Mercado Pago',
            'status' => 'Estado',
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
            'webhook-secret' => 'Clave secreta del webhook',
            'webhook-secret-info' => 'La firma secreta del webhook en tu panel de Mercado Pago. Si se define, las notificaciones deben incluir una firma válida. URL de notificación: /mercadopago/webhook',
            'test-public-key' => 'Clave Pública de Prueba',
            'test-public-key-info' => 'Aplicable cuando el modo sandbox está activado.',
            'test-access-token' => 'Token de Acceso de Prueba',
            'test-access-token-info' => 'Aplicable cuando el modo sandbox está activado.',
        ],
    ],
];
