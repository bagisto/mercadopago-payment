<?php

return [
    [
        'key' => 'sales.payment_methods.mercadopago',
        'name' => 'mercadopago::app.admin.system.title',
        'info' => 'mercadopago::app.admin.system.info',
        'sort' => 5,
        'fields' => [
            [
                'name' => 'active',
                'title' => 'mercadopago::app.admin.system.status',
                'type' => 'boolean',
                'channel_based' => true,
                'locale_based' => false,
            ], [
                'name' => 'title',
                'title' => 'mercadopago::app.admin.system.method-title',
                'type' => 'text',
                'depends' => 'active:1',
                'validation' => 'required_if:active,1',
                'channel_based' => true,
                'locale_based' => true,
            ], [
                'name' => 'description',
                'title' => 'mercadopago::app.admin.system.description',
                'type' => 'textarea',
                'depends' => 'active:1',
                'validation' => 'max:200',
                'channel_based' => true,
                'locale_based' => true,
            ], [
                'name' => 'image',
                'title' => 'mercadopago::app.admin.system.image',
                'type' => 'image',
                'depends' => 'active:1',
                'validation' => 'mimes:bmp,jpeg,jpg,png,webp',
                'channel_based' => true,
                'locale_based' => false,
            ], [
                'name' => 'sandbox',
                'title' => 'mercadopago::app.admin.system.sandbox',
                'type' => 'boolean',
                'depends' => 'active:1',
                'channel_based' => true,
                'locale_based' => false,
            ], [
                'name' => 'style',
                'title' => 'mercadopago::app.admin.system.style',
                'type' => 'select',
                'depends' => 'active:1',
                'channel_based' => true,
                'locale_based' => false,
                'options' => [
                    [
                        'title' => 'mercadopago::app.admin.system.style-default',
                        'value' => 'default',
                    ], [
                        'title' => 'mercadopago::app.admin.system.style-dark',
                        'value' => 'dark',
                    ], [
                        'title' => 'mercadopago::app.admin.system.style-bootstrap',
                        'value' => 'bootstrap',
                    ], [
                        'title' => 'mercadopago::app.admin.system.style-flat',
                        'value' => 'flat',
                    ],
                ],
            ], [
                'name' => 'public_key',
                'title' => 'mercadopago::app.admin.system.public-key',
                'info' => 'mercadopago::app.admin.system.public-key-info',
                'type' => 'password',
                'depends' => 'active:1',
                'channel_based' => true,
                'locale_based' => false,
            ], [
                'name' => 'access_token',
                'title' => 'mercadopago::app.admin.system.access-token',
                'info' => 'mercadopago::app.admin.system.access-token-info',
                'type' => 'password',
                'depends' => 'active:1',
                'channel_based' => true,
                'locale_based' => false,
            ], [
                'name' => 'webhook_secret',
                'title' => 'mercadopago::app.admin.system.webhook-secret',
                'info' => 'mercadopago::app.admin.system.webhook-secret-info',
                'type' => 'password',
                'depends' => 'active:1',
                'channel_based' => true,
                'locale_based' => false,
            ], [
                'name' => 'test_public_key',
                'title' => 'mercadopago::app.admin.system.test-public-key',
                'info' => 'mercadopago::app.admin.system.test-public-key-info',
                'type' => 'password',
                'depends' => 'active:1',
                'channel_based' => true,
                'locale_based' => false,
            ], [
                'name' => 'test_access_token',
                'title' => 'mercadopago::app.admin.system.test-access-token',
                'info' => 'mercadopago::app.admin.system.test-access-token-info',
                'type' => 'password',
                'depends' => 'active:1',
                'channel_based' => true,
                'locale_based' => false,
            ],
        ],
    ],
];
