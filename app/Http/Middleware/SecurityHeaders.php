<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'same-origin');
        $response->headers->set('Permissions-Policy', 'geolocation=(), microphone=(), camera=(self)');

        if (! app()->isLocal() || ! file_exists(public_path('hot'))) {
            $response->headers->set('Content-Security-Policy',
                "default-src 'self'; ".$this->turnstileSources()."img-src 'self' data: blob:; style-src 'self' 'unsafe-inline'; font-src 'self' data:; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'");
        }

        // Páginas de quem está logado não ficam em cache
        if ($request->user()) {
            $response->headers->set('Cache-Control', 'no-store, private');
        }

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        return $response;
    }

    private function turnstileSources(): string
    {
        $cf = 'https://challenges.cloudflare.com';

        return \App\Rules\Turnstile::enabled() ? "script-src 'self' {$cf}; frame-src {$cf}; connect-src 'self' {$cf}; " : '';
    }
}
