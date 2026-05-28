<?php

namespace Webkul\MercadoPago\Listeners;

use Webkul\Sales\Contracts\Invoice;

class InvoiceListener
{
    /**
     * Update the order's invoiced totals after an invoice is created.
     */
    public function afterInvoiceCreate(Invoice $invoice): void
    {
        $order = $invoice->order;

        if (! $order) {
            return;
        }

        $order->update([
            'base_grand_total_invoiced' => $order->base_grand_total,
            'grand_total_invoiced' => $order->grand_total,
        ]);
    }
}
