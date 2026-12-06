<?php
/**
 * models/EvaluationModel.php
 * Représente UNE évaluation de satisfaction (1 à 5 étoiles + commentaire) d'une réclamation.
 * Uniquement des attributs privés + getters/setters. Aucune requête SQL ici (règle MVC du projet).
 */
class EvaluationModel
{
    private int $id = 0;
    private int $idReclamation = 0;
    private int $idUtilisateur = 0;
    private int $note = 0;
    private string $commentaire = '';
    private string $dateEvaluation = '';

    // Données issues des jointures (lecture seule)
    private string $sujet = '';
    private string $auteurNom = '';

    public function __construct()
    {
    }

    // ---------- Getters ----------
    public function getId(): int { return $this->id; }
    public function getIdReclamation(): int { return $this->idReclamation; }
    public function getIdUtilisateur(): int { return $this->idUtilisateur; }
    public function getNote(): int { return $this->note; }
    public function getCommentaire(): string { return $this->commentaire; }
    public function getDateEvaluation(): string { return $this->dateEvaluation; }
    public function getSujet(): string { return $this->sujet; }
    public function getAuteurNom(): string { return $this->auteurNom; }

    // ---------- Setters ----------
    public function setId(int $id): void { $this->id = $id; }
    public function setIdReclamation(int $idReclamation): void { $this->idReclamation = $idReclamation; }
    public function setIdUtilisateur(int $idUtilisateur): void { $this->idUtilisateur = $idUtilisateur; }
    public function setNote(int $note): void { $this->note = $note; }
    public function setCommentaire(string $commentaire): void { $this->commentaire = $commentaire; }
    public function setDateEvaluation(string $dateEvaluation): void { $this->dateEvaluation = $dateEvaluation; }
    public function setSujet(string $sujet): void { $this->sujet = $sujet; }
    public function setAuteurNom(string $auteurNom): void { $this->auteurNom = $auteurNom; }

    /** Construit un objet à partir d'une ligne SQL (tableau associatif). */
    public static function fromArray(array $row): self
    {
        $e = new self();
        $e->setId((int) ($row['id_evaluation'] ?? 0));
        $e->setIdReclamation((int) ($row['id_reclamation'] ?? 0));
        $e->setIdUtilisateur((int) ($row['id_utilisateur'] ?? 0));
        $e->setNote((int) ($row['note'] ?? 0));
        $e->setCommentaire((string) ($row['commentaire'] ?? ''));
        $e->setDateEvaluation((string) ($row['date_evaluation'] ?? ''));
        $e->setSujet((string) ($row['sujet'] ?? ''));
        $e->setAuteurNom((string) ($row['auteur_nom'] ?? ''));
        return $e;
    }
}
