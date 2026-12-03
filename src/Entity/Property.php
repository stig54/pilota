<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity, ORM\Table(name: 'rental_property')]
class Property
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;
    #[ORM\Column(length: 180), Assert\NotBlank]
    public string $name = '';
    #[ORM\Column(length: 30), Assert\Choice(choices: ['Maison', 'Appartement', 'Autre'])]
    public string $type = 'Appartement';
    #[ORM\Column(length: 255), Assert\NotBlank]
    public string $address = '';
    #[ORM\Column(length: 120), Assert\NotBlank]
    public string $city = '';
    #[ORM\Column(length: 20), Assert\NotBlank]
    public string $postalCode = '';
    #[ORM\Column(length: 2), Assert\Choice(choices: ['FR', 'PL'])]
    public string $country = 'FR';
    #[ORM\Column(length: 3), Assert\Choice(choices: ['EUR', 'PLN'])]
    public string $currency = 'EUR';
    #[ORM\Column(type: 'decimal', precision: 10, scale: 2, nullable: true), Assert\PositiveOrZero]
    public ?string $surface = null;
    #[ORM\Column(nullable: true), Assert\PositiveOrZero]
    public ?int $rooms = null;
    #[ORM\Column(type: 'date_immutable', nullable: true)]
    public ?\DateTimeImmutable $acquiredAt = null;
    #[ORM\Column(type: 'decimal', precision: 14, scale: 2, nullable: true), Assert\PositiveOrZero]
    public ?string $acquisitionPrice = null;
    #[ORM\Column(type: 'decimal', precision: 14, scale: 2, nullable: true), Assert\Range(min: 0, max: '999999999999.99')]
    public ?string $estimatedValue = null;
    #[ORM\Column(type: 'decimal', precision: 14, scale: 2, nullable: true), Assert\PositiveOrZero]
    public ?string $acquisitionFees = null;
    #[ORM\Column(type: 'decimal', precision: 14, scale: 2, nullable: true), Assert\PositiveOrZero]
    public ?string $annualPropertyTax = null;
    #[ORM\Column(length: 180, nullable: true)]
    public ?string $insurer = null;
    #[ORM\Column(length: 180, nullable: true)]
    public ?string $insuranceReference = null;
    #[ORM\Column(type: 'decimal', precision: 14, scale: 2, nullable: true), Assert\PositiveOrZero]
    public ?string $annualInsurance = null;
    #[ORM\Column(type: 'date_immutable', nullable: true)]
    public ?\DateTimeImmutable $insuranceExpiresAt = null;
    #[ORM\Column(type: 'text', nullable: true)]
    public ?string $notes = null;
    #[ORM\Column]
    public bool $archived = false;
    /** @var Collection<int, Lease> */
    #[ORM\OneToMany(targetEntity: Lease::class, mappedBy: 'property')]
    public Collection $leases;
    /** @var Collection<int, Document> */
    #[ORM\OneToMany(targetEntity: Document::class, mappedBy: 'property')]
    public Collection $documents;

    public function __construct()
    {
        $this->leases = new ArrayCollection();
        $this->documents = new ArrayCollection();
    }
    public function getGrossYield(): ?string
    {
        if ($this->acquisitionPrice === null || $this->acquisitionFees === null) { return null; }
        $cost = bcadd($this->acquisitionPrice, $this->acquisitionFees, 2);
        if (bccomp($cost, '0', 2) <= 0) { return null; }
        $today = new \DateTimeImmutable('today');
        foreach ($this->leases as $lease) {
            if ($lease->status === 'actif' && $lease->startsAt <= $today && (!$lease->endsAt || $lease->endsAt >= $today)) {
                return \App\Service\Money::round(bcdiv(bcmul($lease->rentForMonth($today->format('Y-m')), '1200', 8), $cost, 8));
            }
        }
        return null;
    }
    public function __toString(): string { return $this->name.' — '.$this->city.' ('.$this->currency.')'; }
}
