<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;
use Illuminate\Contracts\Support\Htmlable;

enum AppointmentStatus: string implements HasLabel
{
    case PENDING        = 'pending';
    case FINISHED       = 'finished';
    case CANCELED       = 'canceled';
    case RESCHEDULED    = 'rescheduled'; 

    public function getLabel(): string | Htmlable | null
    {
        return ucfirst($this->value);
    }
}
