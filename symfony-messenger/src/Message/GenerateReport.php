<?php

namespace App\Message;

final readonly class GenerateReport
{
    public function __construct(
        public int $reportId,
        public int $seconds = 2,
        // How many attempts fail on purpose, to watch the retries.
        public int $failures = 0,
    )
    {
    }
}
