<?php

namespace App\Http\Controllers\Panel\Admin;

use App\Filament\Resources\HistorialResource;
use App\Filament\Resources\ReporteResource;
use App\Http\Controllers\Controller;
use App\Models\Consultorio;
use App\Models\Modulo;
use App\Models\Turno;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Historial (consulta y edición de turnos) y Reportes (consulta de turnos con todas las horas).
 * Son listas paginadas desde el servidor: la tabla de turnos puede ser muy grande.
 */
class TurnosController extends Controller
{
    private const ESTADOS_EDITABLES = [
        'en_espera' => 'En espera', 'llamado' => 'Llamado', 'asignado' => 'Asignado', 'facturar' => 'Facturar', 'llamado_facturar' => 'Llamado facturar',
    ];

    private const ESTADOS_FILTRO = self::ESTADOS_EDITABLES + ['atendido' => 'Atendido', 'no_atendido' => 'No atendido'];

    public static function recurso(string $panel): ?string
    {
        return ['historial' => HistorialResource::class, 'reportes' => ReporteResource::class][$panel] ?? null;
    }

    public function index(Request $request, string $panel): JsonResponse
    {
        $this->autorizar($panel);

        $datos = $request->validate([
            'buscar' => ['nullable', 'string', 'max:60'],
            'documento' => ['nullable', 'string', 'max:20'],
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date'],
            'estado' => ['nullable', Rule::in(array_keys(self::ESTADOS_FILTRO))],
            'por_pagina' => ['nullable', Rule::in([5, 10, 20])],
            'pagina' => ['nullable', 'integer', 'min:1'],
        ]);

        $consulta = Turno::query()->with(['paciente', 'modulo', 'consultorio', 'usuarioLlamo'])
            ->when($datos['documento'] ?? null, fn (Builder $q, $d) => $q->whereHas('paciente', fn ($p) => $p->where('numero_documento', 'like', trim($d) . '%')))
            ->when($datos['desde'] ?? null, fn (Builder $q, $d) => $q->whereDate('fecha', '>=', $d))
            ->when($datos['hasta'] ?? null, fn (Builder $q, $d) => $q->whereDate('fecha', '<=', $d))
            ->when($datos['estado'] ?? null, fn (Builder $q, $e) => $q->where('estado', $e))
            ->when($datos['buscar'] ?? null, function (Builder $q, $b) {
                $b = trim($b);
                $q->where(fn ($w) => $w->where('numero_turno', 'like', "%$b%")->orWhere('condicion', 'like', "%$b%")->orWhere('motivo', 'like', "%$b%")
                    ->orWhereHas('paciente', fn ($p) => $p->where('nombre', 'like', "%$b%")->orWhere('apellido', 'like', "%$b%")->orWhere('numero_documento', 'like', "$b%"))
                    ->orWhereHas('modulo', fn ($m) => $m->where('nombre', 'like', "%$b%")));
            });

        // Historial: por hora ascendente; Reportes: lo más reciente primero (igual que en Filament).
        $consulta = $panel === 'historial' ? $consulta->orderBy('hora') : $consulta->orderByDesc('fecha')->orderByDesc('hora');

        $pagina = $consulta->paginate((int) ($datos['por_pagina'] ?? 10), ['*'], 'pagina', (int) ($datos['pagina'] ?? 1));

        return response()->json([
            'data' => $pagina->getCollection()->map(fn (Turno $t) => $this->fila($t, $panel)),
            'paginacion' => ['pagina' => $pagina->currentPage(), 'ultima' => $pagina->lastPage(), 'total' => $pagina->total(), 'por_pagina' => $pagina->perPage()],
            'definicion' => [
                'editable' => $panel === 'historial',
                'estados' => collect(self::ESTADOS_FILTRO)->map(fn ($n, $id) => ['id' => $id, 'nombre' => $n])->values(),
                'columnas' => $this->columnas($panel),
            ],
        ]);
    }

    public function catalogos(string $panel): JsonResponse
    {
        $this->autorizar($panel);
        abort_unless($panel === 'historial', 404);

        return response()->json([
            'modulos' => Modulo::where('area', 'consulta_externa')->get(['id_modulo as id', 'nombre']),
            'consultorios' => Consultorio::where('area', 'consulta_externa')->get(['id_consultorio as id', 'nombre']),
            'estados' => collect(self::ESTADOS_EDITABLES)->map(fn ($n, $id) => ['id' => $id, 'nombre' => $n])->values(),
        ]);
    }

    /** Editar un turno del historial: ventanilla, consultorio, estado y observaciones. */
    public function actualizar(Request $request, string $panel, int $id): JsonResponse
    {
        $this->autorizar($panel);
        abort_unless($panel === 'historial', 404);

        $turno = Turno::findOrFail($id);
        $datos = $request->validate([
            'fk_modulo' => ['nullable', 'integer', Rule::exists('modulo', 'id_modulo')->where('area', 'consulta_externa')],
            'fk_consultorio' => ['nullable', 'integer', Rule::exists('consultorio', 'id_consultorio')->where('area', 'consulta_externa')],
            'estado' => ['nullable', Rule::in(array_keys(self::ESTADOS_EDITABLES))],
            'observaciones' => ['nullable', 'string'],
        ]);

        // Un estado vacío no borra el estado del turno.
        $turno->update(array_filter($datos, fn ($v, $k) => $k !== 'estado' || filled($v), ARRAY_FILTER_USE_BOTH));

        return response()->json(['ok' => true]);
    }

    private function fila(Turno $t, string $panel): array
    {
        $base = [
            'id' => $t->id_turno, 'fecha' => (string) $t->fecha, 'turno' => $t->numero_turno,
            'paciente' => $t->paciente ? trim($t->paciente->nombre . ' ' . $t->paciente->apellido) : '-',
            'documento' => $t->paciente?->numero_documento, 'condicion' => $t->condicion, 'ventanilla' => $t->modulo?->nombre,
            'prioridad' => $t->prioridad_texto, 'estado' => $t->estado, 'hora' => $t->hora,
        ];

        if ($panel === 'historial') {
            return $base + [
                'motivo' => $t->motivo, 'consultorio' => $t->consultorio?->nombre, 'llamado_por' => $t->usuarioLlamo?->name ?? '-',
                'observaciones' => $t->observaciones, 'fk_modulo' => $t->fk_modulo, 'fk_consultorio' => $t->fk_consultorio,
            ];
        }

        return $base + [
            'hora_llamado' => $t->hora_llamado, 'hora_atendido' => $t->hora_atendido, 'hora_llamado_medico' => $t->hora_llamado_medico,
            'hora_llamado_facturar' => $t->hora_llamado_facturar, 'hora_finalizacion' => $t->hora_finalizacion,
        ];
    }

    private function columnas(string $panel): array
    {
        $comunes = [
            ['campo' => 'fecha', 'etiqueta' => 'Fecha', 'tipo' => 'fecha'], ['campo' => 'turno', 'etiqueta' => 'Turno'], ['campo' => 'paciente', 'etiqueta' => 'Paciente'],
            ['campo' => 'documento', 'etiqueta' => 'Documento'], ['campo' => 'condicion', 'etiqueta' => 'Condición'],
        ];

        if ($panel === 'historial') {
            return array_merge($comunes, [
                ['campo' => 'motivo', 'etiqueta' => 'Motivo'], ['campo' => 'ventanilla', 'etiqueta' => 'Ventanilla'], ['campo' => 'consultorio', 'etiqueta' => 'Consultorio'],
                ['campo' => 'llamado_por', 'etiqueta' => 'Llamado por'], ['campo' => 'observaciones', 'etiqueta' => 'Observación'],
                ['campo' => 'prioridad', 'etiqueta' => 'Prioridad', 'tipo' => 'prioridad'], ['campo' => 'estado', 'etiqueta' => 'Estado', 'tipo' => 'estado'],
                ['campo' => 'hora', 'etiqueta' => 'Hora', 'tipo' => 'hora'],
            ]);
        }

        return array_merge($comunes, [
            ['campo' => 'ventanilla', 'etiqueta' => 'Ventanilla'], ['campo' => 'prioridad', 'etiqueta' => 'Prioridad', 'tipo' => 'prioridad'],
            ['campo' => 'estado', 'etiqueta' => 'Estado', 'tipo' => 'estado'], ['campo' => 'hora', 'etiqueta' => 'Hora', 'tipo' => 'hora'],
            ['campo' => 'hora_llamado', 'etiqueta' => 'Llamado', 'tipo' => 'hora'], ['campo' => 'hora_atendido', 'etiqueta' => 'Hora atendido', 'tipo' => 'hora'],
            ['campo' => 'hora_llamado_medico', 'etiqueta' => 'Llamado médico', 'tipo' => 'hora'], ['campo' => 'hora_llamado_facturar', 'etiqueta' => 'Llamado a facturar', 'tipo' => 'hora'],
            ['campo' => 'hora_finalizacion', 'etiqueta' => 'Finalizado', 'tipo' => 'hora'],
        ]);
    }

    private function autorizar(string $panel): void
    {
        $recurso = self::recurso($panel);
        abort_unless($recurso, 404);
        abort_unless($recurso::canViewAny(), 403, 'No tienes permiso para este panel.');
    }
}
