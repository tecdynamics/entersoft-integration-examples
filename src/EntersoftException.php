<?php

declare(strict_types=1);

namespace TecDynamics\Entersoft;

use RuntimeException;
use Throwable;

/**
 * Domain exception for Entersoft client failures.
 *
 * The integer code is used to distinguish transient (retryable) from terminal
 * (do-not-retry) failures so callers and queue workers can react correctly.
 */
final class EntersoftException extends RuntimeException
{
    /** Network-level failure (DNS, TCP, TLS, timeout). Safe to retry. */
    public const ERR_TRANSPORT = 1;

    /** HTTP/SOAP fault from Entersoft itself. NOT safe to retry by default. */
    public const ERR_REMOTE = 2;

    /** Authentication rejected. Operator must rotate credentials. Do not retry. */
    public const ERR_AUTH = 3;

    /** Rate limit / throttling. Safe to retry after backoff. */
    public const ERR_THROTTLED = 4;

    /** Local validation failed before the request was sent. Do not retry. */
    public const ERR_VALIDATION = 5;

    /** Response could not be parsed. Investigate; do not blind-retry. */
    public const ERR_PARSE = 6;

    public function __construct(
        string $message,
        int $code = self::ERR_REMOTE,
        ?Throwable $previous = null,
        public readonly array $context = []
    ) {
        parent::__construct($message, $code, $previous);
    }

    public function isRetryable(): bool
    {
        return in_array($this->code, [self::ERR_TRANSPORT, self::ERR_THROTTLED], true);
    }
}
