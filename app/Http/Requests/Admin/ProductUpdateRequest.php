<?php

namespace App\Http\Requests\Admin;

use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;

class ProductUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'name'              => ['required', 'string', 'max:150'],
            'category_id'       => ['required', 'exists:categories,id'],
            'description'       => ['required', 'string'],
            'base_price' => ['required', 'integer', 'min:1000', 'max:100000000'],
            'umkm_id' => ['required', 'integer', \Illuminate\Validation\Rule::exists('umkms', 'id')->where('is_active', true)],
            'sales_type'        => ['required', 'in:' . Product::SALES_TYPE_STOCK . ',' . Product::SALES_TYPE_PREORDER],
            'stock'             => ['nullable', 'required_if:sales_type,' . Product::SALES_TYPE_STOCK, 'integer', 'min:0'],
            'preorder_duration' => ['nullable', 'string', 'max:100'],
            'image'             => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'is_best_seller'    => ['nullable', 'boolean'],
            'is_recommended'    => ['nullable', 'boolean'],
            'is_active'         => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'umkm_id.integer' => 'Pilih UMKM dari daftar yang tersedia.',
            'umkm_id.required' => 'Pilih UMKM pembuat produk.',
            'umkm_id.exists' => 'Pilih UMKM yang masih aktif.',
            'base_price.max' => 'Harga UMKM maksimal Rp100.000.000.',
            'name.required'             => 'Nama produk wajib diisi.',
            'category_id.required'      => 'Pilih kategori produk.',
            'category_id.exists'        => 'Kategori yang dipilih tidak valid.',
            'description.required'      => 'Deskripsi produk wajib diisi.',
            'base_price.required'            => 'Harga wajib diisi.',
            'base_price.integer'             => 'Harga harus berupa angka.',
            'base_price.min'                 => 'Harga UMKM minimal Rp1.000.',
            'sales_type.required'       => 'Pilih jenis penjualan.',
            'sales_type.in'             => 'Pilih stok tersedia atau pesan dulu.',
            'stock.required_if'         => 'Jumlah stok wajib diisi untuk jenis penjualan stok.',
            'stock.integer'             => 'Stok harus berupa bilangan bulat.',
            'stock.min'                 => 'Stok tidak boleh negatif.',
            'image.image'               => 'File harus berupa gambar.',
            'image.mimes'               => 'Format foto harus berupa JPG, JPEG, PNG, atau WEBP.',
            'image.max'                 => 'Ukuran foto maksimal 2 MB.',
        ];
    }
}
