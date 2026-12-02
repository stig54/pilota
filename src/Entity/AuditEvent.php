<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class AuditEvent
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;
    #[ORM\Column(length: 100)]
    public string $action;
    #[ORM\Column(type: 'json')]
    public array $details;
    #[ORM\Column(type: 'datetime_immutable')]
    public \DateTimeImmutable $createdAt;
    public function __construct(string $action, array $details)
    {
        $this->action = $action;
        $this->details = $details;
        $this->createdAt = new \DateTimeImmutable();
    }
}
