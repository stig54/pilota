<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
class Tenant
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;
    #[ORM\Column(length: 120), Assert\NotBlank]
    public string $firstName = '';
    #[ORM\Column(length: 120), Assert\NotBlank]
    public string $lastName = '';
    #[ORM\Column(length: 180, nullable: true), Assert\Email]
    public ?string $email = null;
    #[ORM\Column(length: 50, nullable: true)]
    public ?string $phone = null;
    #[ORM\Column(type: 'text', nullable: true)]
    public ?string $address = null;
    #[ORM\Column(type: 'date_immutable', nullable: true), Assert\LessThanOrEqual('today')]
    public ?\DateTimeImmutable $birthDate = null;
    #[ORM\Column(length: 180, nullable: true)]
    public ?string $occupation = null;
    #[ORM\Column(length: 180, nullable: true)]
    public ?string $guarantorName = null;
    #[ORM\Column(type: 'text', nullable: true)]
    public ?string $guarantorContact = null;
    #[ORM\Column(type: 'text', nullable: true)]
    public ?string $emergencyContact = null;
    #[ORM\Column(type: 'text', nullable: true)]
    public ?string $notes = null;
    #[ORM\Column]
    public bool $archived = false;
    /** @var Collection<int, Lease> */
    #[ORM\ManyToMany(targetEntity: Lease::class, mappedBy: 'tenants')]
    public Collection $leases;
    /** @var Collection<int, Document> */
    #[ORM\OneToMany(targetEntity: Document::class, mappedBy: 'tenant')]
    public Collection $documents;

    public function __construct()
    {
        $this->leases = new ArrayCollection();
        $this->documents = new ArrayCollection();
    }
    public function __toString(): string { return trim($this->firstName.' '.$this->lastName); }
}
