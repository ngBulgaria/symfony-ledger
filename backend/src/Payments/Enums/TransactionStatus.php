<?php

declare(strict_types=1);

namespace App\Payments\Enums;

enum TransactionStatus: string
{
    case Pending = 'pending';
    case Calculated = 'calculated';
    case Failed = 'failed';
}
