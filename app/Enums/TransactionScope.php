<?php

namespace App\Enums;

enum TransactionScope: string
{
    case Personal = 'personal';
    case Family = 'family';
}
