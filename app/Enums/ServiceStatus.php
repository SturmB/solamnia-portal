<?php

namespace App\Enums;

enum ServiceStatus
{
    case Up;

    public function label(): string
    {
        return match ($this) {
            self::Up => __('Up'),
        };
    }
}
