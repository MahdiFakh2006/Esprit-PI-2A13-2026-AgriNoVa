<?php
/**
 * models/DemandeMaladieModel.php
 * Représente UNE demande d'ajout de maladie faite par un agriculteur (Module 3 – Diagnostic IA).
 * Uniquement des attributs privés + getters/setters. Aucune requête SQL ici (règle MVC du projet).
 */
class DemandeMaladieModel
{
    public const STATUTS = ['en_attente' => 'En attente', 'acceptee' => 'Acceptée', 'refusee' => 'Refusée'];

    private int $id = 0;
    private int $idAgriculteur = 0;
    private ?int $idAnalyse = null;
    private string $nom = '';
    private string $culture = '';
    private string $symptomes = '';
    private ?string $couleurSymptome = null;
    private string $statut = 'en_attente';
    private ?string $commentaireAdmin = null;
    private ?int $idMaladieCreee = null;
    private string $dateDemande = '';
    private ?string $dateTraitement = null;
    private string $nomAgriculteur = '';     // jointure avec utilisateur
    private string $emailAgriculteur = '';   // jointure avec utilisateur
    private ?string $imageAnalyse = null;    // jointure avec analyse (photo à l'origine de la demande)

    // ---------- Getters ----------
    public function getId(): int { return $this->id; }
    public function getIdAgriculteur(): int { return $this->idAgriculteur; }
    public function getIdAnalyse(): ?int { return $this->idAnalyse; }
    public function getNom(): string { return $this->nom; }
    public function getCulture(): string { return $this->culture; }
    public function getSymptomes(): string { return $this->symptomes; }
    public function getCouleurSymptome(): ?string { return $this->couleurSymptome; }
    public function getStatut(): string { return $this->statut; }
    public function getStatutLabel(): string { return self::STATUTS[$this->statut] ?? $this->statut; }
    public function getCommentaireAdmin(): ?string { return $this->commentaireAdmin; }
    public function getIdMaladieCreee(): ?int { return $this->idMaladieCreee; }
    public function getDateDemande(): string { return $this->dateDemande; }
    public function getDateTraitement(): ?string { return $this->dateTraitement; }
    public function getNomAgriculteur(): string { return $this->nomAgriculteur; }
    public function getEmailAgriculteur(): string { return $this->emailAgriculteur; }
    public function getImageAnalyse(): ?string { return $this->imageAnalyse; }
    /** Règle métier : une demande ne se modifie ou ne se supprime par l'agriculteur que tant qu'elle est en attente. */
    public function isModifiable(): bool { return $this->statut === 'en_attente'; }

    // ---------- Setters ----------
    public function setId(int $id): void { $this->id = $id; }
    public function setIdAgriculteur(int $id): void { $this->idAgriculteur = $id; }
    public function setIdAnalyse(?int $id): void { $this->idAnalyse = $id; }
    public function setNom(string $nom): void { $this->nom = $nom; }
    public function setCulture(string $culture): void { $this->culture = $culture; }
    public function setSymptomes(string $symptomes): void { $this->symptomes = $symptomes; }
    public function setCouleurSymptome(?string $couleur): void { $this->couleurSymptome = $couleur; }
    public function setStatut(string $statut): void { $this->statut = array_key_exists($statut, self::STATUTS) ? $statut : 'en_attente'; }
    public function setCommentaireAdmin(?string $commentaire): void { $this->commentaireAdmin = $commentaire; }
    public function setIdMaladieCreee(?int $id): void { $this->idMaladieCreee = $id; }
    public function setDateDemande(string $date): void { $this->dateDemande = $date; }
    public function setDateTraitement(?string $date): void { $this->dateTraitement = $date; }
    public function setNomAgriculteur(string $nom): void { $this->nomAgriculteur = $nom; }
    public function setEmailAgriculteur(string $email): void { $this->emailAgriculteur = $email; }
    public function setImageAnalyse(?string $image): void { $this->imageAnalyse = $image; }

    public static function fromArray(array $row): self
    {
        $d = new self();
        $d->setId((int) ($row['id_demande'] ?? 0));
        $d->setIdAgriculteur((int) ($row['id_agriculteur'] ?? 0));
        $d->setIdAnalyse(isset($row['id_analyse']) ? (int) $row['id_analyse'] : null);
        $d->setNom((string) ($row['nom'] ?? ''));
        $d->setCulture((string) ($row['culture'] ?? ''));
        $d->setSymptomes((string) ($row['symptomes'] ?? ''));
        $d->setCouleurSymptome(($row['couleur_symptome'] ?? '') !== '' ? (string) $row['couleur_symptome'] : null);
        $d->setStatut((string) ($row['statut'] ?? 'en_attente'));
        $d->setCommentaireAdmin(($row['commentaire_admin'] ?? '') !== '' ? (string) $row['commentaire_admin'] : null);
        $d->setIdMaladieCreee(isset($row['id_maladie_creee']) ? (int) $row['id_maladie_creee'] : null);
        $d->setDateDemande((string) ($row['date_demande'] ?? ''));
        $d->setDateTraitement($row['date_traitement'] ?? null);
        $d->setNomAgriculteur((string) ($row['nom_agriculteur'] ?? ''));
        $d->setEmailAgriculteur((string) ($row['email_agriculteur'] ?? ''));
        $d->setImageAnalyse(($row['image_analyse'] ?? '') !== '' ? (string) $row['image_analyse'] : null);
        return $d;
    }
}
