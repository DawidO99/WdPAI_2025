<?php

namespace App\Model;

/**
 * Workout Session Entity
 */
class WorkoutSession {
    private ?int $id;
    private int $userId;
    private int $trainingId;
    private \DateTime $data;
    private int $czasTrwania; // minutes
    private ?string $notatka;
    private ?\DateTime $createdAt;

    public function __construct(
        int $userId,
        int $trainingId,
        \DateTime $data,
        int $czasTrwania = 0,
        ?string $notatka = null,
        ?int $id = null
    ) {
        $this->id = $id;
        $this->userId = $userId;
        $this->trainingId = $trainingId;
        $this->data = $data;
        $this->czasTrwania = $czasTrwania;
        $this->notatka = $notatka;
        $this->createdAt = new \DateTime();
    }

    // Getters
    public function getId(): ?int { return $this->id; }
    public function getUserId(): int { return $this->userId; }
    public function getTrainingId(): int { return $this->trainingId; }
    public function getData(): \DateTime { return $this->data; }
    public function getCzasTrwania(): int { return $this->czasTrwania; }
    public function getNotatka(): ?string { return $this->notatka; }
    public function getCreatedAt(): ?\DateTime { return $this->createdAt; }

    // Setters
    public function setId(int $id): void { $this->id = $id; }
    public function setCzasTrwania(int $czasTrwania): void { $this->czasTrwania = $czasTrwania; }
    public function setNotatka(?string $notatka): void { $this->notatka = $notatka; }

    public function toArray(): array {
        return [
            'id' => $this->id,
            'user_id' => $this->userId,
            'training_id' => $this->trainingId,
            'data' => $this->data->format('Y-m-d H:i:s'),
            'czas_trwania' => $this->czasTrwania,
            'notatka' => $this->notatka,
            'created_at' => $this->createdAt?->format('Y-m-d H:i:s'),
        ];
    }

    public static function fromDatabase(array $data): self {
        $session = new self(
            $data['user_id'],
            $data['training_id'],
            new \DateTime($data['data']),
            $data['czas_trwania'] ?? 0,
            $data['notatka'] ?? null,
            $data['id'] ?? null
        );

        if (isset($data['created_at'])) {
            $session->createdAt = new \DateTime($data['created_at']);
        }

        return $session;
    }
}
