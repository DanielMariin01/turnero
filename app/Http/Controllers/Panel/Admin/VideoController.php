<?php

namespace App\Http\Controllers\Panel\Admin;

use App\Filament\Resources\VideoInstitucionalResource;
use App\Http\Controllers\Controller;
use App\Models\VideoInstitucional;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** Videos institucionales de las pantallas: mismas reglas que el recurso de Filament (MP4/WebM, hasta 500 MB, orden). */
class VideoController extends Controller
{
    public function index(): JsonResponse
    {
        $this->autorizar();

        $videos = VideoInstitucional::orderBy('orden')->get()->map(fn ($v) => [
            'id' => $v->id, 'orden' => $v->orden, 'titulo' => $v->titulo, 'activo' => (bool) $v->activo,
            'subido' => $v->created_at?->format('d/m/Y H:i'),
        ]);

        return response()->json(['data' => $videos]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->autorizar();
        $datos = $request->validate([
            'titulo' => ['required', 'string', 'max:150'],
            'archivo' => ['required', 'file', 'mimetypes:video/mp4,video/webm', 'max:512000'],
            'activo' => ['boolean'],
        ]);

        $video = VideoInstitucional::create([
            'titulo' => $datos['titulo'],
            'archivo' => $request->file('archivo')->store('videos-institucionales', 'local'),
            'activo' => $datos['activo'] ?? true,
            // El nuevo video queda al final de la lista.
            'orden' => (int) VideoInstitucional::max('orden') + 1,
        ]);

        return response()->json(['ok' => true, 'id' => $video->id], 201);
    }

    /** Se envía por POST (multipart) porque PHP no lee archivos en PUT. */
    public function update(Request $request, int $id): JsonResponse
    {
        $this->autorizar();
        $video = VideoInstitucional::findOrFail($id);
        $datos = $request->validate([
            'titulo' => ['required', 'string', 'max:150'],
            'archivo' => ['nullable', 'file', 'mimetypes:video/mp4,video/webm', 'max:512000'],
            'activo' => ['boolean'],
        ]);

        $cambios = ['titulo' => $datos['titulo'], 'activo' => $datos['activo'] ?? $video->activo];

        if ($request->hasFile('archivo')) {
            $anterior = $video->archivo;
            $cambios['archivo'] = $request->file('archivo')->store('videos-institucionales', 'local');
            $video->update($cambios);
            if ($anterior) {
                Storage::disk('local')->delete($anterior);
            }
        } else {
            $video->update($cambios);
        }

        return response()->json(['ok' => true]);
    }

    /** Interruptor "Activo" de la lista. */
    public function activar(Request $request, int $id): JsonResponse
    {
        $this->autorizar();
        VideoInstitucional::findOrFail($id)->update(['activo' => $request->validate(['activo' => ['required', 'boolean']])['activo']]);

        return response()->json(['ok' => true]);
    }

    /** Reordenar: recibe los ids en el orden nuevo. */
    public function ordenar(Request $request): JsonResponse
    {
        $this->autorizar();
        $ids = $request->validate(['ids' => ['required', 'array'], 'ids.*' => ['integer']])['ids'];

        foreach (array_values($ids) as $posicion => $id) {
            VideoInstitucional::where('id', $id)->update(['orden' => $posicion + 1]);
        }

        return response()->json(['ok' => true]);
    }

    public function destroy(int $id): JsonResponse
    {
        $this->autorizar();
        VideoInstitucional::findOrFail($id)->delete(); // el modelo también borra el archivo

        return response()->json(['ok' => true]);
    }

    private function autorizar(): void
    {
        abort_unless(VideoInstitucionalResource::canViewAny(), 403, 'No tienes permiso para este panel.');
    }
}
