<?php

namespace App\Domains\Shared\Domain\Exceptions;

use Exception;

/**
 * Base class for every "expected" business error (insufficient stock, empty cart, ...).
 *
 * Each subclass sets its own default message (Arabic) and HTTP status code.
 * bootstrap/app.php has ONE renderer for this class, so no exception needs
 * its own render() method and no controller needs a try/catch.
 */
abstract class BusinessRuleException extends Exception
{
    /** HTTP status code returned to the client. */
    protected int $statusCode = 422;

    public function statusCode(): int
    {
        return $this->statusCode;
    }
}
