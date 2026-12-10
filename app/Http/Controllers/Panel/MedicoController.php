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
 * API del panel del médico. Solo tiene "llamar": el paciente anterior del consultorio pasa solo a facturar
 * (regla dentro de GestionTurno::llamarComoMedico). No hay botones de facturar ni cancelar.
 */
class MedicoController extends Controller
{
    public function __construct(private readonly GestionTurno $gestion)
    {
    }

    public function turnos(Request $request): JsonResponse
    {
        $this->autorizar();

        $consulta = ColasDeTurnos::medico(Turno::query())->with(['paciente', 'consultorio']);

        // El médico solo ve su consultorio; quien no elige consultorio puede filtrar.
        $fijo = ConsultorioDeTrabajo::exigir('medico');
        if ($fijo || $request->filled('fk_consultorio')) {
            $consulta->where('fk_consultorio', $fijo ?? $request->integer('fk_consultorio'));
        }

        $turnos = $consulta->orderBy('hora')->get()->map(fn (Turno $t) => [
            'id' => $t->id_turno,
            'turno' => $t->numero_turno,
            'paciente' => $t->paciente ? trim($t->paciente->nombre . ' ' . $t->paciente->apellido) : '-',
            'consultorio' => $t->consultorio?->nombre,
            'fk_consultorio' => $t->fk_consultorio,
            'hora' => $t->hora,
            'fecha' => (string) $t->fecha,
        ]);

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

    private function autorizar(): void
    {
        abort_unless(MedicoResource::canViewAny(), 403, 'No tienes permiso para este panel.');
    }
}
