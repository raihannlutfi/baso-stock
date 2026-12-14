<?php

namespace App\Http\Requests;

use App\Models\Item;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::forUser($this->user())->allows('manage-items');
    }

    public function rules(): array
    {
        /** @var Item|null $item */
        $item = $this->route('item');

        $rules = [
            'name' => ['required', 'string', 'max:150', Rule::unique('items', 'name')->ignore($item?->id)],
            'category_id' => ['required', 'exists:categories,id'],
            'allow_decimal' => ['sometimes', 'boolean'],
        ];

        // Satuan terkunci setelah ada pergerakan; field tetap diterima tetapi nilainya harus sama.
        $rules['unit_id'] = ['required', 'exists:units,id'];
        if ($item?->hasMovements()) {
            $rules['unit_id'][] = Rule::in([$item->unit_id]);
        }

        if ($this->user()->isOwner()) {
            $rules['distributor_id'] = ['required', 'integer', 'exists:distributors,id'];
        }

        return $rules;
    }

    public function messages(): array
    {
        return ['unit_id.in' => 'Satuan tidak dapat diubah karena barang sudah memiliki pergerakan stok.'];
    }

    public function attributes(): array
    {
        return ['name' => 'nama barang', 'category_id' => 'kategori', 'unit_id' => 'satuan', 'distributor_id' => 'distributor'];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['allow_decimal' => $this->boolean('allow_decimal')]);
    }
}
