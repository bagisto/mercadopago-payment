<?php

return [
    'title' => 'Mercado Pago',
    'description' => 'Pague com segurança usando cartões de crédito e débito via Mercado Pago.',

    'redirect' => [
        'loading' => 'Carregando...',
        'amount-to-pay' => 'Valor a pagar',
        'secure-payment' => 'Pagamento seguro processado pelo Mercado Pago',
        'cancel' => 'Cancelar e voltar ao carrinho',
    ],

    'response' => [
        'configure-settings' => 'Configure a Chave Pública e o Token de Acesso do Mercado Pago no painel de administração.',
        'payment-cancelled' => 'O pagamento com Mercado Pago foi cancelado.',
        'payment-failed' => 'Falha no pagamento. Por favor, tente novamente.',
        'cart-not-found' => 'Seu carrinho não está mais disponível. Por favor, tente novamente.',
        'payment-not-confirmed' => 'Não foi possível confirmar seu pagamento com o Mercado Pago. Seu pedido não foi realizado.',
        'order-not-placed' => 'Seu pagamento foi recebido, mas não foi possível fazer o pedido. Entre em contato conosco antes de pagar novamente.',
        'payment-pending' => 'O Mercado Pago está analisando seu pagamento. Seu pedido será realizado assim que for aprovado.',
        'payment-form-unavailable' => 'Não foi possível carregar o formulário de pagamento do Mercado Pago. Tente novamente ou escolha outro método de pagamento.',
        'suspended-account' => 'Sua conta foi suspensa.',
        'inactive-account' => 'Sua conta não está ativa.',
        'minimum-order' => 'O valor mínimo do pedido é :amount.',
        'payment-success' => 'Pagamento concluído com sucesso.',
        'check-shipping-address' => 'Por favor, verifique o endereço de entrega.',
        'check-billing-address' => 'Por favor, verifique o endereço de cobrança.',
        'specify-shipping-method' => 'Por favor, especifique o método de envio.',
        'specify-payment-method' => 'Por favor, especifique o método de pagamento.',
    ],

    'admin' => [
        'system' => [
            'title' => 'Mercado Pago',
            'status' => 'Status',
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
            'webhook-secret' => 'Chave secreta do webhook',
            'webhook-secret-info' => 'A assinatura secreta do webhook no seu painel do Mercado Pago. Quando definida, as notificações precisam trazer uma assinatura válida. URL de notificação: /mercadopago/webhook',
            'test-public-key' => 'Chave Pública de Teste',
            'test-public-key-info' => 'Aplicável quando o modo sandbox estiver ativado.',
            'test-access-token' => 'Token de Acesso de Teste',
            'test-access-token-info' => 'Aplicável quando o modo sandbox estiver ativado.',
        ],
    ],
];
