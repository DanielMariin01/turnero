<?php

namespace App\Http\Controllers\Panel;

use App\Filament\Resources\ConsultaMedicaPrepagadaResource;
use App\Filament\Resources\ConsultaMedicaUrgenciasResource;
use App\Filament\Resources\ConsultorioUrgenciasResource;
use App\Filament\Resources\OncologiaResource;
use App\Filament\Resources\PedirCitaResource;
use App\Filament\Resources\UrgenciasResource;
use App\Http\Controllers\Controller;
use App\Models\Consultorio;
use App\Models\Modulo;
use App\Models\Turno;
use App\Services\Turnos\ColasDeTurnos;
use App\Services\Turnos\GestionTurno;
use App\Services\Turnos\GestionTurnoUrgencias;
use App\Support\ConsultorioDeTrabajo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * API de los paneles de cola restantes (urgencias, consulta médica, consultorio de urgencias,
 * oncología y pedir cita). Cada panel replica su recurso de Filament: quién entra (canViewAny),
 * qué turnos ve y en qué estado se permite cada acción.
 */
class ColaController extends Controller
{
    /** Ids de los paneles que atiende este controlador (los usa también SesionController). */
    public const PANELES = [
        'urgencias' => 'Urgencias (admisiones)',
        'consulta-medica-urgencias' => 'Consulta médica urgencias',
        'consulta-medica-prepagada' => 'Consulta médica prepagada',
        'consultorio-urgencias' => 'Consultorio triage',
        'oncologia' => 'Oncología',
        'pedir-cita' => 'Pedir cita',
    ];

    private const MOTIVOS_URGENCIAS = ['turno_doble' => 'Turno doble', 'no_atiende_llamado' => 'No atiende al llamado', 'otro' => 'Otro motivo'];

    /** Recurso de Filament que define quién puede entrar a cada panel. */
    public static function recurso(string $panel): ?string
    {
        return [
            'urgencias' => UrgenciasResource::class,
            'consulta-medica-urgencias' => ConsultaMedicaUrgenciasResource::class,
            'consulta-medica-prepagada' => ConsultaMedicaPrepagadaResource::class,
            'consultorio-urgencias' => ConsultorioUrgenciasResource::class,
            'oncologia' => OncologiaResource::class,
            'pedir-cita' => PedirCitaResource::class,
        ][$panel] ?? null;
    }

    public function turnos(string $panel): JsonResponse
    {
        $def = $this->definicion($panel);
        // Pacientes de urgencias aún no tienen consultorio: la cola es compartida y el elegido se usa al llamar.
        $fijo = ConsultorioDeTrabajo::exigir($panel);
        $consulta = ($def['cola'])(Turno::query())->with($def['con']);
        // Con prioridad especial, los turnos prioritarios van primero y dentro de cada grupo se respeta el orden normal.
        if ($def['prioridad_especial']) {
            $consulta->orderByDesc('prioridad_especial');
        }
        // Consulta médica: triage 1 y 2 tienen prioridad (primero el 1, luego el 2) y el resto va por hora de ingreso.
        if ($def['prioridad_triage']) {
            $consulta->orderByRaw("CASE nivel_triage WHEN '1' THEN 0 WHEN '2' THEN 1 ELSE 2 END");
        }
        $consulta->orderBy($def['orden']);
        $this->soloMiConsultorio($panel, $fijo, $consulta);
        // Consulta médica: el médico puede activar "Solo ver mi consultorio" (apagado por defecto; el administrador no tiene consultorio y ve todo).
        $miConsultorio = $fijo && in_array($panel, ['consulta-medica-urgencias', 'consulta-medica-prepagada'], true)
            ? ['id' => $fijo, 'nombre' => ConsultorioDeTrabajo::actual()?->nombre]
            : null;
        if ($miConsultorio && request()->boolean('solo_mio')) {
            $consulta->where('fk_consultorio_consulta', $fijo);
        }

        $fila = fn (Turno $t, bool $llamado = false) => [
            'id' => $t->id_turno,
            'turno' => $t->numero_turno,
            'documento' => $t->paciente?->numero_documento,
            'paciente' => $def['urgencias']
                ? ($t->paciente_urgencias ?: '-')
                : ($t->paciente ? trim($t->paciente->nombre . ' ' . $t->paciente->apellido) : '-'),
            'contrato' => $def['urgencias'] ? $t->contrato_nombre : null,
            'triage' => $def['urgencias'] ? $t->nivel_triage : null,
            'prioridad' => $def['urgencias'] ? null : $t->prioridad_texto,
            'prioridad_especial' => $def['prioridad_especial'] ? (bool) $t->prioridad_especial : ($def['prioridad_triage'] ? in_array((int) $t->nivel_triage, [1, 2], true) : null),
            'estado' => $t->{$def['estado']},
            'admisiones' => $def['urgencias'] ? $t->estado_admisiones : null,
            'ventanilla' => $t->modulo?->nombre,
            // En consulta médica de urgencias se muestra a dónde lo dirigió admisiones (no el consultorio de triage).
            'consultorio' => $panel === 'consulta-medica-urgencias'
                ? ($t->consultorioConsulta ? 'Dirigido a ' . $t->consultorioConsulta->nombre : null)
                : ($t->consultorioConsulta ?? $t->consultorio)?->nombre,
            'hora' => $t->{$def['hora']},
            'llamado' => $llamado,
            'acciones' => $llamado ? ['volver_a_llamar'] : $this->accionesDisponibles($def, $t),
        ];

        // El último paciente llamado queda arriba para poder volver a llamarlo.
        $ultimo = $this->ultimoLlamado($panel, $def);
        $turnos = collect($ultimo ? [$fila($ultimo, true)] : [])
            ->concat($consulta->get()->map(fn (Turno $t) => $fila($t)))
            ->values();

        return response()->json([
            'data' => $turnos,
            'definicion' => [
                'titulo' => $def['titulo'],
                'subtitulo' => $def['subtitulo'],
                'icono' => $def['icono'],
                'mostrar_turno' => $def['mostrar_turno'],
                'mostrar_estado' => $def['mostrar_estado'],
                'resumen_estados' => $def['resumen_estados'],
                'hora_grande' => $def['hora_grande'],
                'sondeo' => $def['sondeo'],
                'etiqueta_hora' => $def['etiqueta_hora'],
                'estado_campo' => $def['estado'],
                'urgencias' => $def['urgencias'],
                'mi_consultorio' => $miConsultorio,
                'acciones' => collect($def['acciones'])->map(fn ($a) => [
                    'texto' => $a['texto'],
                    'icono' => $a['icono'],
                    'tono' => $a['tono'],
                    'confirmar' => $a['confirmar'] ?? null,
                    'campo' => $fijo && $this->pideConsultorio($a) ? null : $this->campo($a),
                ])->all(),
            ],
        ]);
    }

    public function accion(Request $request, string $panel, int $id, string $accion): JsonResponse
    {
        $def = $this->definicion($panel);
        abort_unless(isset($def['acciones'][$accion]), 404);
        $a = $def['acciones'][$accion];

        $fijo = ConsultorioDeTrabajo::exigir($panel);

        if ($accion === 'volver_a_llamar') {
            $turno = $this->ultimoLlamado($panel, $def);
            if ($turno?->id_turno !== $id) {
                return response()->json(['message' => 'Ese turno ya no se puede volver a llamar; actualiza la lista.'], 409);
            }
            ($a['ejecutar'])($turno, null);

            return response()->json(['ok' => true, 'estado' => $turno->refresh()->{$def['estado']}]);
        }

        // Solo se puede actuar sobre turnos que el panel muestra.
        $consulta = ($def['cola'])(Turno::query());
        $this->soloMiConsultorio($panel, $fijo, $consulta);
        $turno = $consulta->where('id_turno', $id)->firstOrFail();

        if (! $this->estadoPermite($a, $turno)) {
            return response()->json(['message' => 'El turno cambió de estado; actualiza la lista.', 'estado' => $turno->{$def['estado']}], 409);
        }

        $valor = $fijo && $this->pideConsultorio($a) ? $fijo : null;
        if ($valor === null && isset($a['campo'])) {
            $valor = $request->validate([$a['campo']['nombre'] => array_merge(['required'], $this->reglaCampo($a['campo']))])[$a['campo']['nombre']];
        }

        ($a['ejecutar'])($turno, $valor);

        // Se recuerda a quién llamó este usuario para ofrecerle "volver a llamar".
        if (isset($def['ultimo']) && in_array($accion, ['llamar', 'llamar_consulta'], true)) {
            session(["ultimo_llamado.$panel" => $turno->id_turno]);
        }

        return response()->json(['ok' => true, 'estado' => $turno->refresh()->{$def['estado']}]);
    }

    /* ───────── apoyo ───────── */

    /** Consulta médica de urgencias: con el filtro activo, el médico solo ve los pacientes dirigidos a su consultorio. */
    private function soloMiConsultorio(string $panel, ?int $consultorio, Builder $consulta): void
    {
        if ($panel === 'consulta-medica-urgencias' && $consultorio && config('turnos.solo_mi_consultorio')) {
            $consulta->where('fk_consultorio_consulta', $consultorio);
        }
    }

    private function ultimoLlamado(string $panel, array $def): ?Turno
    {
        $id = session("ultimo_llamado.$panel");

        return $id && isset($def['ultimo'])
            ? ($def['ultimo'])(Turno::query()->with($def['con'])->where('id_turno', $id))->first()
            : null;
    }

    private function pideConsultorio(array $accion): bool
    {
        return ($accion['campo']['tabla'] ?? null) === 'consultorio';
    }

    private function estadoPermite(array $accion, Turno $turno): bool
    {
        return in_array($turno->{$accion['campo_estado']}, $accion['estados'], true)
            && (! isset($accion['solo_si']) || $accion['solo_si']($turno));
    }

    private function accionesDisponibles(array $def, Turno $turno): array
    {
        return array_keys(array_filter($def['acciones'], fn ($a) => $this->estadoPermite($a, $turno)));
    }

    private function reglaCampo(array $campo)
    {
        return isset($campo['motivos'])
            ? [Rule::in(array_keys($campo['motivos']))]
            : ['integer', Rule::exists($campo['tabla'], $campo['pk'])->where('area', $campo['area'])];
    }

    /** Lo que el formulario del botón necesita (lista de opciones). */
    private function campo(array $accion): ?array
    {
        $c = $accion['campo'] ?? null;
        if (! $c) {
            return null;
        }

        $opciones = isset($c['motivos'])
            ? collect($c['motivos'])->map(fn ($texto, $id) => ['id' => (string) $id, 'nombre' => $texto])->values()
            : ($c['tabla'] === 'modulo' ? Modulo::class : Consultorio::class)::where('area', $c['area'])->get([$c['pk'] . ' as id', 'nombre']);

        return ['nombre' => $c['nombre'], 'etiqueta' => $c['etiqueta'], 'opciones' => $opciones];
    }

    private function definicion(string $panel): array
    {
        $recurso = self::recurso($panel);
        abort_unless($recurso, 404);
        abort_unless($recurso::canViewAny(), 403, 'No tienes permiso para este panel.');

        $g = app(GestionTurno::class);
        $u = app(GestionTurnoUrgencias::class);

        $modulo = fn (string $area) => ['nombre' => 'fk_modulo', 'etiqueta' => 'Módulo', 'tabla' => 'modulo', 'pk' => 'id_modulo', 'area' => $area];
        $motivos = fn (array $m) => ['nombre' => 'observaciones', 'etiqueta' => 'Motivo de cancelación', 'motivos' => $m];

        $llamarEnEspera = fn (string $area) => ['texto' => 'Llamar', 'icono' => 'campaign', 'tono' => 'primario', 'campo_estado' => 'estado', 'estados' => ['en_espera'],
            'campo' => $modulo($area), 'ejecutar' => fn ($t, $v) => $g->llamarEnEspera($t, (int) $v)];
        $volver = fn (array $estados, string $campo = 'estado') => ['texto' => 'Volver a llamar', 'icono' => 'replay', 'tono' => 'ambar', 'campo_estado' => $campo, 'estados' => $estados,
            'ejecutar' => fn ($t) => $g->volverALlamar($t)];
        $finalizar = fn () => ['texto' => 'Finalizar atención', 'icono' => 'task_alt', 'tono' => 'neutro', 'campo_estado' => 'estado', 'estados' => ['llamado'],
            'confirmar' => '¿Está seguro de finalizar la atención?', 'ejecutar' => fn ($t) => $g->finalizarAtencion($t)];

        $volverUltimo = ['texto' => 'Volver a llamar', 'icono' => 'replay', 'tono' => 'ambar', 'campo_estado' => 'estado', 'estados' => [],
            'ejecutar' => fn ($t) => $g->volverALlamar($t)];
        // Consulta médica: el llamado sigue en pantalla unos minutos o hasta que llamen a otro.
        $ultimoConsulta = fn ($q) => $q->where('estado_consulta_medica', 'atendido')->where('estado', '!=', 'no_atendido')
            ->where('llamado_en', '>=', now()->subMinutes(GestionTurno::MINUTOS_PARA_VOLVER_A_LLAMAR));

        $consultaMedica = fn (bool $registrarUsuario) => [
            'volver_a_llamar' => $volverUltimo,
            'llamar_consulta' => ['texto' => 'Llamar', 'icono' => 'campaign', 'tono' => 'primario', 'campo_estado' => 'estado_consulta_medica', 'estados' => ['pendiente'],
                'campo' => ['nombre' => 'fk_consultorio_consulta', 'etiqueta' => 'Consultorio', 'tabla' => 'consultorio', 'pk' => 'id_consultorio', 'area' => 'consulta_medica_urgencias'],
                'ejecutar' => fn ($t, $v) => $u->llamarConsultaMedica($t, (int) $v, $registrarUsuario)],
            'cancelar' => ['texto' => 'Cancelar turno', 'icono' => 'cancel', 'tono' => 'peligro', 'campo_estado' => 'estado_consulta_medica', 'estados' => ['pendiente'],
                'campo' => $motivos(GestionTurnoUrgencias::MOTIVOS_CANCELACION_CONSULTA_MEDICA), 'ejecutar' => fn ($t, $v) => $u->cancelarConsultaMedica($t, $v)],
        ];

        $base = ['prioridad_especial' => false, 'prioridad_triage' => false, 'mostrar_turno' => true, 'mostrar_estado' => true, 'resumen_estados' => true, 'hora_grande' => false, 'urgencias' => false, 'sondeo' => 60, 'estado' => 'estado', 'hora' => 'hora', 'orden' => 'hora', 'etiqueta_hora' => 'Hora', 'con' => ['paciente', 'modulo', 'consultorio']];

        return match ($panel) {
            'urgencias' => array_merge($base, [
                'titulo' => 'Urgencias · Admisiones', 'subtitulo' => 'Pacientes de urgencias en admisiones', 'icono' => 'emergency',
                'urgencias' => true, 'estado' => 'estado_admisiones', 'hora' => 'hora_ingreso_cola', 'orden' => 'hora_ingreso_cola', 'etiqueta_hora' => 'Esperando desde',
                'cola' => fn ($q) => ColasDeTurnos::urgenciasAdmisiones($q),
                'acciones' => [
                    'llamar_admisiones' => ['texto' => 'Llamar', 'icono' => 'campaign', 'tono' => 'primario', 'campo_estado' => 'estado_admisiones', 'estados' => ['pendiente'],
                        'campo' => ['nombre' => 'fk_modulo', 'etiqueta' => 'Ventanilla', 'tabla' => 'modulo', 'pk' => 'id_modulo', 'area' => 'urgencias'],
                        'ejecutar' => fn ($t, $v) => $u->llamarAdmisiones($t, (int) $v)],
                    // Consulta médica de urgencias: al enviar es obligatorio elegir el consultorio.
                    'dirigir_consultorio' => ['texto' => 'Enviar a consulta médica', 'icono' => 'arrow_circle_right', 'tono' => 'exito', 'campo_estado' => 'estado_admisiones', 'estados' => ['llamado'],
                        'solo_si' => fn ($t) => GestionTurnoUrgencias::requiereConsultorio($t),
                        'campo' => ['nombre' => 'fk_consultorio_consulta', 'etiqueta' => 'Consultorio', 'tabla' => 'consultorio', 'pk' => 'id_consultorio', 'area' => 'consulta_medica_urgencias'],
                        'ejecutar' => fn ($t, $v) => $u->finalizarAdmisiones($t, (int) $v)],
                    'finalizar_admisiones' => ['texto' => 'Enviar a consulta médica', 'icono' => 'arrow_circle_right', 'tono' => 'exito', 'campo_estado' => 'estado_admisiones', 'estados' => ['llamado'],
                        'solo_si' => fn ($t) => ! GestionTurnoUrgencias::requiereConsultorio($t),
                        'confirmar' => '¿Confirmas que ya terminaste el proceso administrativo de este paciente?', 'ejecutar' => fn ($t) => $u->finalizarAdmisiones($t)],
                    'rellamar_admisiones' => $volver(['llamado'], 'estado_admisiones'),
                    'cancelar' => ['texto' => 'Cancelar turno', 'icono' => 'cancel', 'tono' => 'peligro', 'campo_estado' => 'estado_admisiones', 'estados' => ['pendiente', 'llamado'],
                        'campo' => $motivos(GestionTurnoUrgencias::MOTIVOS_CANCELACION_ADMISIONES), 'ejecutar' => fn ($t, $v) => $u->cancelarAdmisiones($t, $v)],
                ],
            ]),
            'consulta-medica-urgencias' => array_merge($base, [
                'titulo' => 'Consulta médica · Urgencias', 'subtitulo' => 'Pacientes pendientes de consulta médica', 'icono' => 'assignment_ind', 'mostrar_turno' => false, 'mostrar_estado' => false, 'prioridad_triage' => true,
                'urgencias' => true, 'hora_grande' => true, 'ultimo' => $ultimoConsulta, 'hora' => 'hora_ingreso_consulta_medica', 'orden' => 'hora_ingreso_consulta_medica', 'etiqueta_hora' => 'Esperando desde',
                'estado' => 'estado_consulta_medica', 'con' => ['paciente', 'consultorio', 'consultorioConsulta'],
                'cola' => fn ($q) => ColasDeTurnos::consultaMedicaUrgencias($q), 'acciones' => $consultaMedica(false),
            ]),
            'consulta-medica-prepagada' => array_merge($base, [
                'titulo' => 'Consulta médica · Prepagada', 'subtitulo' => 'Pacientes prepagados pendientes de consulta médica', 'icono' => 'health_and_safety', 'mostrar_turno' => false, 'mostrar_estado' => false, 'prioridad_triage' => true,
                'urgencias' => true, 'hora_grande' => true, 'ultimo' => $ultimoConsulta, 'hora' => 'hora_ingreso_consulta_medica', 'orden' => 'hora_ingreso_consulta_medica', 'etiqueta_hora' => 'Esperando desde',
                'estado' => 'estado_consulta_medica', 'con' => ['paciente', 'consultorio', 'consultorioConsulta'],
                'cola' => fn ($q) => ColasDeTurnos::consultaMedicaPrepagada($q), 'acciones' => $consultaMedica(true),
            ]),
            'consultorio-urgencias' => array_merge($base, [
                'titulo' => 'Consultorio · Triage', 'subtitulo' => 'Pacientes asignados a consultorio de triage', 'icono' => 'local_hospital',
                'mostrar_estado' => false, 'resumen_estados' => false,
                // Triage: sigue "llamado_medico" (así se sigue revisando su nivel) y sale de pantalla al llamar a otro.
                'ultimo' => fn ($q) => $q->where('motivo', 'urgencias')->where('estado', 'llamado_medico'),
                'urgencias' => true, 'hora' => 'hora_atendido', 'orden' => 'hora_atendido', 'etiqueta_hora' => 'Asignado a las', 'prioridad_especial' => true, 'con' => ['paciente', 'consultorio'],
                'cola' => fn ($q) => ColasDeTurnos::consultorioUrgencias($q),
                'acciones' => ['volver_a_llamar' => $volverUltimo, 'llamar' => ['texto' => 'Llamar', 'icono' => 'campaign', 'tono' => 'primario', 'campo_estado' => 'estado', 'estados' => ['asignado'],
                    'campo' => ['nombre' => 'fk_consultorio', 'etiqueta' => 'Consultorio', 'tabla' => 'consultorio', 'pk' => 'id_consultorio', 'area' => 'urgencias'],
                    'ejecutar' => fn ($t, $v) => $u->llamarDesdeConsultorio($t, (int) $v)]],
            ]),
            'oncologia' => array_merge($base, [
                'titulo' => 'Oncología', 'subtitulo' => 'Turnos de quimioterapia de hoy', 'icono' => 'vaccines', 'mostrar_turno' => false,
                'cola' => fn ($q) => ColasDeTurnos::oncologia($q),
                'acciones' => ['llamar_enespera' => $llamarEnEspera('oncologia'), 'rellamar' => $volver(['llamado', 'llamado_facturar']), 'Finalizar' => $finalizar()],
            ]),
            'pedir-cita' => array_merge($base, [
                'titulo' => 'Pedir cita', 'subtitulo' => 'Admisiones de oncología · turnos de hoy', 'icono' => 'edit_calendar',
                'cola' => fn ($q) => ColasDeTurnos::pedirCita($q),
                'acciones' => [
                    'llamar_enespera' => $llamarEnEspera('oncologia'),
                    'rellamar' => $volver(['llamado']),
                    'cancelar' => ['texto' => 'Cancelar', 'icono' => 'cancel', 'tono' => 'peligro', 'campo_estado' => 'estado', 'estados' => ['llamado', 'llamado_facturar'],
                        'campo' => $motivos(GestionTurno::MOTIVOS_CANCELACION_PEDIR_CITA), 'ejecutar' => fn ($t, $v) => $g->cancelar($t, $v)],
                    'Finalizar' => $finalizar(),
                ],
            ]),
        };
    }
}
