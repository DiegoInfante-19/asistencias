<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Auth::check();
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name_users' => $this->filled('name_users')
                ? Str::upper(preg_replace('/\s+/', ' ', trim((string) $this->name_users)))
                : $this->name_users,
            'last_name_users' => $this->filled('last_name_users')
                ? Str::upper(preg_replace('/\s+/', ' ', trim((string) $this->last_name_users)))
                : $this->last_name_users,
        ]);
    }

    public function rules(): array
    {
        $userId = Auth::id();

        return [
            'username'        => ['required', 'string', 'max:20', Rule::unique('users', 'username')->ignore($userId, 'id_users'), 'regex:/^[A-Z](?=.*\d)[a-zA-Z0-9_]{3,19}$/'],
            'name_users'      => ['required', 'string', 'max:50', 'regex:/^[A-ZÑÁÉÍÓÚ\s]{3,50}$/u'],
            'last_name_users' => ['required', 'string', 'max:50', 'regex:/^[A-ZÑÁÉÍÓÚ\s]{3,50}$/u'],
            'cedula_users'    => ['required', 'string', 'max:20', Rule::unique('users', 'cedula_users')->ignore($userId, 'id_users'), 'regex:/^\d{6,8}$/'],
            'email_users'     => ['required', 'string', 'email:rfc,dns', Rule::unique('users', 'email_users')->ignore($userId, 'id_users'), 'regex:/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/'],
            'phone_users'     => ['nullable', 'string', Rule::unique('users', 'phone_users')->ignore($userId, 'id_users'), 'regex:/^\d{10,11}$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'required'              => 'Este campo es obligatorio.',
            'email_users.unique'    => 'Este correo electrónico ya está registrado.',
            'cedula_users.unique'   => 'Esta cédula ya está registrada.',
            'phone_users.unique'    => 'Este número de teléfono ya está registrado.',
            'username.unique'       => 'Este nombre de usuario ya está en uso.',
            'username.regex'        => 'Debe iniciar con mayúscula, tener al menos un número y entre 4-20 caracteres. Sin espacios.',
            'email_users.regex'     => 'Ingrese un correo electrónico válido.',
            'name_users.regex'      => 'Solo letras y espacios (mínimo 3 caracteres).',
            'last_name_users.regex' => 'Solo letras y espacios (mínimo 3 caracteres).',
            'cedula_users.regex'    => 'La cédula debe tener entre 6 y 8 números exactos. Sin espacios.',
            'phone_users.regex'     => 'El teléfono debe tener entre 10 y 11 números, sin guiones ni espacios.',
        ];
    }
}
