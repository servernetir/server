<?php

namespace App\Services\Domain\Pricing;

/** A safe internal reason; never carries a supplier response or contact data. */
class DomainProcurementException extends \RuntimeException
{
    // Null means no verified free-name evidence. False and true describe the
    // price class of a validated, available name whose sale is blocked.
    public function __construct(
        public readonly string $reason,
        public readonly ?bool $availableIsPremium = null,
    ) {
        parent::__construct($reason);
    }
}
