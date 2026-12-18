<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** Validasi pembuatan/perubahan akun pengguna oleh admin. */
class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        $user = $this->route('user');
        $id = $user instanceof User ? $user->id : null;
        $baru = $id === null;

        return [
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($id)],
            'peran' => ['required', Rule::in(User::PERAN)],
            'aktif' => ['sometimes', 'boolean'],
            'password' => $baru
                ? ['required', Password::min(8)]
                : ['nullable', Password::min(8)],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.unique' => 'Email ini sudah dipakai akun lain.',
            'peran.in' => 'Peran tidak dikenal.',
            'password.min' => 'Sandi minimal 8 karakter.',
        ];
    }
}
