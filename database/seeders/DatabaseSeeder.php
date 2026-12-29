<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RoleSeeder::class);

        $email = config('ideiadesk.admin.email');
        $password = config('ideiadesk.admin.password');

        // Cria o primeiro master; nunca troca a senha de quem já existe
        if ($email && $password && ! User::where('email', $email)->exists()) {
            $user = new User(['name' => config('ideiadesk.admin.name') ?: 'Administrador', 'email' => $email, 'password' => $password]);
            $user->is_master = true;
            $user->save();
        }
    }
}
