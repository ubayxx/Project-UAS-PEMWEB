<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'alpha_dash', 'lowercase', 'max:40', 'unique:users,username'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'phone' => ['required', 'string', 'max:30'],
            'password' => ['required', 'confirmed', Rules\Password::min(8)],
        ], [
            'username.alpha_dash' => 'Username hanya boleh berisi huruf, angka, tanda hubung (-), dan garis bawah (_). Jangan gunakan #.',
            'username.lowercase' => 'Username harus menggunakan huruf kecil.',
            'username.unique' => 'Username ini sudah digunakan. Pilih username lain.',
            'email.email' => 'Masukkan alamat email yang valid.',
            'email.unique' => 'Email ini sudah terdaftar.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak sama.',
            'password.min' => 'Kata sandi harus terdiri dari minimal :min karakter.',
        ]);

        try {
            $user = User::create([
                'name' => $request->name,
                'username' => $request->string('username')->lower()->toString(),
                'email' => $request->string('email')->lower()->toString(),
                'phone' => $request->string('phone')->toString(),
                'password' => Hash::make($request->string('password')->toString()),
            ]);

            $user->assignRole('penyewa');
            event(new Registered($user));
            Auth::login($user);

            return redirect()->route('dashboard.penyewa')->with('success', 'Pendaftaran berhasil.');
        } catch (Throwable $exception) {
            report($exception);

            return back()
                ->withInput($request->except(['password', 'password_confirmation']))
                ->with('error', 'Pendaftaran gagal. Silakan coba kembali.');
        }
    }
}
