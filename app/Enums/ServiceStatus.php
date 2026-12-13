<?php

namespace App\Enums;

enum ServiceStatus
{
    case Up;
    case Down;
    case HavingTrouble;
    case Maintenance;
    case Unknown;

    public function label(): string
    {
        return match ($this) {
            self::Up => __('Up'),
            self::Down => __('Down'),
            self::HavingTrouble => __('Having trouble'),
            self::Maintenance => __('Maintenance'),
            self::Unknown => __('Status unknown'),
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Up => 'check-circle',
            self::Down => 'x-circle',
            self::HavingTrouble => 'exclamation-triangle',
            self::Maintenance => 'moon',
            self::Unknown => 'question-mark-circle',
        };
    }
}
