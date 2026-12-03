<?php

namespace App\Service;

use App\Entity\{Expense, Lease, Property, RentDue, Task};
use Doctrine\ORM\EntityManagerInterface;

final class DashboardService
{
    public function __construct(private EntityManagerInterface $em, private FinanceService $finance) {}
    public function summary(): array
    {
        $month = (new \DateTimeImmutable())->format('Y-m');
        $today = new \DateTimeImmutable('today');
        $currencies = [];
        foreach (['EUR', 'PLN'] as $currency) {
            $currencies[$currency] = ['due' => '0.00', 'paid' => '0.00', 'arrears' => '0.00', 'expenses' => '0.00'];
        }
        $dues = $this->em->getRepository(RentDue::class)->findBy([], ['dueAt' => 'DESC']);
        foreach ($dues as $due) {
            if ($due->month === $month) {
                $currencies[$due->currency]['due'] = bcadd($currencies[$due->currency]['due'], $due->getTotal(), 2);
                $currencies[$due->currency]['paid'] = bcadd($currencies[$due->currency]['paid'], $this->finance->paid($due), 2);
            }
            if ($due->dueAt < $today) {
                $currencies[$due->currency]['arrears'] = bcadd($currencies[$due->currency]['arrears'], $this->finance->balance($due), 2);
            }
        }
        foreach ($this->em->getRepository(Expense::class)->findAll() as $expense) {
            if ($expense->spentAt->format('Y-m') === $month) {
                $currency = $expense->property->currency;
                $currencies[$currency]['expenses'] = bcadd($currencies[$currency]['expenses'], $expense->amount, 2);
            }
        }
        $properties = $this->em->getRepository(Property::class)->findBy(['archived' => false]);
        $occupied = [];
        $reminders = [];
        foreach ($this->em->getRepository(Lease::class)->findBy(['status' => 'actif']) as $lease) {
            if ($lease->startsAt <= $today && (!$lease->endsAt || $lease->endsAt >= $today) && !$lease->property->archived) {
                $occupied[$lease->property->id] = true;
            }
            if ($lease->endsAt && $lease->endsAt >= $today && $lease->endsAt <= $today->modify('+60 days')) {
                $reminders[] = ['label' => 'Fin de bail', 'date' => $lease->endsAt, 'property' => $lease->property];
            }
        }
        foreach ($properties as $property) {
            if ($property->insuranceExpiresAt && $property->insuranceExpiresAt <= $today->modify('+60 days')) {
                $reminders[] = ['label' => 'Assurance à renouveler', 'date' => $property->insuranceExpiresAt, 'property' => $property];
            }
        }
        return [
            'currencies' => $currencies, 'propertyCount' => count($properties), 'occupiedCount' => count($occupied),
            'portfolio' => $this->portfolio(),
            'recentDues' => array_slice($dues, 0, 10), 'tasks' => $this->em->getRepository(Task::class)->findBy(['status' => ['À faire', 'En cours']], ['dueAt' => 'ASC'], 10),
            'reminders' => array_slice($reminders, 0, 8), 'reminderCount' => count($reminders), 'month' => $month,
        ];
    }

    private function portfolio(): array
    {
        $locations = $this->em->createQueryBuilder()
            ->select('p.country', 'p.city', 'p.currency', 'COUNT(p.id) AS propertyCount')
            ->addSelect('SUM(p.acquisitionPrice) AS acquisitionPrice', 'SUM(p.estimatedValue) AS estimatedValue')
            ->addSelect('COUNT(p.id) - COUNT(p.estimatedValue) AS missingEstimates')
            ->from(Property::class, 'p')
            ->where('p.archived = :archived')
            ->setParameter('archived', false)
            ->groupBy('p.country', 'p.city', 'p.currency')
            ->orderBy('p.country', 'ASC')
            ->addOrderBy('p.city', 'ASC')
            ->addOrderBy('p.currency', 'ASC')
            ->getQuery()->getArrayResult();

        $totals = [];
        foreach ($locations as $location) {
            $currency = $location['currency'];
            $totals[$currency] ??= ['propertyCount' => 0, 'acquisitionPrice' => null, 'estimatedValue' => null, 'missingEstimates' => 0];
            $totals[$currency]['propertyCount'] += $location['propertyCount'];
            $totals[$currency]['missingEstimates'] += $location['missingEstimates'];
            foreach (['acquisitionPrice', 'estimatedValue'] as $amount) {
                if ($location[$amount] !== null) {
                    $totals[$currency][$amount] = bcadd($totals[$currency][$amount] ?? '0', $location[$amount], 2);
                }
            }
        }
        ksort($totals);

        return ['totals' => $totals, 'locations' => $locations];
    }
}
