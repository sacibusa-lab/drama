<?php

namespace App\Console\Commands;

use App\Models\WebPushSubscription;
use App\Services\WebPushService;
use Illuminate\Console\Command;

class WebPushCheckCommand extends Command
{
    protected $signature = 'pwa:check';

    protected $description = 'Check that the PWA and web push stack is ready on this server';

    public function handle(WebPushService $webPush): int
    {
        $installed = $webPush->hasLibrary();
        $keys = $webPush->hasKeys();

        $this->line('PHP: '.PHP_VERSION);
        $this->line('minishlink/web-push package: '.($installed ? 'installed' : 'MISSING'));
        $this->line('Web push setting: '.($webPush->enabled() ? 'enabled' : 'disabled'));
        $this->line('VAPID keys: '.($keys ? 'present (public key '.strlen($webPush->publicKey()).' chars)' : 'not generated'));
        $this->line('Subscribers: '.WebPushSubscription::count());

        if (! $installed) {
            $this->newLine();
            $this->error('The web push library is missing. From the project root run:');
            $this->line('  composer install --no-dev --optimize-autoloader');
            $this->line('Then reload PHP-FPM / restart the queue worker if opcache is enabled.');
            $this->line('Verify with: php -r "var_dump(class_exists(Minishlink\\\\WebPush\\\\VAPID::class));"');

            return self::FAILURE;
        }

        if (! $keys) {
            $this->warn('No VAPID keys yet — save the Web App (PWA) settings to generate them.');

            return self::FAILURE;
        }

        $this->info('Web push is ready to send.');

        return self::SUCCESS;
    }
}
