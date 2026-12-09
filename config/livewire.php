<?php

// Solo se sobrescribe la subida temporal de archivos (Livewire usa 12 MB por defecto),
// necesaria para subir videos institucionales desde el panel. El resto usa los valores por defecto del paquete.
return [
    'temporary_file_upload' => [
        'disk' => null,
        'rules' => ['required', 'file', 'max:512000'], // KB (500 MB)
        'directory' => null,
        'middleware' => null,
        'preview_mimes' => [
            'png', 'gif', 'bmp', 'svg', 'wav', 'mp4',
            'mov', 'avi', 'wmv', 'mp3', 'm4a',
            'jpg', 'jpeg', 'mpga', 'webp', 'wma',
        ],
        'max_upload_time' => 30,
        'cleanup' => true,
    ],
];
