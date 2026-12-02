<?php

namespace App\Command;

use App\Entity\Investor;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(name: 'app:create-investor', description: 'Créer le compte privé de l’investisseur')]
final class CreateInvestorCommand extends Command
{
    public function __construct(private EntityManagerInterface $em, private UserPasswordHasherInterface $hasher) { parent::__construct(); }
    protected function configure(): void
    {
        $this->addOption('generated-credentials', null, InputOption::VALUE_NONE, 'Générer un mot de passe unique dans var/private/investor-access')
            ->addOption('email', null, InputOption::VALUE_REQUIRED)
            ->addOption('name', null, InputOption::VALUE_REQUIRED);
    }
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        if ($this->em->getRepository(Investor::class)->count([]) > 0) {
            $io->error('Un compte existe déjà. La première version est mono-investisseur.');
            return Command::FAILURE;
        }
        $investor = new Investor();
        if ($input->getOption('generated-credentials')) {
            $email = $input->getOption('email');
            $name = $input->getOption('name');
            if (!is_string($email) || !filter_var($email, FILTER_VALIDATE_EMAIL) || !is_string($name) || trim($name) === '') {
                $io->error('Email et nom valides obligatoires.');
                return Command::FAILURE;
            }
            $investor->email = strtolower(trim($email));
            $investor->name = trim($name);
            $password = bin2hex(random_bytes(20));
            $investor->password = $this->hasher->hashPassword($investor, $password);
            $directory = dirname(__DIR__, 2).'/var/private';
            if (!is_dir($directory) && !mkdir($directory, 0700, true)) { throw new \RuntimeException('Impossible de créer le stockage privé.'); }
            $old = umask(0077);
            $file = fopen($directory.'/investor-access', 'x');
            if (!$file) { throw new \RuntimeException('Fichier d’accès déjà présent ou non inscriptible. Aucun écrasement.'); }
            fwrite($file, "Email : ".$investor->email."\nMot de passe : ".$password."\nÀ changer après la première connexion.\n");
            fclose($file);
            umask($old);
            $this->em->persist($investor);
            $this->em->flush();
            $io->success('Compte créé. Accès conservé dans var/private/investor-access, hors Git ; mot de passe non affiché.');
            return Command::SUCCESS;
        }
        $investor->email = $io->ask('Email', null, static function ($value): string {
            if (!is_string($value) || !filter_var($value, FILTER_VALIDATE_EMAIL)) { throw new \RuntimeException('Email invalide.'); }
            return strtolower(trim($value));
        });
        $investor->name = $io->ask('Nom ou raison sociale', null, static function ($value): string {
            if (!is_string($value) || trim($value) === '') { throw new \RuntimeException('Nom obligatoire.'); }
            return trim($value);
        });
        $investor->address = $io->ask('Adresse du bailleur', '');
        $password = $io->askHidden('Mot de passe (12 caractères minimum)', static function ($value): string {
            if (!is_string($value) || mb_strlen($value) < 12) { throw new \RuntimeException('12 caractères minimum.'); }
            return $value;
        });
        $investor->password = $this->hasher->hashPassword($investor, $password);
        $this->em->persist($investor);
        $this->em->flush();
        $io->success('Compte créé. Aucun mot de passe par défaut.');
        return Command::SUCCESS;
    }
}
