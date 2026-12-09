<?php

namespace App\Domains\Identity\Domain\Exceptions;

use App\Domains\Shared\Domain\Exceptions\BusinessRuleException;

class CannotDeleteOwnAccountException extends BusinessRuleException
{
    public function __construct(string $message = 'لا يمكنك حذف حسابك الخاص من لوحة الإدارة.')
    {
        parent::__construct($message);
    }
}
