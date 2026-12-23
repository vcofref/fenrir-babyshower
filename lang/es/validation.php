<?php

return [
    'required' => 'Completa este campo.',
    'required_without' => 'Completa :attribute.',
    'prohibited_with' => 'Usa solo uno de los métodos de verificación.',
    'string' => 'Ingresa un texto válido.',
    'email' => 'Ingresa un correo válido.',
    'confirmed' => 'Las contraseñas deben coincidir.',
    'current_password' => 'No pudimos verificar tu contraseña.',
    'digits' => 'El código debe tener :digits dígitos.',
    'min' => ['string' => 'Usa al menos :min caracteres.'],
    'max' => ['string' => 'Usa como máximo :max caracteres.'],
    'password' => ['mixed' => 'Incluye mayúsculas y minúsculas.', 'numbers' => 'Incluye al menos un número.', 'letters' => 'Incluye letras.'],
];
