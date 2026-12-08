<?php

namespace App\Domains\Inventory\Domain\Exceptions;

use App\Domains\Shared\Domain\Exceptions\BusinessRuleException;

class InsufficientStockException extends BusinessRuleException
{
    public function __construct(string $message = 'لا يمكن إخراج كمية أكبر من المخزون المتاح.')
    {
        parent::__construct($message);
    }
}
