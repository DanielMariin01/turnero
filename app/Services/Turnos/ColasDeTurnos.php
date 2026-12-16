<?php

namespace App\Services\Turnos;

use Illuminate\Database\Eloquent\Builder;

/**
 * Qué turnos muestra cada panel. Es la única copia de estos filtros:
 * la usan los paneles de Filament y la API del panel nuevo.
 */
class ColasDeTurnos
{
    /** Contratos de consulta médica prepagada (los demás van a la cola de consulta médica de urgencias). */
    public const CONTRATOS_PREPAGADA = [
        '37209',
        'CPJ-01',
        'IPS-006',
        'IPS-007',
        'IPS-008',
        '46217',
        '37086',
        'AXA002',
        'AXA003',
        'P13001',
        'SOAT002',
        'IPS-BMI',
        'IPS-MBI-2',
        'IPS-MBI-3',
        'EMP028',
        'MEDSOAT',
        'MED-02',
        'MED-03',
        'MED-04',
        'MED-05',
        'MED-06',
        'MED-07',
        'MED-08',
        'MED-09',
        'MED-11',
        'MED -010',
        'COLM-01',
        'ECO001',
        'PARTICULARES',
    ];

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

    /** Médico: el último paciente llamado de cada consultorio, mientras se pueda volver a llamar. */
    public static function medicoLlamados(Builder $consulta): Builder
    {
        return $consulta
            ->hoy()
            ->where('estado', 'llamado_medico')
            ->where('motivo', '!=', 'urgencias')
            ->where('updated_at', '>=', now()->subMinutes(GestionTurno::MINUTOS_PARA_VOLVER_A_LLAMAR));
    }

    /** Urgencias, admisiones: turnos de urgencias (desde ayer) pendientes o ya llamados por admisiones. */
    public static function urgenciasAdmisiones(Builder $consulta): Builder
    {
        return $consulta
            ->whereDate('fecha', '>=', now()->subDay()->toDateString())
            ->whereIn('estado_admisiones', ['pendiente', 'llamado'])
            ->where('motivo', 'urgencias');
    }

    /** Consulta médica de urgencias (contratos que NO son prepagados). */
    public static function consultaMedicaUrgencias(Builder $consulta): Builder
    {
        return $consulta
            ->whereDate('fecha', '>=', now()->subDay()->toDateString())
            ->where('estado_consulta_medica', 'pendiente')
            ->where('motivo', 'urgencias')
            ->whereNotIn('contrato_nit', self::CONTRATOS_PREPAGADA);
    }

    /** Consulta médica prepagada (solo los contratos prepagados). */
    public static function consultaMedicaPrepagada(Builder $consulta): Builder
    {
        return $consulta
            ->whereDate('fecha', '>=', now()->subDay()->toDateString())
            ->where('estado_consulta_medica', 'pendiente')
            ->where('motivo', 'urgencias')
            ->whereIn('contrato_nit', self::CONTRATOS_PREPAGADA);
    }

    /** Consultorio de urgencias: pacientes asignados a un consultorio. */
    public static function consultorioUrgencias(Builder $consulta): Builder
    {
        return $consulta
            ->whereDate('fecha', '>=', now()->subDay()->toDateString())
            ->where('estado', 'asignado')
            ->where('motivo', 'urgencias');
    }

    /** Oncología (quimioterapia): turnos de hoy en espera o llamados. */
    public static function oncologia(Builder $consulta): Builder
    {
        return $consulta
            ->hoy()
            ->whereIn('estado', ['en_espera', 'llamado'])
            ->where('motivo', 'oncologia');
    }

    /** Pedir cita (admisiones de oncología): turnos de hoy en espera o llamados. */
    public static function pedirCita(Builder $consulta): Builder
    {
        return $consulta
            ->hoy()
            ->whereIn('estado', ['en_espera', 'llamado'])
            ->where('motivo', 'Pedir Cita');
    }
}
