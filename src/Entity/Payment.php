<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
class Payment
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;
    #[ORM\ManyToOne, ORM\JoinColumn(nullable: false), Assert\NotNull]
    public ?RentDue $due = null;
    #[ORM\Column(type: 'decimal', precision: 14, scale: 2), Assert\Positive]
    public string $amount = '0.00';
    #[ORM\Column(type: 'date_immutable'), Assert\NotNull]
    public ?\DateTimeImmutable $paidAt = null;
    #[ORM\Column(length: 30), Assert\Choice(choices: ['Virement', 'Espèces', 'Chèque', 'Autre'])]
    public string $method = 'Virement';
    #[ORM\Column(length: 180, nullable: true)]
    public ?string $reference = null;
    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    public ?\DateTimeImmutable $cancelledAt = null;
    #[ORM\Column(type: 'text', nullable: true)]
    public ?string $cancellationReason = null;
    public function __toString(): string { return $this->amount.' '.($this->due?->currency ?? '').' — '.$this->due; }
}
