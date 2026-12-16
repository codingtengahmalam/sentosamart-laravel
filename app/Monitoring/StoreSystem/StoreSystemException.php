<?php

namespace App\Monitoring\StoreSystem;

use RuntimeException;
use Throwable;

/**
 * The Store System answered with an error, could not be reached, or sent data that breaks the
 * contract. The message is Indonesian, because a failed Pull shows it to the Admin as is.
 */
class StoreSystemException extends RuntimeException
{
    public function __construct(string $message, public readonly ?int $status = null, ?Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
    }

    /**
     * A payload that doesn't follow the contract.
     */
    public static function breaksContract(string $what): self
    {
        return new self("Data {$what} tidak sesuai kontrak");
    }
}
