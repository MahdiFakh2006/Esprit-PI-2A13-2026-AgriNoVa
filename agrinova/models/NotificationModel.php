<?php
/**
 * models/NotificationModel.php
 * Représente UNE notification interne. Uniquement des attributs privés + getters/setters.
 * Aucune requête SQL ici (règle MVC du projet).
 */
class NotificationModel
{
    private int $id = 0;
    private int $idDestinataire = 0;
    private ?int $idReclamation = null;
    private string $type = '';
    private string $message = '';
    private string $lien = '';
    private bool $lu = false;
    private string $dateCreation = '';

    public function __construct()
    {
    }

    // ---------- Getters ----------
    public function getId(): int { return $this->id; }
    public function getIdDestinataire(): int { return $this->idDestinataire; }
    public function getIdReclamation(): ?int { return $this->idReclamation; }
    public function getType(): string { return $this->type; }
    public function getMessage(): string { return $this->message; }
    public function getLien(): string { return $this->lien; }
    public function isLu(): bool { return $this->lu; }
    public function getDateCreation(): string { return $this->dateCreation; }

    // ---------- Setters ----------
    public function setId(int $id): void { $this->id = $id; }
    public function setIdDestinataire(int $idDestinataire): void { $this->idDestinataire = $idDestinataire; }
    public function setIdReclamation(?int $idReclamation): void { $this->idReclamation = $idReclamation; }
    public function setType(string $type): void { $this->type = $type; }
    public function setMessage(string $message): void { $this->message = $message; }
    public function setLien(string $lien): void { $this->lien = $lien; }
    public function setLu(bool $lu): void { $this->lu = $lu; }
    public function setDateCreation(string $dateCreation): void { $this->dateCreation = $dateCreation; }

    /** Construit un objet à partir d'une ligne SQL (tableau associatif). */
    public static function fromArray(array $row): self
    {
        $n = new self();
        $n->setId((int) ($row['id_notification'] ?? 0));
        $n->setIdDestinataire((int) ($row['id_destinataire'] ?? 0));
        $n->setIdReclamation(isset($row['id_reclamation']) ? (int) $row['id_reclamation'] : null);
        $n->setType((string) ($row['type'] ?? ''));
        $n->setMessage((string) ($row['message'] ?? ''));
        $n->setLien((string) ($row['lien'] ?? ''));
        $n->setLu((int) ($row['lu'] ?? 0) === 1);
        $n->setDateCreation((string) ($row['date_creation'] ?? ''));
        return $n;
    }
}
