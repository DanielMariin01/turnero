<?php

namespace App\Http\Middleware;

use App\Support\AreaDeTrabajo;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Quien puede trabajar en varias áreas (admisiones que se turnan) debe elegir una antes de usar
 * la API del panel; así no se llega a las pantallas de otra área escribiendo la dirección.
 */
class ExigirAreaElegida
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->is('panel/api/yo', 'panel/api/area') && AreaDeTrabajo::estado($request->user())['requiere']) {
            abort(409, 'Elige primero el área en la que vas a trabajar.');
        }

        return $next($request);
    }
}
