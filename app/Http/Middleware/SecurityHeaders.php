<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    /**
     * Tambahkan header pengaman pada respons web.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! config('security.headers_enabled', true)) {
            return $response;
        }

        $headers = $response->headers;

        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('X-Frame-Options', 'SAMEORIGIN');
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');

        $hstsMaxAge = (int) config('security.hsts_max_age', 0);
        if ($request->isSecure() && $hstsMaxAge > 0) {
            $headers->set('Strict-Transport-Security', 'max-age='.$hstsMaxAge);
        }

        // CSP hanya untuk HTML: kebijakan ketat pada respons PDF dapat memblokir viewer bawaan browser.
        $csp = (string) config('security.csp', '');
        if ($csp !== '' && $this->isHtml($response) && ! Vite::isRunningHot()) {
            $headers->set('Content-Security-Policy', $csp);
        }

        // Halaman milik pengguna login (data keuangan, password sementara) tidak boleh masuk cache browser/proxy.
        if ($request->user() !== null) {
            $headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }

    private function isHtml(Response $response): bool
    {
        $type = (string) $response->headers->get('Content-Type', '');

        return $type === '' || str_starts_with(strtolower($type), 'text/html');
    }
}
