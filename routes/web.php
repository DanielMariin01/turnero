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

// Ingreso y salida del panel.
Route::get('/panel/login', [\App\Http\Controllers\Auth\IngresoController::class, 'pantalla'])->name('login');
Route::post('/panel/api/ingresar', [\App\Http\Controllers\Auth\IngresoController::class, 'ingresar'])
    ->middleware(\App\Http\Middleware\ForzarRespuestaJson::class);
Route::redirect('/admin/login', '/panel/login');
Route::post('/panel/logout', \App\Http\Controllers\Auth\CerrarSesionController::class)->name('logout');

// API del panel de turnos para el personal (React). Usa la sesión del login y el token CSRF; siempre responde JSON.
Route::prefix('panel/api')->middleware([\App\Http\Middleware\ForzarRespuestaJson::class, 'auth', \App\Http\Middleware\ExigirUsuarioActivo::class, \App\Http\Middleware\ExigirAreaElegida::class])->group(function () {
    Route::get('/yo', \App\Http\Controllers\Panel\SesionController::class);
    Route::post('/area', [\App\Http\Controllers\Panel\SesionController::class, 'elegirArea']);
    Route::post('/consultorio', [\App\Http\Controllers\Panel\SesionController::class, 'elegirConsultorio']);

    Route::get('/consulta-externa/turnos', [\App\Http\Controllers\Panel\ConsultaExternaController::class, 'turnos']);
    Route::get('/consulta-externa/catalogos', [\App\Http\Controllers\Panel\ConsultaExternaController::class, 'catalogos']);
    Route::post('/consulta-externa/turnos/{id}/{accion}', [\App\Http\Controllers\Panel\ConsultaExternaController::class, 'accion'])->whereNumber('id');

    Route::get('/medico/turnos', [\App\Http\Controllers\Panel\MedicoController::class, 'turnos']);
    Route::post('/medico/turnos/{id}/llamar', [\App\Http\Controllers\Panel\MedicoController::class, 'llamar'])->whereNumber('id');
    Route::post('/medico/turnos/{id}/volver-a-llamar', [\App\Http\Controllers\Panel\MedicoController::class, 'volverALlamar'])->whereNumber('id');

    // Administración (usuarios, módulos, consultorios, videos, historial y reportes). Cada controlador revisa el permiso de su recurso.
    Route::prefix('admin')->group(function () {
        Route::get('/recursos/{recurso}', [\App\Http\Controllers\Panel\Admin\RecursoController::class, 'index']);
        Route::post('/recursos/{recurso}', [\App\Http\Controllers\Panel\Admin\RecursoController::class, 'store']);
        Route::put('/recursos/{recurso}/{id}', [\App\Http\Controllers\Panel\Admin\RecursoController::class, 'update'])->whereNumber('id');
        Route::delete('/recursos/{recurso}/{id}', [\App\Http\Controllers\Panel\Admin\RecursoController::class, 'destroy'])->whereNumber('id');

        Route::get('/videos', [\App\Http\Controllers\Panel\Admin\VideoController::class, 'index']);
        Route::post('/videos', [\App\Http\Controllers\Panel\Admin\VideoController::class, 'store']);
        Route::put('/videos/orden', [\App\Http\Controllers\Panel\Admin\VideoController::class, 'ordenar']);
        Route::post('/videos/{id}', [\App\Http\Controllers\Panel\Admin\VideoController::class, 'update'])->whereNumber('id');
        Route::put('/videos/{id}/activo', [\App\Http\Controllers\Panel\Admin\VideoController::class, 'activar'])->whereNumber('id');
        Route::delete('/videos/{id}', [\App\Http\Controllers\Panel\Admin\VideoController::class, 'destroy'])->whereNumber('id');

        Route::get('/turnos/{panel}', [\App\Http\Controllers\Panel\Admin\TurnosController::class, 'index']);
        Route::get('/turnos/{panel}/catalogos', [\App\Http\Controllers\Panel\Admin\TurnosController::class, 'catalogos']);
        Route::put('/turnos/{panel}/{id}', [\App\Http\Controllers\Panel\Admin\TurnosController::class, 'actualizar'])->whereNumber('id');
    });

    Route::get('/colas/{panel}/turnos', [\App\Http\Controllers\Panel\ColaController::class, 'turnos']);
    Route::post('/colas/{panel}/turnos/{id}/{accion}', [\App\Http\Controllers\Panel\ColaController::class, 'accion'])->whereNumber('id');
});

Route::get('/{any}', function () {
    return view('welcome');
})->where('any', '.*');
