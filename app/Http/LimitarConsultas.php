<?php

namespace App\Http;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

final class LimitarConsultas
{
    public function handle(Request $request, Closure $next): Response
    {
        // Acotar el número de ficheros de caché y evitar guardar IP o búsquedas.
        $bucket = substr(hash_hmac('sha256', (string) $request->ip(), config('app.key')), 0, 3);
        $limits = ['web' => 120];
        if ($request->is('*/investiga') || $request->query->has('q')) {
            $limits['consulta'] = 30;
        }
        foreach ($limits as $type => $limit) {
            $key = "350:$type:$bucket";
            if (RateLimiter::tooManyAttempts($key, $limit)) {
                return response('Demasiadas consultas. Inténtalo en un minuto.', 429, [
                    'Retry-After' => max(1, RateLimiter::availableIn($key)),
                    'Cache-Control' => 'private, no-store',
                ]);
            }
            RateLimiter::hit($key, 60);
        }
        foreach ($request->query->all() as $key => $value) {
            if (!is_string($value) && $value !== null) abort(400);
            if (strlen((string) $value) > 1024 || !mb_check_encoding((string) $value, 'UTF-8')) abort(400);
        }
        return $next($request);
    }
}
