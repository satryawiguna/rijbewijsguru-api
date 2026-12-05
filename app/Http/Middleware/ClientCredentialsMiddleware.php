<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Laravel\Passport\Http\Middleware\CheckToken;

class ClientCredentialsMiddleware extends CheckToken
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @param  mixed  ...$scopes
     */
    public function handle(Request $request, Closure $next, ...$scopes): Response
    {
        // Use client-access scope for machine-to-machine authentication
        if (empty($scopes)) {
            $scopes = ['client-access'];
        }
        
        return parent::handle($request, $next, ...$scopes);
    }
}
