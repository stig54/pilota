<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
class ExpenseAllocation
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;
    #[ORM\ManyToOne, ORM\JoinColumn(nullable: false), Assert\NotNull]
    public ?Expense $expense = null;
    #[ORM\ManyToOne, ORM\JoinColumn(nullable: false), Assert\NotNull]
    public ?Lease $lease = null;
    #[ORM\Column(type: 'decimal', precision: 14, scale: 2), Assert\Positive]
    public string $amount = '0.00';
    #[ORM\ManyToOne]
    public ?ChargeSettlement $settlement = null;
}
