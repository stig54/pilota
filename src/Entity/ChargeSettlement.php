<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class ChargeSettlement
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;
    #[ORM\ManyToOne, ORM\JoinColumn(nullable: false)]
    public ?Lease $lease = null;
    #[ORM\Column(length: 7)]
    public string $fromMonth = '';
    #[ORM\Column(length: 7)]
    public string $toMonth = '';
    #[ORM\Column(type: 'decimal', precision: 14, scale: 2)]
    public string $expenses = '0.00';
    #[ORM\Column(type: 'decimal', precision: 14, scale: 2)]
    public string $paidProvisions = '0.00';
    #[ORM\Column(type: 'decimal', precision: 14, scale: 2)]
    public string $balance = '0.00';
    #[ORM\Column(type: 'json')]
    public array $snapshot = [];
    #[ORM\Column(type: 'datetime_immutable')]
    public \DateTimeImmutable $createdAt;
    public function __construct() { $this->createdAt = new \DateTimeImmutable(); }
    public function __toString(): string { return '#'.$this->id.' — '.$this->fromMonth.' / '.$this->toMonth; }
}
