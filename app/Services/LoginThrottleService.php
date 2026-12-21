<?php

namespace App\Services;

use Illuminate\Cache\RateLimiter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * Pembatas percobaan login (anti brute force & password spraying).
 *
 * Dua penghitung independen:
 *  - per kombinasi email + IP  -> menahan tebakan password pada satu akun
 *  - per IP                    -> menahan penyemprotan password ke banyak akun
 *
 * Jendela penguncian bersifat tetap (dihitung sejak kegagalan pertama), dan
 * percobaan yang sedang terkunci tidak memperpanjang masa kunci.
 */
class LoginThrottleService
{
    public function __construct(
        private readonly RateLimiter $limiter
    ) {}

    /**
     * Tolak permintaan login bila penghitung email+IP atau IP sudah melewati batas.
     *
     * @throws ValidationException
     */
    public function ensureNotLocked(Request $request, string $email): void
    {
        $seconds = 0;

        foreach ($this->counters($request, $email) as [$key, $limit]) {
            if ($this->limiter->tooManyAttempts($key, $limit)) {
                $seconds = max($seconds, $this->limiter->availableIn($key));
            }
        }

        if ($seconds > 0) {
            throw ValidationException::withMessages([
                'email' => sprintf(
                    'Terlalu banyak percobaan login. Silakan coba lagi dalam %d detik.',
                    $seconds
                ),
            ])->status(429);
        }
    }

    /**
     * Catat satu kegagalan login pada kedua penghitung.
     */
    public function recordFailure(Request $request, string $email): void
    {
        $decay = $this->decaySeconds();

        foreach ($this->counters($request, $email) as $name => [$key, $limit]) {
            $this->limiter->hit($key, $decay);

            // Catat sekali saja saat batas baru terlampaui (hindari banjir log saat diserang).
            if ($this->limiter->attempts($key) === $limit) {
                Log::warning('auth.login.lockout', [
                    'counter' => $name,
                    'ip' => $request->ip(),
                    'email_sha1' => sha1($email),
                    'decay_seconds' => $decay,
                ]);
            }
        }
    }

    /**
     * Login sukses: reset hanya penghitung email+IP milik akun tersebut.
     */
    public function clear(Request $request, string $email): void
    {
        $this->limiter->clear($this->emailKey($request, $email));
    }

    /**
     * @return array<string, array{0: string, 1: int}>
     */
    private function counters(Request $request, string $email): array
    {
        return [
            'email_ip' => [
                $this->emailKey($request, $email),
                max(1, (int) config('auth.login_throttle.max_attempts', 5)),
            ],
            'ip' => [
                $this->ipKey($request),
                max(1, (int) config('auth.login_throttle.ip_max_attempts', 20)),
            ],
        ];
    }

    private function emailKey(Request $request, string $email): string
    {
        return 'login:email_ip:'.sha1(mb_strtolower(trim($email)).'|'.$request->ip());
    }

    private function ipKey(Request $request): string
    {
        return 'login:ip:'.sha1((string) $request->ip());
    }

    private function decaySeconds(): int
    {
        return max(1, (int) config('auth.login_throttle.decay_seconds', 300));
    }
}
