<?php

namespace App\Services\Turnos;

use Illuminate\Database\Eloquent\Builder;

/**
 * Qué turnos muestra cada panel. Es la única copia de estos filtros:
 * la usan los paneles de Filament y la API del panel nuevo.
 */
class ColasDeTurnos
{
    /** Consulta externa: turnos de hoy en espera, llamados o por facturar. */
    public static function consultaExterna(Builder $consulta): Builder
    {
        return $consulta
            ->hoy()
            ->whereIn('estado', ['en_espera', 'llamado', 'facturar', 'llamado_facturar'])
            ->whereIn('motivo', ['consulta externa', 'pendiente para facturar', 'laboratorio']);
    }

    /** Médico: turnos de hoy asignados a un consultorio (sin urgencias). */
    public static function medico(Builder $consulta): Builder
    {
        return $consulta
            ->hoy()
            ->where('estado', 'asignado')
            ->where('motivo', '!=', 'urgencias');
    }
}
