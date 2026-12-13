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
            'price'             => ['required', 'integer', 'min:0'],
            'sales_type'        => ['required', 'in:' . Product::SALES_TYPE_STOCK . ',' . Product::SALES_TYPE_PREORDER],
            'stock'             => ['nullable', 'required_if:sales_type,' . Product::SALES_TYPE_STOCK, 'integer', 'min:0'],
            'preorder_duration' => ['nullable', 'string', 'max:100'],
            'image'             => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'is_best_seller'    => ['nullable', 'boolean'],
            'is_recommended'    => ['nullable', 'boolean'],
            'is_active'         => ['nullable', 'boolean'],
            'umkm_name'         => ['nullable', 'string', 'max:100'],
            'umkm_origin'       => ['nullable', 'string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'             => 'Nama produk wajib diisi.',
            'category_id.required'      => 'Pilih kategori produk.',
            'category_id.exists'        => 'Kategori yang dipilih tidak valid.',
            'description.required'      => 'Deskripsi produk wajib diisi.',
            'price.required'            => 'Harga wajib diisi.',
            'price.integer'             => 'Harga harus berupa angka.',
            'price.min'                 => 'Harga tidak boleh negatif.',
            'sales_type.required'       => 'Pilih jenis penjualan.',
            'sales_type.in'             => 'Jenis penjualan harus berupa "stock" atau "preorder".',
            'stock.required_if'         => 'Jumlah stok wajib diisi untuk jenis penjualan stok.',
            'stock.integer'             => 'Stok harus berupa bilangan bulat.',
            'stock.min'                 => 'Stok tidak boleh negatif.',
            'image.image'               => 'File harus berupa gambar.',
            'image.mimes'               => 'Format foto harus berupa JPG, JPEG, PNG, atau WEBP.',
            'image.max'                 => 'Ukuran foto maksimal 2 MB.',
            'umkm_name.max'             => 'Nama UMKM maksimal 100 karakter.',
            'umkm_origin.max'           => 'Daerah asal maksimal 100 karakter.',
        ];
    }
}
