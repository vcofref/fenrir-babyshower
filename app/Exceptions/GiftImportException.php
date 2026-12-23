<?php

namespace App\Exceptions;

use RuntimeException;

class GiftImportException extends RuntimeException
{
    public function __construct(public string $reason)
    {
        parent::__construct($reason);
    }

    public static function explanation(string $reason): string
    {
        return match ($reason) {
            'complete' => 'Encontramos una referencia. Revisa el nombre, la descripción y la imagen antes de guardar.',
            'partial' => 'Encontramos parte de la referencia. Conservamos lo recuperado; puedes completar lo que falte.',
            'blocked' => 'La tienda rechazó la consulta automática. El enlace queda disponible y puedes completar el regalo manualmente.',
            'rate_limited' => 'La tienda pidió una pausa en las consultas. Espera unos minutos antes de intentar otra vez; puedes seguir completando el regalo.',
            'challenge' => 'La tienda pide una verificación en su propia página. Abre la referencia para revisarla y completa los datos aquí.',
            'unsafe_url' => 'Usa el enlace HTTPS público de un producto de la tienda.',
            'network', 'timeout' => 'La tienda no respondió a tiempo. Conservamos tu enlace; puedes intentarlo más tarde o completar los datos.',
            'no_metadata' => 'No pudimos identificar el producto en esta página. Puedes completar sus datos y subir una imagen.',
            'interactive_page' => 'La tienda devolvió una página de acceso o carga, sin datos del producto. Abre la referencia para revisarlo y completa aquí lo que necesites.',
            default => 'No pudimos leer esta referencia. Conservamos tu enlace para que puedas completar el regalo manualmente.',
        };
    }
}
