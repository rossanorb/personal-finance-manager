<?php

declare(strict_types=1);

namespace App\Domain\Category\Model;

enum CategoryTypeEnum: string
{
    case INCOME = 'INCOME';
    case EXPENSE = 'EXPENSE';
}
