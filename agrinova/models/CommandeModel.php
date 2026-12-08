<?php
/**
 * models/CommandeModel.php
 * Représente UNE commande passée par un agriculteur. Attributs privés + getters/setters uniquement.
 * Les lignes de la commande sont fournies par le contrôleur sous forme de tableau.
 * Livraison : adresse exacte, ville, code postal, téléphone.
 * Paiement  : carte (on ne garde que le titulaire et les 4 derniers chiffres) ou espèces à la livraison.
 */
class CommandeModel
{
    private int $id = 0;
    private int $idAgriculteur = 0;
    private string $dateCommande = '';
    private float $total = 0.0;
    private string $statut = 'en_attente';
    private string $adresse = '';
    private string $ville = '';
    private string $codePostal = '';
    private string $telephone = '';
    private string $modePaiement = 'espece';
    private string $statutPaiement = 'a_payer';
    private string $carteTitulaire = '';
    private string $carteDerniers4 = '';
    private string $agriculteurNom = ''; // jointure avec la table utilisateur
    private array $lignes = [];          // [['id_ligne', 'nom_produit', 'prix_unitaire', 'quantite', 'stock_dispo'], ...]

    public function __construct()
    {
    }

    public function getId(): int { return $this->id; }
    public function getIdAgriculteur(): int { return $this->idAgriculteur; }
    public function getDateCommande(): string { return $this->dateCommande; }
    public function getTotal(): float { return $this->total; }
    public function getStatut(): string { return $this->statut; }
    public function getAdresse(): string { return $this->adresse; }
    public function getVille(): string { return $this->ville; }
    public function getCodePostal(): string { return $this->codePostal; }
    public function getTelephone(): string { return $this->telephone; }
    public function getModePaiement(): string { return $this->modePaiement; }
    public function getStatutPaiement(): string { return $this->statutPaiement; }
    public function getCarteTitulaire(): string { return $this->carteTitulaire; }
    public function getCarteDerniers4(): string { return $this->carteDerniers4; }
    public function getAgriculteurNom(): string { return $this->agriculteurNom; }
    public function getLignes(): array { return $this->lignes; }

    public function setId(int $id): void { $this->id = $id; }
    public function setIdAgriculteur(int $idAgriculteur): void { $this->idAgriculteur = $idAgriculteur; }
    public function setDateCommande(string $dateCommande): void { $this->dateCommande = $dateCommande; }
    public function setTotal(float $total): void { $this->total = $total; }
    public function setStatut(string $statut): void { $this->statut = $statut; }
    public function setAdresse(string $adresse): void { $this->adresse = $adresse; }
    public function setVille(string $ville): void { $this->ville = $ville; }
    public function setCodePostal(string $codePostal): void { $this->codePostal = $codePostal; }
    public function setTelephone(string $telephone): void { $this->telephone = $telephone; }
    public function setModePaiement(string $modePaiement): void { $this->modePaiement = $modePaiement; }
    public function setStatutPaiement(string $statutPaiement): void { $this->statutPaiement = $statutPaiement; }
    public function setCarteTitulaire(string $carteTitulaire): void { $this->carteTitulaire = $carteTitulaire; }
    public function setCarteDerniers4(string $carteDerniers4): void { $this->carteDerniers4 = $carteDerniers4; }
    public function setAgriculteurNom(string $agriculteurNom): void { $this->agriculteurNom = $agriculteurNom; }
    public function setLignes(array $lignes): void { $this->lignes = $lignes; }

    public static function fromArray(array $row): self
    {
        $c = new self();
        $c->setId((int) ($row['id_commande'] ?? 0));
        $c->setIdAgriculteur((int) ($row['id_agriculteur'] ?? 0));
        $c->setDateCommande((string) ($row['date_commande'] ?? ''));
        $c->setTotal((float) ($row['total'] ?? 0));
        $c->setStatut((string) ($row['statut'] ?? 'en_attente'));
        $c->setAdresse((string) ($row['adresse'] ?? ''));
        $c->setVille((string) ($row['ville'] ?? ''));
        $c->setCodePostal((string) ($row['code_postal'] ?? ''));
        $c->setTelephone((string) ($row['telephone'] ?? ''));
        $c->setModePaiement((string) ($row['mode_paiement'] ?? 'espece'));
        $c->setStatutPaiement((string) ($row['statut_paiement'] ?? 'a_payer'));
        $c->setCarteTitulaire((string) ($row['carte_titulaire'] ?? ''));
        $c->setCarteDerniers4((string) ($row['carte_derniers4'] ?? ''));
        $c->setAgriculteurNom((string) ($row['agriculteur_nom'] ?? ''));
        return $c;
    }
}
