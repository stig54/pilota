<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
class Meter
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;
    #[ORM\ManyToOne, ORM\JoinColumn(nullable: false), Assert\NotNull]
    public ?Property $property = null;
    #[ORM\Column(length: 120), Assert\NotBlank]
    public string $serial = '';
    #[ORM\Column(length: 30), Assert\Choice(choices: ['Électricité', 'Gaz', 'Eau froide'])]
    public string $energy = 'Eau froide';
    #[ORM\Column(length: 10), Assert\Choice(choices: ['kWh', 'm³'])]
    public string $unit = 'm³';
    #[ORM\Column(type: 'date_immutable'), Assert\NotNull]
    public ?\DateTimeImmutable $startsAt = null;
    #[ORM\Column(type: 'date_immutable', nullable: true)]
    public ?\DateTimeImmutable $endsAt = null;
    #[ORM\Column(type: 'decimal', precision: 14, scale: 6, nullable: true), Assert\PositiveOrZero]
    public ?string $unitPrice = null;
    #[ORM\Column(type: 'decimal', precision: 14, scale: 2, nullable: true), Assert\PositiveOrZero]
    public ?string $monthlyFixedCost = null;
    public function __toString(): string { return $this->energy.' '.$this->serial.' ('.$this->unit.') — '.$this->property; }
}
