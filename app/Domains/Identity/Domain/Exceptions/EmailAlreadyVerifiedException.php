<?php

namespace App\Domains\Identity\Domain\Exceptions;

use App\Domains\Shared\Domain\Exceptions\BusinessRuleException;

class EmailAlreadyVerifiedException extends BusinessRuleException
{
    protected int $statusCode = 400;

    public function __construct(string $message = 'البريد الإلكتروني مفعل مسبقاً')
    {
        parent::__construct($message);
    }
}
