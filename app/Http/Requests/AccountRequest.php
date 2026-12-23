<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class AccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->email)) {
            $this->merge(['email' => strtolower(trim($this->email))]);
        }
    }

    public function rules(): array
    {
        $rules = ['email' => ['required', 'string', 'email:rfc', 'max:254']];
        if ($this->routeIs('register.store')) {
            $rules['name'] = ['required', 'string', 'max:100'];
        }
        if ($this->routeIs('register.store', 'password.update')) {
            $rules['password'] = ['required', 'string', 'max:128', 'confirmed', Password::min(12)->mixedCase()->numbers()];
        } elseif ($this->routeIs('login.store')) {
            $rules['password'] = ['required', 'string', 'max:128'];
        }
        if ($this->routeIs('password.update')) {
            $rules['token'] = ['required', 'string', 'max:256'];
        }

        return $rules;
    }

    public function messages(): array
    {
        return ['required' => 'Completa este campo.', 'email' => 'Ingresa un correo válido.',
            'confirmed' => 'Las contraseñas deben coincidir.', 'max' => 'El contenido supera el máximo permitido.'];
    }
}
