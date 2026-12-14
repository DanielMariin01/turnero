<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Si desactivan a un usuario mientras tiene la sesión abierta, se le cierra en su próxima petición
 * (el panel consulta al servidor cada pocos segundos, así que sale casi de inmediato).
 */
class ExigirUsuarioActivo
{
    public function handle(Request $request, Closure $next): Response
    {
        $usuario = $request->user();

        if ($usuario && ! $usuario->activo) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            // 401: el panel lo recibe y manda al usuario al ingreso.
            abort(401, 'Tu usuario fue desactivado.');
        }

        return $next($request);
    }
}
