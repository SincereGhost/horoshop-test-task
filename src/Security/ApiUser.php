<?php

  namespace App\Security;

  use Symfony\Component\Security\Core\User\UserInterface;

  class ApiUser implements UserInterface
  {
    private string $identifier;

    private array $roles;

    private ?int $userId;

    public function __construct(string $identifier, array $roles, ?int $userId = null) {
      $this->identifier = $identifier;
      $this->roles = $roles;
      $this->userId = $userId;
    }

    public function getUserIdentifier(): string {
      return $this->identifier;
    }

    public function getUsername(): string {
      return $this->identifier;
    }

    public function getRoles(): array {
      return $this->roles;
    }

    public function getPassword(): ?string {
      return null;
    }

    public function getSalt(): ?string {
      return null;
    }

    public function getUserId(): ?int {
      return $this->userId;
    }

    public function eraseCredentials(): void {
    }
  }