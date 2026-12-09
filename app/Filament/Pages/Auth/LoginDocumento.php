<?php

namespace App\Filament\Pages\Auth;

use App\Models\User;
use DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException;
use Filament\Facades\Filament;
use Filament\Http\Responses\Auth\Contracts\LoginResponse;
use Filament\Models\Contracts\FilamentUser;
use Filament\Pages\Auth\Login;
use Illuminate\Validation\ValidationException;

/**
 * Ingreso solo con número de documento (sin contraseña), con el diseño del portal corporativo.
 * Entra únicamente si el documento existe en users y el usuario está activo.
 */
class LoginDocumento extends Login
{
    protected static string $view = 'filament.login.documento';

    protected static string $layout = 'filament.login.layout';

    public function mount(): void
    {
        if (Filament::auth()->check()) {
            redirect()->intended(Filament::getUrl());
        }
    }

    /** Sin formulario de Filament: el campo se dibuja en la vista propia. */
    protected function getForms(): array
    {
        return [];
    }

    public function authenticate(): ?LoginResponse
    {
        try {
            $this->rateLimit(5);
        } catch (TooManyRequestsException $exception) {
            throw ValidationException::withMessages([
                'data.cedula' => "Demasiados intentos. Intenta de nuevo en {$exception->secondsUntilAvailable} segundos.",
            ]);
        }

        $documento = trim((string) ($this->data['cedula'] ?? ''));

        if ($documento === '' || strlen($documento) > 20) {
            $this->throwFailureValidationException();
        }

        // Si hubiera dos usuarios con el mismo documento no se ingresa (la columna es única, es solo una salvaguarda).
        $usuarios = User::where('cedula', $documento)->where('activo', true)->limit(2)->get();

        if ($usuarios->count() !== 1) {
            $this->throwFailureValidationException();
        }

        $usuario = $usuarios->first();

        if (($usuario instanceof FilamentUser) && ! $usuario->canAccessPanel(Filament::getCurrentPanel())) {
            $this->throwFailureValidationException();
        }

        Filament::auth()->login($usuario);
        session()->regenerate();

        return app(LoginResponse::class);
    }

    protected function throwFailureValidationException(): never
    {
        throw ValidationException::withMessages([
            'data.cedula' => 'El documento no está registrado o el usuario está inactivo.',
        ]);
    }
}
