<?php

namespace App\Filament\Resources\VideoInstitucionalResource\Pages;

use App\Filament\Resources\VideoInstitucionalResource;
use App\Models\VideoInstitucional;
use Filament\Resources\Pages\CreateRecord;

class CreateVideoInstitucional extends CreateRecord
{
    protected static string $resource = VideoInstitucionalResource::class;

    // El nuevo video queda al final de la lista.
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['orden'] = (int) VideoInstitucional::max('orden') + 1;

        return $data;
    }
}
