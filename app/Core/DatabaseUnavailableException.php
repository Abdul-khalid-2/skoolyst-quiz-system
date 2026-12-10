<?php
declare(strict_types=1);

namespace Skoolyst\Core;

use RuntimeException;
use Throwable;

/**
 * Thrown when the database server could not be reached at all (connection refused/limited), as
 * opposed to a bad query. ErrorHandler turns it into a 503 + Retry-After instead of a 500.
 */
final class DatabaseUnavailableException extends RuntimeException {
    public function __construct(string $message, ?Throwable $previous = null) {
        parent::__construct($message, 0, $previous);
    }
}
