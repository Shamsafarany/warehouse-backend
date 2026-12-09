<?php

namespace App\Domains\Identity\Domain\Exceptions;

use App\Domains\Shared\Domain\Exceptions\BusinessRuleException;

class InvalidPasswordResetTokenException extends BusinessRuleException
{
    protected int $statusCode = 400;

    public function __construct(string $message = 'رمز استعادة كلمة المرور غير صالح أو منتهي الصلاحية.')
    {
        parent::__construct($message);
    }
}
