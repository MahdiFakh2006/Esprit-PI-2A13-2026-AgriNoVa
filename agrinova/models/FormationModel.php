<?php
/**
 * models/FormationModel.php — Module 6 : Formations agricoles.
 * Entité Formation : attributs privés, getters/setters, fromArray(). Aucune requête SQL ici.
 */
class FormationModel
{
    private int $id = 0;
    private string $titre = '';
    private string $theme = '';
    private string $niveau = 'debutant';
    private ?string $programme = null;
    private string $dateFormation = '';
    private int $placesMax = 0;
    private ?string $supportCours = null;
    private string $statut = 'en_attente';
    private int $idFormateur = 0;

    // Champs calculés par les jointures
    private string $nomFormateur = '';
    private int $nbInscrits = 0;
    private ?float $noteMoyenne = null;
    private bool $dejaInscrit = false;

    public function getId(): int { return $this->id; }
    public function setId(int $id): void { $this->id = $id; }

    public function getTitre(): string { return $this->titre; }
    public function setTitre(string $titre): void { $this->titre = $titre; }

    public function getTheme(): string { return $this->theme; }
    public function setTheme(string $theme): void { $this->theme = $theme; }

    public function getNiveau(): string { return $this->niveau; }
    public function setNiveau(string $niveau): void { $this->niveau = $niveau; }

    public function getProgramme(): ?string { return $this->programme; }
    public function setProgramme(?string $programme): void { $this->programme = $programme; }

    public function getDateFormation(): string { return $this->dateFormation; }
    public function setDateFormation(string $date): void { $this->dateFormation = $date; }

    public function getPlacesMax(): int { return $this->placesMax; }
    public function setPlacesMax(int $places): void { $this->placesMax = $places; }

    public function getSupportCours(): ?string { return $this->supportCours; }
    public function setSupportCours(?string $fichier): void { $this->supportCours = $fichier; }

    public function getStatut(): string { return $this->statut; }
    public function setStatut(string $statut): void { $this->statut = $statut; }

    public function getIdFormateur(): int { return $this->idFormateur; }
    public function setIdFormateur(int $id): void { $this->idFormateur = $id; }

    public function getNomFormateur(): string { return $this->nomFormateur; }
    public function setNomFormateur(string $nom): void { $this->nomFormateur = $nom; }

    public function getNbInscrits(): int { return $this->nbInscrits; }
    public function setNbInscrits(int $nb): void { $this->nbInscrits = $nb; }

    public function getNoteMoyenne(): ?float { return $this->noteMoyenne; }
    public function setNoteMoyenne(?float $note): void { $this->noteMoyenne = $note; }

    public function isDejaInscrit(): bool { return $this->dejaInscrit; }
    public function setDejaInscrit(bool $inscrit): void { $this->dejaInscrit = $inscrit; }

    /** Places encore disponibles (jamais négatif). */
    public function getPlacesRestantes(): int
    {
        return max(0, $this->placesMax - $this->nbInscrits);
    }

    public function isComplete(): bool
    {
        return $this->getPlacesRestantes() === 0;
    }

    public function isPassee(): bool
    {
        return strtotime($this->dateFormation) < time();
    }

    /** Taux de remplissage en pourcentage (0 à 100). */
    public function getTauxRemplissage(): int
    {
        return $this->placesMax > 0 ? (int) min(100, round($this->nbInscrits * 100 / $this->placesMax)) : 0;
    }

    public static function fromArray(array $row): self
    {
        $f = new self();
        $f->setId((int) ($row['id_formation'] ?? 0));
        $f->setTitre((string) ($row['titre'] ?? ''));
        $f->setTheme((string) ($row['theme'] ?? ''));
        $f->setNiveau((string) ($row['niveau'] ?? 'debutant'));
        $f->setProgramme(($row['programme'] ?? '') !== '' ? (string) $row['programme'] : null);
        $f->setDateFormation((string) ($row['date_formation'] ?? ''));
        $f->setPlacesMax((int) ($row['places_max'] ?? 0));
        $f->setSupportCours(($row['support_cours'] ?? '') !== '' ? (string) $row['support_cours'] : null);
        $f->setStatut((string) ($row['statut'] ?? 'en_attente'));
        $f->setIdFormateur((int) ($row['id_formateur'] ?? 0));
        $f->setNomFormateur((string) ($row['nom_formateur'] ?? ''));
        $f->setNbInscrits((int) ($row['nb_inscrits'] ?? 0));
        $f->setNoteMoyenne(isset($row['note_moyenne']) ? (float) $row['note_moyenne'] : null);
        $f->setDejaInscrit(!empty($row['deja_inscrit']));
        return $f;
    }
}
