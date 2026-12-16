<?php

namespace Webkul\MercadoPago\Console\Commands;

use Illuminate\Console\Command;
use MercadoPago\SDK;
use Webkul\MercadoPago\Payment\MercadoPagoPayment;
use Webkul\MercadoPago\Providers\MercadoPagoServiceProvider;

class InstallCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'mercadopago:install
                            {--skip-publish : Leave the already published assets in place}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Install the Mercado Pago payment module and report what still needs configuring';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->components->info('Installing Mercado Pago.');

        if (! $this->checkSdk()) {
            return self::FAILURE;
        }

        $this->publishAssets();

        $this->call('optimize:clear');

        $this->components->info('Mercado Pago installed.');

        $this->reportConfiguration();

        return self::SUCCESS;
    }

    /**
     * Make sure the Mercado Pago PHP SDK is available before the first card payment needs it.
     */
    protected function checkSdk(): bool
    {
        if (class_exists(SDK::class)) {
            $this->components->twoColumnDetail('Mercado Pago PHP SDK', '<fg=green;options=bold>FOUND</>');

            return true;
        }

        $this->components->error('The mercadopago/dx-php SDK is not installed.');

        $this->components->bulletList([
            'Run: composer require mercadopago/dx-php:^2.6 --with-all-dependencies',
            'Then run this command again.',
        ]);

        return false;
    }

    /**
     * Publish the compiled frontend build to the public theme directory.
     */
    protected function publishAssets(): void
    {
        if ($this->option('skip-publish')) {
            $this->components->twoColumnDetail('Publishing assets', '<fg=yellow;options=bold>SKIPPED</>');

            return;
        }

        $this->call('vendor:publish', [
            '--provider' => MercadoPagoServiceProvider::class,
            '--force' => true,
        ]);
    }

    /**
     * Report what is configured and which credentials the merchant still has to supply.
     */
    protected function reportConfiguration(): void
    {
        $payment = app(MercadoPagoPayment::class);

        $mode = $payment->isSandbox() ? 'sandbox' : 'production';

        $this->newLine();

        $this->components->twoColumnDetail('<fg=default;options=bold>Setting</>', '<fg=default;options=bold>State</>');

        $this->components->twoColumnDetail('Status', $this->state((bool) $payment->getConfigData('active'), 'enabled', 'disabled'));
        $this->components->twoColumnDetail('Mode', "<fg=cyan>{$mode}</>");
        $this->components->twoColumnDetail('Public key ('.$mode.')', $this->state(! empty($payment->getPublicKey())));
        $this->components->twoColumnDetail('Access token ('.$mode.')', $this->state(! empty($payment->getAccessToken())));
        $this->components->twoColumnDetail('Webhook secret (optional)', $this->state(! empty($payment->getWebhookSecret())));
        $this->components->twoColumnDetail('Webhook URL reachable', $this->state((bool) $payment->getNotificationUrl()));
        $this->components->twoColumnDetail('Available at checkout', $this->state($payment->isAvailable()));

        $this->newLine();

        if ($payment->isAvailable()) {
            $this->components->success('Mercado Pago is configured and available at checkout.');
        } else {
            $this->components->warn('Mercado Pago is installed but not yet available at checkout.');

            $this->components->bulletList([
                'Open Configure → Sales → Payment Methods → Mercado Pago in the admin panel.',
                'Turn Status on and fill the '.$mode.' credentials from your Mercado Pago dashboard.',
                'Credentials are issued per merchant account; they cannot be generated locally.',
            ]);
        }

        if (! $payment->getNotificationUrl()) {
            $this->components->warn('APP_URL is a local or private host, so Mercado Pago cannot reach the webhook. Payments approved after the customer leaves will not settle on this installation.');
        }
    }

    /**
     * Render a boolean as a coloured state label.
     */
    protected function state(bool $ok, string $yes = 'set', string $no = 'missing'): string
    {
        return $ok
            ? "<fg=green;options=bold>{$yes}</>"
            : "<fg=yellow;options=bold>{$no}</>";
    }
}
