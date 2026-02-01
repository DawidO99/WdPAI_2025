<?php

namespace App\Model;

/**
 * Body Measurement Entity
 */
class BodyMeasurement {
    private ?int $id;
    private int $userId;
    private \DateTime $data;
    private float $waga;
    private ?int $wzrost;
    private ?\DateTime $createdAt;

    public function __construct(
        int $userId,
        float $waga,
        \DateTime $data,
        ?int $wzrost = null,
        ?int $id = null
    ) {
        $this->id = $id;
        $this->userId = $userId;
        $this->data = $data;
        $this->waga = $waga;
        $this->wzrost = $wzrost;
        $this->createdAt = new \DateTime();
    }

    // Getters
    public function getId(): ?int { return $this->id; }
    public function getUserId(): int { return $this->userId; }
    public function getData(): \DateTime { return $this->data; }
    public function getWaga(): float { return $this->waga; }
    public function getWzrost(): ?int { return $this->wzrost; }
    public function getCreatedAt(): ?\DateTime { return $this->createdAt; }

    // Setters
    public function setId(int $id): void { $this->id = $id; }
    public function setWaga(float $waga): void { $this->waga = $waga; }
    public function setWzrost(?int $wzrost): void { $this->wzrost = $wzrost; }

    public function toArray(): array {
        return [
            'id' => $this->id,
            'user_id' => $this->userId,
            'data' => $this->data->format('Y-m-d H:i:s'),
            'waga' => $this->waga,
            'wzrost' => $this->wzrost,
            'created_at' => $this->createdAt?->format('Y-m-d H:i:s'),
        ];
    }

    public static function fromDatabase(array $data): self {
        $measurement = new self(
            $data['user_id'],
            (float)$data['waga'],
            new \DateTime($data['data']),
            $data['wzrost'] ?? null,
            $data['id'] ?? null
        );

        if (isset($data['created_at'])) {
            $measurement->createdAt = new \DateTime($data['created_at']);
        }

        return $measurement;
    }
}
