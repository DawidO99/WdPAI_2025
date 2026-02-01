<?php

namespace App\Model;

/**
 * Training Entity
 */
class Training {
    private ?int $id;
    private int $userId;
    private string $nazwa;
    private string $opis;
    private string $typ;
    private bool $isTemplate;
    private ?\DateTime $createdAt;
    private ?\DateTime $updatedAt;

    public function __construct(
        int $userId,
        string $nazwa,
        string $opis = '',
        string $typ = 'custom',
        bool $isTemplate = false,
        ?int $id = null
    ) {
        $this->id = $id;
        $this->userId = $userId;
        $this->nazwa = $nazwa;
        $this->opis = $opis;
        $this->typ = $typ;
        $this->isTemplate = $isTemplate;
        $this->createdAt = new \DateTime();
        $this->updatedAt = new \DateTime();
    }

    // Getters
    public function getId(): ?int { return $this->id; }
    public function getUserId(): int { return $this->userId; }
    public function getNazwa(): string { return $this->nazwa; }
    public function getOpis(): string { return $this->opis; }
    public function getTyp(): string { return $this->typ; }
    public function isTemplate(): bool { return $this->isTemplate; }
    public function getCreatedAt(): ?\DateTime { return $this->createdAt; }
    public function getUpdatedAt(): ?\DateTime { return $this->updatedAt; }

    // Setters
    public function setId(int $id): void { $this->id = $id; }
    public function setNazwa(string $nazwa): void { $this->nazwa = $nazwa; }
    public function setOpis(string $opis): void { $this->opis = $opis; }
    public function setTyp(string $typ): void { $this->typ = $typ; }
    public function setIsTemplate(bool $isTemplate): void { $this->isTemplate = $isTemplate; }
    public function setUpdatedAt(\DateTime $updatedAt): void { $this->updatedAt = $updatedAt; }

    public function toArray(): array {
        return [
            'id' => $this->id,
            'user_id' => $this->userId,
            'nazwa' => $this->nazwa,
            'opis' => $this->opis,
            'typ' => $this->typ,
            'is_template' => $this->isTemplate,
            'created_at' => $this->createdAt?->format('Y-m-d H:i:s'),
            'updated_at' => $this->updatedAt?->format('Y-m-d H:i:s'),
        ];
    }

    public static function fromDatabase(array $data): self {
        $training = new self(
            $data['user_id'],
            $data['nazwa'],
            $data['opis'] ?? '',
            $data['typ'] ?? 'custom',
            (bool)($data['is_template'] ?? false),
            $data['id'] ?? null
        );

        if (isset($data['created_at'])) {
            $training->createdAt = new \DateTime($data['created_at']);
        }
        if (isset($data['updated_at'])) {
            $training->updatedAt = new \DateTime($data['updated_at']);
        }

        return $training;
    }
}
