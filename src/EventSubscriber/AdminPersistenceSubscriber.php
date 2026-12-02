<?php

namespace App\EventSubscriber;

use App\Entity\AuditEvent;
use App\Service\EntityGuard;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Event\{AfterEntityPersistedEvent, AfterEntityUpdatedEvent, BeforeEntityDeletedEvent, BeforeEntityPersistedEvent, BeforeEntityUpdatedEvent};
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

final class AdminPersistenceSubscriber implements EventSubscriberInterface
{
    public function __construct(private EntityManagerInterface $em, private EntityGuard $guard) {}
    public static function getSubscribedEvents(): array
    {
        return [
            BeforeEntityPersistedEvent::class => 'before', BeforeEntityUpdatedEvent::class => 'before',
            AfterEntityPersistedEvent::class => 'after', AfterEntityUpdatedEvent::class => 'after',
            BeforeEntityDeletedEvent::class => 'denyDelete',
        ];
    }
    public function before(BeforeEntityPersistedEvent|BeforeEntityUpdatedEvent $event): void
    {
        $this->em->beginTransaction();
        $entity = $event->getEntityInstance();
        $this->guard->validate($entity, $event instanceof BeforeEntityPersistedEvent);
        $this->em->persist(new AuditEvent('dossier.enregistrement', ['class' => $entity::class, 'id' => $entity->id]));
    }
    public function after(AfterEntityPersistedEvent|AfterEntityUpdatedEvent $event): void { $this->em->commit(); }
    public function denyDelete(): never { throw new \DomainException('La suppression est interdite pour préserver les historiques. Utilisez l’archivage.'); }
}
