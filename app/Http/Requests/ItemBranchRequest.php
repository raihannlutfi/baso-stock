<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class ItemBranchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::forUser($this->user())->allows('manage-items');
    }

    public function rules(): array
    {
        return [
            'min_stock' => ['required', 'numeric', 'min:0', 'max:999999999'],
            // Stok awal hanya diterima dari pengguna yang berhak (manage_stock); lainnya memakai nilai bawaan.
            'opening_quantity' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return ['min_stock' => 'stok minimum', 'opening_quantity' => 'stok awal'];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['is_active' => $this->boolean('is_active', true)]);
    }
}
