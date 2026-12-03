<?php

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

#[ORM\Entity]
class Lease
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;
    #[ORM\ManyToOne(inversedBy: 'leases'), ORM\JoinColumn(nullable: false), Assert\NotNull]
    public ?Property $property = null;
    /** @var Collection<int, Tenant> */
    #[ORM\ManyToMany(targetEntity: Tenant::class, inversedBy: 'leases'), Assert\Count(min: 1)]
    public Collection $tenants;
    /** @var Collection<int, RentRevision> */
    #[ORM\OneToMany(targetEntity: RentRevision::class, mappedBy: 'lease')]
    public Collection $revisions;
    #[ORM\Column(length: 30), Assert\Choice(choices: ['Vide', 'Meublé', 'Autre'])]
    public string $type = 'Vide';
    #[ORM\Column(type: 'date_immutable'), Assert\NotNull]
    public ?\DateTimeImmutable $startsAt = null;
    #[ORM\Column(type: 'date_immutable', nullable: true)]
    public ?\DateTimeImmutable $endsAt = null;
    #[ORM\Column, Assert\Range(min: 1, max: 31)]
    public int $dueDay = 5;
    #[ORM\Column(type: 'decimal', precision: 14, scale: 2), Assert\Positive]
    public string $rent = '0.00';
    #[ORM\Column(type: 'decimal', precision: 14, scale: 2), Assert\PositiveOrZero]
    public string $charges = '0.00';
    #[ORM\Column(length: 20), Assert\Choice(choices: ['provisions', 'forfait'])]
    public string $chargeMode = 'provisions';
    #[ORM\Column(type: 'decimal', precision: 14, scale: 2), Assert\PositiveOrZero]
    public string $deposit = '0.00';
    #[ORM\Column(length: 3), Assert\Choice(choices: ['EUR', 'PLN'])]
    public string $currency = 'EUR';
    #[ORM\Column(length: 20), Assert\Choice(choices: ['brouillon', 'actif', 'terminé'])]
    public string $status = 'brouillon';
    #[ORM\Column(type: 'text', nullable: true)]
    public ?string $notes = null;

    public function __construct()
    {
        $this->tenants = new ArrayCollection();
        $this->revisions = new ArrayCollection();
    }
    public function rentForMonth(string $month): string
    {
        \App\Service\Money::month($month);
        $latest = '';
        $rent = $this->rent;
        foreach ($this->revisions as $revision) {
            if ($revision->month <= $month && $revision->month > $latest) {
                $latest = $revision->month;
                $rent = $revision->rent;
            }
        }
        return $rent;
    }
    public function getTenantNames(): string { return implode(', ', $this->tenants->map(static fn (Tenant $tenant) => (string) $tenant)->toArray()); }
    public function __toString(): string { return 'Bail #'.($this->id ?? 'nouveau').' — '.($this->property?->name ?? ''); }
    #[Assert\Callback]
    public function validate(ExecutionContextInterface $context): void
    {
        if ($this->endsAt && $this->startsAt && $this->endsAt < $this->startsAt) {
            $context->buildViolation('La fin doit être postérieure au début.')->atPath('endsAt')->addViolation();
        }
        if ($this->property && $this->currency !== $this->property->currency) {
            $context->buildViolation('La devise doit correspondre à celle du bien.')->atPath('currency')->addViolation();
        }
    }
}
