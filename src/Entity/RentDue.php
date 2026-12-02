<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity, ORM\UniqueConstraint(name: 'lease_month_unique', columns: ['lease_id', 'month'])]
class RentDue
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;
    #[ORM\ManyToOne, ORM\JoinColumn(nullable: false)]
    public ?Lease $lease = null;
    #[ORM\Column(length: 7)]
    public string $month = '';
    #[ORM\Column(type: 'date_immutable')]
    public ?\DateTimeImmutable $dueAt = null;
    #[ORM\Column(type: 'decimal', precision: 14, scale: 2)]
    public string $rent = '0.00';
    #[ORM\Column(type: 'decimal', precision: 14, scale: 2)]
    public string $charges = '0.00';
    #[ORM\Column(length: 3)]
    public string $currency = 'EUR';
    public function getTotal(): string { return bcadd($this->rent, $this->charges, 2); }
    public function __toString(): string { return $this->month.' — '.$this->lease.' — '.$this->getTotal().' '.$this->currency; }
}
