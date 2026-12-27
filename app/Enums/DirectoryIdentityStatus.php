<?php

namespace App\Enums;

enum DirectoryIdentityStatus
{
    case Verified;
    case Absent;
    case NeedsReview;
}
