<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Protects requests arriving through the public Cloudflare tunnel (mac.frenchiny.com)
 * so only the Frenchiny iPhone app carrying the tunnel pass is answered.
 * Local Mac/LAN requests (frenchiny.app.test, 192.168.x.x) pass normally.
 */
class RequireTunnelPass
{
    public const string HEADER = 'X-Frenchiny-Tunnel-Pass';

    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->arrivedThroughTunnel($request) || $this->carriesPass($request)) {
            return $next($request);
        }

        return new Response('Not Found', Response::HTTP_NOT_FOUND, ['Content-Type' => 'text/plain']);
    }

    private function arrivedThroughTunnel(Request $request): bool
    {
        $tunnelHosts = (array) config('frenchiny.tunnel.hosts', []);
        if ($tunnelHosts === []) {
            return false;
        }

        $hosts = [
            (string) $request->headers->get('Host', ''),
            ...explode(',', (string) $request->headers->get('X-Forwarded-Host', '')),
        ];

        return array_any($hosts, fn (string $host): bool => in_array($this->normalizeHost($host), $tunnelHosts, true));
    }

    private function carriesPass(Request $request): bool
    {
        $pass = config('frenchiny.tunnel.pass');
        $sent = $request->headers->get(self::HEADER);

        return is_string($pass) && $pass !== '' && is_string($sent) && hash_equals($pass, $sent);
    }

    private function normalizeHost(string $host): string
    {
        $host = Str::lower(trim($host));
        $host = (string) preg_replace('/:\d+$/', '', $host);

        return rtrim($host, '.');
    }
}
