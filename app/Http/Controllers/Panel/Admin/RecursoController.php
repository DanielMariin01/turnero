<?php

namespace App\Http\Controllers\Panel\Admin;

use App\Filament\Resources\ConsultorioResource;
use App\Filament\Resources\ModuloResource;
use App\Filament\Resources\UsuarioResource;
use App\Http\Controllers\Controller;
use App\Models\Consultorio;
use App\Models\Modulo;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

/**
 * API de los catálogos administrativos (usuarios, módulos y consultorios).
 * Mismos campos, reglas y permisos que sus recursos de Filament; solo entra quien pasa canViewAny().
 */
class RecursoController extends Controller
{
    public const RECURSOS = ['usuarios', 'modulos', 'consultorios'];

    private const AREAS_CONSULTORIO = [
        'urgencias' => 'Urgencias (Triage)',
        'consulta_medica_urgencias' => 'Urgencias (Consulta médica / Prepagada)',
        'consulta_externa' => 'Consulta externa',
    ];

    /** Nombre que se muestra de cada rol; el valor guardado y usado en permisos no cambia. */
    private const ETIQUETAS_ROL = [
        'admin' => 'Administrador',
        'medico' => 'Médico consulta externa',
        'admisiones_consultaExterna' => 'Admisiones consulta externa',
        'medico_urgencias' => 'Médico triage',
        'admisiones_urgencias' => 'Admisiones urgencias',
        'admisiones_oncologia' => 'Admisiones oncología',
    ];

    private static function etiquetaRol(string $rol): string
    {
        return self::ETIQUETAS_ROL[$rol] ?? ucfirst(str_replace('_', ' ', $rol));
    }

    public static function recurso(string $nombre): ?string
    {
        return ['usuarios' => UsuarioResource::class, 'modulos' => ModuloResource::class, 'consultorios' => ConsultorioResource::class][$nombre] ?? null;
    }

    public function index(string $recurso): JsonResponse
    {
        $d = $this->definicion($recurso);

        $filas = $d['modelo']::query()->orderBy($d['orden'], $d['sentido'] ?? 'asc')->get()->map(fn ($m) => ['id' => $m->getKey()] + $d['fila']($m));

        return response()->json(['data' => $filas, 'definicion' => $this->publica($d)]);
    }

    public function store(Request $request, string $recurso): JsonResponse
    {
        $d = $this->definicion($recurso);
        $datos = $request->validate($d['reglas'](null));

        $modelo = $d['guardar'](new $d['modelo'](), $datos);

        return response()->json(['ok' => true, 'id' => $modelo->getKey()], 201);
    }

    public function update(Request $request, string $recurso, int $id): JsonResponse
    {
        $d = $this->definicion($recurso);
        $modelo = $d['modelo']::findOrFail($id);
        $datos = $request->validate($d['reglas']($id));

        $d['guardar']($modelo, $datos);

        return response()->json(['ok' => true]);
    }

    public function destroy(string $recurso, int $id): JsonResponse
    {
        $d = $this->definicion($recurso);
        $modelo = $d['modelo']::findOrFail($id);

        if ($modelo instanceof User && $modelo->is(auth()->user())) {
            return response()->json(['message' => 'No puedes eliminar tu propio usuario.'], 409);
        }

        try {
            $modelo->delete();
        } catch (QueryException) {
            return response()->json(['message' => 'No se puede eliminar: tiene turnos o registros asociados.'], 409);
        }

        return response()->json(['ok' => true]);
    }

    /* ───────── definiciones ───────── */

    private function publica(array $d): array
    {
        return ['titulo' => $d['titulo'], 'singular' => $d['singular'], 'icono' => $d['icono'], 'campos' => $d['campos'], 'columnas' => $d['columnas']];
    }

    private function definicion(string $recurso): array
    {
        $clase = self::recurso($recurso);
        abort_unless($clase, 404);
        abort_unless($clase::canViewAny(), 403, 'No tienes permiso para este panel.');

        return match ($recurso) {
            'usuarios' => $this->usuarios(),
            'modulos' => $this->modulos(),
            'consultorios' => $this->consultorios(),
        };
    }

    private function opciones(array $mapa): array
    {
        return collect($mapa)->map(fn ($texto, $id) => ['id' => (string) $id, 'nombre' => $texto])->values()->all();
    }

    private function usuarios(): array
    {
        $areas = UsuarioResource::AREAS;

        return [
            'modelo' => User::class, 'orden' => 'created_at', 'sentido' => 'desc', 'titulo' => 'Usuarios', 'singular' => 'usuario', 'icono' => 'group',
            'campos' => [
                ['nombre' => 'name', 'etiqueta' => 'Nombre completo', 'tipo' => 'texto', 'requerido' => true],
                ['nombre' => 'cedula', 'etiqueta' => 'Número de documento', 'tipo' => 'numero', 'requerido' => true],
                ['nombre' => 'area', 'etiqueta' => 'Área', 'tipo' => 'select', 'requerido' => true, 'opciones' => $this->opciones($areas)],
                ['nombre' => 'roles', 'etiqueta' => 'Rol', 'tipo' => 'multiselect', 'requerido' => true,
                    'opciones' => Role::orderBy('name')->pluck('name')->map(fn ($n) => ['id' => $n, 'nombre' => self::etiquetaRol($n)])->all()],
                ['nombre' => 'activo', 'etiqueta' => 'Activo', 'tipo' => 'booleano', 'defecto' => true],
                ['nombre' => 'password', 'etiqueta' => 'Contraseña', 'tipo' => 'password', 'solo_crear_requerido' => true, 'visible_si' => ['campo' => 'roles', 'contiene' => 'admin']],
                ['nombre' => 'password_confirmation', 'etiqueta' => 'Confirmar contraseña', 'tipo' => 'password', 'solo_crear_requerido' => true, 'visible_si' => ['campo' => 'roles', 'contiene' => 'admin']],
            ],
            'columnas' => [
                ['campo' => 'name', 'etiqueta' => 'Nombre'], ['campo' => 'cedula', 'etiqueta' => 'Documento'],
                ['campo' => 'area_texto', 'etiqueta' => 'Área'], ['campo' => 'roles_texto', 'etiqueta' => 'Rol'],
                ['campo' => 'activo', 'etiqueta' => 'Activo', 'tipo' => 'booleano'], ['campo' => 'creado', 'etiqueta' => 'Creado'],
            ],
            'fila' => fn (User $u) => [
                'name' => $u->name, 'cedula' => $u->cedula, 'area' => $u->area, 'area_texto' => $areas[$u->area] ?? $u->area,
                'roles' => $u->roles->pluck('name')->all(), 'roles_texto' => $u->roles->pluck('name')->map(fn ($n) => self::etiquetaRol($n))->join(', '),
                'activo' => (bool) $u->activo, 'creado' => $u->created_at?->format('d/m/Y H:i'),
            ],
            'reglas' => fn (?int $id) => [
                'name' => ['required', 'string', 'max:255'],
                'cedula' => ['required', 'numeric', 'max_digits:15', Rule::unique('users', 'cedula')->ignore($id)],
                'area' => ['required', Rule::in(array_keys($areas))],
                'roles' => ['required', 'array', 'min:1'],
                'roles.*' => [Rule::exists('roles', 'name')],
                'activo' => ['boolean'],
                // Solo el rol admin usa contraseña; con otros roles no se pide.
                'password' => in_array('admin', (array) request()->input('roles', []), true)
                    ? [$id ? 'nullable' : 'required', 'string', 'max:255', 'confirmed']
                    : ['nullable'],
                'password_confirmation' => in_array('admin', (array) request()->input('roles', []), true)
                    ? [$id ? 'nullable' : 'required']
                    : ['nullable'],
            ],
            'guardar' => function (User $u, array $d) {
                $nuevo = ! $u->exists;
                $esAdmin = in_array('admin', $d['roles'], true);
                $u->fill(['name' => mb_strtoupper(trim($d['name']), 'UTF-8'), 'cedula' => (string) $d['cedula'], 'area' => $d['area'], 'activo' => $d['activo'] ?? true]);
                if ($esAdmin && ! empty($d['password'])) {
                    $u->password = $d['password']; // el modelo la guarda cifrada
                } elseif ($nuevo) {
                    $u->password = Str::random(40); // la columna no admite vacío; quien no es admin entra solo con su documento
                }
                $u->save();
                $u->syncRoles($d['roles']);

                return $u;
            },
        ];
    }

    private function modulos(): array
    {
        return [
            'modelo' => Modulo::class, 'orden' => 'nombre', 'titulo' => 'Módulos', 'singular' => 'módulo', 'icono' => 'storefront',
            'campos' => [
                ['nombre' => 'nombre', 'etiqueta' => 'Nombre', 'tipo' => 'texto', 'requerido' => true],
                ['nombre' => 'descripcion', 'etiqueta' => 'Descripción', 'tipo' => 'texto'],
            ],
            'columnas' => [['campo' => 'nombre', 'etiqueta' => 'Nombre'], ['campo' => 'descripcion', 'etiqueta' => 'Descripción']],
            'fila' => fn (Modulo $m) => ['nombre' => $m->nombre, 'descripcion' => $m->descripcion],
            'reglas' => fn (?int $id) => ['nombre' => ['required', 'string', 'max:250'], 'descripcion' => ['nullable', 'string', 'max:250']],
            'guardar' => function (Modulo $m, array $d) {
                $m->fill(['nombre' => $d['nombre'], 'descripcion' => $d['descripcion'] ?? null])->save();

                return $m;
            },
        ];
    }

    private function consultorios(): array
    {
        return [
            'modelo' => Consultorio::class, 'orden' => 'nombre', 'titulo' => 'Consultorios', 'singular' => 'consultorio', 'icono' => 'meeting_room',
            'campos' => [
                ['nombre' => 'nombre', 'etiqueta' => 'Nombre', 'tipo' => 'texto', 'requerido' => true],
                ['nombre' => 'ubicacion', 'etiqueta' => 'Ubicación', 'tipo' => 'texto'],
                ['nombre' => 'area', 'etiqueta' => 'Área', 'tipo' => 'select', 'requerido' => true, 'opciones' => $this->opciones(self::AREAS_CONSULTORIO)],
            ],
            'columnas' => [['campo' => 'nombre', 'etiqueta' => 'Nombre'], ['campo' => 'ubicacion', 'etiqueta' => 'Ubicación'], ['campo' => 'area', 'etiqueta' => 'Área']],
            'fila' => fn (Consultorio $c) => ['nombre' => $c->nombre, 'ubicacion' => $c->ubicacion, 'area' => $c->area],
            'reglas' => fn (?int $id) => ['nombre' => ['required', 'string', 'max:250'], 'ubicacion' => ['nullable', 'string', 'max:250'], 'area' => ['required', Rule::in(array_keys(self::AREAS_CONSULTORIO))]],
            'guardar' => function (Consultorio $c, array $d) {
                $c->fill(['nombre' => $d['nombre'], 'ubicacion' => $d['ubicacion'] ?? null, 'area' => $d['area']])->save();

                return $c;
            },
        ];
    }
}
