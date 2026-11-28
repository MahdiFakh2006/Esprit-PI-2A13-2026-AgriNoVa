<?php
class ReservationModel
{
    private int $id = 0;
    private int $idEquipement = 0;
    private int $idAgriculteur = 0;
    private string $dateDebut = '';
    private string $dateFin = '';
    private float $montant = 0.0;
    private string $statut = 'en_attente';
    // Champs obtenus par jointure (equipement et utilisateur)
    private string $equipementNom = '';
    private string $equipementType = '';
    private int $idVendeur = 0;
    private string $agriculteurNom = '';

    public function __construct()
    {
    }

    // ---------- Getters ----------
    public function getId(): int { return $this->id; }
    public function getIdEquipement(): int { return $this->idEquipement; }
    public function getIdAgriculteur(): int { return $this->idAgriculteur; }
    public function getDateDebut(): string { return $this->dateDebut; }
    public function getDateFin(): string { return $this->dateFin; }
    public function getMontant(): float { return $this->montant; }
    public function getStatut(): string { return $this->statut; }
    public function getEquipementNom(): string { return $this->equipementNom; }
    public function getEquipementType(): string { return $this->equipementType; }
    public function getIdVendeur(): int { return $this->idVendeur; }
    public function getAgriculteurNom(): string { return $this->agriculteurNom; }

    /** Nombre de jours de location (jour de début et jour de fin compris). */
    public function getNbJours(): int
    {
        $debut = DateTimeImmutable::createFromFormat('!Y-m-d', $this->dateDebut);
        $fin = DateTimeImmutable::createFromFormat('!Y-m-d', $this->dateFin);
        return ($debut && $fin) ? (int) $debut->diff($fin)->days + 1 : 0;
    }

    public function isEnAttente(): bool { return $this->statut === 'en_attente'; }
    public function isAcceptee(): bool { return $this->statut === 'acceptee'; }
    /** Une réservation « ouverte » bloque l'équipement sur sa période. */
    public function isOuverte(): bool { return in_array($this->statut, ['en_attente', 'acceptee'], true); }

    // ---------- Setters ----------
    public function setId(int $id): void { $this->id = $id; }
    public function setIdEquipement(int $id): void { $this->idEquipement = $id; }
    public function setIdAgriculteur(int $id): void { $this->idAgriculteur = $id; }
    public function setDateDebut(string $date): void { $this->dateDebut = $date; }
    public function setDateFin(string $date): void { $this->dateFin = $date; }
    public function setMontant(float $montant): void { $this->montant = $montant; }
    public function setStatut(string $statut): void { $this->statut = $statut; }
    public function setEquipementNom(string $nom): void { $this->equipementNom = $nom; }
    public function setEquipementType(string $type): void { $this->equipementType = $type; }
    public function setIdVendeur(int $id): void { $this->idVendeur = $id; }
    public function setAgriculteurNom(string $nom): void { $this->agriculteurNom = $nom; }

    /** Transforme une ligne SQL (tableau associatif) en objet ReservationModel. */
    public static function fromArray(array $row): self
    {
        $r = new self();
        $r->setId((int) ($row['id_reservation'] ?? 0));
        $r->setIdEquipement((int) ($row['id_equipement'] ?? 0));
        $r->setIdAgriculteur((int) ($row['id_agriculteur'] ?? 0));
        $r->setDateDebut((string) ($row['date_debut'] ?? ''));
        $r->setDateFin((string) ($row['date_fin'] ?? ''));
        $r->setMontant((float) ($row['montant'] ?? 0));
        $r->setStatut((string) ($row['statut'] ?? 'en_attente'));
        $r->setEquipementNom((string) ($row['equipement_nom'] ?? ''));
        $r->setEquipementType((string) ($row['equipement_type'] ?? ''));
        $r->setIdVendeur((int) ($row['id_vendeur'] ?? 0));
        $r->setAgriculteurNom((string) ($row['agriculteur_nom'] ?? ''));
        return $r;
    }
}
