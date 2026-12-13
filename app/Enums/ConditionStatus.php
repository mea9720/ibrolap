<?php

namespace App\Enums;

enum ConditionStatus: string
{
    case New = 'new';
    case Used = 'used';
    case Refurbished = 'refurbished';
}
