<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Symfony\Component\HttpFoundation\Response;

/**
 * Header keamanan HTTP: anti MIME sniffing, anti clickjacking, kebijakan referrer,
 * Permissions-Policy, HSTS (hanya HTTPS), dan Content-Security-Policy.
 *
 * script-src TIDAK mengizinkan 'unsafe-inline': seluruh skrip berada di bundel Vite (resources/js)
 * atau CDN jsDelivr, dan data awal dikirim lewat <script type="application/json">.
 * 'unsafe-inline' hanya tersisa pada style-src karena atribut style inline masih dipakai view.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=()');
        $response->headers->set('Cross-Origin-Opener-Policy', 'same-origin');
        $response->headers->set('Content-Security-Policy', $this->contentSecurityPolicy());

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }

    private function contentSecurityPolicy(): string
    {
        $dev = $this->viteDevOrigins();

        return implode('; ', [
            "default-src 'self'",
            "script-src 'self'{$dev}",
            "style-src 'self' 'unsafe-inline' https://fonts.bunny.net{$dev}",
            "font-src 'self' data: https://fonts.bunny.net",
            "img-src 'self' data:",
            "connect-src 'self'{$dev}",
            "frame-ancestors 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "object-src 'none'",
        ]);
    }

    /** Server dev Vite (HMR) hanya diizinkan saat file public/hot ada. */
    private function viteDevOrigins(): string
    {
        $hotPath = public_path('hot');

        if (! File::exists($hotPath) || ! is_readable($hotPath)) {
            return '';
        }

        $origin = trim(File::get($hotPath));
        $parts = parse_url($origin);
        if (! isset($parts['host'])) {
            return '';
        }

        $host = $parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : '');

        return " http://{$host} ws://{$host}";
    }
}
