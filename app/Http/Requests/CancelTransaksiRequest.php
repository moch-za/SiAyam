<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CancelTransaksiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isPemilik() ?? false;
    }

    public function rules(): array
    {
        return [
            'catatan_koreksi' => ['required', 'string', 'min:5', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'catatan_koreksi.required' => 'Catatan alasan pembatalan wajib diisi.',
            'catatan_koreksi.min' => 'Alasan pembatalan minimal 5 karakter agar jelas.',
        ];
    }
}
