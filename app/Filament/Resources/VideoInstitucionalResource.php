<?php

namespace App\Filament\Resources;

use App\Filament\Resources\VideoInstitucionalResource\Pages;
use App\Models\VideoInstitucional;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class VideoInstitucionalResource extends Resource
{
    protected static ?string $model = VideoInstitucional::class;

    protected static ?string $navigationIcon = 'heroicon-o-film';
    protected static ?string $navigationGroup = 'Administración';
    protected static ?string $slug = 'videos-institucionales';
    protected static ?string $navigationLabel = 'Videos institucionales';
    protected static ?string $modelLabel = 'Video institucional';
    protected static ?string $pluralModelLabel = 'Videos institucionales';

    private static function esAdmin(): bool
    {
        return auth()->user()?->hasAnyRole(['admin']) ?? false;
    }

    public static function canViewAny(): bool
    {
        return self::esAdmin();
    }

    public static function canCreate(): bool
    {
        return self::esAdmin();
    }

    public static function canEdit($record): bool
    {
        return self::esAdmin();
    }

    public static function canDelete($record): bool
    {
        return self::esAdmin();
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Video')
                    ->schema([
                        Forms\Components\TextInput::make('titulo')
                            ->label('Título')
                            ->required()
                            ->maxLength(150),
                        Forms\Components\FileUpload::make('archivo')
                            ->label('Archivo de video (MP4 o WebM)')
                            ->disk('local')
                            ->directory('videos-institucionales')
                            ->visibility('private')
                            ->acceptedFileTypes(['video/mp4', 'video/webm'])
                            ->maxSize(512000) // KB (500 MB)
                            ->required()
                            ->columnSpanFull(),
                        Forms\Components\Toggle::make('activo')
                            ->label('Activo (se muestra en las pantallas)')
                            ->default(true),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('orden')
                    ->label('Orden')
                    ->sortable(),
                Tables\Columns\TextColumn::make('titulo')
                    ->label('Título')
                    ->searchable(),
                Tables\Columns\ToggleColumn::make('activo')
                    ->label('Activo'),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Subido')
                    ->dateTime('d/m/Y H:i'),
            ])
            ->defaultSort('orden')
            ->reorderable('orden')
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListVideoInstitucionals::route('/'),
            'create' => Pages\CreateVideoInstitucional::route('/create'),
            'edit' => Pages\EditVideoInstitucional::route('/{record}/edit'),
        ];
    }
}
