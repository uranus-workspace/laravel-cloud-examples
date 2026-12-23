<?php

namespace App\Entity;

use App\Repository\ReportRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ReportRepository::class)]
#[ORM\Table(name: 'reports')]
class Report
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 20)]
    private string $status = 'queued';

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $requestedAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $finishedAt = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $handledBy = null;

    #[ORM\Column]
    private int $attempts = 0;

    public function __construct()
    {
        $this->requestedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getAttempts(): int
    {
        return $this->attempts;
    }

    public function markStarted(): void
    {
        ++$this->attempts;
        $this->status = 'running';
    }

    public function markDone(string $handledBy): void
    {
        $this->status = 'done';
        $this->handledBy = $handledBy;
        $this->finishedAt = new \DateTimeImmutable();
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status,
            'attempts' => $this->attempts,
            'requested_at' => $this->requestedAt->format(\DATE_ATOM),
            'finished_at' => $this->finishedAt?->format(\DATE_ATOM),
            'seconds_in_queue' => $this->finishedAt
                ? $this->finishedAt->getTimestamp() - $this->requestedAt->getTimestamp()
                : null,
            'handled_by' => $this->handledBy,
        ];
    }
}
