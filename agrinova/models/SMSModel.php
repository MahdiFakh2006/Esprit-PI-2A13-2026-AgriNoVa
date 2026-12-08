<?php
/**
 * models/SMSModel.php  —  [AgriNoVa+] MODULE 2 : notifications SMS (Twilio)
 * Représente UN SMS de l'historique (table sms_notification).
 * Comme les autres modèles du projet : attributs privés + getters/setters + fromArray() ; aucun SQL
 * (les requêtes PDO sont dans controllers/SMSController.php, l'appel HTTP à Twilio dans controllers/SMSService.php).
 */
class SMSModel
{
    private int $id = 0;
    private ?int $idUtilisateur = null;
    private ?int $idCommande = null;
    private string $telephone = '';
    private string $type = 'commande';
    private string $evenement = '';
    private string $message = '';
    private int $nbSegments = 1;
    private string $statut = 'en_attente';
    private string $modeEnvoi = 'simulation';
    private string $twilioSid = '';
    private string $statutTwilio = '';
    private string $codeErreur = '';
    private string $messageErreur = '';
    private int $tentatives = 0;
    private string $cleUnicite = '';
    private string $dateCreation = '';
    private string $dateEnvoi = '';
    private string $destinataireNom = ''; // jointure avec la table utilisateur

    public function getId(): int { return $this->id; }
    public function getIdUtilisateur(): ?int { return $this->idUtilisateur; }
    public function getIdCommande(): ?int { return $this->idCommande; }
    public function getTelephone(): string { return $this->telephone; }
    public function getType(): string { return $this->type; }
    public function getEvenement(): string { return $this->evenement; }
    public function getMessage(): string { return $this->message; }
    public function getNbSegments(): int { return $this->nbSegments; }
    public function getStatut(): string { return $this->statut; }
    public function getModeEnvoi(): string { return $this->modeEnvoi; }
    public function getTwilioSid(): string { return $this->twilioSid; }
    public function getStatutTwilio(): string { return $this->statutTwilio; }
    public function getCodeErreur(): string { return $this->codeErreur; }
    public function getMessageErreur(): string { return $this->messageErreur; }
    public function getTentatives(): int { return $this->tentatives; }
    public function getCleUnicite(): string { return $this->cleUnicite; }
    public function getDateCreation(): string { return $this->dateCreation; }
    public function getDateEnvoi(): string { return $this->dateEnvoi; }
    public function getDestinataireNom(): string { return $this->destinataireNom; }
    public function isSimulation(): bool { return $this->modeEnvoi === 'simulation'; }
    public function isEchec(): bool { return $this->statut === 'echec'; }

    public function setId(int $id): void { $this->id = $id; }
    public function setIdUtilisateur(?int $id): void { $this->idUtilisateur = $id; }
    public function setIdCommande(?int $id): void { $this->idCommande = $id; }
    public function setTelephone(string $telephone): void { $this->telephone = $telephone; }
    public function setType(string $type): void { $this->type = $type; }
    public function setEvenement(string $evenement): void { $this->evenement = $evenement; }
    public function setMessage(string $message): void { $this->message = $message; }
    public function setNbSegments(int $nb): void { $this->nbSegments = $nb; }
    public function setStatut(string $statut): void { $this->statut = $statut; }
    public function setModeEnvoi(string $mode): void { $this->modeEnvoi = $mode; }
    public function setTwilioSid(string $sid): void { $this->twilioSid = $sid; }
    public function setStatutTwilio(string $statut): void { $this->statutTwilio = $statut; }
    public function setCodeErreur(string $code): void { $this->codeErreur = $code; }
    public function setMessageErreur(string $message): void { $this->messageErreur = $message; }
    public function setTentatives(int $tentatives): void { $this->tentatives = $tentatives; }
    public function setCleUnicite(string $cle): void { $this->cleUnicite = $cle; }
    public function setDateCreation(string $date): void { $this->dateCreation = $date; }
    public function setDateEnvoi(string $date): void { $this->dateEnvoi = $date; }
    public function setDestinataireNom(string $nom): void { $this->destinataireNom = $nom; }

    public static function fromArray(array $row): self
    {
        $s = new self();
        $s->setId((int) ($row['id_sms'] ?? 0));
        $s->setIdUtilisateur(isset($row['id_utilisateur']) ? (int) $row['id_utilisateur'] : null);
        $s->setIdCommande(isset($row['id_commande']) ? (int) $row['id_commande'] : null);
        $s->setTelephone((string) ($row['telephone'] ?? ''));
        $s->setType((string) ($row['type_sms'] ?? 'commande'));
        $s->setEvenement((string) ($row['evenement'] ?? ''));
        $s->setMessage((string) ($row['message'] ?? ''));
        $s->setNbSegments((int) ($row['nb_segments'] ?? 1));
        $s->setStatut((string) ($row['statut'] ?? 'en_attente'));
        $s->setModeEnvoi((string) ($row['mode_envoi'] ?? 'simulation'));
        $s->setTwilioSid((string) ($row['twilio_sid'] ?? ''));
        $s->setStatutTwilio((string) ($row['statut_twilio'] ?? ''));
        $s->setCodeErreur((string) ($row['code_erreur'] ?? ''));
        $s->setMessageErreur((string) ($row['message_erreur'] ?? ''));
        $s->setTentatives((int) ($row['tentatives'] ?? 0));
        $s->setCleUnicite((string) ($row['cle_unicite'] ?? ''));
        $s->setDateCreation((string) ($row['date_creation'] ?? ''));
        $s->setDateEnvoi((string) ($row['date_envoi'] ?? ''));
        $s->setDestinataireNom((string) ($row['destinataire_nom'] ?? ''));
        return $s;
    }
}
