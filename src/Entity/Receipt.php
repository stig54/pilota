<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Receipt
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;
    #[ORM\ManyToOne, ORM\JoinColumn(nullable: false)]
    public ?RentDue $due = null;
    #[ORM\Column(length: 80, unique: true)]
    public string $number = '';
    #[ORM\Column(length: 30)]
    public string $type = 'quittance';
    #[ORM\Column(type: 'json')]
    public array $snapshot = [];
    #[ORM\Column(type: 'datetime_immutable')]
    public \DateTimeImmutable $issuedAt;
    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    public ?\DateTimeImmutable $cancelledAt = null;
    #[ORM\Column(type: 'blob', length: 16777215)]
    public mixed $pdf = '';
    public function __construct() { $this->issuedAt = new \DateTimeImmutable(); }
    public function __toString(): string { return $this->number; }
}
