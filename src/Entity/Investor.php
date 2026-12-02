<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
class Investor implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\Column(length: 180, unique: true), Assert\NotBlank, Assert\Email]
    public string $email = '';

    #[ORM\Column]
    public string $password = '';

    #[ORM\Column(length: 180), Assert\NotBlank]
    public string $name = '';

    #[ORM\Column(type: 'text')]
    public string $address = '';

    #[ORM\Column(length: 50)]
    public string $phone = '';

    public function getUserIdentifier(): string { return $this->email; }
    public function getPassword(): string { return $this->password; }
    public function getRoles(): array { return ['ROLE_INVESTOR']; }
    public function eraseCredentials(): void {}
    public function __toString(): string { return $this->name; }
}
