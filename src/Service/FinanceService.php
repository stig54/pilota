<?php

namespace App\Service;

use App\Entity\{AuditEvent, ChargeSettlement, ExpenseAllocation, Investor, Lease, Payment, Receipt, RentDue, RentRevision};
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

final class FinanceService
{
    public function __construct(private EntityManagerInterface $em, private PdfService $pdf) {}

    public function paid(RentDue $due): string
    {
        $sum = '0.00';
        foreach ($this->em->getRepository(Payment::class)->findBy(['due' => $due, 'cancelledAt' => null]) as $payment) {
            $sum = bcadd($sum, $payment->amount, 2);
        }
        return $sum;
    }

    public function balance(RentDue $due): string { return bcsub($due->getTotal(), $this->paid($due), 2); }

    public function generate(string $month): int
    {
        $first = Money::month($month);
        $last = $first->modify('last day of this month');
        return $this->em->wrapInTransaction(function () use ($month, $first, $last): int {
            $count = 0;
            $leases = $this->em->createQuery('SELECT l FROM App\Entity\Lease l WHERE l.status != :draft AND l.startsAt <= :last AND (l.endsAt IS NULL OR l.endsAt >= :first)')
                ->setParameters(['draft' => 'brouillon', 'last' => $last, 'first' => $first])->getResult();
            foreach ($leases as $lease) {
                $this->em->lock($lease, LockMode::PESSIMISTIC_WRITE);
                if ($this->em->getRepository(RentDue::class)->findOneBy(['lease' => $lease, 'month' => $month])) {
                    continue;
                }
                $start = max($first, $lease->startsAt);
                $end = $lease->endsAt ? min($last, $lease->endsAt) : $last;
                $days = (int) $start->diff($end)->days + 1;
                $revision = $this->em->createQuery('SELECT r FROM App\Entity\RentRevision r WHERE r.lease = :lease AND r.month <= :month ORDER BY r.month DESC')
                    ->setParameters(['lease' => $lease, 'month' => $month])->setMaxResults(1)->getOneOrNullResult();
                $due = new RentDue();
                $due->lease = $lease;
                $due->month = $month;
                $due->currency = $lease->currency;
                $due->dueAt = max($start, $first->setDate((int) $first->format('Y'), (int) $first->format('m'), min($lease->dueDay, (int) $last->format('d'))));
                $due->rent = Money::prorate($revision?->rent ?? $lease->rent, $days, (int) $last->format('d'));
                $due->charges = Money::prorate($lease->charges, $days, (int) $last->format('d'));
                $this->em->persist($due);
                ++$count;
            }
            $this->em->persist(new AuditEvent('échéances.génération', ['month' => $month, 'created' => $count]));
            return $count;
        });
    }

    public function pay(RentDue $due, string $amount, \DateTimeImmutable $date, string $method, ?string $reference): Payment
    {
        $amount = Money::decimal($amount);
        if (bccomp($amount, '0', 2) <= 0 || !in_array($method, ['Virement', 'Espèces', 'Chèque', 'Autre'], true)) {
            throw new \DomainException('Le paiement doit être positif avec un moyen de paiement valide.');
        }
        return $this->em->wrapInTransaction(function () use ($due, $amount, $date, $method, $reference): Payment {
            $this->em->lock($due->lease, LockMode::PESSIMISTIC_WRITE);
            $this->em->lock($due, LockMode::PESSIMISTIC_WRITE);
            if (bccomp($amount, $this->balance($due), 2) > 0) {
                throw new \DomainException('Le paiement dépasse le solde. Les avances ne sont pas affectées à une échéance soldée.');
            }
            $payment = new Payment();
            $payment->due = $due;
            $payment->amount = $amount;
            $payment->paidAt = $date;
            $payment->method = $method;
            $payment->reference = $reference;
            $this->em->persist($payment);
            $this->em->persist(new AuditEvent('paiement.enregistrement', ['due' => $due->id, 'amount' => $amount, 'currency' => $due->currency]));
            return $payment;
        });
    }

    public function cancel(Payment $payment, string $reason): void
    {
        if (trim($reason) === '') {
            throw new \DomainException('Un motif est obligatoire pour annuler un paiement.');
        }
        $this->em->wrapInTransaction(function () use ($payment, $reason): void {
            $this->em->lock($payment->due->lease, LockMode::PESSIMISTIC_WRITE);
            $this->em->lock($payment->due, LockMode::PESSIMISTIC_WRITE);
            $this->em->refresh($payment);
            if ($payment->cancelledAt) {
                throw new \DomainException('Ce paiement est déjà annulé.');
            }
            $settlements = $this->em->getRepository(ChargeSettlement::class)->findBy(['lease' => $payment->due->lease]);
            foreach ($settlements as $settlement) {
                if ($payment->due->month >= $settlement->fromMonth && $payment->due->month <= $settlement->toMonth) {
                    throw new \DomainException('Paiement inclus dans une régularisation finalisée : correction comptable nécessaire, annulation directe interdite.');
                }
            }
            $payment->cancelledAt = new \DateTimeImmutable();
            $payment->cancellationReason = trim($reason);
            foreach ($this->em->getRepository(Receipt::class)->findBy(['due' => $payment->due, 'cancelledAt' => null]) as $receipt) {
                $receipt->cancelledAt = $payment->cancelledAt;
            }
            $this->em->persist(new AuditEvent('paiement.annulation', ['payment' => $payment->id, 'reason' => $reason]));
        });
    }

    public function receipt(RentDue $due): Receipt
    {
        return $this->em->wrapInTransaction(function () use ($due): Receipt {
            $this->em->lock($due, LockMode::PESSIMISTIC_WRITE);
            $paid = $this->paid($due);
            if (bccomp($due->getTotal(), '0', 2) <= 0 || bccomp($paid, '0', 2) <= 0) {
                throw new \DomainException('Aucun paiement positif : aucun document de paiement ne peut être émis.');
            }
            $type = bccomp($this->balance($due), '0', 2) === 0 ? 'quittance' : 'reçu partiel';
            foreach ($this->em->getRepository(Receipt::class)->findBy(['due' => $due, 'type' => $type, 'cancelledAt' => null]) as $existing) {
                if ($existing->snapshot['paid'] === $paid) {
                    return $existing;
                }
            }
            $owner = $this->em->getRepository(Investor::class)->findOneBy([]);
            if (!$owner || trim($owner->address) === '') {
                throw new \DomainException('Complétez le nom et l’adresse du bailleur dans votre profil avant émission.');
            }
            $receipt = new Receipt();
            $receipt->due = $due;
            $receipt->type = $type;
            $receipt->number = strtoupper($type === 'quittance' ? 'Q' : 'R').'-'.str_replace('-', '', $due->month).'-'.bin2hex(random_bytes(8));
            $receipt->snapshot = [
                'number' => $receipt->number, 'type' => $type, 'month' => $due->month,
                'owner' => $owner->name, 'ownerAddress' => $owner->address,
                'tenants' => array_map(static fn ($tenant) => (string) $tenant, $due->lease->tenants->toArray()),
                'property' => (string) $due->lease->property, 'address' => $due->lease->property->address,
                'postalCode' => $due->lease->property->postalCode, 'city' => $due->lease->property->city,
                'country' => $due->lease->property->country, 'rent' => $due->rent, 'charges' => $due->charges,
                'total' => $due->getTotal(), 'paid' => $paid, 'balance' => $this->balance($due),
                'currency' => $due->currency, 'issued' => $receipt->issuedAt->format('d/m/Y H:i'),
            ];
            $receipt->pdf = $this->pdf->render('pdf/receipt.html.twig', ['data' => $receipt->snapshot]);
            $this->em->persist($receipt);
            $this->em->persist(new AuditEvent('document.émission', ['number' => $receipt->number, 'due' => $due->id]));
            return $receipt;
        });
    }

    public function settle(Lease $lease, string $from, string $to): ChargeSettlement
    {
        Money::month($from);
        Money::month($to);
        if ($from > $to || $lease->chargeMode !== 'provisions') {
            throw new \DomainException('Période incohérente ou bail au forfait : régularisation impossible.');
        }
        return $this->em->wrapInTransaction(function () use ($lease, $from, $to): ChargeSettlement {
            $this->em->lock($lease, LockMode::PESSIMISTIC_WRITE);
            if ($from < $lease->startsAt->format('Y-m') || ($lease->endsAt && $to > $lease->endsAt->format('Y-m')) ||
                $to > (new \DateTimeImmutable())->format('Y-m')) {
                throw new \DomainException('La régularisation doit couvrir une période du bail, sans mois futur.');
            }
            $periodDues = $this->em->createQuery('SELECT d FROM App\Entity\RentDue d WHERE d.lease = :lease AND d.month >= :from AND d.month <= :to')
                ->setParameters(['lease' => $lease, 'from' => $from, 'to' => $to])->getResult();
            $interval = Money::month($from)->diff(Money::month($to));
            if (count($periodDues) !== $interval->y * 12 + $interval->m + 1) {
                throw new \DomainException('Générez toutes les échéances de la période avant de régulariser.');
            }
            foreach ($periodDues as $due) {
                if (bccomp($this->balance($due), '0', 2) !== 0) {
                    throw new \DomainException('Soldez les loyers et provisions de toute la période avant régularisation pour éviter un double paiement.');
                }
            }
            foreach ($this->em->getRepository(ChargeSettlement::class)->findBy(['lease' => $lease]) as $existing) {
                if ($existing->fromMonth <= $to && $existing->toMonth >= $from) {
                    throw new \DomainException('Cette période chevauche une régularisation déjà finalisée.');
                }
            }
            $result = new ChargeSettlement();
            $result->lease = $lease;
            $result->fromMonth = $from;
            $result->toMonth = $to;
            $lines = [];
            foreach ($this->em->getRepository(ExpenseAllocation::class)->findBy(['lease' => $lease, 'settlement' => null]) as $allocation) {
                $month = $allocation->expense->spentAt->format('Y-m');
                if ($month < $from || $month > $to) { continue; }
                $this->em->lock($allocation, LockMode::PESSIMISTIC_WRITE);
                $allocation->settlement = $result;
                $result->expenses = bcadd($result->expenses, $allocation->amount, 2);
                $lines[] = ['expense' => $allocation->expense->id, 'label' => $allocation->expense->label, 'amount' => $allocation->amount];
            }
            if ($lines === []) {
                throw new \DomainException('Aucune charge récupérable affectée à ce bail pour cette période.');
            }
            foreach ($periodDues as $due) {
                $paidCharges = max('0.00', bcsub($this->paid($due), $due->rent, 2));
                $result->paidProvisions = bcadd($result->paidProvisions, min($paidCharges, $due->charges), 2);
            }
            $result->balance = bcsub($result->expenses, $result->paidProvisions, 2);
            $result->snapshot = ['lines' => $lines, 'currency' => $lease->currency, 'allocationRule' => 'Paiements affectés au loyer avant les provisions'];
            $this->em->persist($result);
            $this->em->persist(new AuditEvent('charges.régularisation', ['lease' => $lease->id, 'from' => $from, 'to' => $to, 'balance' => $result->balance]));
            return $result;
        });
    }
}
