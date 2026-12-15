<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\JugarController;
use App\Http\Controllers\PartidaController;
use App\Http\Controllers\PreguntaController;
use App\Http\Controllers\QuizController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/quizzes');

// Jugadores: sin cuenta. Los límites son por IP y holgados porque toda una familia
// o un salón puede compartir la misma IP del WiFi.
Route::get('/j', [JugarController::class, 'inicio'])->name('jugar.inicio');
Route::post('/j', [JugarController::class, 'buscar'])->middleware('throttle:60,1')->name('jugar.buscar');

Route::prefix('/j/{pin}')->where(['pin' => '[0-9]{6}'])->controller(JugarController::class)->group(function () {
    Route::get('/', 'mostrar')->middleware('throttle:120,1')->name('jugar.mostrar');
    Route::post('/unirse', 'unirse')->middleware('throttle:120,1')->name('jugar.unirse');
    Route::post('/reconectar', 'reconectar')->middleware('throttle:120,1')->name('jugar.reconectar');
    // Exigen un token de 64 caracteres; sin límite por IP para no frenar a un salón entero.
    Route::post('/responder', 'responder')->name('jugar.responder');
    Route::get('/yo', 'yo')->name('jugar.yo');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->middleware('throttle:5,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');

    Route::resource('quizzes', QuizController::class)->except('show');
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
