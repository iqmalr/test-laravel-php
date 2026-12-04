<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Verifikasi JWT HS256 (claim sub + exp), kompatibel dengan token `jwt:issue` di stack Rust. */
class JwtAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = ($token = $request->bearerToken()) ? $this->userFrom($token) : null;

        abort_unless($user, 401, 'Unauthenticated.');

        Auth::setUser($user);

        return $next($request);
    }

    public static function issue(User $user, int $ttl = 86400): string
    {
        $part = fn (array $data) => self::b64url(json_encode($data));
        $unsigned = $part(['alg' => 'HS256', 'typ' => 'JWT']).'.'.$part(['sub' => (string) $user->id, 'exp' => time() + $ttl]);

        return $unsigned.'.'.self::sign($unsigned);
    }

    private static function b64url(string $raw): string
    {
        return rtrim(strtr(base64_encode($raw), '+/', '-_'), '=');
    }

    private static function sign(string $unsigned): string
    {
        return self::b64url(hash_hmac('sha256', $unsigned, (string) config('services.jwt.secret'), true));
    }

    private function userFrom(string $token): ?User
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return null;
        }

        [$header, $payload, $signature] = $parts;
        $expected = self::sign("$header.$payload");

        $head = json_decode((string) base64_decode(strtr($header, '-_', '+/')), true);
        $claims = json_decode((string) base64_decode(strtr($payload, '-_', '+/')), true);

        if (! hash_equals($expected, $signature)
            || ($head['alg'] ?? null) !== 'HS256'
            || ! is_array($claims)
            || ($claims['exp'] ?? 0) < time()
            || ! ctype_digit((string) ($claims['sub'] ?? ''))) {
            return null;
        }

        return User::find((int) $claims['sub']);
    }
}
