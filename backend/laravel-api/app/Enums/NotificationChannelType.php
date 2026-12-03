<?php

namespace App\Enums;

enum NotificationChannelType: string
{
    case EMAIL = 'EMAIL';
    case TELEGRAM = 'TELEGRAM';
    case DISCORD = 'DISCORD';
    case WEBHOOK = 'WEBHOOK';
}
