<?php

namespace App\Domains\Identity\Domain\Exceptions;

use App\Domains\Shared\Domain\Exceptions\BusinessRuleException;

class InvalidVerificationLinkException extends BusinessRuleException
{
    protected int $statusCode = 422;

    public function __construct(string $message = 'رابط التحقق غير صالح.')
    {
        parent::__construct($message);
    }
}
