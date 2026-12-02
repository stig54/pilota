<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
class DepositMovement
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;
    #[ORM\ManyToOne, ORM\JoinColumn(nullable: false), Assert\NotNull]
    public ?Lease $lease = null;
    #[ORM\Column(length: 20), Assert\Choice(choices: ['encaissement', 'restitution'])]
    public string $type = 'encaissement';
    #[ORM\Column(type: 'decimal', precision: 14, scale: 2), Assert\Positive]
    public string $amount = '0.00';
    #[ORM\Column(type: 'date_immutable'), Assert\NotNull]
    public ?\DateTimeImmutable $date = null;
    #[ORM\Column(type: 'text', nullable: true)]
    public ?string $notes = null;
}
