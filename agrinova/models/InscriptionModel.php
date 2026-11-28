<?php
/**
 * models/InscriptionModel.php — Module 6 : Formations agricoles.
 * Entité Inscription : attributs privés, getters/setters, fromArray(). Aucune requête SQL ici.
 */
class InscriptionModel
{
    private int $id = 0;
    private int $idFormation = 0;
    private int $idAgriculteur = 0;
    private string $dateInscription = '';
    private ?int $noteAvis = null;
    private string $statut = 'inscrit';

    // Champs des jointures (formation, agriculteur)
    private string $titreFormation = '';
    private string $themeFormation = '';
    private string $dateFormation = '';
    private string $statutFormation = '';
    private ?string $supportCours = null;
    private string $nomAgriculteur = '';
    private string $emailAgriculteur = '';

    public function getId(): int { return $this->id; }
    public function setId(int $id): void { $this->id = $id; }

    public function getIdFormation(): int { return $this->idFormation; }
    public function setIdFormation(int $id): void { $this->idFormation = $id; }

    public function getIdAgriculteur(): int { return $this->idAgriculteur; }
    public function setIdAgriculteur(int $id): void { $this->idAgriculteur = $id; }

    public function getDateInscription(): string { return $this->dateInscription; }
    public function setDateInscription(string $date): void { $this->dateInscription = $date; }

    public function getNoteAvis(): ?int { return $this->noteAvis; }
    public function setNoteAvis(?int $note): void { $this->noteAvis = $note; }

    public function getStatut(): string { return $this->statut; }
    public function setStatut(string $statut): void { $this->statut = $statut; }

    public function getTitreFormation(): string { return $this->titreFormation; }
    public function setTitreFormation(string $titre): void { $this->titreFormation = $titre; }

    public function getThemeFormation(): string { return $this->themeFormation; }
    public function setThemeFormation(string $theme): void { $this->themeFormation = $theme; }

    public function getDateFormation(): string { return $this->dateFormation; }
    public function setDateFormation(string $date): void { $this->dateFormation = $date; }

    public function getStatutFormation(): string { return $this->statutFormation; }
    public function setStatutFormation(string $statut): void { $this->statutFormation = $statut; }

    public function getSupportCours(): ?string { return $this->supportCours; }
    public function setSupportCours(?string $fichier): void { $this->supportCours = $fichier; }

    public function getNomAgriculteur(): string { return $this->nomAgriculteur; }
    public function setNomAgriculteur(string $nom): void { $this->nomAgriculteur = $nom; }

    public function getEmailAgriculteur(): string { return $this->emailAgriculteur; }
    public function setEmailAgriculteur(string $email): void { $this->emailAgriculteur = $email; }

    public function isFormationPassee(): bool
    {
        return strtotime($this->dateFormation) < time();
    }

    /** L'agriculteur peut annuler tant que la formation n'a pas eu lieu. */
    public function isAnnulable(): bool
    {
        return $this->statut === 'inscrit' && !$this->isFormationPassee();
    }

    /** Avis possible une seule fois, après la formation, s'il n'était ni absent ni désinscrit. */
    public function peutDonnerAvis(): bool
    {
        return $this->noteAvis === null && $this->isFormationPassee()
            && in_array($this->statut, ['inscrit', 'present'], true) && $this->statutFormation === 'validee';
    }

    public static function fromArray(array $row): self
    {
        $i = new self();
        $i->setId((int) ($row['id_inscription'] ?? 0));
        $i->setIdFormation((int) ($row['id_formation'] ?? 0));
        $i->setIdAgriculteur((int) ($row['id_agriculteur'] ?? 0));
        $i->setDateInscription((string) ($row['date_inscription'] ?? ''));
        $i->setNoteAvis(isset($row['note_avis']) ? (int) $row['note_avis'] : null);
        $i->setStatut((string) ($row['statut'] ?? 'inscrit'));
        $i->setTitreFormation((string) ($row['titre'] ?? ''));
        $i->setThemeFormation((string) ($row['theme'] ?? ''));
        $i->setDateFormation((string) ($row['date_formation'] ?? ''));
        $i->setStatutFormation((string) ($row['statut_formation'] ?? ''));
        $i->setSupportCours(($row['support_cours'] ?? '') !== '' ? (string) $row['support_cours'] : null);
        $i->setNomAgriculteur((string) ($row['nom_agriculteur'] ?? ''));
        $i->setEmailAgriculteur((string) ($row['email'] ?? ''));
        return $i;
    }
}
