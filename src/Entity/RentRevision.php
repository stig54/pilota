<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity, ORM\UniqueConstraint(name: 'lease_revision_month', columns: ['lease_id', 'month'])]
class RentRevision
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;
    #[ORM\ManyToOne(inversedBy: 'revisions'), ORM\JoinColumn(nullable: false), Assert\NotNull]
    public ?Lease $lease = null;
    #[ORM\Column(length: 7), Assert\Regex('/^\d{4}-(0[1-9]|1[0-2])$/')]
    public string $month = '';
    #[ORM\Column(type: 'decimal', precision: 14, scale: 2), Assert\Positive]
    public string $rent = '0.00';
    #[ORM\Column(type: 'text'), Assert\NotBlank]
    public string $reason = '';
}
