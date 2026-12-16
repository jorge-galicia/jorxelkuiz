<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\Rules\Password;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Altas de anfitriones. Solo el super admin (ver Gate "administrar-anfitriones").
 */
class AnfitrionController extends Controller
{
    public function index(): View
    {
        return view('anfitriones.index', [
            'anfitriones' => User::withCount('quizzes')->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('anfitriones.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:50', 'regex:/^[A-Za-z0-9_.-]+$/', 'unique:users,username'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(10)],
        ], [
            'username.regex' => 'Solo letras, números, punto, guion y guion bajo.',
        ], [
            'name' => 'nombre',
            'username' => 'usuario',
            'email' => 'correo',
            'password' => 'contraseña',
        ]);

        User::create($datos);

        return redirect()->route('anfitriones.index')->with('ok', "Anfitrión {$datos['username']} creado.");
    }
}