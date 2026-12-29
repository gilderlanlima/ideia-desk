<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class TwoFactorOff extends Command
{
    protected $signature = '2fa:off {email}';

    protected $description = 'Desliga a verificação em duas etapas de quem perdeu o celular e os códigos';

    public function handle(): int
    {
        $user = User::where('email', $this->argument('email'))->first();
        if (! $user) {
            $this->error('Usuário não encontrado.');

            return self::FAILURE;
        }

        $user->forceFill(['two_factor_secret' => null, 'two_factor_confirmed_at' => null, 'two_factor_recovery_codes' => null])->save();
        $this->info('Verificação desligada.');

        return self::SUCCESS;
    }
}
