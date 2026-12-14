<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/** Dipakai untuk pembatalan transaksi, penyesuaian stok, dan set stok awal hari: ketiganya wajib beralasan. */
class StockCorrectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::forUser($this->user())->allows('manage-stock');
    }

    public function rules(): array
    {
        $rules = ['reason' => ['required', 'string', 'min:5', 'max:500']];

        if ($this->routeIs('stock.adjustment.store', 'stock.opening.store')) {
            $rules['item_id'] = ['required', 'integer', 'exists:items,id'];
            $rules['quantity'] = ['required', 'numeric', 'min:0', 'max:999999999'];
        }

        return $rules;
    }

    public function messages(): array
    {
        return ['reason.min' => 'Alasan minimal 5 karakter.'];
    }

    public function attributes(): array
    {
        return ['reason' => 'alasan', 'item_id' => 'barang', 'quantity' => 'jumlah'];
    }
}
