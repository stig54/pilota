<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
class InspectionRoom
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;
    #[ORM\ManyToOne, ORM\JoinColumn(nullable: false), Assert\NotNull]
    public ?Inspection $inspection = null;
    #[ORM\Column(length: 120), Assert\NotBlank]
    public string $name = '';
    #[ORM\Column(name: 'room_condition', length: 30), Assert\Choice(choices: ['Neuf', 'Bon', 'Usagé', 'Dégradé'])]
    public string $condition = 'Bon';
    #[ORM\Column(type: 'text', nullable: true)]
    public ?string $equipment = null;
    #[ORM\Column(type: 'text', nullable: true)]
    public ?string $notes = null;
}
