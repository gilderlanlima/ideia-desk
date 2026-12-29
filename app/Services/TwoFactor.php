<?php

namespace App\Services;

use App\Models\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

/** Verificação em duas etapas por aplicativo autenticador, com códigos de recuperação. */
class TwoFactor
{
    public function newSecret(): string
    {
        return (new Google2FA)->generateSecretKey();
    }

    public function qrSvg(User $user, string $secret): string
    {
        $url = (new Google2FA)->getQRCodeUrl('Ideia Desk', $user->email, $secret);
        $svg = (new Writer(new ImageRenderer(new RendererStyle(200, 1), new SvgImageBackEnd)))->writeString($url);

        return trim(substr($svg, strpos($svg, '<svg')));
    }

    /** Cada código do autenticador vale uma vez só. */
    public function verifyTotp(User $user, string $secret, string $code): bool
    {
        $code = preg_replace('/\s+/', '', $code);
        if (! preg_match('/^\d{6}$/', $code) || ! (new Google2FA)->verifyKey($secret, $code, 1)) {
            return false;
        }

        return Cache::add("2fa-usado:{$user->id}:{$code}", true, 120);
    }

    /** Aceita o código do autenticador ou um de recuperação (que é gasto). */
    public function verify(User $user, string $code): bool
    {
        if ($this->verifyTotp($user, $user->two_factor_secret, $code)) {
            return true;
        }

        $codes = $user->two_factor_recovery_codes ?? [];
        $index = array_search(Str::lower(trim($code)), $codes, true);
        if ($index === false) {
            return false;
        }

        unset($codes[$index]);
        $user->forceFill(['two_factor_recovery_codes' => array_values($codes)])->save();

        return true;
    }

    /** @return array<int, string> */
    public function recoveryCodes(): array
    {
        return array_map(fn () => Str::lower(Str::random(5).'-'.Str::random(5)), range(1, 8));
    }
}
