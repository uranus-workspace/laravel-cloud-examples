<?php

namespace App\MessageHandler;

use App\Message\GenerateReport;
use App\Repository\ReportRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final readonly class GenerateReportHandler
{
    public function __construct(
        private ReportRepository $reports,
        private EntityManagerInterface $em,
    ) {
    }

    public function __invoke(GenerateReport $message): void
    {
        $report = $this->reports->find($message->reportId);
        if (null === $report) {
            return;
        }

        $report->markStarted();
        $this->em->flush();

        if ($report->getAttempts() <= $message->failures) {
            throw new \RuntimeException(sprintf('Attempt %d failed on purpose.', $report->getAttempts()));
        }

        // Stands in for the slow part: building a PDF, calling an API.
        sleep($message->seconds);

        $report->markDone(gethostname() ?: 'unknown');
        $this->em->flush();
    }
}
