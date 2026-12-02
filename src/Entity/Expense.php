<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
class Expense
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;
    #[ORM\ManyToOne, ORM\JoinColumn(nullable: false), Assert\NotNull]
    public ?Property $property = null;
    #[ORM\Column(length: 180), Assert\NotBlank]
    public string $label = '';
    #[ORM\Column(length: 40), Assert\Choice(choices: ['Électricité', 'Gaz', 'Eau froide', 'Taxe foncière', 'Assurance', 'Travaux', 'Copropriété', 'Autre'])]
    public string $category = 'Autre';
    #[ORM\Column(type: 'date_immutable'), Assert\NotNull]
    public ?\DateTimeImmutable $spentAt = null;
    #[ORM\Column(type: 'decimal', precision: 14, scale: 2), Assert\Positive]
    public string $amount = '0.00';
    #[ORM\Column]
    public bool $recoverable = false;
    #[ORM\Column(type: 'text', nullable: true)]
    public ?string $notes = null;
    public function __toString(): string { return $this->label.' — '.$this->amount.' '.($this->property?->currency ?? ''); }
}
