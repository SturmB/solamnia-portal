<?php

namespace App\Enums;

enum DepartureReason: string
{
    case Leaving = 'leaving';
    case Removal = 'removal';
}
