<?php

namespace App\Filament\Pages\Auth;

use Filament\Forms\Components\Component;
use Filament\Forms\Components\TextInput;
use Filament\Pages\Auth\Login;
use Illuminate\Validation\ValidationException;

/** Ingreso con número de documento y contraseña (en lugar de correo). */
class LoginDocumento extends Login
{
    protected function getEmailFormComponent(): Component
    {
        return TextInput::make('cedula')
            ->label('Número de documento')
            ->required()
            ->maxLength(20)
            ->autocomplete('username')
            ->autofocus()
            ->extraInputAttributes(['tabindex' => 1, 'inputmode' => 'numeric']);
    }

    protected function getCredentialsFromFormData(array $data): array
    {
        return [
            'cedula' => trim((string) $data['cedula']),
            'password' => $data['password'],
            'activo' => true,
        ];
    }

    protected function throwFailureValidationException(): never
    {
        throw ValidationException::withMessages([
            'data.cedula' => 'Documento o contraseña incorrectos, o el usuario está inactivo.',
        ]);
    }
}
