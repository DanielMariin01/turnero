<?php

namespace App\Http\Controllers\Panel;

use App\Filament\Resources\ConsultaExternaResource;
use App\Filament\Resources\MedicoResource;
use App\Http\Controllers\Controller;
use App\Support\AreaDeTrabajo;
use App\Support\ConsultorioDeTrabajo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Quién es el usuario y a qué paneles nuevos puede entrar (mismos permisos que Filament). */
class SesionController extends Controller
{
    public function __invoke(): JsonResponse
    {
        // Primero el área: de ella dependen los permisos (User::hasRole) y, con ellos, los paneles.
        $area = AreaDeTrabajo::estado(auth()->user());

        $paneles = array_values(array_filter([
            ConsultaExternaResource::canViewAny() ? ['id' => 'consulta-externa', 'nombre' => 'Consulta externa'] : null,
            MedicoResource::canViewAny() ? ['id' => 'medico', 'nombre' => 'Médico'] : null,
        ]));

        foreach (ColaController::PANELES as $id => $nombre) {
            if (ColaController::recurso($id)::canViewAny()) {
                $paneles[] = ['id' => $id, 'nombre' => $nombre];
            }
        }

        foreach (['usuarios' => 'Usuarios', 'modulos' => 'Módulos', 'consultorios' => 'Consultorios'] as $id => $nombre) {
            if (Admin\RecursoController::recurso($id)::canViewAny()) {
                $paneles[] = ['id' => $id, 'nombre' => $nombre];
            }
        }
        if (\App\Filament\Resources\VideoInstitucionalResource::canViewAny()) {
            $paneles[] = ['id' => 'videos', 'nombre' => 'Videos institucionales'];
        }
        foreach (['historial' => 'Historial', 'reportes' => 'Reportes'] as $id => $nombre) {
            if (Admin\TurnosController::recurso($id)::canViewAny()) {
                $paneles[] = ['id' => $id, 'nombre' => $nombre];
            }
        }

        return response()->json([
            'nombre' => auth()->user()->name,
            'area' => $area,
            'paneles' => $area['requiere'] ? [] : array_values(array_filter($paneles, fn ($p) => ConsultorioDeTrabajo::visible($p['id']))),
            'consultorio' => $area['requiere'] ? ConsultorioDeTrabajo::estadoVacio() : ConsultorioDeTrabajo::estado(),
        ]);
    }

    /** El usuario elige el área en la que va a trabajar (o la cambia). */
    public function elegirArea(Request $request): JsonResponse
    {
        $datos = $request->validate(['area' => ['required', 'string']]);
        abort_unless(AreaDeTrabajo::elegir(auth()->user(), $datos['area']), 403, 'Tu usuario no trabaja en esa área.');

        return $this();
    }

    /** El médico elige el consultorio en el que va a trabajar. */
    public function elegirConsultorio(Request $request): JsonResponse
    {
        abort_if(ConsultorioDeTrabajo::areas() === [], 403, 'Tu usuario no trabaja en consultorios.');

        $datos = $request->validate([
            'id' => ['required', 'integer', Rule::exists('consultorio', 'id_consultorio')->whereIn('area', ConsultorioDeTrabajo::areas())],
        ]);
        ConsultorioDeTrabajo::elegir((int) $datos['id']);

        return $this();
    }
}
