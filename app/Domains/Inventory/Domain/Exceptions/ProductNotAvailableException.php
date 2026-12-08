<?php

namespace App\Domains\Inventory\Domain\Exceptions;

use App\Domains\Shared\Domain\Exceptions\BusinessRuleException;

class ProductNotAvailableException extends BusinessRuleException
{
    public function __construct(string $message = 'المنتج غير متوفر أو غير فعال.')
    {
        parent::__construct($message);
    }
}
