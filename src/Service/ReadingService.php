<?php

namespace App\Service;

use App\Entity\MeterReading;
use Doctrine\ORM\EntityManagerInterface;

final class ReadingService
{
    public function __construct(private EntityManagerInterface $em) {}
    public function validate(MeterReading $reading): void
    {
        $meter = $reading->meter;
        if (!$meter || !$reading->readAt || !$meter->startsAt ||
            $reading->readAt < $meter->startsAt || ($meter->endsAt && $reading->readAt > $meter->endsAt)) {
            throw new \DomainException('Le relevé doit être daté pendant la période de service du compteur.');
        }
        $reading->value = Money::decimal($reading->value, 3);
        foreach ($this->em->getRepository(MeterReading::class)->findBy(['meter' => $meter]) as $other) {
            if ($other->id === $reading->id) { continue; }
            if ($other->readAt == $reading->readAt) {
                throw new \DomainException('Un relevé existe déjà à cette date.');
            }
            if (($other->readAt < $reading->readAt && bccomp($other->value, $reading->value, 3) > 0) ||
                ($other->readAt > $reading->readAt && bccomp($other->value, $reading->value, 3) < 0)) {
                throw new \DomainException('L’index est incohérent avec les relevés voisins. Un remplacement nécessite un nouveau compteur.');
            }
        }
    }
    public static function consumption(MeterReading $from, MeterReading $to): string
    {
        if ($from->meter !== $to->meter || !$from->readAt || !$to->readAt || $to->readAt <= $from->readAt || bccomp($to->value, $from->value, 3) < 0) {
            throw new \DomainException('Les deux relevés doivent être croissants sur le même compteur.');
        }
        return bcsub($to->value, $from->value, 3);
    }
}
