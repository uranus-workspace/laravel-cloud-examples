<?php

namespace App\Message;

final readonly class GenerateReport
{
    public function __construct(public int $reportId, public int $seconds = 2)
    {
    }
}
