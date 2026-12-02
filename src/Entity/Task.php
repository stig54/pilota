<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity, ORM\Table(name: 'management_task')]
class Task
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;
    #[ORM\ManyToOne]
    public ?Property $property = null;
    #[ORM\ManyToOne]
    public ?Lease $lease = null;
    #[ORM\Column(length: 180), Assert\NotBlank]
    public string $title = '';
    #[ORM\Column(length: 30), Assert\Choice(choices: ['À faire', 'En cours', 'Terminé'])]
    public string $status = 'À faire';
    #[ORM\Column(type: 'date_immutable', nullable: true)]
    public ?\DateTimeImmutable $dueAt = null;
    #[ORM\Column(type: 'text', nullable: true)]
    public ?string $description = null;
    #[ORM\ManyToOne]
    public ?Expense $expense = null;
}
