<?php

namespace App\Services;

use App\Models\User;
use App\Repositories\UserRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class UserService
{
    public function __construct(
        private readonly UserRepository $userRepository,
    ) {}

    public function getAllUsers(): Collection
    {
        return $this->userRepository->getAllOrdered();
    }

    public function createUser(array $data): User
    {
        return $this->userRepository->create([
            'nama_lengkap' => trim($data['nama_lengkap']),
            'username' => trim($data['username']),
            'password_hash' => Hash::make($data['password']),
            'role' => $data['role'],
            'status_aktif' => (bool) ($data['status_aktif'] ?? true),
        ]);
    }

    public function updateUser(User $actor, int $targetIdUser, array $data): User
    {
        $target = $this->userRepository->findById($targetIdUser);

        if (! $target) {
            throw ValidationException::withMessages([
                'user' => 'Pengguna tidak ditemukan.',
            ]);
        }

        $newRole = $data['role'];
        $newStatus = (bool) ($data['status_aktif'] ?? $target->status_aktif);

        if ($actor->id_user === $target->id_user && ! $newStatus) {
            throw ValidationException::withMessages([
                'status_aktif' => 'Anda tidak dapat menonaktifkan akun yang sedang digunakan.',
            ]);
        }

        if ($target->role === 'pemilik' && ($newRole !== 'pemilik' || ! $newStatus)) {
            $otherActivePemilik = $this->userRepository->countActivePemilikExcluding($target->id_user);
            if ($otherActivePemilik === 0) {
                throw ValidationException::withMessages([
                    'role' => 'Minimal harus ada satu akun Pemilik yang aktif.',
                ]);
            }
        }

        $payload = [
            'nama_lengkap' => trim($data['nama_lengkap']),
            'username' => trim($data['username']),
            'role' => $newRole,
            'status_aktif' => $newStatus,
        ];

        if (! empty($data['password'])) {
            $payload['password_hash'] = Hash::make($data['password']);
        }

        return $this->userRepository->update($target, $payload);
    }
}
