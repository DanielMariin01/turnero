<?php

namespace App\Http\Controllers\Panel;

use App\Filament\Resources\ConsultaExternaResource;
use App\Http\Controllers\Controller;
use App\Models\Consultorio;
use App\Models\Modulo;
use App\Models\Turno;
use App\Services\Turnos\ColasDeTurnos;
use App\Services\Turnos\GestionTurno;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * API del panel de consulta externa. Mismas reglas que el panel de Filament:
 * quién puede entrar, qué turnos ve y en qué estado se permite cada acción.
 */
class ConsultaExternaController extends Controller
{
    /** Estados en los que cada acción está disponible (iguales a la visibilidad de los botones de Filament). */
    private const ESTADOS_POR_ACCION = [
        'llamar-en-espera' => ['en_espera'],
        'llamar-facturar' => ['facturar'],
        'asignar-consultorio' => ['llamado'],
        'volver-a-llamar' => ['llamado', 'llamado_facturar'],
        'cancelar' => ['llamado', 'llamado_facturar'],
        'finalizar' => ['llamado_facturar'],
    ];

    public function __construct(private readonly GestionTurno $gestion)
    {
    }

    public function turnos(Request $request): JsonResponse
    {
        $this->autorizar();

        $consulta = ColasDeTurnos::consultaExterna(Turno::query())->with(['paciente', 'modulo', 'consultorio']);

        if ($request->filled('motivo')) {
            $consulta->where('motivo', $request->string('motivo'));
        }

        $turnos = $consulta->orderBy('hora')->get()->map(fn (Turno $t) => [
            'id' => $t->id_turno,
            'turno' => $t->numero_turno,
            'fecha' => (string) $t->fecha,
            'hora' => $t->hora,
            'documento' => $t->paciente?->numero_documento,
            'paciente' => $t->paciente ? trim($t->paciente->nombre . ' ' . $t->paciente->apellido) : '-',
            'motivo' => $t->motivo,
            'ventanilla' => $t->modulo?->nombre,
            'consultorio' => $t->consultorio?->nombre,
            'prioridad' => $t->prioridad_texto,
            'estado' => $t->estado,
            'acciones' => $this->accionesDisponibles($t),
        ]);

        return response()->json(['data' => $turnos]);
    }

    /** Listas para los formularios de los botones. */
    public function catalogos(): JsonResponse
    {
        $this->autorizar();

        return response()->json([
            'modulos' => Modulo::where('area', 'consulta_externa')->get(['id_modulo as id', 'nombre']),
            'consultorios' => Consultorio::where('area', 'consulta_externa')->get(['id_consultorio as id', 'nombre']),
            'motivos_cancelacion' => GestionTurno::MOTIVOS_CANCELACION_CONSULTA_EXTERNA,
            'motivos_filtro' => [
                'consulta externa' => 'Consulta externa',
                'laboratorio' => 'Laboratorio',
                'pendiente para facturar' => 'Pendiente para facturar',
            ],
        ]);
    }

    public function accion(Request $request, int $id, string $accion): JsonResponse
    {
        $this->autorizar();
        abort_unless(isset(self::ESTADOS_POR_ACCION[$accion]), 404);

        // Solo se puede actuar sobre turnos que el panel muestra.
        $turno = ColasDeTurnos::consultaExterna(Turno::query())->where('id_turno', $id)->firstOrFail();

        if (! in_array($turno->estado, self::ESTADOS_POR_ACCION[$accion], true)) {
            return response()->json(['message' => 'El turno cambió de estado; actualiza la lista.', 'estado' => $turno->estado], 409);
        }

        match ($accion) {
            'llamar-en-espera' => $this->gestion->llamarEnEspera($turno, $this->modulo($request)),
            'llamar-facturar' => $this->gestion->llamarAFacturar($turno, $this->modulo($request)),
            'asignar-consultorio' => $this->gestion->asignarConsultorio($turno, $request->validate([
                'fk_consultorio' => ['required', 'integer', Rule::exists('consultorio', 'id_consultorio')->where('area', 'consulta_externa')],
            ])['fk_consultorio']),
            'volver-a-llamar' => $this->gestion->volverALlamar($turno),
            'cancelar' => $this->gestion->cancelar($turno, $request->validate([
                'observaciones' => ['required', Rule::in(array_keys(GestionTurno::MOTIVOS_CANCELACION_CONSULTA_EXTERNA))],
            ])['observaciones']),
            'finalizar' => $this->gestion->finalizarAtencion($turno),
        };

        $turno->refresh();

        return response()->json(['ok' => true, 'estado' => $turno->estado]);
    }

    private function modulo(Request $request): int
    {
        return (int) $request->validate([
            'fk_modulo' => ['required', 'integer', Rule::exists('modulo', 'id_modulo')->where('area', 'consulta_externa')],
        ])['fk_modulo'];
    }

    private function accionesDisponibles(Turno $turno): array
    {
        return array_keys(array_filter(self::ESTADOS_POR_ACCION, fn ($estados) => in_array($turno->estado, $estados, true)));
    }

    private function autorizar(): void
    {
        abort_unless(ConsultaExternaResource::canViewAny(), 403, 'No tienes permiso para este panel.');
    }
}
