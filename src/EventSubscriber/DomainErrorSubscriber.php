<?php

namespace App\EventSubscriber;

use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Twig\Environment;

final class DomainErrorSubscriber implements EventSubscriberInterface
{
    public function __construct(private EntityManagerInterface $em, private Environment $twig, private LoggerInterface $logger) {}
    public static function getSubscribedEvents(): array { return [KernelEvents::EXCEPTION => ['onException', 20]]; }
    public function onException(ExceptionEvent $event): void
    {
        $error = $event->getThrowable();
        if (!$error instanceof \DomainException) { return; }
        if ($this->em->getConnection()->isTransactionActive()) { $this->em->getConnection()->rollBack(); }
        $this->logger->notice('Opération de gestion refusée', ['reason' => $error->getMessage()]);
        $event->setResponse(new Response($this->twig->render('error/domain.html.twig', ['message' => $error->getMessage()]), 422));
    }
}
