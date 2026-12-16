<?php

namespace App\Services;

use App\Repositories\UserRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthService
{
    public function __construct(
        private readonly UserRepository $userRepository,
    ) {}

    public function attemptLogin(string $username, string $password, Request $request): void
    {
        $user = $this->userRepository->findByUsername(trim($username));

        if (! $user || ! Hash::check($password, $user->password_hash)) {
            throw ValidationException::withMessages([
                'username' => 'Username atau password tidak sesuai.',
            ]);
        }

        if (! $user->status_aktif) {
            throw ValidationException::withMessages([
                'username' => 'Akun Anda sedang dinonaktifkan. Hubungi pemilik warung.',
            ]);
        }

        Auth::login($user);
        $request->session()->regenerate();
    }

    public function logout(Request $request): void
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }
}
