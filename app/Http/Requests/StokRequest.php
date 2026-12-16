<?php

namespace App\Http\Requests;

use App\Models\StokPeriodik;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StokRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'tanggal_catat' => ['required', 'date'],
            'nama_bahan' => ['required', 'string', 'max:120'],
            'jumlah_stok' => ['required', 'numeric', 'gt:0'],
            'satuan' => ['required', 'string', 'max:40'],
            'jenis_aktivitas' => ['required', Rule::in([StokPeriodik::AKTIVITAS_PEMBELIAN, StokPeriodik::AKTIVITAS_STOCK_OPNAME])],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'tanggal_catat.required' => 'Tanggal pencatatan wajib diisi.',
            'nama_bahan.required' => 'Nama bahan baku wajib diisi.',
            'jumlah_stok.required' => 'Jumlah stok wajib diisi.',
            'jumlah_stok.gt' => 'Jumlah stok harus lebih dari 0.',
            'satuan.required' => 'Satuan bahan wajib diisi (misal: kg, ekor, ikat).',
            'jenis_aktivitas.required' => 'Jenis aktivitas wajib dipilih.',
        ];
    }
}
