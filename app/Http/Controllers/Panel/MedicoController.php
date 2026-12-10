<?php

namespace App\Http\Controllers\Panel;

use App\Filament\Resources\MedicoResource;
use App\Http\Controllers\Controller;
use App\Models\Consultorio;
use App\Models\Turno;
use App\Services\Turnos\ColasDeTurnos;
use App\Services\Turnos\GestionTurno;
use App\Support\ConsultorioDeTrabajo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * API del panel del médico: "llamar" y "volver a llamar". Al llamar a otro, el paciente anterior del consultorio
 * pasa solo a facturar (regla dentro de GestionTurno::llamarComoMedico). No hay botones de facturar ni cancelar.
 */
class MedicoController extends Controller
{
    public function __construct(private readonly GestionTurno $gestion)
    {
    }

    public function turnos(Request $request): JsonResponse
    {
        $this->autorizar();

        // El médico solo ve su consultorio; quien no elige consultorio puede filtrar.
        $fijo = ConsultorioDeTrabajo::exigir('medico');
        $filtro = $fijo ?? ($request->filled('fk_consultorio') ? $request->integer('fk_consultorio') : null);
        $buscar = fn ($consulta) => $consulta
            ->with(['paciente', 'consultorio'])
            ->when($filtro, fn ($q) => $q->where('fk_consultorio', $filtro))
            ->orderBy('hora')
            ->get();

        $fila = fn (Turno $t, bool $llamado) => [
            'id' => $t->id_turno,
            'turno' => $t->numero_turno,
            'paciente' => $t->paciente ? trim($t->paciente->nombre . ' ' . $t->paciente->apellido) : '-',
            'consultorio' => $t->consultorio?->nombre,
            'fk_consultorio' => $t->fk_consultorio,
            'hora' => $t->hora,
            'fecha' => (string) $t->fecha,
            'llamado' => $llamado,
        ];

        // Primero el paciente llamado (para volver a llamarlo) y después los que esperan.
        $turnos = $buscar(ColasDeTurnos::medicoLlamados(Turno::query()))->map(fn ($t) => $fila($t, true))
            ->concat($buscar(ColasDeTurnos::medico(Turno::query()))->map(fn ($t) => $fila($t, false)))
            ->values();

        return response()->json([
            'data' => $turnos,
            'consultorios' => $fijo ? [] : Consultorio::where('area', 'consulta_externa')->get(['id_consultorio as id', 'nombre']),
        ]);
    }

    public function llamar(int $id): JsonResponse
    {
        $this->autorizar();

        $fijo = ConsultorioDeTrabajo::exigir('medico');
        $turno = ColasDeTurnos::medico(Turno::query())
            ->when($fijo, fn ($q) => $q->where('fk_consultorio', $fijo))
            ->where('id_turno', $id)
            ->firstOrFail();

        $this->gestion->llamarComoMedico($turno);

        return response()->json(['ok' => true, 'estado' => $turno->refresh()->estado]);
    }

    public function volverALlamar(int $id): JsonResponse
    {
        $this->autorizar();

        $fijo = ConsultorioDeTrabajo::exigir('medico');
        $turno = ColasDeTurnos::medicoLlamados(Turno::query())
            ->when($fijo, fn ($q) => $q->where('fk_consultorio', $fijo))
            ->where('id_turno', $id)
            ->firstOrFail();

        $this->gestion->volverALlamar($turno);

        return response()->json(['ok' => true]);
    }

    private function autorizar(): void
    {
        abort_unless(MedicoResource::canViewAny(), 403, 'No tienes permiso para este panel.');
    }
}
