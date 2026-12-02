<?php

namespace App\Command;

use App\Entity\{Expense, Inspection, InspectionRoom, Investor, Lease, Meter, MeterReading, Property, RentDue, Task, Tenant};
use App\Service\FinanceService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\{InputInterface, InputOption};
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(name: 'app:demo', description: 'Créer des données SYNTHÉTIQUES uniquement dans pilota_test')]
final class DemoCommand extends Command
{
    public function __construct(private EntityManagerInterface $em, private KernelInterface $kernel, private UserPasswordHasherInterface $hasher, private FinanceService $finance) { parent::__construct(); }
    protected function configure(): void
    {
        $this->addOption('performance', null, InputOption::VALUE_NONE, '100 biens et 1 000 échéances')
            ->addOption('resume', null, InputOption::VALUE_NONE, 'Compléter explicitement une recette synthétique interrompue, sans purge');
    }
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if ($this->kernel->getEnvironment() !== 'test' || $this->em->getConnection()->getDatabase() !== 'pilota_test') {
            throw new \DomainException('Les données de démonstration sont strictement réservées à pilota_test, environnement test.');
        }
        $io = new SymfonyStyle($input, $output);
        $resume = $input->getOption('resume');
        if ($this->em->getRepository(Investor::class)->count([]) > 0 && !$resume) {
            $io->error('La base de recette contient déjà un compte. Aucune donnée ajoutée ni purgée.');
            return Command::FAILURE;
        }
        $this->em->beginTransaction();
        if (!$resume) {
            $owner = new Investor();
            $owner->email = 'demo@example.invalid';
            $owner->name = 'Investisseur de démonstration';
            $owner->address = '1 avenue des Exemples';
            $owner->password = $this->hasher->hashPassword($owner, 'Pilota-Demo-Test-Only-2026');
            $this->em->persist($owner);
        } elseif (!$this->em->getRepository(Investor::class)->findOneBy(['email' => 'demo@example.invalid'])) {
            throw new \DomainException('La reprise est réservée à la recette synthétique identifiée.');
        }
        $first = new \DateTimeImmutable('first day of this month');
        $properties = [];
        for ($index = 0; !$resume && $index < ($input->getOption('performance') ? 100 : 2); ++$index) {
            $property = new Property();
            $property->name = ($index % 2 ? 'Maison Kraków ' : 'Appartement Paris ').($index + 1);
            $property->address = '1 rue de Démonstration';
            $property->city = $index % 2 ? 'Kraków' : 'Paris';
            $property->postalCode = $index % 2 ? '30-001' : '75001';
            $property->country = $index % 2 ? 'PL' : 'FR';
            $property->currency = $index % 2 ? 'PLN' : 'EUR';
            $property->acquisitionPrice = $index % 2 ? '700000.00' : '200000.00';
            $property->acquisitionFees = '15000.00';
            $property->insuranceExpiresAt = $first->modify('+20 days');
            $tenant = new Tenant();
            $tenant->firstName = 'Locataire';
            $tenant->lastName = 'Synthétique '.($index + 1);
            $lease = new Lease();
            $lease->property = $property;
            $lease->tenants->add($tenant);
            $lease->startsAt = $first->modify('-9 months');
            $lease->status = 'actif';
            $lease->currency = $property->currency;
            $lease->rent = $index % 2 ? '3500.00' : '800.00';
            $lease->charges = $index % 2 ? '300.00' : '100.00';
            $lease->deposit = $lease->rent;
            foreach ([$property, $tenant, $lease] as $entity) { $this->em->persist($entity); }
            $properties[] = $property;
        }
        if ($resume) { $properties = $this->em->getRepository(Property::class)->findBy([], ['id' => 'ASC']); }
        $this->em->flush();
        for ($index = 9; $index >= 0; --$index) { $this->finance->generate($first->modify('-'.$index.' months')->format('Y-m')); }
        foreach (array_slice($properties, 0, 2) as $index => $property) {
            $lease = $this->em->getRepository(Lease::class)->findOneBy(['property' => $property]);
            $due = $this->em->getRepository(RentDue::class)->findOneBy(['lease' => $lease, 'month' => $first->format('Y-m')]);
            if (bccomp($this->finance->paid($due), '0', 2) === 0) {
                $this->finance->pay($due, $index ? '1500.00' : $due->getTotal(), $first, 'Virement', 'Recette synthétique');
            }
            $meter = new Meter();
            $meter->property = $property;
            $meter->serial = 'DEMO-'.($index + 1);
            $meter->startsAt = $first->modify('-1 month');
            $meter->unitPrice = '3.250000';
            $this->em->persist($meter);
            foreach ([['date' => $first->modify('-1 month'), 'value' => '1250.500'], ['date' => $first, 'value' => '1282.750']] as $data) {
                $reading = new MeterReading();
                $reading->meter = $meter;
                $reading->readAt = $data['date'];
                $reading->value = $data['value'];
                $this->em->persist($reading);
            }
            $expense = new Expense();
            $expense->property = $property;
            $expense->label = 'Consommation eau';
            $expense->category = 'Eau froide';
            $expense->spentAt = $first;
            $expense->amount = '125.50';
            $expense->recoverable = true;
            $task = new Task();
            $task->property = $property;
            $task->title = 'Vérifier les joints de robinetterie';
            $task->dueAt = $first->modify('+10 days');
            $this->em->persist($expense);
            $this->em->persist($task);
            foreach (['entrée', 'sortie'] as $type) {
                $inspection = new Inspection();
                $inspection->lease = $lease;
                $inspection->type = $type;
                $inspection->date = $type === 'entrée' ? $first->modify('-9 months') : $first;
                $inspection->participants = 'Bailleur et locataire de démonstration';
                $room = new InspectionRoom();
                $room->inspection = $inspection;
                $room->name = 'Cuisine';
                $room->equipment = 'Évier, placards, plaque de cuisson';
                $room->condition = $type === 'entrée' ? 'Bon' : 'Usagé';
                $this->em->persist($inspection);
                $this->em->persist($room);
            }
        }
        $this->em->flush();
        $this->em->commit();
        $io->success('Recette synthétique créée : '.$this->em->getRepository(Property::class)->count([]).' biens, '.$this->em->getRepository(RentDue::class)->count([]).' échéances. Jamais dans pilota.');
        return Command::SUCCESS;
    }
}
