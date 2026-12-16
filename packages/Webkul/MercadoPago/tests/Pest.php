<?php

use Webkul\MercadoPago\Tests\MercadoPagoTestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| Binds the package's test case to this package's own tests, so the suite is
| self-contained and does not rely on an entry in the application's Pest.php.
|
*/

uses(MercadoPagoTestCase::class)->in(__DIR__);
