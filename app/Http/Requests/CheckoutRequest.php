<?php

namespace App\Http\Requests;

use App\Models\Transaksi;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'jenis_layanan' => ['required', Rule::in([Transaksi::LAYANAN_DINE_IN, Transaksi::LAYANAN_TAKEAWAY])],
            'metode_bayar' => ['required', Rule::in([Transaksi::METODE_CASH, Transaksi::METODE_QRIS])],
            'jumlah_dibayar' => ['nullable', 'integer', 'min:0'],
            'qris_confirmed' => ['nullable', 'boolean'],
            'items' => ['nullable', 'array', 'min:1'],
            'items.*.id_menu' => ['required_with:items', 'integer', 'exists:tb_menu,id_menu'],
            'items.*.jumlah' => ['required_with:items', 'integer', 'min:1'],
            'items.*.varian_sambal' => ['nullable', Rule::in(['merah', 'hijau', 'tidak_ada'])],
        ];
    }

    public function messages(): array
    {
        return [
            'jenis_layanan.required' => 'Pilih jenis layanan Dine-In atau Takeaway.',
            'metode_bayar.required' => 'Pilih metode pembayaran Cash atau QRIS.',
            'jumlah_dibayar.integer' => 'Nominal uang tunai harus berupa angka bulat.',
            'items.min' => 'Keranjang pesanan tidak boleh kosong.',
            'items.*.jumlah.min' => 'Jumlah pesanan harus lebih dari 0.',
        ];
    }
}
