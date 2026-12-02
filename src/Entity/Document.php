<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
class Document
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;
    #[ORM\Column(length: 180), Assert\NotBlank]
    public string $name = '';
    #[ORM\Column(length: 40)]
    public string $category = 'Justificatif';
    #[ORM\ManyToOne(inversedBy: 'documents')]
    public ?Property $property = null;
    #[ORM\ManyToOne(inversedBy: 'documents')]
    public ?Tenant $tenant = null;
    #[ORM\ManyToOne]
    public ?Lease $lease = null;
    #[ORM\ManyToOne]
    public ?Inspection $inspection = null;
    #[ORM\ManyToOne]
    public ?Expense $expense = null;
    #[ORM\Column(length: 80)]
    public string $storageName = '';
    #[ORM\Column(length: 100)]
    public string $mimeType = '';
    #[ORM\Column]
    public int $size = 0;
    #[ORM\Column(type: 'datetime_immutable')]
    public \DateTimeImmutable $uploadedAt;
    public function __construct() { $this->uploadedAt = new \DateTimeImmutable(); }
    public function __toString(): string { return $this->name; }
}
