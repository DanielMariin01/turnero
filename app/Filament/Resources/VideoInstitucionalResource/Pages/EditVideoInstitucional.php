<?php

namespace App\Filament\Resources\VideoInstitucionalResource\Pages;

use App\Filament\Resources\VideoInstitucionalResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditVideoInstitucional extends EditRecord
{
    protected static string $resource = VideoInstitucionalResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
