<?php

namespace App\Observers;

use App\Models\AuditoriaLlamado;
use App\Models\Turno;
use Illuminate\Support\Facades\Log;

/**
 * Registra quién llama a cada paciente. Se dispara cuando el turno pasa a un estado de llamado
 * o cuando se vuelve a llamar (cambia llamado_en). Nunca debe romper el llamado: si falla, solo deja un log.
 */
class TurnoLlamadoObserver
{
    private const ESTADOS = ['llamado', 'llamado_medico', 'llamado_facturar'];

    public function updated(Turno $turno): void
    {
        $tipo = null;

        if ($turno->wasChanged('estado') && in_array($turno->estado, self::ESTADOS, true)) {
            $tipo = $turno->estado;
        } elseif ($turno->wasChanged('estado_admisiones') && $turno->estado_admisiones === 'llamado') {
            $tipo = 'llamado';
        } elseif ($turno->wasChanged('llamado_en')) {
            $tipo = 'rellamado';
        }

        if ($tipo === null) {
            return;
        }

        try {
            $usuario = auth()->user();
            $roles = $usuario ? $usuario->getRoleNames()->all() : [];

            AuditoriaLlamado::create([
                'fk_turno' => $turno->getKey(),
                'numero_turno' => $turno->numero_turno,
                'fk_users' => $usuario?->getKey(),
                'usuario_nombre' => $usuario?->name,
                'usuario_documento' => $usuario?->cedula,
                'usuario_roles' => implode(', ', $roles),
                'tipo_usuario' => $this->tipoDeUsuario($roles),
                'tipo_llamado' => $tipo,
                'fk_modulo' => $turno->fk_modulo,
                'fk_consultorio' => $turno->fk_consultorio_consulta ?: $turno->fk_consultorio,
                'ip' => request()->ip(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('No se pudo registrar la auditoría del llamado: ' . $e->getMessage());
        }
    }

    /** @param list<string> $roles */
    private function tipoDeUsuario(array $roles): string
    {
        foreach ($roles as $rol) {
            if (str_starts_with(strtolower($rol), 'medico')) {
                return 'medico';
            }
        }
        foreach ($roles as $rol) {
            if (str_starts_with(strtolower($rol), 'admisiones')) {
                return 'admisiones';
            }
        }

        return 'otro';
    }
}
