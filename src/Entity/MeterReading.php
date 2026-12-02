<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity, ORM\UniqueConstraint(name: 'meter_date_unique', columns: ['meter_id', 'read_at'])]
class MeterReading
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;
    #[ORM\ManyToOne, ORM\JoinColumn(nullable: false), Assert\NotNull]
    public ?Meter $meter = null;
    #[ORM\Column(type: 'date_immutable'), Assert\NotNull]
    public ?\DateTimeImmutable $readAt = null;
    #[ORM\Column(type: 'decimal', precision: 16, scale: 3), Assert\PositiveOrZero]
    public string $value = '0.000';
    #[ORM\Column(type: 'text', nullable: true)]
    public ?string $notes = null;
    public function __toString(): string { return $this->value.' '.($this->meter?->unit ?? '').' — '.$this->readAt?->format('d/m/Y'); }
}
