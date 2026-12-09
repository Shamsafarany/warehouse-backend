<?php

namespace App\Domains\Identity\Domain\Exceptions;

use App\Domains\Shared\Domain\Exceptions\BusinessRuleException;

class InvalidCredentialsException extends BusinessRuleException
{
    protected int $statusCode = 401;

    public function __construct(string $message = 'بيانات الدخول غير صحيحة.')
    {
        parent::__construct($message);
    }
}
