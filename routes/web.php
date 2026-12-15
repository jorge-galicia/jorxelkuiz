<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\PreguntaController;
use App\Http\Controllers\QuizController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/quizzes');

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
});
