<?php

namespace App\Http\Requests;

use App\Models\Menu;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MenuRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isPemilik() ?? false;
    }

    public function rules(): array
    {
        return [
            'nama_menu' => ['required', 'string', 'max:120'],
            'kategori' => ['required', Rule::in(Menu::KATEGORI_LIST)],
            'harga' => ['required', 'integer', 'min:500'],
            'foto_menu' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'punya_varian_sambal' => ['nullable', 'boolean'],
            'status_aktif' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama_menu.required' => 'Nama menu wajib diisi.',
            'kategori.required' => 'Kategori wajib dipilih.',
            'kategori.in' => 'Kategori harus Paket Ayam, Tambahan, atau Minuman.',
            'harga.required' => 'Harga menu wajib diisi.',
            'harga.integer' => 'Harga harus berupa angka bulat Rupiah.',
            'harga.min' => 'Harga minimal Rp 500.',
            'foto_menu.image' => 'Foto menu harus berupa gambar.',
            'foto_menu.mimes' => 'Foto menu harus berformat JPG, PNG, atau WEBP.',
            'foto_menu.max' => 'Ukuran foto menu maksimal 2 MB.',
        ];
    }
}
