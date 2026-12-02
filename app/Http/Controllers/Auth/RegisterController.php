<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Foundation\Auth\RegistersUsers;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class RegisterController extends Controller
{
    use RegistersUsers;

    protected $redirectTo = '/';

    public function __construct()
    {
        $this->middleware('guest');
    }

    protected function validator(array $data)
    {
        if (isset($data['name'])) {
            $data['name'] = Str::upper(preg_replace('/\s+/', ' ', trim((string) $data['name'])));
        }
        if (isset($data['last_name'])) {
            $data['last_name'] = Str::upper(preg_replace('/\s+/', ' ', trim((string) $data['last_name'])));
        }

        $mensajes = [
            'username.regex'     => 'Debe iniciar con mayúscula, tener al menos un número y entre 4-20 caracteres.',
            'email.regex'        => 'Ingrese un correo electrónico válido.',
            'name.regex'         => 'Solo letras y espacios permitidos (mínimo 3 caracteres).',
            'last_name.regex'    => 'Solo letras y espacios permitidos (mínimo 3 caracteres).',
            'cedula.regex'       => 'Debe tener entre 6 y 8 números.',
            'phone.regex'        => 'Debe tener entre 10 y 11 números sin guiones.',
            'phone.unique'       => 'Este número de teléfono ya está registrado.',
            'password.regex'     => 'Mínimo 8 caracteres: al menos una mayúscula, una minúscula, un número y un símbolo.',
            'password.confirmed' => 'Las contraseñas no coinciden.',
            'required'           => 'Este campo es obligatorio.',
            'username.unique'    => 'Este nombre de usuario ya está en uso.',
            'email.unique'       => 'Este correo electrónico ya está registrado.',
            'cedula.unique'      => 'Esta cédula ya está registrada.',
        ];

        return Validator::make($data, [
            'username'  => ['required', 'string', 'min:4', 'max:20', 'unique:users,username', 'regex:/^[A-Z](?=.*\d)[a-zA-Z0-9_]{3,19}$/'],
            'email'     => ['required', 'string', 'email:rfc,dns', 'unique:users,email_users', 'regex:/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/'],
            'name'      => ['required', 'string', 'min:3', 'max:50', 'regex:/^[A-ZÑÁÉÍÓÚ\s]{3,50}$/u'],
            'last_name' => ['required', 'string', 'min:3', 'max:50', 'regex:/^[A-ZÑÁÉÍÓÚ\s]{3,50}$/u'],
            'cedula'    => ['required', 'string', 'unique:users,cedula_users', 'regex:/^\d{6,8}$/'],
            'phone'     => ['nullable', 'string', 'unique:users,phone_users', 'regex:/^\d{10,11}$/'],
            'password'  => [
                'required', 'string', 'confirmed',
                'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&.+-])[A-Za-z\d@$!%*?&.+-]{8,64}$/'
            ],
        ], $mensajes);
    }

    protected function create(array $data)
    {
        return User::create([
            'username'        => $data['username'],
            'email_users'     => $data['email'],
            'name_users'      => Str::upper(preg_replace('/\s+/', ' ', trim((string) $data['name']))),
            'last_name_users' => Str::upper(preg_replace('/\s+/', ' ', trim((string) $data['last_name']))),
            'cedula_users'    => $data['cedula'],
            'phone_users'     => $data['phone'] ?? null, 
            'status_users'    => 'Activo',
            'id_rol'          => User::ROLE_PROFESOR, 
            'password_users'  => Hash::make($data['password']),
        ]);
    }
}