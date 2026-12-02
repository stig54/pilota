<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
class Inspection
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;
    #[ORM\ManyToOne, ORM\JoinColumn(nullable: false), Assert\NotNull]
    public ?Lease $lease = null;
    #[ORM\ManyToOne(targetEntity: self::class)]
    public ?self $previousVersion = null;
    #[ORM\Column(length: 20), Assert\Choice(choices: ['entrée', 'sortie'])]
    public string $type = 'entrée';
    #[ORM\Column(type: 'date_immutable'), Assert\NotNull]
    public ?\DateTimeImmutable $date = null;
    #[ORM\Column(type: 'text'), Assert\NotBlank]
    public string $participants = '';
    #[ORM\Column(name: 'key_inventory', type: 'text', nullable: true)]
    public ?string $keys = null;
    #[ORM\Column(type: 'text', nullable: true)]
    public ?string $notes = null;
    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    public ?\DateTimeImmutable $finalizedAt = null;
    #[ORM\Column(type: 'json', nullable: true)]
    public ?array $snapshot = null;
    #[ORM\Column(type: 'blob', length: 16777215, nullable: true)]
    public mixed $pdf = null;
    public function __toString(): string { return 'État des lieux '.$this->type.' #'.$this->id.' — '.$this->lease; }
}
