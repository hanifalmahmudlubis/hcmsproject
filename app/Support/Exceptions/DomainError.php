<?php

declare(strict_types=1);

namespace App\Support\Exceptions;

use RuntimeException;

/**
 * Error domain dengan kode string stabil (mis. LEAVE_BALANCE_INSUFFICIENT).
 * Di-render menjadi format error API standar oleh bootstrap/app.php.
 */
class DomainError extends RuntimeException
{
    /**
     * @param  array<string, mixed>  $details
     */
    public function __construct(
        public readonly string $errorCode,
        string $message,
        public readonly int $status = 422,
        public readonly array $details = [],
    ) {
        parent::__construct($message);
    }

    public static function notImplemented(string $feature = ''): self
    {
        return new self(
            'NOT_IMPLEMENTED',
            __('Fitur :feature masih dalam pengembangan.', ['feature' => $feature]),
            501,
        );
    }

    public static function conflict(string $code, string $message, array $details = []): self
    {
        return new self($code, $message, 409, $details);
    }
}
