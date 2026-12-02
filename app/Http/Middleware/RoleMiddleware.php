<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            if ($request->expectsJson()) {
                abort(403, 'Akses ditolak. Silakan login terlebih dahulu.');
            }

            return redirect()->route('login')
                ->with('error', 'Silakan login terlebih dahulu untuk mengakses halaman tersebut.');
        }

        if (! $user->hasRole(...$roles)) {
            abort(403, 'Anda tidak memiliki hak akses untuk membuka halaman atau tindakan ini.');
        }

        return $next($request);
    }
}
