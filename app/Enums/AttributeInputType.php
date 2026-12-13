<?php

namespace App\Enums;

enum AttributeInputType: string
{
    case Text = 'text';
    case Number = 'number';
    case Select = 'select';
    case Boolean = 'boolean';
}
