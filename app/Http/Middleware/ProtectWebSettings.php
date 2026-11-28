<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guards the web /settings page with HTTP Basic Auth whenever FRENCHINY_ADMIN_PASSWORD is set
 * (always set on public servers; left empty on local Mac).
 */
class ProtectWebSettings
{
    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        $expected = (string) config('frenchiny.admin_password', '');
        if (trim($expected) === '') {
            return $next($request);
        }

        $provided = (string) $request->getPassword();
        if ($provided !== '' && hash_equals($expected, $provided)) {
            return $next($request);
        }

        return new Response('Authentication required.', Response::HTTP_UNAUTHORIZED, [
            'WWW-Authenticate' => 'Basic realm="Frenchiny Settings"',
            'Content-Type' => 'text/plain',
        ]);
    }
}
