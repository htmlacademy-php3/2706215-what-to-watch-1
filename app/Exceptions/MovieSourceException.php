<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * Indicates that an external movie source reported an unsuccessful response.
 */
final class MovieSourceException extends RuntimeException
{
}
