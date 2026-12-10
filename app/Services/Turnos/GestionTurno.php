<?php

namespace App\Services\Turnos;

use App\Models\Turno;

/**
 * Cambios de estado de los turnos de consulta externa que hacen los botones de los paneles.
 * Es la única copia de esta lógica: la usan los paneles de Filament y la API del panel nuevo.
 * Las notificaciones y los formularios NO van aquí (son de cada pantalla).
 */
class GestionTurno
{
    /** Tiempo que un paciente llamado por el médico sigue en pantalla para poder volver a llamarlo. */
    public const MINUTOS_PARA_VOLVER_A_LLAMAR = 10;

    /** Motivos de cancelación de pedir cita (claves tal cual estaban). */
    public const MOTIVOS_CANCELACION_PEDIR_CITA = [
        'laboratorios' => 'Laboratorios',
        'imagenes' => 'Imagenes',
        'Consulta_Externa' => 'Consulta Externa',
        'no_atiende_llamado_facturar' => 'No atiende llamado para facturar',
        'no_atiende_llamado_historia' => 'No atiende llamado para historia clínica',
        'no_atiende_llamado' => 'No Atiende Al Llamado',
        'con_cita_posterior' => 'Con cita posterior',
        'error_de_agendamiento' => 'Error de agendamiento',
        'turno_doble' => 'Turno doble',
        'perdio_cita' => 'Perdió cita',
        'sin_autorizacion ' => 'Sin autorizacion',
        'procedimiento_no_QX' => 'Procedimiento no QX',
        'paciente_erroneo' => 'Paciente erróneo',
        'Cirugia' => 'Cirugía',
        'Informacion' => 'Información',
        'otro' => 'Otro motivo',
    ];

    /** Motivos de cancelación de consulta externa (clave guardada => texto). Las claves se conservan tal cual estaban. */
    public const MOTIVOS_CANCELACION_CONSULTA_EXTERNA = [
        'laboratorios' => 'Laboratorios',
        'imagenes' => 'Imagenes',
        'oncologia' => 'Oncología',
        'no_atiende_llamado_facturar' => 'No atiende llamado para facturar',
        'no_atiende_llamado_historia' => 'No atiende llamado para historia clínica',
        'con_cita_posterior' => 'Con cita posterior',
        'error_de_agendamiento' => 'Error de agendamiento',
        'turno_doble' => 'Turno doble',
        'perdio_cita' => 'Perdió cita',
        'sin_autorizacion ' => 'Sin autorizacion',
        'procedimiento_no_QX' => 'Procedimiento no QX',
        'paciente_erroneo' => 'Paciente erróneo',
        'Cirugia' => 'Cirugía',
        'Informacion' => 'Información',
        'otro' => 'Otro motivo',
    ];

    /** Llama a un turno que está en espera y le asigna el módulo. */
    public function llamarEnEspera(Turno $turno, int $moduloId): Turno
    {
        $turno->update([
            'estado' => 'llamado',
            'hora_llamado' => now()->format('H:i:s'),
            'fk_users_llamado' => auth()->id(),
            'fk_modulo' => $moduloId,
        ]);

        return $turno;
    }

    /** Llama a facturar a un turno que salió del consultorio. */
    public function llamarAFacturar(Turno $turno, int $moduloId): Turno
    {
        $turno->update([
            'estado' => 'llamado_facturar',
            'hora_llamado_facturar' => now()->format('H:i:s'),
            'fk_users_llamado' => auth()->id(),
            'fk_modulo' => $moduloId,
        ]);

        return $turno;
    }

    /** Envía al paciente llamado a un consultorio. */
    public function asignarConsultorio(Turno $turno, int $consultorioId): Turno
    {
        $turno->update([
            'estado' => 'asignado',
            'hora_atendido' => now()->format('H:i:s'),
            'fk_consultorio' => $consultorioId,
        ]);

        return $turno;
    }

    /** Vuelve a sonar el llamado; no cambia el estado. */
    public function volverALlamar(Turno $turno): Turno
    {
        $turno->update(['llamado_en' => now()]);

        return $turno;
    }

    public function finalizarAtencion(Turno $turno): Turno
    {
        $turno->update([
            'estado' => 'atendido',
            'hora_finalizacion' => now()->format('H:i:s'),
        ]);

        return $turno;
    }

    public function cancelar(Turno $turno, string $motivo): Turno
    {
        $turno->update([
            'estado' => 'no_atendido',
            'observaciones' => $motivo,
        ]);

        return $turno;
    }

    /**
     * El médico llama a un paciente. Regla del negocio: el paciente anterior que ese mismo consultorio
     * tenía llamado pasa solo a "facturar" (sin esta regla no habría otra forma de enviarlo a facturar).
     * No afecta a otros consultorios ni a urgencias.
     */
    public function llamarComoMedico(Turno $turno): Turno
    {
        Turno::where('fk_consultorio', $turno->fk_consultorio)
            ->where('estado', 'llamado_medico')
            ->where('motivo', '!=', 'urgencias')
            ->whereDate('fecha', today())
            ->update([
                'estado' => 'facturar',
                'motivo' => 'pendiente para facturar',
            ]);

        $turno->update([
            'estado' => 'llamado_medico',
            'hora_llamado_medico' => now()->format('H:i:s'),
            'fk_users_llamado' => auth()->id(),
        ]);

        return $turno;
    }
}
