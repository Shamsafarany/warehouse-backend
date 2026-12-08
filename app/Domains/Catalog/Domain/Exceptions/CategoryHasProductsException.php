<?php

namespace App\Domains\Catalog\Domain\Exceptions;

use App\Domains\Shared\Domain\Exceptions\BusinessRuleException;

class CategoryHasProductsException extends BusinessRuleException
{
    public function __construct(string $message = 'لا يمكن حذف التصنيف لوجود منتجات مرتبطة به.')
    {
        parent::__construct($message);
    }
}
