<?php

namespace App\Http\Controllers\Panel;

use App\Filament\Resources\ConsultaExternaResource;
use App\Filament\Resources\MedicoResource;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

/** Quién es el usuario y a qué paneles nuevos puede entrar (mismos permisos que Filament). */
class SesionController extends Controller
{
    public function __invoke(): JsonResponse
    {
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
            'paneles' => $paneles,
        ]);
    }
}
