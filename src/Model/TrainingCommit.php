<?php

namespace App\Model;

/**
 * Training Commit Entity (GIT-LIKE)
 */
class TrainingCommit {
    private ?int $id;
    private int $userId;
    private int $trainingId;
    private string $typZmian;
    private string $opis;
    private ?string $staraWartosc;
    private ?string $nowaWartosc;
    private ?\DateTime $createdAt;

    public function __construct(
        int $userId,
        int $trainingId,
        string $typZmian,
        string $opis,
        ?string $staraWartosc = null,
        ?string $nowaWartosc = null,
        ?int $id = null
    ) {
        $this->id = $id;
        $this->userId = $userId;
        $this->trainingId = $trainingId;
        $this->typZmian = $typZmian;
        $this->opis = $opis;
        $this->staraWartosc = $staraWartosc;
        $this->nowaWartosc = $nowaWartosc;
        $this->createdAt = new \DateTime();
    }

    // Getters
    public function getId(): ?int { return $this->id; }
    public function getUserId(): int { return $this->userId; }
    public function getTrainingId(): int { return $this->trainingId; }
    public function getTypZmian(): string { return $this->typZmian; }
    public function getOpis(): string { return $this->opis; }
    public function getStaraWartosc(): ?string { return $this->staraWartosc; }
    public function getNowaWartosc(): ?string { return $this->nowaWartosc; }
    public function getCreatedAt(): ?\DateTime { return $this->createdAt; }

    // Setters
    public function setId(int $id): void { $this->id = $id; }

    public function toArray(): array {
        return [
            'id' => $this->id,
            'user_id' => $this->userId,
            'training_id' => $this->trainingId,
            'typ_zmian' => $this->typZmian,
            'opis' => $this->opis,
            'stara_wartosc' => $this->staraWartosc,
            'nowa_wartosc' => $this->nowaWartosc,
            'created_at' => $this->createdAt?->format('Y-m-d H:i:s'),
        ];
    }

    /**
     * Get old value as array
     */
    public function getStaraWartoscArray(): ?array {
        return $this->staraWartosc ? json_decode($this->staraWartosc, true) : null;
    }

    /**
     * Get new value as array
     */
    public function getNowaWartoscArray(): ?array {
        return $this->nowaWartosc ? json_decode($this->nowaWartosc, true) : null;
    }

    public static function fromDatabase(array $data): self {
        $commit = new self(
            $data['user_id'],
            $data['training_id'],
            $data['typ_zmian'],
            $data['opis'],
            $data['stara_wartosc'] ?? null,
            $data['nowa_wartosc'] ?? null,
            $data['id'] ?? null
        );

        if (isset($data['created_at'])) {
            $commit->createdAt = new \DateTime($data['created_at']);
        }

        return $commit;
    }
}
