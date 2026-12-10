<?php

namespace App\Filament\Resources;

use App\Filament\Resources\UrgenciasResource\Pages;
use App\Filament\Resources\UrgenciasResource\RelationManagers;
use App\Models\Turno;
use App\Services\Turnos\ColasDeTurnos;
use App\Services\Turnos\GestionTurno;
use App\Services\Turnos\GestionTurnoUrgencias;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Filament\Notifications\Notification;
use App\Models\Consultorio;
use App\Models\Modulo;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class UrgenciasResource extends Resource
{
    protected static ?string $model = Turno::class;
    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-check';
    protected static ?string $label = 'Admisiones Urgencias ';

    public static function getEloquentQuery(): Builder
    {
        return ColasDeTurnos::urgenciasAdmisiones(parent::getEloquentQuery())
            ->with(['paciente', 'consultorio', 'modulo']);
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->hasAnyRole(['admin', 'admisiones_urgencias']) ?? false;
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
        return $form
            ->schema([
                //
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->poll('10s')
            ->defaultSort('hora_ingreso_cola', 'asc')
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
                    ->label('Estado')
                    ->badge()
                    ->color(fn($state) => match ($state) {
                        'pendiente' => 'warning',
                        'llamado' => 'info',
                        default => 'gray',
                    }),

                TextColumn::make('modulo.nombre')
                    ->label('Ventanilla')
                    ->sortable(),

                TextColumn::make('contrato_nombre')
                    ->label('Contrato / EPS')
                    ->sortable()
                    ->searchable(),

                TextColumn::make('consultorio.nombre')
                    ->label('Consultorio Triage')
                    ->sortable(),
                TextColumn::make('hora_ingreso_cola')
                    ->label('Esperando desde')
                    ->sortable(),
            ])
            ->filters([
                //
            ])
            ->actions([
                /* ================================
                 | LLAMAR A ADMISIONES
                 ================================= */
                Tables\Actions\Action::make('llamar_admisiones')
                    ->label('Llamar')
                    ->iconButton()
                    ->color('primary')
                    ->icon('heroicon-o-phone')
                    ->modalHeading('Asignar ventanilla de Admisiones')
                    ->modalSubmitActionLabel('Llamar')
                    ->form([
                        Forms\Components\Select::make('fk_modulo')
                            ->label('Ventanilla')
                            ->options(
                                fn() => Modulo::where('area', 'urgencias')
                                    ->pluck('nombre', 'id_modulo')
                            )
                            ->required(),
                    ])
                    ->action(function (Turno $record, array $data) {
                        app(GestionTurnoUrgencias::class)->llamarAdmisiones($record, (int) $data['fk_modulo']);
                        Notification::make()
                            ->title('Paciente llamado a Admisiones')
                            ->body("Turno {$record->numero_turno} llamado correctamente")
                            ->success()
                            ->send();
                    })
                    ->visible(fn(Turno $record): bool => $record->estado_admisiones === 'pendiente'),

                /* ================================
                 | FINALIZAR ADMISIÓN
                 ================================= */
                Tables\Actions\Action::make('finalizar_admisiones')
                    ->label('Enviar a Consulta Médica')
                    ->iconButton()
                    ->color('success')
                    ->icon('heroicon-o-arrow-right-circle')
                    ->requiresConfirmation()
                    ->modalHeading('Enviar a Consulta Médica')
                    ->modalDescription('¿Confirmas que ya terminaste el proceso administrativo de este paciente?')
                    ->form(fn (Turno $record): array => GestionTurnoUrgencias::requiereConsultorio($record) ? [
                        Forms\Components\Select::make('fk_consultorio_consulta')
                            ->label('Consultorio')
                            ->options(fn () => Consultorio::where('area', 'consulta_medica_urgencias')->pluck('nombre', 'id_consultorio'))
                            ->required(),
                    ] : [])
                    ->action(function (Turno $record, array $data) {
                        app(GestionTurnoUrgencias::class)->finalizarAdmisiones($record, isset($data['fk_consultorio_consulta']) ? (int) $data['fk_consultorio_consulta'] : null);
                        Notification::make()
                            ->title('Paciente enviado a Consulta Médica')
                            ->body("Turno {$record->numero_turno} procesado correctamente")
                            ->success()
                            ->send();
                    })
                    ->visible(fn(Turno $record): bool => $record->estado_admisiones === 'llamado'),

                /* ================================
 | VOLVER A LLAMAR
 ================================= */
                Tables\Actions\Action::make('rellamar_admisiones')
                    ->label('Volver a llamar')
                    ->icon('heroicon-o-speaker-wave')
                    ->iconButton()
                    ->color('warning')
                    ->visible(fn(Turno $record): bool => $record->estado_admisiones === 'llamado')
                    ->action(function (Turno $record) {
                        app(GestionTurno::class)->volverALlamar($record);
                    }),
                /* ================================
                 | CANCELAR TURNO
                 ================================= */
                Tables\Actions\Action::make('cancelar')
                    ->label('CANCELAR TURNO')
                    ->color('danger')
                    ->iconButton()
                    ->icon('heroicon-o-x-circle')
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
                            ->options(GestionTurnoUrgencias::MOTIVOS_CANCELACION_ADMISIONES)
                            ->columnSpanFull(),
                    ])
                    ->action(function (Turno $record, array $data) {
                        app(GestionTurnoUrgencias::class)->cancelarAdmisiones($record, $data['observaciones']);
                        Notification::make()
                            ->title('Turno cancelado')
                            ->body("El turno {$record->numero_turno} fue marcado como no atendido.")
                            ->danger()
                            ->send();
                    })
                    ->visible(fn(Turno $record): bool => in_array($record->estado_admisiones, ['pendiente', 'llamado'])),
            ])
            ->bulkActions([]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUrgencias::route('/'),
            'create' => Pages\CreateUrgencias::route('/create'),
            'edit' => Pages\EditUrgencias::route('/{record}/edit'),
        ];
    }
}
