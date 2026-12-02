<?php

namespace App\Service;

final class Money
{
    public static function decimal(string $value, int $scale = 2): string
    {
        if (!preg_match('/^\d{1,12}(?:\.\d{1,'.$scale.'})?$/D', $value)) {
            throw new \DomainException('Valeur décimale invalide : maximum '.$scale.' décimales, montant non négatif.');
        }
        return bcadd($value, '0', $scale);
    }

    public static function round(string $value): string
    {
        return bccomp($value, '0', 8) >= 0
            ? bcadd($value, '0.005', 2)
            : bcsub($value, '0.005', 2);
    }

    public static function prorate(string $amount, int $days, int $monthDays): string
    {
        if ($days < 1 || $days > $monthDays || $monthDays < 28 || $monthDays > 31) {
            throw new \DomainException('Période de prorata invalide.');
        }
        return self::round(bcdiv(bcmul(self::decimal($amount), (string) $days, 8), (string) $monthDays, 8));
    }

    public static function month(string $month): \DateTimeImmutable
    {
        if (!preg_match('/^[1-9]\d{3}-(0[1-9]|1[0-2])$/D', $month)) {
            throw new \DomainException('Le mois doit être au format AAAA-MM.');
        }
        return new \DateTimeImmutable($month.'-01');
    }
}
