<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\PortalSsoController;



Route::get('/', function () {
    return view('welcome');
});
//api para consultar por numero de documento del paciente http://127.0.0.1:8000/pacientes/${paciente.numero_documento}

Route::get('/pantalla', function () {
    return view('app'); // aquí se monta React
});

Route::get('/pantallaUrgencias', function () {
    return view('pantallaUrgencias');
});

Route::get('/pantallaQuimioterapia', function () {
    return view('pantallaQuimioterapia');
});


// Ingreso único desde el Portal Corporativo (el pase se valida dentro del controlador).
Route::get('/sso', PortalSsoController::class)->middleware('throttle:20,1')->name('sso');

// Archivo de video institucional (antes de la ruta comodín).
Route::get('/video-institucional/{id}', [\App\Http\Controllers\Api\VideoInstitucionalController::class, 'archivo'])->whereNumber('id');

// API del panel de turnos para el personal (React). Usa la sesión del login y el token CSRF; siempre responde JSON.
Route::prefix('panel/api')->middleware([\App\Http\Middleware\ForzarRespuestaJson::class, 'auth'])->group(function () {
    Route::get('/yo', \App\Http\Controllers\Panel\SesionController::class);

    Route::get('/consulta-externa/turnos', [\App\Http\Controllers\Panel\ConsultaExternaController::class, 'turnos']);
    Route::get('/consulta-externa/catalogos', [\App\Http\Controllers\Panel\ConsultaExternaController::class, 'catalogos']);
    Route::post('/consulta-externa/turnos/{id}/{accion}', [\App\Http\Controllers\Panel\ConsultaExternaController::class, 'accion'])->whereNumber('id');

    Route::get('/medico/turnos', [\App\Http\Controllers\Panel\MedicoController::class, 'turnos']);
    Route::post('/medico/turnos/{id}/llamar', [\App\Http\Controllers\Panel\MedicoController::class, 'llamar'])->whereNumber('id');

    Route::get('/colas/{panel}/turnos', [\App\Http\Controllers\Panel\ColaController::class, 'turnos']);
    Route::post('/colas/{panel}/turnos/{id}/{accion}', [\App\Http\Controllers\Panel\ColaController::class, 'accion'])->whereNumber('id');
});

Route::get('/{any}', function () {
    return view('welcome');
})->where('any', '.*');
