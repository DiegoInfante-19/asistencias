<?php

namespace App\Enums;

enum NivelAcademico: string
{
    case TSU = 'TSU';
    case INGENIERIA = 'Ingeniería';
    case MIXTO = 'Mixto';

    // Utilidad para imprimir etiquetas formales en las vistas Blade o respuestas JSON
    public function label(): string
    {
        return match($this) {
            self::TSU => 'Técnico Superior Universitario',
            self::INGENIERIA => 'Ingeniería',
            self::MIXTO => 'Mixto (TSU e Ingeniería)',
        };
    }

    // Utilidad para renderizar Badges de Bootstrap dinámicamente
    public function color(): string
    {
        return match($this) {
            self::TSU => 'primary',
            self::INGENIERIA => 'success',
            self::MIXTO => 'info',
        };
    }

    // Devuelve los tramos académicos que puede atender cada modalidad
    public function tramosPermitidos(): array
    {
        return match($this) {
            self::TSU => ['TSU'],
            self::INGENIERIA => ['Ingeniería'],
            self::MIXTO => ['TSU', 'Ingeniería'],
        };
    }
}