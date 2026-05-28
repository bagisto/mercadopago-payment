<?php

return [
    'title' => 'Mercado Pago',
    'description' => 'Pague com segurança usando cartões de crédito e débito via Mercado Pago.',

    'redirect' => [
        'loading' => 'Carregando...',
    ],

    'response' => [
        'configure-settings' => 'Configure a Chave Pública e o Token de Acesso do Mercado Pago no painel de administração.',
        'payment-cancelled' => 'O pagamento com Mercado Pago foi cancelado.',
        'payment-failed' => 'Falha no pagamento. Por favor, tente novamente.',
        'payment-success' => 'Pagamento concluído com sucesso.',
        'check-shipping-address' => 'Por favor, verifique o endereço de entrega.',
        'check-billing-address' => 'Por favor, verifique o endereço de cobrança.',
        'specify-shipping-method' => 'Por favor, especifique o método de envio.',
        'specify-payment-method' => 'Por favor, especifique o método de pagamento.',
    ],

    'admin' => [
        'system' => [
            'title' => 'Mercado Pago',
            'info' => 'Mercado Pago é uma das principais plataformas de pagamento da América Latina, oferecendo pagamentos digitais seguros e eficientes.',
            'method-title' => 'Título',
            'description' => 'Descrição',
            'image' => 'Imagem do Método de Pagamento',
            'sandbox' => 'Modo Sandbox',
            'style' => 'Estilo do Checkout',
            'style-default' => 'Padrão',
            'style-dark' => 'Escuro',
            'style-bootstrap' => 'Bootstrap',
            'style-flat' => 'Plano',
            'public-key' => 'Chave Pública',
            'public-key-info' => 'Aplicável quando o modo sandbox estiver desativado.',
            'access-token' => 'Token de Acesso',
            'access-token-info' => 'Aplicável quando o modo sandbox estiver desativado.',
            'test-public-key' => 'Chave Pública de Teste',
            'test-public-key-info' => 'Aplicável quando o modo sandbox estiver ativado.',
            'test-access-token' => 'Token de Acesso de Teste',
            'test-access-token-info' => 'Aplicável quando o modo sandbox estiver ativado.',
        ],
    ],
];
