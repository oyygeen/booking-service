<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class GatewayAuth
{
    /**
     * Handle an incoming request.
     *
     * @param Closure(Request): (Response) $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->hasHeader('X-User-Id')) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $request->merge(['authenticated_user_id' => (int)$request->header('X-User-Id')]);

        return $next($request);
    }
}
