<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UmkmRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'region' => ['required', 'string', 'max:100'],
            'address' => ['required', 'string', 'max:2000'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'whatsapp' => ['required', 'string', 'max:20', 'regex:/\A(?=[+0-9]*\z)(?=(?:\+?)[0-9]{9,15}\z)(?:08|\+?62)[0-9]+\z/'],
            'email' => ['nullable', 'email', 'max:255'],
            'bank_name' => ['nullable', 'string', 'max:255'],
            'account_name' => ['nullable', 'string', 'max:255'],
            'account_number' => ['nullable', 'regex:/\A[0-9]{5,30}\z/'],
        ];
    }

    public function messages(): array
    {
        return [
            '*.required' => ':attribute wajib diisi.',
            '*.max' => ':attribute terlalu panjang.',
            '*.string' => ':attribute harus berupa teks.',
            '*.numeric' => ':attribute harus berupa angka.',
            '*.between' => ':attribute di luar rentang yang diizinkan.',
            'email.email' => 'Alamat email belum benar.',
            'whatsapp.regex' => 'Gunakan nomor WhatsApp berawalan 08, 62, atau +62 dengan 9–15 digit.',
            'account_number.regex' => 'Nomor rekening hanya boleh berisi 5–30 angka.',
        ];
    }

    public function attributes(): array
    {
        return ['name' => 'Nama UMKM', 'region' => 'Daerah asal', 'address' => 'Alamat', 'latitude' => 'Lintang', 'longitude' => 'Bujur', 'whatsapp' => 'Nomor WhatsApp', 'bank_name' => 'Nama bank', 'account_name' => 'Nama pemilik rekening'];
    }
}
