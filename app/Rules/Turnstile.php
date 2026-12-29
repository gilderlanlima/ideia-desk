<?php

namespace App\Rules;

use App\Support\Settings;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Http;
use Throwable;

/** Confere na Cloudflare se quem enviou o formulário passou pela verificação. */
class Turnstile implements ValidationRule
{
    public static function enabled(): bool
    {
        return Settings::get('turnstile_site_key') && Settings::get('turnstile_secret');
    }

    public static function rules(): array
    {
        return self::enabled() ? ['cf-turnstile-response' => ['required', new self]] : [];
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        try {
            $ok = Http::asForm()->timeout(8)->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                'secret' => Settings::get('turnstile_secret'), 'response' => $value, 'remoteip' => request()->ip(),
            ])->json('success') === true;
        } catch (Throwable $e) {
            report($e);
            $ok = false;
        }

        if (! $ok) {
            $fail('A verificação de segurança falhou. Tente de novo.');
        }
    }
}
