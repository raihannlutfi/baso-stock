<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class DistributorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::forUser($this->user())->allows('manage-distributors');
    }

    public function rules(): array
    {
        $distributor = $this->route('distributor');

        return [
            'name' => ['required', 'string', 'max:150', Rule::unique('distributors', 'name')->ignore($distributor?->id)],
            'location' => ['nullable', 'string', 'max:255'],
            'contact' => ['nullable', 'string', 'max:100'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['is_active' => $this->boolean('is_active', true)]);
    }

    public function attributes(): array
    {
        return ['name' => 'nama distributor', 'location' => 'lokasi', 'contact' => 'kontak'];
    }
}
