<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** La API del panel siempre responde JSON (401/403 en vez de redirigir a un login). */
class ForzarRespuestaJson
{
    public function handle(Request $request, Closure $next)
    {
        $request->headers->set('Accept', 'application/json');

        return $next($request);
    }
}
