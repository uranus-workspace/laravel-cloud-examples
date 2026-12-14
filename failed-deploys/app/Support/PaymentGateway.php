<?php

namespace App\Support;

class PaymentGateway
{
    public function __construct(private string $key) {}

    public function isConfigured(): bool
    {
        return $this->key !== '';
    }
}
