<?php
/**
 * models/ChatbotMessageModel.php — Module 6 : message de la conversation avec l'assistant des formations.
 * Entité : attributs privés, getters/setters, fromArray(). Aucune requête SQL ici.
 */
class ChatbotMessageModel
{
    public const AUTEURS = ['utilisateur', 'assistant'];

    private int $id = 0;
    private int $idUtilisateur = 0;
    private string $auteur = 'utilisateur';
    private string $texte = '';
    /** Formations proposées dans la réponse (liste de tableaux id, titre, theme, niveau, date, places, raison). */
    private array $formations = [];
    private string $dateMessage = '';

    public function getId(): int { return $this->id; }
    public function setId(int $id): void { $this->id = $id; }

    public function getIdUtilisateur(): int { return $this->idUtilisateur; }
    public function setIdUtilisateur(int $id): void { $this->idUtilisateur = $id; }

    public function getAuteur(): string { return $this->auteur; }
    public function setAuteur(string $auteur): void
    {
        $this->auteur = in_array($auteur, self::AUTEURS, true) ? $auteur : 'utilisateur';
    }

    public function getTexte(): string { return $this->texte; }
    public function setTexte(string $texte): void { $this->texte = $texte; }

    public function getFormations(): array { return $this->formations; }
    public function setFormations(array $formations): void { $this->formations = $formations; }

    public function getDateMessage(): string { return $this->dateMessage; }
    public function setDateMessage(string $date): void { $this->dateMessage = $date; }

    public function isAssistant(): bool
    {
        return $this->auteur === 'assistant';
    }

    /** Forme envoyée au JavaScript (réponse JSON). */
    public function toArray(): array
    {
        return [
            'auteur' => $this->auteur,
            'texte' => $this->texte,
            'formations' => $this->formations,
            'heure' => $this->dateMessage !== '' ? date('H:i', strtotime($this->dateMessage)) : date('H:i'),
        ];
    }

    public static function fromArray(array $row): self
    {
        $m = new self();
        $m->setId((int) ($row['id_message'] ?? 0));
        $m->setIdUtilisateur((int) ($row['id_utilisateur'] ?? 0));
        $m->setAuteur((string) ($row['auteur'] ?? 'utilisateur'));
        $m->setTexte((string) ($row['texte'] ?? ''));
        $donnees = json_decode((string) ($row['donnees'] ?? ''), true);
        $m->setFormations(is_array($donnees) ? $donnees : []);
        $m->setDateMessage((string) ($row['date_message'] ?? ''));
        return $m;
    }
}
