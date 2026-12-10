<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * El sistema anterior (/admin) ya no se usa: cualquier pantalla suya lleva al panel nuevo.
 * El código de Filament se conserva porque de sus recursos salen los permisos.
 */
class RedirigirAlPanel
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('GET') && $request->is('admin', 'admin/*')) {
            return redirect($request->is('admin/login') ? '/panel/login' : '/panel');
        }

        return $next($request);
    }
}
