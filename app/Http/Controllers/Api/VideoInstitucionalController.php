<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\VideoInstitucional;
use Illuminate\Support\Facades\Storage;

class VideoInstitucionalController extends Controller
{
    // Lista de videos activos, en orden, para las pantallas.
    public function index()
    {
        try {
            $videos = VideoInstitucional::where('activo', true)
                ->orderBy('orden')
                ->get(['id', 'titulo'])
                ->map(fn ($v) => [
                    'id' => $v->id,
                    'titulo' => $v->titulo,
                    'url' => '/video-institucional/' . $v->id,
                ]);
        } catch (\Throwable $e) {
            // Tabla aún no creada u otro error: las pantallas siguen funcionando sin video.
            $videos = [];
        }

        return response()->json($videos);
    }

    // Entrega el archivo (con soporte de Range para poder reproducirlo/avanzar).
    public function archivo(int $id)
    {
        $video = VideoInstitucional::where('activo', true)->findOrFail($id);
        $ruta = Storage::disk('local')->path($video->archivo);

        abort_unless(is_file($ruta), 404);

        return response()->file($ruta);
    }
}
