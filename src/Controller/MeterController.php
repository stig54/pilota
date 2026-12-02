<?php

namespace App\Controller;

use App\Entity\{Meter, MeterReading};
use App\Service\{Money, ReadingService};
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{Request, Response};

final class MeterController extends AbstractController
{
    #[AdminRoute('/consommations', name: 'meter_consumption', options: ['methods' => ['GET']])]
    public function index(Request $request, EntityManagerInterface $em): Response
    {
        $month = $request->query->getString('month', (new \DateTimeImmutable())->format('Y-m'));
        $first = Money::month($month);
        $last = $first->modify('last day of this month');
        $rows = [];
        foreach ($em->getRepository(Meter::class)->findAll() as $meter) {
            $readings = $em->getRepository(MeterReading::class)->findBy(['meter' => $meter], ['readAt' => 'ASC']);
            $previous = null;
            foreach ($readings as $reading) {
                if ($previous && $reading->readAt >= $first && $reading->readAt <= $last) {
                    $consumption = ReadingService::consumption($previous, $reading);
                    $rows[] = ['meter' => $meter, 'from' => $previous, 'to' => $reading, 'consumption' => $consumption,
                        'cost' => $meter->unitPrice !== null ? Money::round(bcmul($consumption, $meter->unitPrice, 8)) : null];
                }
                $previous = $reading;
            }
        }
        return $this->render('meter/consumption.html.twig', ['rows' => $rows, 'month' => $month]);
    }
}
