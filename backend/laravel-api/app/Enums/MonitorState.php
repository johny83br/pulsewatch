<?php

namespace App\Enums;

enum MonitorState: string
{
    case UNKNOWN = 'UNKNOWN';
    case UP = 'UP';
    case DOWN = 'DOWN';
    case DEGRADED = 'DEGRADED';
}
