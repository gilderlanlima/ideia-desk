<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

/** Cria o administrador master (ou redefine a senha dele). */
class CreateAdmin extends Command
{
    protected $signature = 'ideiadesk:admin {--name=} {--email=} {--if-missing : Não faz nada se já houver administrador}';

    protected $description = 'Cria o administrador do sistema ou redefine a senha dele';

    public function handle(): int
    {
        if ($this->option('if-missing') && User::where('is_master', true)->exists()) {
            return self::SUCCESS;
        }

        $name = $this->option('name') ?: getenv('ADMIN_NAME') ?: $this->ask('Seu nome');
        $email = $this->option('email') ?: getenv('ADMIN_EMAIL') ?: $this->ask('Seu e-mail');
        // Pela variável a senha não fica no histórico do terminal
        $password = getenv('ADMIN_PASSWORD') ?: $this->secret('Senha (8+ com maiúscula, minúscula, número e símbolo)');

        $check = Validator::make(compact('name', 'email', 'password'), [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:180'],
            'password' => ['required', Password::defaults()],
        ]);
        if ($check->fails()) {
            foreach ($check->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = User::firstOrNew(['email' => $email]);
        $user->fill(['name' => $name, 'password' => $password, 'is_active' => true]);
        $user->is_master = true;
        $user->save();
        $this->info("Administrador pronto: {$email}");

        return self::SUCCESS;
    }
}
