<?php

namespace App\Model;

/**
 * Exercise Entity
 */
class Exercise {
    private ?int $id;
    private string $nazwa;
    private string $opis;
    private string $kategoria;
    private string $typ;
    private ?\DateTime $createdAt;

    public function __construct(
        string $nazwa,
        string $opis,
        string $kategoria,
        string $typ,
        ?int $id = null
    ) {
        $this->id = $id;
        $this->nazwa = $nazwa;
        $this->opis = $opis;
        $this->kategoria = $kategoria;
        $this->typ = $typ;
        $this->createdAt = new \DateTime();
    }

    // Getters
    public function getId(): ?int { return $this->id; }
    public function getNazwa(): string { return $this->nazwa; }
    public function getOpis(): string { return $this->opis; }
    public function getKategoria(): string { return $this->kategoria; }
    public function getTyp(): string { return $this->typ; }
    public function getCreatedAt(): ?\DateTime { return $this->createdAt; }

    // Setters
    public function setId(int $id): void { $this->id = $id; }
    public function setNazwa(string $nazwa): void { $this->nazwa = $nazwa; }
    public function setOpis(string $opis): void { $this->opis = $opis; }
    public function setKategoria(string $kategoria): void { $this->kategoria = $kategoria; }
    public function setTyp(string $typ): void { $this->typ = $typ; }

    public function toArray(): array {
        return [
            'id' => $this->id,
            'nazwa' => $this->nazwa,
            'opis' => $this->opis,
            'kategoria' => $this->kategoria,
            'typ' => $this->typ,
            'created_at' => $this->createdAt?->format('Y-m-d H:i:s'),
        ];
    }

    public static function fromDatabase(array $data): self {
        $exercise = new self(
            $data['nazwa'],
            $data['opis'] ?? '',
            $data['kategoria'],
            $data['typ'],
            $data['id'] ?? null
        );

        if (isset($data['created_at'])) {
            $exercise->createdAt = new \DateTime($data['created_at']);
        }

        return $exercise;
    }
}
