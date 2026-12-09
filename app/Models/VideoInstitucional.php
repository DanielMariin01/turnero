<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class VideoInstitucional extends Model
{
    protected $table = 'videos_institucionales';

    protected $fillable = ['titulo', 'archivo', 'activo', 'orden'];

    protected $casts = ['activo' => 'boolean'];

    protected static function booted(): void
    {
        // Al borrar el registro también se borra el archivo subido.
        static::deleted(function (VideoInstitucional $video) {
            if ($video->archivo) {
                Storage::disk('local')->delete($video->archivo);
            }
        });
    }
}
