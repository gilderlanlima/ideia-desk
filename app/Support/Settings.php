<?php

namespace App\Support;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Throwable;

/** Configurações editadas na tela. Senhas e chaves secretas ficam cifradas. */
class Settings
{
    private const SECRET = ['smtp_password', 'imap_password', 'turnstile_secret'];

    public static function get(string $key, ?string $default = null): ?string
    {
        $value = DB::table('settings')->where('key', $key)->value('value');

        if ($value === null || $value === '') {
            return $default;
        }

        if (! in_array($key, self::SECRET, true)) {
            return $value;
        }

        try {
            return Crypt::decryptString($value);
        } catch (Throwable) {
            return $default; // APP_KEY trocada: é preciso digitar de novo
        }
    }

    public static function set(string $key, ?string $value): void
    {
        if ($value !== null && $value !== '' && in_array($key, self::SECRET, true)) {
            $value = Crypt::encryptString($value);
        }

        DB::table('settings')->updateOrInsert(['key' => $key], ['value' => $value]);
    }

    public static function mailReady(): bool
    {
        return (bool) self::get('smtp_host');
    }
}
