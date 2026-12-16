<?php

namespace App\Http\Controllers;

use App\Http\Requests\UserRequest;
use App\Services\UserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(
        private readonly UserService $userService,
    ) {}

    public function index(): View
    {
        $users = $this->userService->getAllUsers();

        return view('pengguna.index', [
            'users' => $users,
        ]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $user = $this->userService->createUser($request->validated());

        return redirect()
            ->route('pengguna.index')
            ->with('status', "Pengguna \"{$user->nama_lengkap}\" berhasil ditambahkan.");
    }

    public function update(UserRequest $request, int $idUser): RedirectResponse
    {
        $user = $this->userService->updateUser(
            $request->user(),
            $idUser,
            $request->validated(),
        );

        return redirect()
            ->route('pengguna.index')
            ->with('status', "Data pengguna \"{$user->nama_lengkap}\" berhasil diperbarui.");
    }
}
