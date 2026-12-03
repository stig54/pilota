<?php

namespace App\Service;

use App\Entity\{DepositMovement, Expense, ExpenseAllocation, Inspection, InspectionRoom, Investor, Lease, Meter, MeterReading, Property, RentDue, RentRevision, Tenant};
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

final class EntityGuard
{
    public function __construct(private EntityManagerInterface $em, private ReadingService $readings) {}

    public function validate(object $entity, bool $new): void
    {
        $original = $new ? [] : $this->em->getUnitOfWork()->getOriginalEntityData($entity);
        $moneyFields = [
            Property::class => ['acquisitionPrice', 'acquisitionFees', 'annualPropertyTax', 'annualInsurance', 'surface'],
            Lease::class => ['rent', 'charges', 'deposit'], Expense::class => ['amount'],
            DepositMovement::class => ['amount'], ExpenseAllocation::class => ['amount'], RentRevision::class => ['rent'],
        ];
        foreach ($moneyFields[$entity::class] ?? [] as $field) {
            if ($entity->$field !== null) { $entity->$field = Money::decimal($entity->$field); }
        }
        if ($entity instanceof Investor && $new && $this->em->getRepository(Investor::class)->count([]) > 0) {
            throw new \DomainException('Cette version est réservée à un investisseur unique.');
        }
        if ($entity instanceof Property) {
            if (!$new) { $this->em->lock($entity, LockMode::PESSIMISTIC_WRITE); }
            if (!$new && ($original['currency'] ?? $entity->currency) !== $entity->currency &&
                ($this->em->getRepository(Lease::class)->count(['property' => $entity]) > 0 || $this->em->getRepository(Expense::class)->count(['property' => $entity]) > 0)) {
                throw new \DomainException('La devise du bien est figée dès la création d’un bail ou d’une dépense.');
            }
            if ($entity->archived && $this->em->getRepository(Lease::class)->count(['property' => $entity, 'status' => 'actif']) > 0) {
                throw new \DomainException('Terminez les baux actifs avant d’archiver ce bien.');
            }
        }
        if ($entity instanceof Tenant && $entity->archived) {
            $active = $this->em->createQuery('SELECT COUNT(l.id) FROM App\Entity\Lease l JOIN l.tenants t WHERE t = :tenant AND l.status = :status')
                ->setParameters(['tenant' => $entity, 'status' => 'actif'])->getSingleScalarResult();
            if ($active > 0) { throw new \DomainException('Ce locataire est associé à un bail actif.'); }
        }
        if ($entity instanceof Lease) {
            if (!$entity->property || !$entity->startsAt) { throw new \DomainException('Bien et date de début obligatoires.'); }
            $this->em->lock($entity->property, LockMode::PESSIMISTIC_WRITE);
            if ($entity->property->archived || $entity->currency !== $entity->property->currency) {
                throw new \DomainException('Le bien doit être non archivé et la devise cohérente.');
            }
            foreach ($entity->tenants as $tenant) {
                if ($tenant->archived) { throw new \DomainException('Un locataire archivé ne peut être ajouté au bail.'); }
            }
            if (!$new && $this->em->getRepository(RentDue::class)->count(['lease' => $entity]) > 0) {
                foreach (['property', 'startsAt', 'rent', 'charges', 'chargeMode', 'currency', 'dueDay', 'deposit'] as $field) {
                    if (($original[$field] ?? null) != $entity->$field) {
                        throw new \DomainException('Le bail a des échéances : conditions financières et dates figées. Utilisez une révision future du loyer.');
                    }
                    if (($original['endsAt'] ?? null) != $entity->endsAt) {
                        if (!$entity->endsAt) { throw new \DomainException('La date de fin d’un bail avec échéances ne peut être supprimée.'); }
                        foreach ($this->em->getRepository(RentDue::class)->findBy(['lease' => $entity]) as $due) {
                            $endMonth = $entity->endsAt->format('Y-m');
                            if ($due->month > $endMonth || ($due->month === $endMonth && $entity->endsAt->format('d') !== $entity->endsAt->format('t'))) {
                                throw new \DomainException('Cette fin modifierait une échéance déjà générée. Choisissez une date future non générée, ou le dernier jour du dernier mois généré.');
                            }
                        }
                    }
                }
                if ($entity->status === 'terminé' && (!$entity->endsAt || $entity->endsAt > new \DateTimeImmutable('today'))) {
                    throw new \DomainException('Un bail terminé doit avoir une date de fin passée ou aujourd’hui. Pour une fin future, conservez le statut actif.');
                }
            }
            if ($entity->status !== 'brouillon') {
                $others = $this->em->getRepository(Lease::class)->findBy(['property' => $entity->property]);
                foreach ($others as $other) {
                    if ($other->id === $entity->id || $other->status === 'brouillon') { continue; }
                    if ((!$entity->endsAt || $other->startsAt <= $entity->endsAt) && (!$other->endsAt || $entity->startsAt <= $other->endsAt)) {
                        throw new \DomainException('Ce bien possède déjà un bail couvrant cette période.');
                    }
                }
            }
        }
        if ($entity instanceof RentRevision) {
            Money::month($entity->month);
            $this->em->lock($entity->lease, LockMode::PESSIMISTIC_WRITE);
            $generatedFuture = $this->em->createQuery('SELECT COUNT(d.id) FROM App\Entity\RentDue d WHERE d.lease = :lease AND d.month >= :month')
                ->setParameters(['lease' => $entity->lease, 'month' => $entity->month])->getSingleScalarResult();
            if (!$new || $entity->month <= (new \DateTimeImmutable())->format('Y-m') || $generatedFuture > 0) {
                throw new \DomainException('Une révision est une nouvelle écriture pour un mois futur sans échéance générée.');
            }
        }
        if ($entity instanceof Meter) {
            if ($entity->unitPrice !== null) { $entity->unitPrice = Money::decimal($entity->unitPrice, 6); }
            if ($entity->monthlyFixedCost !== null) { $entity->monthlyFixedCost = Money::decimal($entity->monthlyFixedCost); }
            if ($entity->endsAt && $entity->startsAt && $entity->endsAt < $entity->startsAt) {
                throw new \DomainException('La fin de service doit suivre le début.');
            }
            if (($entity->energy === 'Eau froide' && $entity->unit !== 'm³') || ($entity->energy === 'Électricité' && $entity->unit !== 'kWh')) {
                throw new \DomainException('L’eau froide est relevée en m³ et l’électricité en kWh.');
            }
            if (!$new && $this->em->getRepository(MeterReading::class)->count(['meter' => $entity]) > 0) {
                foreach (['property', 'unit', 'energy', 'startsAt'] as $field) {
                    if (($original[$field] ?? null) != $entity->$field) { throw new \DomainException('Compteur avec relevés : identité et unité figées.'); }
                }
                foreach ($this->em->getRepository(MeterReading::class)->findBy(['meter' => $entity]) as $reading) {
                    if ($entity->endsAt && $reading->readAt > $entity->endsAt) { throw new \DomainException('Un relevé existe après la date de retrait proposée.'); }
                }
            }
        }
        if ($entity instanceof MeterReading) {
            $this->em->lock($entity->meter, LockMode::PESSIMISTIC_WRITE);
            if (!$new && ($original['meter'] ?? null) !== $entity->meter) {
                throw new \DomainException('Le compteur d’un relevé existant ne peut être modifié.');
            }
            $this->readings->validate($entity);
        }
        if ($entity instanceof Expense) {
            $this->em->lock($entity->property, LockMode::PESSIMISTIC_WRITE);
            if (!$new && $this->em->getRepository(ExpenseAllocation::class)->count(['expense' => $entity]) > 0) {
                throw new \DomainException('Une dépense affectée est figée. Créez une écriture distincte pour une correction.');
            }
        }
        if ($entity instanceof ExpenseAllocation) {
            $this->em->lock($entity->lease, LockMode::PESSIMISTIC_WRITE);
            $this->em->lock($entity->expense, LockMode::PESSIMISTIC_WRITE);
            if (!$new || !$entity->expense->recoverable || $entity->expense->property !== $entity->lease->property || $entity->lease->chargeMode !== 'provisions') {
                throw new \DomainException('Affectation nouvelle uniquement, pour une dépense récupérable du bien et un bail à provisions.');
            }
            $sum = $entity->amount;
            foreach ($this->em->getRepository(ExpenseAllocation::class)->findBy(['expense' => $entity->expense]) as $other) {
                $sum = bcadd($sum, $other->amount, 2);
            }
            if (bccomp($sum, $entity->expense->amount, 2) > 0) { throw new \DomainException('Les affectations dépassent le montant de la dépense.'); }
        }
        if ($entity instanceof DepositMovement) {
            $this->assertDepositBalance($entity->lease, $entity, true);
            $previousLease = $original['lease'] ?? null;
            if ($previousLease instanceof Lease && $previousLease !== $entity->lease) {
                $this->assertDepositBalance($previousLease, $entity, false);
            }
        }
        if ($entity instanceof Inspection && !$new && ($original['finalizedAt'] ?? null)) {
            throw new \DomainException('État des lieux finalisé : créez une nouvelle version pour corriger.');
        }
        if ($entity instanceof InspectionRoom) {
            if (!$new && ($original['inspection'] ?? null) !== $entity->inspection) {
                throw new \DomainException('L’état des lieux d’une pièce existante ne peut être changé.');
            }
            $this->em->lock($entity->inspection, LockMode::PESSIMISTIC_WRITE);
            $this->em->refresh($entity->inspection);
            if ($entity->inspection->finalizedAt) {
                throw new \DomainException('Les pièces d’un état des lieux finalisé sont immuables.');
            }
        }
    }

    public function validateDeletion(object $entity): void
    {
        if (!$entity instanceof DepositMovement) {
            throw new \DomainException('La suppression est interdite pour préserver les historiques. Utilisez l’archivage.');
        }
        $this->assertDepositBalance($entity->lease, $entity, false);
    }

    // The movement is read from the database with its previous values, so it is skipped by id and re-applied from memory when counted.
    private function assertDepositBalance(Lease $lease, DepositMovement $movement, bool $counted): void
    {
        $this->em->lock($lease, LockMode::PESSIMISTIC_WRITE);
        $balance = '0.00';
        foreach ($this->em->getRepository(DepositMovement::class)->findBy(['lease' => $lease]) as $other) {
            if ($other->id !== $movement->id) { $balance = self::applyMovement($balance, $other); }
        }
        if ($counted) { $balance = self::applyMovement($balance, $movement); }
        if (bccomp($balance, '0', 2) < 0 || bccomp($balance, $lease->deposit, 2) > 0) {
            throw new \DomainException('Le solde du dépôt doit rester entre zéro et le dépôt prévu au bail.');
        }
    }

    private static function applyMovement(string $balance, DepositMovement $movement): string
    {
        return $movement->type === 'encaissement' ? bcadd($balance, $movement->amount, 2) : bcsub($balance, $movement->amount, 2);
    }
}
