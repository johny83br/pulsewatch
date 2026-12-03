<?php

namespace App\Enums;

enum OutboxMessageStatus: string
{
    case PENDING = 'PENDING';
    case PUBLISHED = 'PUBLISHED';
    case FAILED = 'FAILED';
}
