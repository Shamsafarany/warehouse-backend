<?php

namespace App\Domains\Catalog\Domain\Exceptions;

use App\Domains\Shared\Domain\Exceptions\BusinessRuleException;

class ProductHasOrdersException extends BusinessRuleException
{
    public function __construct(string $message = 'لا يمكن حذف المنتج لأنه مرتبط بطلبات موجودة مسبقاً.')
    {
        parent::__construct($message);
    }
}
