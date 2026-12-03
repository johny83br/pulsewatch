<?php

namespace App\Enums;

enum MonitorCheckStatus: string
{
    case PENDING = 'PENDING';
    case COMPLETED = 'COMPLETED';
    case EXPIRED = 'EXPIRED';
}
