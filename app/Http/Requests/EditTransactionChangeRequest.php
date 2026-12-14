<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class EditTransactionChangeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::forUser($this->user())->allows('request-transaction-change');
    }

    public function rules(): array
    {
        return [
            'counterparty_name' => ['required', 'string', 'max:100'],
            'receiver_name' => ['required', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'reason' => ['required', 'string', 'min:5', 'max:500'],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.item_id' => ['required', 'integer', 'distinct', Rule::exists('items', 'id')->where('is_active', true)],
            'items.*.quantity' => ['required', 'numeric', 'gt:0', 'max:999999999'],
        ];
    }

    public function messages(): array
    {
        return [
            'items.required' => 'Tambahkan minimal satu barang.',
            'items.*.item_id.distinct' => 'Satu barang hanya boleh muncul sekali.',
            'items.*.item_id.required' => 'Pilih barang pada setiap baris.',
            'items.*.quantity.required' => 'Isi jumlah pada setiap baris.',
            'items.*.quantity.gt' => 'Jumlah harus lebih dari 0.',
            'reason.min' => 'Alasan minimal 5 karakter.',
        ];
    }

    public function attributes(): array
    {
        return [
            'counterparty_name' => 'penanggung jawab barang',
            'receiver_name' => 'penerima',
            'notes' => 'keterangan',
            'reason' => 'alasan',
        ];
    }
}
