<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Dipakai untuk membuat akun (route `users.store`) dan mengubah akun (`users.update`). */
class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        $actor = $this->user();
        $target = $this->route('user');

        return $target
            ? Gate::forUser($actor)->allows('manage', $target)
            : Gate::forUser($actor)->allows('create', [User::class, $this->input('role')]);
    }

    public function rules(): array
    {
        $target = $this->route('user');
        $actor = $this->user();
        $role = $target?->role ?? $this->input('role');

        $rules = [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('users', 'email')->ignore($target?->id)],
            'branch_id' => [
                Rule::requiredIf($role === User::ROLE_PIC),
                'nullable',
                Rule::exists('branches', 'id')->where('is_active', true),
            ],
        ];

        if (! $target) {
            $rules['username'] = ['required', 'string', 'min:3', 'max:50', 'alpha_dash:ascii', Rule::unique('users', 'username')];
            $rules['role'] = ['required', Rule::in([User::ROLE_ADMIN, User::ROLE_PIC])];
        }

        // Admin terbatas cabang sendiri hanya boleh menempatkan PIC di cabangnya.
        if ($actor->isAdmin() && $actor->branch_id) {
            $rules['branch_id'][] = Rule::in([$actor->branch_id]);
        }

        return $rules;
    }

    protected function prepareForValidation(): void
    {
        $actor = $this->user();

        if ($actor->isAdmin() && $actor->branch_id) {
            $this->merge(['branch_id' => $actor->branch_id]);
        }
    }

    public function attributes(): array
    {
        return ['branch_id' => 'cabang', 'name' => 'nama', 'username' => 'username', 'email' => 'email'];
    }
}
