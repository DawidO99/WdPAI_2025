<?php

namespace App\Model;

/**
 * User Entity
 */
class User {
    private ?int $id;
    private string $username;
    private string $password;
    private string $email;
    private string $imie;
    private string $nazwisko;
    private ?float $waga;
    private ?int $wzrost;
    private ?int $wiek;
    private ?string $plec;
    private ?string $cel;
    private string $rola;
    private string $motyw;
    private ?\DateTime $createdAt;
    private ?\DateTime $updatedAt;

    public function __construct(
        string $username,
        string $password,
        string $email,
        string $imie = '',
        string $nazwisko = '',
        ?float $waga = null,
        ?int $wzrost = null,
        ?int $wiek = null,
        ?string $plec = null,
        ?string $cel = null,
        string $rola = 'user',
        string $motyw = 'light',
        ?int $id = null
    ) {
        $this->id = $id;
        $this->username = $username;
        $this->password = $password;
        $this->email = $email;
        $this->imie = $imie;
        $this->nazwisko = $nazwisko;
        $this->waga = $waga;
        $this->wzrost = $wzrost;
        $this->wiek = $wiek;
        $this->plec = $plec;
        $this->cel = $cel;
        $this->rola = $rola;
        $this->motyw = $motyw;
        $this->createdAt = new \DateTime();
        $this->updatedAt = new \DateTime();
    }

    // Getters
    public function getId(): ?int { return $this->id; }
    public function getUsername(): string { return $this->username; }
    public function getPassword(): string { return $this->password; }
    public function getEmail(): string { return $this->email; }
    public function getImie(): string { return $this->imie; }
    public function getNazwisko(): string { return $this->nazwisko; }
    public function getWaga(): ?float { return $this->waga; }
    public function getWzrost(): ?int { return $this->wzrost; }
    public function getWiek(): ?int { return $this->wiek; }
    public function getPlec(): ?string { return $this->plec; }
    public function getCel(): ?string { return $this->cel; }
    public function getRola(): string { return $this->rola; }
    public function getMotyw(): string { return $this->motyw; }
    public function getCreatedAt(): ?\DateTime { return $this->createdAt; }
    public function getUpdatedAt(): ?\DateTime { return $this->updatedAt; }

    // Setters
    public function setId(int $id): void { $this->id = $id; }
    public function setPassword(string $password): void { $this->password = $password; }
    public function setEmail(string $email): void { $this->email = $email; }
    public function setImie(string $imie): void { $this->imie = $imie; }
    public function setNazwisko(string $nazwisko): void { $this->nazwisko = $nazwisko; }
    public function setWaga(?float $waga): void { $this->waga = $waga; }
    public function setWzrost(?int $wzrost): void { $this->wzrost = $wzrost; }
    public function setWiek(?int $wiek): void { $this->wiek = $wiek; }
    public function setPlec(?string $plec): void { $this->plec = $plec; }
    public function setCel(?string $cel): void { $this->cel = $cel; }
    public function setRola(string $rola): void { $this->rola = $rola; }
    public function setMotyw(string $motyw): void { $this->motyw = $motyw; }
    public function setUpdatedAt(\DateTime $updatedAt): void { $this->updatedAt = $updatedAt; }

    // Helper methods
    public function isAdmin(): bool {
        return $this->rola === 'admin';
    }

    public function getFullName(): string {
        return trim("{$this->imie} {$this->nazwisko}");
    }

    public function toArray(): array {
        return [
            'id' => $this->id,
            'username' => $this->username,
            'email' => $this->email,
            'imie' => $this->imie,
            'nazwisko' => $this->nazwisko,
            'waga' => $this->waga,
            'wzrost' => $this->wzrost,
            'wiek' => $this->wiek,
            'plec' => $this->plec,
            'cel' => $this->cel,
            'rola' => $this->rola,
            'motyw' => $this->motyw,
            'created_at' => $this->createdAt?->format('Y-m-d H:i:s'),
            'updated_at' => $this->updatedAt?->format('Y-m-d H:i:s'),
        ];
    }

    /**
     * Create from database row
     */
    public static function fromDatabase(array $data): self {
        $user = new self(
            $data['username'],
            $data['password'],
            $data['email'],
            $data['imie'] ?? '',
            $data['nazwisko'] ?? '',
            $data['waga'] ?? null,
            $data['wzrost'] ?? null,
            $data['wiek'] ?? null,
            $data['plec'] ?? null,
            $data['cel'] ?? null,
            $data['rola'] ?? 'user',
            $data['motyw'] ?? 'light',
            $data['id'] ?? null
        );

        if (isset($data['created_at'])) {
            $user->createdAt = new \DateTime($data['created_at']);
        }
        if (isset($data['updated_at'])) {
            $user->updatedAt = new \DateTime($data['updated_at']);
        }

        return $user;
    }
}
