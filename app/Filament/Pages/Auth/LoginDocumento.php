<?php

namespace App\Filament\Pages\Auth;

use App\Models\User;
use App\Support\AreaDeTrabajo;
use App\Support\ConsultorioDeTrabajo;
use DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException;
use Filament\Facades\Filament;
use Filament\Http\Responses\Auth\Contracts\LoginResponse;
use Filament\Models\Contracts\FilamentUser;
use Filament\Pages\Auth\Login;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * Ingreso solo con número de documento (sin contraseña), con el diseño del portal corporativo.
 * Entra únicamente si el documento existe en users y el usuario está activo.
 * Los administradores (rol admin) deben además escribir su contraseña.
 */
class LoginDocumento extends Login
{
    protected static string $view = 'filament.login.documento';

    protected static string $layout = 'filament.login.layout';

    /** Se vuelve true cuando el documento es de un administrador y falta su contraseña. */
    public bool $requierePassword = false;

    /** Si cambian el documento, se vuelve al primer paso. */
    public function updatedDataCedula(): void
    {
        $this->requierePassword = false;
        $this->data['password'] = null;
    }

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

        if ($usuario->roles->contains('name', AreaDeTrabajo::ROL_ADMINISTRADOR)) {
            $password = (string) ($this->data['password'] ?? '');

            if (! $this->requierePassword || $password === '') {
                // Primer paso de un administrador: se pide la contraseña.
                $this->requierePassword = true;

                return null;
            }

            if (! Hash::check($password, $usuario->password)) {
                throw ValidationException::withMessages([
                    'data.password' => 'La contraseña es incorrecta.',
                ]);
            }
        }

        Filament::auth()->login($usuario);
        session()->regenerate();

        // Los médicos entran directo al panel nuevo, donde eligen su consultorio.
        if (ConsultorioDeTrabajo::areas() !== []) {
            session()->forget('url.intended');

            return new class implements LoginResponse
            {
                public function toResponse($request)
                {
                    return redirect()->to('/panel');
                }
            };
        }

        return app(LoginResponse::class);
    }

    protected function throwFailureValidationException(): never
    {
        throw ValidationException::withMessages([
            'data.cedula' => 'El documento no está registrado o el usuario está inactivo.',
        ]);
    }
}
