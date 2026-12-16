<?php

namespace Webkul\MercadoPago\Tests;

use Illuminate\Support\Facades\URL;
use Tests\TestCase;
use Webkul\Payment\Tests\Concerns\ProvidePaymentHelpers;

class MercadoPagoTestCase extends TestCase
{
    use ProvidePaymentHelpers;

    /**
     * Set up the test case.
     *
     * The generated routes are pinned to a bare host so that the suite behaves the same whether
     * or not the installation it runs against is served from a sub-directory.
     */
    protected function setUp(): void
    {
        parent::setUp();

        URL::forceRootUrl('http://localhost');

        config(['app.url' => 'http://localhost']);
    }
}
