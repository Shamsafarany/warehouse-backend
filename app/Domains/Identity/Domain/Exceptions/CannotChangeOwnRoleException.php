<?php

namespace App\Domains\Identity\Domain\Exceptions;

use App\Domains\Shared\Domain\Exceptions\BusinessRuleException;

class CannotChangeOwnRoleException extends BusinessRuleException
{
    public function __construct(string $message = 'لا يمكنك تغيير دورك الخاص.')
    {
        parent::__construct($message);
    }
}
