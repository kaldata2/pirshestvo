<?php

namespace App\Console\Commands;

use App\Support\Stripe;
use Illuminate\Console\Command;

/** Създава адреса за известия в Stripe и записва ключа му сам (ключът не се показва). */
class StripeWebhook extends Command
{
    protected $signature = 'stripe:webhook';

    protected $description = 'Създава webhook адреса в Stripe и записва ключа му в настройките';

    public function handle(): int
    {
        $id = Stripe::setupWebhook();
        $this->info('Webhook в Stripe: '.$id.' (ключът е записан шифрован)');

        return self::SUCCESS;
    }
}
