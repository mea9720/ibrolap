<?php

namespace App\Enums;

enum OfferStatus: string
{
    case Scheduled = 'scheduled';
    case Active = 'active';
    case Expired = 'expired';
    case Cancelled = 'cancelled';
}
