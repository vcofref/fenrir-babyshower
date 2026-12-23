<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class AccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        foreach (['first_name', 'last_name', 'mother_name', 'father_name'] as $field) {
            if (is_string($this->input($field))) {
                $this->merge([$field => trim($this->input($field))]);
            }
        }
        if (is_string($this->email)) {
            $this->merge(['email' => strtolower(trim($this->email))]);
        }
    }

    public function rules(): array
    {
        $rules = ['email' => ['required', 'string', 'email:rfc', 'max:254']];
        if ($this->routeIs('register.store')) {
            $rules['first_name'] = ['required', 'string', 'max:49'];
            $rules['last_name'] = ['required', 'string', 'max:49'];
            $rules['relationship'] = ['required', Rule::in(['mother', 'father', 'grandmother', 'grandfather', 'aunt_uncle', 'relative', 'friend'])];
            $rules['skip_mother'] = ['sometimes', 'boolean'];
            $rules['skip_father'] = ['sometimes', 'boolean'];
            foreach (['mother', 'father'] as $parent) {
                $rules[$parent.'_name'] = ['exclude_if:relationship,'.$parent, 'exclude_if:skip_'.$parent.',true',
                    Rule::requiredIf(fn () => $this->input('relationship') !== $parent && ! $this->boolean('skip_'.$parent)),
                    'nullable', 'string', 'max:100'];
            }
        }
        if ($this->routeIs('register.store', 'password.update')) {
            $rules['password'] = ['required', 'string', 'max:128', Password::min(12)->mixedCase()->numbers()];
        } elseif ($this->routeIs('login.store')) {
            $rules['password'] = ['required', 'string', 'max:128'];
        }
        if ($this->routeIs('password.update')) {
            $rules['password'][] = 'confirmed';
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
