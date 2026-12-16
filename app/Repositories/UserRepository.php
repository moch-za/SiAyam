<?php

namespace App\Repositories;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class UserRepository
{
    public function findById(int $idUser): ?User
    {
        return User::find($idUser);
    }

    public function findByUsername(string $username): ?User
    {
        return User::where('username', $username)->first();
    }

    public function getAllOrdered(): Collection
    {
        return User::orderByRaw("CASE WHEN role = 'pemilik' THEN 0 ELSE 1 END")
            ->orderBy('nama_lengkap')
            ->get();
    }

    public function countActivePemilikExcluding(int $excludeIdUser): int
    {
        return User::where('role', 'pemilik')
            ->where('status_aktif', true)
            ->where('id_user', '!=', $excludeIdUser)
            ->count();
    }

    public function create(array $data): User
    {
        return User::create($data);
    }

    public function update(User $user, array $data): User
    {
        $user->update($data);

        return $user->refresh();
    }
}
