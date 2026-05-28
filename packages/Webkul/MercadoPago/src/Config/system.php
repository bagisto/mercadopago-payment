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
                'title' => 'admin::app.configuration.index.sales.payment-methods.status',
                'type' => 'boolean',
                'validation' => 'required',
                'channel_based' => false,
                'locale_based' => true,
            ], [
                'name' => 'title',
                'title' => 'mercadopago::app.admin.system.method-title',
                'type' => 'text',
                'validation' => 'required',
                'channel_based' => true,
                'locale_based' => true,
            ], [
                'name' => 'description',
                'title' => 'mercadopago::app.admin.system.description',
                'type' => 'textarea',
                'validation' => 'required',
                'channel_based' => true,
                'locale_based' => true,
            ], [
                'name' => 'image',
                'title' => 'mercadopago::app.admin.system.image',
                'type' => 'image',
                'channel_based' => false,
                'locale_based' => false,
            ], [
                'name' => 'sandbox',
                'title' => 'mercadopago::app.admin.system.sandbox',
                'type' => 'boolean',
                'validation' => 'required',
            ], [
                'name' => 'style',
                'title' => 'mercadopago::app.admin.system.style',
                'type' => 'select',
                'validation' => 'required',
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
                'channel_based' => false,
                'locale_based' => false,
            ], [
                'name' => 'access_token',
                'title' => 'mercadopago::app.admin.system.access-token',
                'info' => 'mercadopago::app.admin.system.access-token-info',
                'type' => 'password',
                'channel_based' => false,
                'locale_based' => false,
            ], [
                'name' => 'test_public_key',
                'title' => 'mercadopago::app.admin.system.test-public-key',
                'info' => 'mercadopago::app.admin.system.test-public-key-info',
                'type' => 'password',
                'channel_based' => false,
                'locale_based' => false,
            ], [
                'name' => 'test_access_token',
                'title' => 'mercadopago::app.admin.system.test-access-token',
                'info' => 'mercadopago::app.admin.system.test-access-token-info',
                'type' => 'password',
                'channel_based' => false,
                'locale_based' => false,
            ],
        ],
    ],
];
