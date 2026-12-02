<?php

namespace App\Command;

use App\Service\FinanceService;
use Symfony\Component\Console\Attribute\{AsCommand, Argument};
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:generate-dues', description: 'Générer les échéances d’un mois, sans doublons')]
final class GenerateDuesCommand
{
    public function __construct(private FinanceService $finance) {}
    public function __invoke(SymfonyStyle $io, #[Argument(description: 'Mois AAAA-MM')] ?string $month = null): int
    {
        $count = $this->finance->generate($month ?? (new \DateTimeImmutable())->format('Y-m'));
        $io->success($count.' échéance(s) créée(s).');
        return 0;
    }
}
