<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Catalog;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    public function index()
    {
        return view('users.index', ['users' => User::orderBy('name')->get()]);
    }

    public function create()
    {
        return view('users.form', ['user' => new User(['role' => 'comercial', 'active' => true])]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users'],
            'role' => ['required', Rule::in(array_keys(Catalog::ROLES))],
            'password' => ['required', Password::defaults()],
        ]);
        User::create($data + ['active' => true]);

        return redirect()->route('users.index')->with('status', 'Usuario creado.');
    }

    public function edit(User $user)
    {
        return view('users.form', compact('user'));
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user)],
            'role' => ['required', Rule::in(array_keys(Catalog::ROLES))],
            'password' => ['nullable', Password::defaults()],
        ]);
        $data['active'] = $request->boolean('active');
        if ($user->is(auth()->user())) {
            // Evita que un admin se quite a sí mismo el acceso
            $data['role'] = 'admin';
            $data['active'] = true;
        }
        if (empty($data['password'])) {
            unset($data['password']);
        }
        $user->update($data);

        return redirect()->route('users.index')->with('status', 'Usuario actualizado.');
    }
}
