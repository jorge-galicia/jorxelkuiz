<?php

use App\Http\Controllers\AnfitrionController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\GuiaController;
use App\Http\Controllers\ImportarPreguntasController;
use App\Http\Controllers\JugarController;
use App\Http\Controllers\ManifestController;
use App\Http\Controllers\PartidaController;
use App\Http\Controllers\PreguntaController;
use App\Http\Controllers\QuizController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/quizzes');
Route::get('/manifest.webmanifest', ManifestController::class)->name('manifest');

// Jugadores: sin cuenta. Toda una familia o un salón puede compartir la misma IP del WiFi,
// así que no hay límite por IP para quien entra bien: JugarController solo frena los PIN equivocados.
Route::get('/j', [JugarController::class, 'inicio'])->name('jugar.inicio');
Route::post('/j', [JugarController::class, 'buscar'])->name('jugar.buscar');

Route::prefix('/j/{pin}')->where(['pin' => '[0-9]{6}'])->controller(JugarController::class)->group(function () {
    Route::get('/', 'mostrar')->name('jugar.mostrar');
    Route::post('/unirse', 'unirse')->name('jugar.unirse');
    // Exigen un token de 64 caracteres aleatorios: no se pueden adivinar.
    Route::post('/reconectar', 'reconectar')->name('jugar.reconectar');
    Route::post('/responder', 'responder')->name('jugar.responder');
    Route::get('/yo', 'yo')->name('jugar.yo');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->middleware('throttle:5,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');
    Route::get('/guia', [GuiaController::class, 'show'])->name('guia');

    // Solo el super admin (KUIZ_HOST_USERNAME) da de alta anfitriones.
    Route::middleware('can:administrar-anfitriones')->group(function () {
        Route::get('/anfitriones', [AnfitrionController::class, 'index'])->name('anfitriones.index');
        Route::get('/anfitriones/nuevo', [AnfitrionController::class, 'create'])->name('anfitriones.create');
        Route::post('/anfitriones', [AnfitrionController::class, 'store'])->name('anfitriones.store');
    });

    Route::resource('quizzes', QuizController::class)->except('show');
    Route::get('/plantilla-preguntas.xlsx', [ImportarPreguntasController::class, 'plantilla'])->name('preguntas.plantilla');
    Route::get('/quizzes/{quiz}/importar', [ImportarPreguntasController::class, 'create'])->name('quizzes.importar.create');
    Route::post('/quizzes/{quiz}/importar', [ImportarPreguntasController::class, 'store'])
        ->middleware('throttle:10,1')->name('quizzes.importar.store');
    Route::resource('quizzes.preguntas', PreguntaController::class)
        ->shallow()
        ->except(['index', 'show'])
        ->parameters(['preguntas' => 'pregunta']);
    Route::post('/preguntas/{pregunta}/mover', [PreguntaController::class, 'mover'])->name('preguntas.mover');

    Route::post('/quizzes/{quiz}/partidas', [PartidaController::class, 'store'])->name('partidas.store');
    Route::get('/partidas/{partida}', [PartidaController::class, 'show'])->name('partidas.show');
    Route::post('/partidas/{partida}/avanzar', [PartidaController::class, 'avanzar'])->name('partidas.avanzar');
    Route::post('/partidas/{partida}/terminar', [PartidaController::class, 'terminar'])->name('partidas.terminar');
});
