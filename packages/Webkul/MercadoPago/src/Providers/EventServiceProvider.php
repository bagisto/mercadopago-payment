<?php

namespace Webkul\MercadoPago\Providers;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Webkul\MercadoPago\Listeners\InvoiceListener;

class EventServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        Event::listen('sales.invoice.save.after', [InvoiceListener::class, 'afterInvoiceCreate']);
    }
}
