<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ConsultaMedicaPrepagadaResource\Pages;
use App\Models\Turno;
use App\Services\Turnos\ColasDeTurnos;
use App\Services\Turnos\GestionTurnoUrgencias;
use App\Models\Consultorio;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;

class ConsultaMedicaPrepagadaResource extends Resource
{
    protected static ?string $model = Turno::class;
    protected static ?string $navigationIcon = 'heroicon-o-plus-circle';
    protected static ?string $label = 'Consulta Médica Prepagada ';

    // IMPORTANTE: esta lista debe coincidir exactamente con la misma constante
    // en ConsultaMedicaUrgenciasResource.php (ahí se EXCLUYEN estos mismos códigos)
    const CONTRATOS_PREPAGADA = ColasDeTurnos::CONTRATOS_PREPAGADA;

    public static function getEloquentQuery(): Builder
    {
        return ColasDeTurnos::consultaMedicaPrepagada(parent::getEloquentQuery())
            ->with(['paciente', 'consultorio', 'consultorioConsulta']);
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->hasAnyRole(['admin', 'medico_consulta_prepagada']) ?? false;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function form(Form $form): Form
    {
        return $form->schema([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->poll('10s')
            ->defaultSort('hora_ingreso_consulta_medica', 'asc')
            ->columns([
                TextColumn::make('numero_turno')
                    ->label('Turno')
                    ->sortable()
                    ->searchable(),

                TextColumn::make('paciente.numero_documento')
                    ->label('Documento')
                    ->sortable()
                    ->searchable(),

                TextColumn::make('paciente_urgencias')
                    ->label('Paciente')
                    ->sortable()
                    ->searchable(),

                TextColumn::make('nivel_triage')
                    ->label('Triage')
                    ->badge()
                    ->color(fn($state) => match ((int) $state) {
                        1 => 'danger',
                        2, 3 => 'warning',
                        default => 'gray',
                    }),

                TextColumn::make('estado_admisiones')
                    ->label('Admisiones')
                    ->badge()
                    ->color(fn($state) => match ($state) {
                        'atendido' => 'success',
                        'llamado' => 'info',
                        'pendiente' => 'warning',
                        default => 'gray',
                    }),

                TextColumn::make('contrato_nombre')
                    ->label('Contrato / Plan')
                    ->sortable()
                    ->searchable(),

                TextColumn::make('consultorioConsulta.nombre')
                    ->label('Consultorio')
                    ->sortable(),

                TextColumn::make('hora_ingreso_consulta_medica')
                    ->label('Esperando desde')
                    ->sortable(),
            ])
            ->filters([])
            ->actions([
                Tables\Actions\Action::make('llamar_consulta')
                    ->label('Llamar')
                    ->iconButton()
                    ->color('primary')
                    ->icon('heroicon-o-phone')
                    ->modalHeading('Selecciona el consultorio de consulta médica')
                    ->modalSubmitActionLabel('Llamar')
                    ->form([
                        Forms\Components\Select::make('fk_consultorio_consulta')
                            ->label('Consultorio')
                            ->options(
                                fn() => Consultorio::where('area', 'consulta_medica_urgencias')
                                    ->pluck('nombre', 'id_consultorio')
                            )
                            ->required(),
                    ])
                    ->action(function (Turno $record, array $data) {
                        app(GestionTurnoUrgencias::class)->llamarConsultaMedica($record, (int) $data['fk_consultorio_consulta'], true);
                        Notification::make()
                            ->title('Paciente llamado')
                            ->body("Turno {$record->numero_turno} procesado correctamente")
                            ->success()
                            ->send();
                    })
                    ->visible(fn(Turno $record): bool => $record->estado_consulta_medica === 'pendiente'),

                Tables\Actions\Action::make('cancelar')
                    ->label('CANCELAR TURNO')
                    ->iconButton()
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->requiresConfirmation(false)
                    ->modalHeading('Cancelar turno')
                    ->modalSubmitActionLabel('Guardar')
                    ->form([
                        Forms\Components\Select::make('observaciones')
                            ->label('Motivo de cancelación')
                            ->placeholder('Selecciona una opción')
                            ->searchPrompt('Escribe para buscar...')
                            ->noSearchResultsMessage('No se encontraron resultados.')
                            ->required()
                            ->searchable()
                            ->options(GestionTurnoUrgencias::MOTIVOS_CANCELACION_CONSULTA_MEDICA)
                            ->columnSpanFull(),
                    ])
                    ->action(function (Turno $record, array $data) {
                        app(GestionTurnoUrgencias::class)->cancelarConsultaMedica($record, $data['observaciones']);
                        Notification::make()
                            ->title('Turno cancelado')
                            ->body("El turno {$record->numero_turno} fue marcado como no atendido.")
                            ->danger()
                            ->send();
                    })
                    ->visible(fn(Turno $record): bool => $record->estado_consulta_medica === 'pendiente'),
            ])
            ->bulkActions([]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListConsultaMedicaPrepagadas::route('/'),
            'create' => Pages\CreateConsultaMedicaPrepagada::route('/create'),
            'edit' => Pages\EditConsultaMedicaPrepagada::route('/{record}/edit'),
        ];
    }
}
