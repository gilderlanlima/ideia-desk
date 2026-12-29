<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnforceApiAccount
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()->is_active) {
            $request->user()->tokens()->delete();

            return response()->json(['message' => __('auth.inactive')], 401);
        }

        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}
