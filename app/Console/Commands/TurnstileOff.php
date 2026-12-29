<?php

namespace App\Console\Commands;

use App\Support\Settings;
use Illuminate\Console\Command;

class TurnstileOff extends Command
{
    protected $signature = 'turnstile:off';

    protected $description = 'Desliga a verificação da Cloudflare (se uma chave errada travar o login)';

    public function handle(): void
    {
        Settings::set('turnstile_secret', null);
        $this->info('Verificação desligada.');
    }
}
