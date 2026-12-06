<?php
/**
 * models/FactureModel.php  —  [AgriNoVa+] MODULE 2 : facturation automatique
 * Représente UNE facture (table facture) et ses lignes (table ligne_facture, fournies par le contrôleur).
 * Attributs privés + getters/setters + fromArray() ; aucun SQL (voir controllers/FactureController.php).
 */
class FactureModel
{
    private int $id = 0;
    private string $numero = '';
    private ?int $idCommande = null;
    private ?int $idClient = null;
    private string $clientNom = '';
    private string $clientEmail = '';
    private string $clientTelephone = '';
    private string $adresseFacturation = '';
    private string $modePaiement = 'espece';
    private float $tauxTva = 19.0;
    private float $montantHt = 0.0;
    private float $montantTva = 0.0;
    private float $montantTtc = 0.0;
    private string $statut = 'en_attente';
    private string $dateFacture = '';
    private string $datePaiement = '';
    private string $dateAnnulation = '';
    private string $motifAnnulation = '';
    private array $lignes = []; // [['designation', 'prix_unitaire', 'quantite', 'montant', 'id_produit'], ...]

    public function getId(): int { return $this->id; }
    public function getNumero(): string { return $this->numero; }
    public function getIdCommande(): ?int { return $this->idCommande; }
    public function getIdClient(): ?int { return $this->idClient; }
    public function getClientNom(): string { return $this->clientNom; }
    public function getClientEmail(): string { return $this->clientEmail; }
    public function getClientTelephone(): string { return $this->clientTelephone; }
    public function getAdresseFacturation(): string { return $this->adresseFacturation; }
    public function getModePaiement(): string { return $this->modePaiement; }
    public function getTauxTva(): float { return $this->tauxTva; }
    public function getMontantHt(): float { return $this->montantHt; }
    public function getMontantTva(): float { return $this->montantTva; }
    public function getMontantTtc(): float { return $this->montantTtc; }
    public function getStatut(): string { return $this->statut; }
    public function getDateFacture(): string { return $this->dateFacture; }
    public function getDatePaiement(): string { return $this->datePaiement; }
    public function getDateAnnulation(): string { return $this->dateAnnulation; }
    public function getMotifAnnulation(): string { return $this->motifAnnulation; }
    public function getLignes(): array { return $this->lignes; }
    public function isEnAttente(): bool { return $this->statut === 'en_attente'; }
    public function isPayee(): bool { return $this->statut === 'payee'; }
    public function isAnnulee(): bool { return $this->statut === 'annulee'; }

    public function setId(int $id): void { $this->id = $id; }
    public function setNumero(string $numero): void { $this->numero = $numero; }
    public function setIdCommande(?int $id): void { $this->idCommande = $id; }
    public function setIdClient(?int $id): void { $this->idClient = $id; }
    public function setClientNom(string $nom): void { $this->clientNom = $nom; }
    public function setClientEmail(string $email): void { $this->clientEmail = $email; }
    public function setClientTelephone(string $tel): void { $this->clientTelephone = $tel; }
    public function setAdresseFacturation(string $adresse): void { $this->adresseFacturation = $adresse; }
    public function setModePaiement(string $mode): void { $this->modePaiement = $mode; }
    public function setTauxTva(float $taux): void { $this->tauxTva = $taux; }
    public function setMontantHt(float $m): void { $this->montantHt = $m; }
    public function setMontantTva(float $m): void { $this->montantTva = $m; }
    public function setMontantTtc(float $m): void { $this->montantTtc = $m; }
    public function setStatut(string $statut): void { $this->statut = $statut; }
    public function setDateFacture(string $d): void { $this->dateFacture = $d; }
    public function setDatePaiement(string $d): void { $this->datePaiement = $d; }
    public function setDateAnnulation(string $d): void { $this->dateAnnulation = $d; }
    public function setMotifAnnulation(string $m): void { $this->motifAnnulation = $m; }
    public function setLignes(array $lignes): void { $this->lignes = $lignes; }

    public static function fromArray(array $row): self
    {
        $f = new self();
        $f->setId((int) ($row['id_facture'] ?? 0));
        $f->setNumero((string) ($row['numero'] ?? ''));
        $f->setIdCommande(isset($row['id_commande']) ? (int) $row['id_commande'] : null);
        $f->setIdClient(isset($row['id_client']) ? (int) $row['id_client'] : null);
        $f->setClientNom((string) ($row['client_nom'] ?? ''));
        $f->setClientEmail((string) ($row['client_email'] ?? ''));
        $f->setClientTelephone((string) ($row['client_telephone'] ?? ''));
        $f->setAdresseFacturation((string) ($row['adresse_facturation'] ?? ''));
        $f->setModePaiement((string) ($row['mode_paiement'] ?? 'espece'));
        $f->setTauxTva((float) ($row['taux_tva'] ?? 19));
        $f->setMontantHt((float) ($row['montant_ht'] ?? 0));
        $f->setMontantTva((float) ($row['montant_tva'] ?? 0));
        $f->setMontantTtc((float) ($row['montant_ttc'] ?? 0));
        $f->setStatut((string) ($row['statut'] ?? 'en_attente'));
        $f->setDateFacture((string) ($row['date_facture'] ?? ''));
        $f->setDatePaiement((string) ($row['date_paiement'] ?? ''));
        $f->setDateAnnulation((string) ($row['date_annulation'] ?? ''));
        $f->setMotifAnnulation((string) ($row['motif_annulation'] ?? ''));
        return $f;
    }
}
