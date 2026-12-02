<?php

namespace App\Tests;

use App\Controller\FinanceController;
use App\Entity\{Expense, ExpenseAllocation, Investor, Lease, Meter, MeterReading, Property, RentDue, Tenant};
use App\Service\{EntityGuard, FinanceService, Money, ReadingService};
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class FinanceTest extends KernelTestCase
{
    private EntityManagerInterface $em;
    private FinanceService $finance;
    private Lease $lease;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->em = self::getContainer()->get(EntityManagerInterface::class);
        $database = $this->em->getConnection()->getDatabase();
        if ($database !== 'pilota_test') { throw new \RuntimeException('Les tests exigent la base isolée pilota_test.'); }
        $this->em->beginTransaction();
        $this->finance = self::getContainer()->get(FinanceService::class);
        $property = new Property();
        $property->name = 'Appartement synthétique';
        $property->address = '1 rue Exemple';
        $property->city = 'Paris';
        $property->postalCode = '75001';
        $tenant = new Tenant();
        $tenant->firstName = 'Locataire';
        $tenant->lastName = 'Test';
        $owner = new Investor();
        $owner->name = 'Bailleur test';
        $owner->email = 'test-'.bin2hex(random_bytes(6)).'@example.invalid';
        $owner->address = 'Adresse synthétique';
        $this->lease = new Lease();
        $this->lease->property = $property;
        $this->lease->tenants->add($tenant);
        $this->lease->startsAt = new \DateTimeImmutable('2026-01-01');
        $this->lease->status = 'actif';
        $this->lease->rent = '800.00';
        $this->lease->charges = '100.00';
        foreach ([$property, $tenant, $owner, $this->lease] as $entity) { $this->em->persist($entity); }
        $this->em->flush();
    }
    protected function tearDown(): void
    {
        while ($this->em->getConnection()->isTransactionActive()) { $this->em->getConnection()->rollBack(); }
        parent::tearDown();
    }
    public function testPartialPaymentReceiptAndIdempotentQuittance(): void
    {
        self::assertSame(1, $this->finance->generate('2026-12'));
        self::assertSame(0, $this->finance->generate('2026-12'));
        $due = $this->em->getRepository(RentDue::class)->findOneBy(['lease' => $this->lease, 'month' => '2026-12']);
        self::assertSame('900.00', $due->getTotal());
        $payment = $this->finance->pay($due, '400.00', new \DateTimeImmutable('2026-12-02'), 'Virement', null);
        self::assertSame('500.00', $this->finance->balance($due));
        self::assertSame('reçu partiel', $this->finance->receipt($due)->type);
        $this->finance->pay($due, '500.00', new \DateTimeImmutable('2026-12-03'), 'Virement', null);
        self::assertSame('0.00', $this->finance->balance($due));
        $receipt = $this->finance->receipt($due);
        self::assertSame('quittance', $receipt->type);
        self::assertSame($receipt->id, $this->finance->receipt($due)->id);
        $pdf = is_resource($receipt->pdf) ? stream_get_contents($receipt->pdf) : $receipt->pdf;
        self::assertStringStartsWith('%PDF-', $pdf);
        $this->lease->property->address = 'Adresse modifiée';
        self::assertSame('1 rue Exemple', $receipt->snapshot['address']);
        $this->finance->cancel($payment, 'Erreur de saisie');
        self::assertNotNull($receipt->cancelledAt);
        self::assertSame('400.00', $this->finance->balance($due));
    }
    public function testProrataAndDueDateInLeapFebruary(): void
    {
        $this->lease->startsAt = new \DateTimeImmutable('2028-02-15');
        $this->lease->dueDay = 31;
        $this->em->flush();
        $this->finance->generate('2028-02');
        $due = $this->em->getRepository(RentDue::class)->findOneBy(['lease' => $this->lease]);
        self::assertSame('413.79', $due->rent);
        self::assertSame('51.72', $due->charges);
        self::assertSame('2028-02-29', $due->dueAt->format('Y-m-d'));
    }
    public function testOverpaymentIsRejected(): void
    {
        $this->finance->generate('2026-12');
        $due = $this->em->getRepository(RentDue::class)->findOneBy(['lease' => $this->lease]);
        $this->expectException(\DomainException::class);
        $this->finance->pay($due, '900.01', new \DateTimeImmutable(), 'Virement', null);
    }
    public function testReadingDifferenceAndRetroactiveValidation(): void
    {
        $meter = new Meter();
        $meter->property = $this->lease->property;
        $meter->serial = 'TEST-WATER';
        $meter->startsAt = new \DateTimeImmutable('2026-01-01');
        $first = new MeterReading();
        $first->meter = $meter;
        $first->readAt = new \DateTimeImmutable('2026-11-01');
        $first->value = '1250.500';
        $last = new MeterReading();
        $last->meter = $meter;
        $last->readAt = new \DateTimeImmutable('2026-12-01');
        $last->value = '1282.750';
        foreach ([$meter, $first, $last] as $entity) { $this->em->persist($entity); }
        $this->em->flush();
        self::assertSame('32.250', ReadingService::consumption($first, $last));
        $middle = new MeterReading();
        $middle->meter = $meter;
        $middle->readAt = new \DateTimeImmutable('2026-11-15');
        $middle->value = '1300.000';
        $this->expectException(\DomainException::class);
        self::getContainer()->get(ReadingService::class)->validate($middle);
    }
    public function testChargeSettlementUsesPaidProvisionsAndRejectsOverlap(): void
    {
        $this->finance->generate('2026-12');
        $due = $this->em->getRepository(RentDue::class)->findOneBy(['lease' => $this->lease]);
        $this->finance->pay($due, '900.00', new \DateTimeImmutable('2026-12-01'), 'Virement', null);
        $expense = new Expense();
        $expense->property = $this->lease->property;
        $expense->label = 'Eau';
        $expense->spentAt = new \DateTimeImmutable('2026-12-01');
        $expense->amount = '125.50';
        $expense->recoverable = true;
        $allocation = new ExpenseAllocation();
        $allocation->expense = $expense;
        $allocation->lease = $this->lease;
        $allocation->amount = '125.50';
        $this->em->persist($expense);
        $this->em->persist($allocation);
        $this->em->flush();
        $result = $this->finance->settle($this->lease, '2026-12', '2026-12');
        self::assertSame('100.00', $result->paidProvisions);
        self::assertSame('25.50', $result->balance);
        self::assertSame($result, $allocation->settlement);
        $this->expectException(\DomainException::class);
        $this->finance->settle($this->lease, '2026-12', '2026-12');
    }
    public function testMixedCurrencyLeaseRejected(): void
    {
        $this->lease->currency = 'PLN';
        $this->expectException(\DomainException::class);
        self::getContainer()->get(EntityGuard::class)->validate($this->lease, false);
    }
    public function testSettlementRejectsUnpaidProvisions(): void
    {
        $this->finance->generate('2026-12');
        $due = $this->em->getRepository(RentDue::class)->findOneBy(['lease' => $this->lease]);
        $this->finance->pay($due, '800.00', new \DateTimeImmutable('2026-12-01'), 'Virement', null);
        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('Soldez les loyers et provisions');
        $this->finance->settle($this->lease, '2026-12', '2026-12');
    }
    public function testExactMoneyAndSafeCsv(): void
    {
        self::assertSame('0.30', bcadd(Money::decimal('0.10'), Money::decimal('0.20'), 2));
        self::assertSame("' =1+1", FinanceController::csvCell(' =1+1'));
        self::assertSame('900.00', FinanceController::csvCell('900.00'));
    }
    public function testInspectionFinalizationAndVersioning(): void
    {
        $inspection = new \App\Entity\Inspection();
        $inspection->lease = $this->lease;
        $inspection->date = new \DateTimeImmutable('2026-12-01');
        $inspection->participants = 'Participants synthétiques';
        $room = new \App\Entity\InspectionRoom();
        $room->inspection = $inspection;
        $room->name = 'Cuisine';
        $room->notes = 'Évier en bon état';
        $this->em->persist($inspection);
        $this->em->persist($room);
        $this->em->flush();
        $service = self::getContainer()->get(\App\Service\InspectionService::class);
        $service->finalize($inspection);
        self::assertNotNull($inspection->finalizedAt);
        self::assertSame('Cuisine', $inspection->snapshot['rooms'][0]['name']);
        $pdf = is_resource($inspection->pdf) ? stream_get_contents($inspection->pdf) : $inspection->pdf;
        self::assertStringStartsWith('%PDF-', $pdf);
        $copy = $service->copy($inspection);
        self::assertNotSame($inspection->id, $copy->id);
        self::assertSame($inspection, $copy->previousVersion);
        self::assertNull($copy->finalizedAt);
        $this->expectException(\DomainException::class);
        self::getContainer()->get(EntityGuard::class)->validate($room, false);
    }
}
