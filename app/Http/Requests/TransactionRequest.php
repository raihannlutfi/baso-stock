<?php

namespace App\Http\Requests;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class TransactionRequest extends FormRequest
{
    public const TIME_FORMAT = 'Y-m-d\TH:i';

    public function authorize(): bool
    {
        return Gate::forUser($this->user())->allows('record-transactions');
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(['in', 'out'])],
            'transacted_at' => ['required', 'date_format:'.self::TIME_FORMAT],
            'counterparty_name' => ['required', 'string', 'max:100'],
            'receiver_name' => ['required', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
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
            'notes.required' => 'Keterangan wajib diisi untuk barang keluar.',
        ];
    }

    public function attributes(): array
    {
        return [
            'transacted_at' => 'waktu transaksi',
            'counterparty_name' => $this->input('type') === 'out' ? 'pengambil' : 'pengantar',
            'receiver_name' => 'penerima',
            'notes' => 'keterangan',
        ];
    }

    public function transactedAt(): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat(self::TIME_FORMAT, $this->validated('transacted_at'), config('app.timezone'));
    }
}
