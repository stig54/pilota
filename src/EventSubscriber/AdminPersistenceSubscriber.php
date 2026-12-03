<?php

namespace App\EventSubscriber;

use App\Entity\AuditEvent;
use App\Service\EntityGuard;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Event\{AfterEntityDeletedEvent, AfterEntityPersistedEvent, AfterEntityUpdatedEvent, BeforeEntityDeletedEvent, BeforeEntityPersistedEvent, BeforeEntityUpdatedEvent};
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

final class AdminPersistenceSubscriber implements EventSubscriberInterface
{
    public function __construct(private EntityManagerInterface $em, private EntityGuard $guard) {}
    public static function getSubscribedEvents(): array
    {
        return [
            BeforeEntityPersistedEvent::class => 'before', BeforeEntityUpdatedEvent::class => 'before',
            AfterEntityPersistedEvent::class => 'after', AfterEntityUpdatedEvent::class => 'after',
            BeforeEntityDeletedEvent::class => 'beforeDelete', AfterEntityDeletedEvent::class => 'after',
        ];
    }
    public function before(BeforeEntityPersistedEvent|BeforeEntityUpdatedEvent $event): void
    {
        $this->em->beginTransaction();
        $entity = $event->getEntityInstance();
        $this->guard->validate($entity, $event instanceof BeforeEntityPersistedEvent);
        $this->em->persist(new AuditEvent('dossier.enregistrement', ['class' => $entity::class, 'id' => $entity->id]));
    }
    public function after(AfterEntityPersistedEvent|AfterEntityUpdatedEvent|AfterEntityDeletedEvent $event): void { $this->em->commit(); }
    public function beforeDelete(BeforeEntityDeletedEvent $event): void
    {
        $this->em->beginTransaction();
        $entity = $event->getEntityInstance();
        $this->guard->validateDeletion($entity);
        $this->em->persist(new AuditEvent('dossier.suppression', [
            'class' => $entity::class, 'id' => $entity->id, 'lease' => $entity->lease->id, 'type' => $entity->type, 'amount' => $entity->amount,
        ]));
    }
}
