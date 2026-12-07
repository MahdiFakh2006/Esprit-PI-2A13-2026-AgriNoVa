<?php
class EquipementModel
{
    private int $id = 0;
    private string $nom = '';
    private string $type = '';
    private float $tarifJour = 0.0;
    private float $caution = 0.0;
    private string $etat = 'disponible';
    private ?string $photo = null;
    private int $idVendeur = 0;
    private string $vendeurNom = '';       // obtenu par jointure avec la table utilisateur
    private int $nbReservationsActives = 0; // réservations en attente ou acceptées à venir (calculé)

    public function __construct()
    {
    }

    // ---------- Getters ----------
    public function getId(): int { return $this->id; }
    public function getNom(): string { return $this->nom; }
    public function getType(): string { return $this->type; }
    public function getTarifJour(): float { return $this->tarifJour; }
    public function getCaution(): float { return $this->caution; }
    public function getEtat(): string { return $this->etat; }
    public function getIdVendeur(): int { return $this->idVendeur; }
    public function getVendeurNom(): string { return $this->vendeurNom; }
    public function getNbReservationsActives(): int { return $this->nbReservationsActives; }
    public function isDisponible(): bool { return $this->etat === 'disponible'; }

    // ---------- Setters ----------
    public function setId(int $id): void { $this->id = $id; }
    public function setNom(string $nom): void { $this->nom = $nom; }
    public function setType(string $type): void { $this->type = $type; }
    public function setTarifJour(float $tarifJour): void { $this->tarifJour = $tarifJour; }
    public function setCaution(float $caution): void { $this->caution = $caution; }
    public function setEtat(string $etat): void { $this->etat = $etat; }
    public function setIdVendeur(int $idVendeur): void { $this->idVendeur = $idVendeur; }
    public function setVendeurNom(string $vendeurNom): void { $this->vendeurNom = $vendeurNom; }
    public function setNbReservationsActives(int $nb): void { $this->nbReservationsActives = $nb; }

    /** Transforme une ligne SQL (tableau associatif) en objet EquipementModel. */
    public function getPhoto(): ?string { return $this->photo; }
    public function setPhoto(?string $photo): void { $this->photo = $photo; }

    public static function fromArray(array $row): self
    {
        $e = new self();
        $e->setId((int) ($row['id_equipement'] ?? 0));
        $e->setNom((string) ($row['nom'] ?? ''));
        $e->setType((string) ($row['type'] ?? ''));
        $e->setTarifJour((float) ($row['tarif_jour'] ?? 0));
        $e->setCaution((float) ($row['caution'] ?? 0));
        $e->setEtat((string) ($row['etat'] ?? 'disponible'));
        $e->setPhoto(($row['photo'] ?? '') !== '' ? (string) $row['photo'] : null);
        $e->setIdVendeur((int) ($row['id_vendeur'] ?? 0));
        $e->setVendeurNom((string) ($row['vendeur_nom'] ?? ''));
        $e->setNbReservationsActives((int) ($row['nb_actives'] ?? 0));
        return $e;
    }
}
