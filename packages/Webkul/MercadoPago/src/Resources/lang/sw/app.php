<?php

return [
    'title' => 'Mercado Pago',
    'description' => 'Lipa kwa usalama kwa kadi za mkopo na za benki kupitia Mercado Pago.',

    'redirect' => [
        'loading' => 'Inapakia...',
        'amount-to-pay' => 'Kiasi cha kulipa',
        'secure-payment' => 'Malipo salama yanayochakatwa na Mercado Pago',
        'cancel' => 'Ghairi na urudi kwenye kikapu',
    ],

    'response' => [
        'configure-settings' => 'Tafadhali sanidi Ufunguo wa Umma na Tokeni ya Ufikiaji ya Mercado Pago kwenye paneli ya msimamizi.',
        'payment-cancelled' => 'Malipo ya Mercado Pago yameghairiwa.',
        'payment-failed' => 'Malipo yameshindikana. Tafadhali jaribu tena.',
        'cart-not-found' => 'Kikapu chako hakipatikani tena. Tafadhali jaribu tena.',
        'payment-not-confirmed' => 'Hatukuweza kuthibitisha malipo yako na Mercado Pago. Agizo lako halijawekwa.',
        'order-not-placed' => 'Malipo yako yamepokelewa, lakini agizo halikuweza kuwekwa. Tafadhali wasiliana nasi kabla ya kulipa tena.',
        'payment-pending' => 'Malipo yako yanakaguliwa na Mercado Pago. Agizo lako litawekwa mara yatakapoidhinishwa.',
        'payment-form-unavailable' => 'Fomu ya malipo ya Mercado Pago haikuweza kupakiwa. Tafadhali jaribu tena au chagua njia nyingine ya malipo.',
        'suspended-account' => 'Akaunti yako imesimamishwa.',
        'inactive-account' => 'Akaunti yako haiko hai.',
        'minimum-order' => 'Kiasi cha chini cha agizo ni :amount.',
        'payment-success' => 'Malipo yamekamilika kwa mafanikio.',
        'check-shipping-address' => 'Tafadhali kagua anwani ya usafirishaji.',
        'check-billing-address' => 'Tafadhali kagua anwani ya malipo.',
        'specify-shipping-method' => 'Tafadhali bainisha njia ya usafirishaji.',
        'specify-payment-method' => 'Tafadhali bainisha njia ya malipo.',
    ],

    'admin' => [
        'system' => [
            'title' => 'Mercado Pago',
            'status' => 'Hali',
            'info' => 'Mercado Pago ni jukwaa linaloongoza la malipo Amerika ya Kusini, linalotoa malipo ya kidijitali salama na yenye ufanisi.',
            'method-title' => 'Kichwa',
            'description' => 'Maelezo',
            'image' => 'Picha ya Njia ya Malipo',
            'sandbox' => 'Hali ya Majaribio',
            'style' => 'Mtindo wa Malipo',
            'style-default' => 'Chaguo-msingi',
            'style-dark' => 'Giza',
            'style-bootstrap' => 'Bootstrap',
            'style-flat' => 'Bapa',
            'public-key' => 'Ufunguo wa Umma',
            'public-key-info' => 'Hutumika wakati hali ya majaribio imezimwa.',
            'access-token' => 'Tokeni ya Ufikiaji',
            'access-token-info' => 'Hutumika wakati hali ya majaribio imezimwa.',
            'webhook-secret' => 'Siri ya Webhook',
            'webhook-secret-info' => 'Sahihi ya siri kutoka kwa webhook ya dashibodi yako ya Mercado Pago. Ikiwekwa, arifa lazima ziwe na sahihi inayolingana. URL ya Arifa: /mercadopago/webhook',
            'test-public-key' => 'Ufunguo wa Umma wa Majaribio',
            'test-public-key-info' => 'Hutumika wakati hali ya majaribio imewashwa.',
            'test-access-token' => 'Tokeni ya Ufikiaji ya Majaribio',
            'test-access-token-info' => 'Hutumika wakati hali ya majaribio imewashwa.',
        ],
    ],
];
