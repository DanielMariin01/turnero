<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\AreaDeTrabajo;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Ingreso al panel con el número de documento: entra quien esté registrado y activo.
 * Solo los administradores deben escribir además su contraseña (segundo paso).
 */
class IngresoController extends Controller
{
    private const INTENTOS_POR_MINUTO = 5;

    /** La pantalla es React; aquí solo se le entrega el aviso que haya dejado el ingreso desde el portal. */
    public function pantalla(Request $request): View|RedirectResponse
    {
        if (Auth::guard('web')->check()) {
            return redirect('/panel');
        }

        return view('welcome', ['errorIngreso' => $request->session()->get('errors')?->first()]);
    }

    public function ingresar(Request $request): JsonResponse
    {
        $llave = 'ingreso|' . $request->ip();
        if (RateLimiter::tooManyAttempts($llave, self::INTENTOS_POR_MINUTO)) {
            $this->rechazar('cedula', 'Demasiados intentos. Intenta de nuevo en ' . RateLimiter::availableIn($llave) . ' segundos.', 429);
        }
        RateLimiter::hit($llave);

        $documento = trim((string) $request->input('cedula'));
        // Si hubiera dos usuarios con el mismo documento no se ingresa (la columna es única, es solo una salvaguarda).
        $usuarios = $documento === '' || strlen($documento) > 20
            ? collect()
            : User::where('cedula', $documento)->where('activo', true)->limit(2)->get();

        if ($usuarios->count() !== 1) {
            $this->rechazar('cedula', 'El documento no está registrado o el usuario está inactivo.');
        }
        $usuario = $usuarios->first();

        if ($usuario->roles->contains('name', AreaDeTrabajo::ROL_ADMINISTRADOR)) {
            $password = (string) $request->input('password');

            if ($password === '') {
                return response()->json(['requiere_password' => true]);
            }
            if (! Hash::check($password, $usuario->password)) {
                $this->rechazar('password', 'La contraseña es incorrecta.');
            }
        }

        Auth::guard('web')->login($usuario);
        $request->session()->regenerate();
        $request->session()->forget('url.intended');

        return response()->json(['ok' => true]);
    }

    private function rechazar(string $campo, string $mensaje, int $codigo = 422): never
    {
        throw ValidationException::withMessages([$campo => $mensaje])->status($codigo);
    }
}
