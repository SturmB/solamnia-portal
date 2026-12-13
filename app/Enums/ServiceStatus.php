<?php

namespace App\Enums;

enum ServiceStatus
{
    case Up;
    case Unknown;

    public function label(): string
    {
        return match ($this) {
            self::Up => __('Up'),
            self::Unknown => __('Status unknown'),
        };
    }
}
