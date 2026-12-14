<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class BranchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::forUser($this->user())->allows('manage-branches');
    }

    public function rules(): array
    {
        $branch = $this->route('branch');
        $rules = [
            'name' => ['required', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
        ];

        // Kode terkunci setelah ada transaksi (PRD 7), jadi hanya divalidasi bila masih boleh berubah.
        if (! $branch || ! $branch->hasTransactions()) {
            $rules['code'] = ['required', 'string', 'max:10', 'alpha_num:ascii', Rule::unique('branches', 'code')->ignore($branch?->id)];
        }

        return $rules;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_active' => $this->boolean('is_active', true),
            'code' => $this->filled('code') ? strtoupper($this->input('code')) : null,
        ]);
    }

    public function attributes(): array
    {
        return ['code' => 'kode', 'name' => 'nama', 'address' => 'alamat'];
    }
}
