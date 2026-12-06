<?php
/**
 * models/ReclamationModel.php
 * Représente UNE réclamation. Uniquement des attributs privés + getters/setters.
 * Aucune requête SQL ici (règle MVC du projet).
 */
class ReclamationModel
{
    private int $id = 0;
    private int $idUtilisateur = 0;
    private string $sujet = '';
    private string $categorie = '';
    private string $description = '';
    private string $dateCreation = '';
    private string $statut = 'en_cours'; // en_cours | resolue
    private string $priorite = 'moyenne'; // urgente | moyenne | faible
    private ?string $dateLimite = null;       // SLA : date limite de traitement
    private ?string $dateResolution = null;   // SLA : date de résolution réelle
    private int $pointsAttribues = 0;         // récompenses : 0 = pas encore validée
    private string $langueOrigine = 'fr';     // fr | ar (détectée à la création)

    // Dernière analyse « Analyser avec l'IA » (Back Office)
    private ?string $iaResume = null;
    private ?string $iaSentiment = null;
    private ?string $iaPriorite = null;
    private ?string $iaReponse = null;
    private ?string $iaMode = null;           // ia | local
    private ?string $iaDate = null;

    // Données issues des jointures (lecture seule)
    private string $auteurNom = '';
    private string $auteurEmail = '';
    private int $nbReponses = 0;       // tous les messages du fil
    private int $nbReponsesAdmin = 0;  // seulement ceux de l'administrateur
    private ?int $noteEvaluation = null;

    public function __construct()
    {
    }

    // ---------- Getters ----------
    public function getId(): int { return $this->id; }
    public function getIdUtilisateur(): int { return $this->idUtilisateur; }
    public function getSujet(): string { return $this->sujet; }
    public function getCategorie(): string { return $this->categorie; }
    public function getDescription(): string { return $this->description; }
    public function getDateCreation(): string { return $this->dateCreation; }
    public function getStatut(): string { return $this->statut; }
    public function getPriorite(): string { return $this->priorite; }
    public function getDateLimite(): ?string { return $this->dateLimite; }
    public function getDateResolution(): ?string { return $this->dateResolution; }
    public function getPointsAttribues(): int { return $this->pointsAttribues; }
    public function getLangueOrigine(): string { return $this->langueOrigine; }
    public function getIaResume(): ?string { return $this->iaResume; }
    public function getIaSentiment(): ?string { return $this->iaSentiment; }
    public function getIaPriorite(): ?string { return $this->iaPriorite; }
    public function getIaReponse(): ?string { return $this->iaReponse; }
    public function getIaMode(): ?string { return $this->iaMode; }
    public function getIaDate(): ?string { return $this->iaDate; }
    public function getAuteurNom(): string { return $this->auteurNom; }
    public function getAuteurEmail(): string { return $this->auteurEmail; }
    public function getNbReponses(): int { return $this->nbReponses; }
    public function getNbReponsesAdmin(): int { return $this->nbReponsesAdmin; }
    public function getNoteEvaluation(): ?int { return $this->noteEvaluation; }

    // ---------- Setters ----------
    public function setId(int $id): void { $this->id = $id; }
    public function setIdUtilisateur(int $idUtilisateur): void { $this->idUtilisateur = $idUtilisateur; }
    public function setSujet(string $sujet): void { $this->sujet = $sujet; }
    public function setCategorie(string $categorie): void { $this->categorie = $categorie; }
    public function setDescription(string $description): void { $this->description = $description; }
    public function setDateCreation(string $dateCreation): void { $this->dateCreation = $dateCreation; }
    public function setStatut(string $statut): void { $this->statut = $statut; }
    public function setPriorite(string $priorite): void { $this->priorite = $priorite; }
    public function setDateLimite(?string $dateLimite): void { $this->dateLimite = $dateLimite; }
    public function setDateResolution(?string $dateResolution): void { $this->dateResolution = $dateResolution; }
    public function setPointsAttribues(int $pointsAttribues): void { $this->pointsAttribues = $pointsAttribues; }
    public function setLangueOrigine(string $langueOrigine): void { $this->langueOrigine = $langueOrigine; }
    public function setIaResume(?string $iaResume): void { $this->iaResume = $iaResume; }
    public function setIaSentiment(?string $iaSentiment): void { $this->iaSentiment = $iaSentiment; }
    public function setIaPriorite(?string $iaPriorite): void { $this->iaPriorite = $iaPriorite; }
    public function setIaReponse(?string $iaReponse): void { $this->iaReponse = $iaReponse; }
    public function setIaMode(?string $iaMode): void { $this->iaMode = $iaMode; }
    public function setIaDate(?string $iaDate): void { $this->iaDate = $iaDate; }
    public function setAuteurNom(string $auteurNom): void { $this->auteurNom = $auteurNom; }
    public function setAuteurEmail(string $auteurEmail): void { $this->auteurEmail = $auteurEmail; }
    public function setNbReponses(int $nbReponses): void { $this->nbReponses = $nbReponses; }
    public function setNbReponsesAdmin(int $nbReponsesAdmin): void { $this->nbReponsesAdmin = $nbReponsesAdmin; }
    public function setNoteEvaluation(?int $noteEvaluation): void { $this->noteEvaluation = $noteEvaluation; }

    // ---------- Petites règles de lecture (sans accès à la base) ----------

    public function isResolue(): bool
    {
        return $this->statut === 'resolue';
    }

    /** SLA : la réclamation est encore en cours alors que sa date limite est passée. */
    public function isHorsDelai(): bool
    {
        if ($this->statut !== 'en_cours' || $this->dateLimite === null) {
            return false;
        }
        $limite = strtotime($this->dateLimite);
        return $limite !== false && $limite < time();
    }

    /** SLA : résolue après la date limite. */
    public function isResolueEnRetard(): bool
    {
        if ($this->statut !== 'resolue' || $this->dateLimite === null || $this->dateResolution === null) {
            return false;
        }
        $limite = strtotime($this->dateLimite);
        $fin = strtotime($this->dateResolution);
        return $limite !== false && $fin !== false && $fin > $limite;
    }

    /** Construit un objet à partir d'une ligne SQL (tableau associatif). */
    public static function fromArray(array $row): self
    {
        $r = new self();
        $r->setId((int) ($row['id_reclamation'] ?? 0));
        $r->setIdUtilisateur((int) ($row['id_utilisateur'] ?? 0));
        $r->setSujet((string) ($row['sujet'] ?? ''));
        $r->setCategorie((string) ($row['categorie'] ?? ''));
        $r->setDescription((string) ($row['description'] ?? ''));
        $r->setDateCreation((string) ($row['date_creation'] ?? ''));
        $r->setStatut((string) ($row['statut'] ?? 'en_cours'));
        $r->setPriorite((string) ($row['priorite'] ?? 'moyenne'));
        $r->setDateLimite(isset($row['date_limite']) ? (string) $row['date_limite'] : null);
        $r->setDateResolution(isset($row['date_resolution']) ? (string) $row['date_resolution'] : null);
        $r->setPointsAttribues((int) ($row['points_attribues'] ?? 0));
        $r->setLangueOrigine((string) ($row['langue_origine'] ?? 'fr'));
        $r->setIaResume(isset($row['ia_resume']) ? (string) $row['ia_resume'] : null);
        $r->setIaSentiment(isset($row['ia_sentiment']) ? (string) $row['ia_sentiment'] : null);
        $r->setIaPriorite(isset($row['ia_priorite']) ? (string) $row['ia_priorite'] : null);
        $r->setIaReponse(isset($row['ia_reponse']) ? (string) $row['ia_reponse'] : null);
        $r->setIaMode(isset($row['ia_mode']) ? (string) $row['ia_mode'] : null);
        $r->setIaDate(isset($row['ia_date']) ? (string) $row['ia_date'] : null);
        $r->setAuteurNom((string) ($row['auteur_nom'] ?? ''));
        $r->setAuteurEmail((string) ($row['auteur_email'] ?? ''));
        $r->setNbReponses((int) ($row['nb_rep'] ?? 0));
        $r->setNbReponsesAdmin((int) ($row['nb_rep_admin'] ?? 0));
        $r->setNoteEvaluation(isset($row['note_eval']) ? (int) $row['note_eval'] : null);
        return $r;
    }
}
