<?php

namespace App\Exceptions;

use RuntimeException;

class PaymentDeclined extends RuntimeException
{
    public function __construct(
        public readonly int $invoiceId,
        public readonly string $gatewayCode,
    ) {
        parent::__construct("Payment for invoice {$invoiceId} was declined ({$gatewayCode})");
    }

    /**
     * Extra data attached to every report of this exception.
     *
     * @return array<string, mixed>
     */
    public function context(): array
    {
        return [
            'invoice_id' => $this->invoiceId,
            'gateway_code' => $this->gatewayCode,
        ];
    }
}
