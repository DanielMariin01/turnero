<?php

namespace App\Services\Turnos;

use App\Models\Turno;

/**
 * Cambios de estado de urgencias. Un turno de urgencias pasa por dos etapas independientes
 * (admisiones y consulta médica) y solo queda "atendido" cuando ambas terminaron.
 * Es la única copia de esta lógica: la usan los paneles de Filament y la API del panel nuevo.
 */
class GestionTurnoUrgencias
{
    /** Motivos de cancelación de admisiones. */
    public const MOTIVOS_CANCELACION_ADMISIONES = [
        'turno_doble' => 'Turno doble',
        'no_atiende_llamado' => 'No atiende al llamado',
        'otro' => 'Otro motivo',
    ];

    /** Motivos de cancelación de consulta médica (urgencias y prepagada). */
    public const MOTIVOS_CANCELACION_CONSULTA_MEDICA = [
        'turno_doble' => 'Turno doble',
        'no_atiende_llamado' => 'No atiende al llamado',
        'otro' => 'Otro motivo',
    ];

    /** Admisiones llama al paciente a una ventanilla. */
    public function llamarAdmisiones(Turno $turno, int $moduloId): Turno
    {
        $turno->update([
            'estado_admisiones' => 'llamado',
            'fk_modulo' => $moduloId,
            'hora_llamado' => now()->format('H:i:s'),
            'fk_users_llamado' => auth()->id(),
        ]);

        return $turno;
    }

    /**
     * ¿Admisiones debe dirigir este turno a un consultorio? Solo la consulta médica de urgencias:
     * la prepagada funciona aparte y, si la consulta ya terminó, no hay a dónde dirigirlo.
     */
    public static function requiereConsultorio(Turno $turno): bool
    {
        return $turno->estado_consulta_medica !== 'atendido'
            && ! in_array((string) $turno->contrato_nit, ColasDeTurnos::CONTRATOS_PREPAGADA, true);
    }

    /** Admisiones termina: el paciente pasa a consulta médica (o se cierra el turno si la consulta ya terminó). */
    public function finalizarAdmisiones(Turno $turno, ?int $consultorioId = null): Turno
    {
        $cambios = ['estado_admisiones' => 'atendido'];

        // Consultorio al que va dirigido el paciente: el médico de ese consultorio es quien lo ve.
        if ($consultorioId !== null && self::requiereConsultorio($turno)) {
            $cambios['fk_consultorio_consulta'] = $consultorioId;
        }

        if ($turno->estado_consulta_medica === null) {
            $cambios['estado_consulta_medica'] = 'pendiente';
            $cambios['hora_ingreso_consulta_medica'] = now()->format('H:i:s');
        }

        $turno->update($cambios);
        $turno->refresh();

        if ($turno->estado_consulta_medica === 'atendido') {
            $turno->update([
                'estado' => 'atendido',
                'hora_finalizacion' => now()->format('H:i:s'),
            ]);
        }

        return $turno;
    }

    /** Cancela desde admisiones: cierra el turno y la etapa de admisiones. */
    public function cancelarAdmisiones(Turno $turno, string $motivo): Turno
    {
        $turno->update([
            'estado' => 'no_atendido',
            'estado_admisiones' => 'atendido',
            'observaciones' => $motivo,
        ]);

        return $turno;
    }

    /**
     * Consulta médica llama al paciente a un consultorio. Si admisiones ya terminó, el turno se cierra.
     * $registrarUsuario: la consulta médica prepagada guarda quién llamó (fk_users_llamado); la de urgencias no
     * lo guarda en el turno (la auditoría de llamados sí lo registra en ambas). Se conserva tal cual estaba.
     */
    public function llamarConsultaMedica(Turno $turno, int $consultorioId, bool $registrarUsuario = false): Turno
    {
        $cambios = [
            'estado_consulta_medica' => 'atendido',
            'fk_consultorio_consulta' => $consultorioId,
            'llamado_en' => now(),
        ];

        if ($registrarUsuario) {
            $cambios['fk_users_llamado'] = auth()->id();
        }

        $turno->update($cambios);
        $turno->refresh();

        if ($turno->estado_admisiones === 'atendido') {
            $turno->update([
                'estado' => 'atendido',
                'hora_finalizacion' => now()->format('H:i:s'),
            ]);
        }

        return $turno;
    }

    /** Cancela desde consulta médica: cierra el turno y la etapa de consulta. */
    public function cancelarConsultaMedica(Turno $turno, string $motivo): Turno
    {
        $turno->update([
            'estado' => 'no_atendido',
            'estado_consulta_medica' => 'atendido',
            // No hubo llamado: sin consultorio, la pantalla de televisión no lo anuncia.
            'fk_consultorio_consulta' => null,
            'observaciones' => $motivo,
        ]);

        return $turno;
    }

    /** El médico de urgencias llama al paciente asignado desde su consultorio. */
    public function llamarDesdeConsultorio(Turno $turno, int $consultorioId): Turno
    {
        $turno->update([
            'estado' => 'llamado_medico',
            'hora_llamado_medico' => now()->format('H:i:s'),
            'fk_users_llamado' => auth()->id(),
            'fk_consultorio' => $consultorioId,
        ]);

        return $turno;
    }
}
