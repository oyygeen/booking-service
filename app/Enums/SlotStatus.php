<?php

namespace App\Enums;

enum SlotStatus: string
{
    case BOOKED = 'booked';
    case HOLD = 'hold';
    case AVAILABLE = 'available';
    case UNAVAILABLE = 'unavailable';
}
