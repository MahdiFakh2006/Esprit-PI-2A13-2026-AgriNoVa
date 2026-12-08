<?php
/**
 * controllers/CommandeController.php  —  MODULE 2 : Marketplace
 * Panier (stocké en session) et commandes de l'agriculteur ; suivi des commandes pour l'admin.
 */
require_once __DIR__ . '/AuthController.php';
require_once __DIR__ . '/Validator.php';
require_once __DIR__ . '/../models/ProduitModel.php';
require_once __DIR__ . '/../models/CommandeModel.php';
require_once __DIR__ . '/PromotionController.php'; // [AgriNoVa+] prix promotionnel facturé
require_once __DIR__ . '/StockController.php';     // [AgriNoVa+] stock : message de refus + baisse sans stock négatif

class CommandeController
{
    public const PER_PAGE = 8;
    public const MAX_QTY = 99;
    public const STATUTS = ['en_attente', 'confirmee', 'annulee'];
    public const MODES_PAIEMENT = ['carte', 'espece'];

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    private static function csrfOk(array $post): bool
    {
        return AuthController::verifyCsrfToken($post['csrf_token'] ?? null);
    }

    // ==============================================================
    // PANIER (session) : [id_produit => quantité]
    // ==============================================================

    /** Nombre d'articles dans le panier (affiché dans le menu). */
    public static function cartCount(): int
    {
        return array_sum($_SESSION['panier'] ?? []);
    }

    private function stockOf(int $idProduit): ?int
    {
        $stmt = $this->db->prepare('SELECT stock FROM produit WHERE id_produit = :id');
        $stmt->execute(['id' => $idProduit]);
        $stock = $stmt->fetchColumn();
        return $stock === false ? null : (int) $stock;
    }

    /** Ajoute un produit au panier. Renvoie un message d'erreur ou null. */
    public function addToCart(array $post): ?string
    {
        if (!self::csrfOk($post)) {
            return 'Jeton de sécurité invalide.';
        }
        $id  = (int) ($post['id'] ?? 0);
        $qty = (int) ($post['quantite'] ?? 1);
        $stock = $this->stockOf($id);
        if ($stock === null) {
            return 'Produit introuvable.';
        }
        if ($stock <= 0) {
            return 'Ce produit est en rupture de stock.';
        }
        if ($qty < 1 || $qty > self::MAX_QTY) {
            return 'La quantité doit être comprise entre 1 et ' . self::MAX_QTY . '.';
        }
        $new = ($_SESSION['panier'][$id] ?? 0) + $qty;
        if ($new > $stock) {
            return 'Stock insuffisant : il reste seulement ' . $stock . ' exemplaire(s).';
        }
        $_SESSION['panier'][$id] = $new;
        return null;
    }

    /** Modifie la quantité d'une ligne (0 = retirer). */
    public function updateCart(array $post): ?string
    {
        if (!self::csrfOk($post)) {
            return 'Jeton de sécurité invalide.';
        }
        $id  = (int) ($post['id'] ?? 0);
        $qty = (int) ($post['quantite'] ?? 0);
        if (!isset($_SESSION['panier'][$id])) {
            return 'Ce produit n’est pas dans votre panier.';
        }
        if ($qty <= 0) {
            unset($_SESSION['panier'][$id]);
            return null;
        }
        $stock = $this->stockOf($id);
        if ($stock === null || $qty > min($stock, self::MAX_QTY)) {
            return 'Quantité indisponible (stock : ' . (int) $stock . ').';
        }
        $_SESSION['panier'][$id] = $qty;
        return null;
    }

    public function removeFromCart(array $post): ?string
    {
        if (!self::csrfOk($post)) {
            return 'Jeton de sécurité invalide.';
        }
        unset($_SESSION['panier'][(int) ($post['id'] ?? 0)]);
        return null;
    }

    /** Vide tout le panier : l'agriculteur annule ses achats avant de valider. */
    public function clearCart(array $post): ?string
    {
        if (!self::csrfOk($post)) {
            return 'Jeton de sécurité invalide.';
        }
        if (empty($_SESSION['panier'])) {
            return 'Votre panier est déjà vide.';
        }
        unset($_SESSION['panier']);
        return null;
    }

    /**
     * Contenu détaillé du panier. Les produits supprimés sont retirés automatiquement.
     * @return array{lignes: array, total: float}
     */
    public function cartDetails(): array
    {
        $cart = $_SESSION['panier'] ?? [];
        if (!$cart) {
            return ['lignes' => [], 'total' => 0.0];
        }
        $ids = array_map('intval', array_keys($cart));
        $in = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->db->prepare(
            'SELECT p.*, c.nom AS categorie_nom, \'\' AS vendeur_nom, ' . PromotionController::SQL_COLONNE_PROMO . '
             FROM produit p JOIN categorie c ON p.id_categorie = c.id_categorie
             WHERE p.id_produit IN (' . $in . ')'
        );
        $stmt->execute($ids);
        $lignes = [];
        $total = 0.0;
        $found = [];
        foreach ($stmt->fetchAll() as $row) {
            $p = ProduitModel::fromArray($row);
            $qty = (int) $cart[$p->getId()];
            // [AgriNoVa+] le prix du panier est le prix promotionnel s'il y a une promotion active
            $lignes[] = ['produit' => $p, 'quantite' => $qty, 'sous_total' => round($p->getPrixFinal() * $qty, 2)];
            $total += $p->getPrixFinal() * $qty;
            $found[$p->getId()] = $qty;
        }
        $_SESSION['panier'] = $found; // supprime les produits qui n'existent plus
        return ['lignes' => $lignes, 'total' => round($total, 2)];
    }

    // ==============================================================
    // LIVRAISON + PAIEMENT : contrôles de saisie PHP (le JavaScript ne suffit jamais)
    // ==============================================================

    /** Algorithme de Luhn : détecte un numéro de carte mal tapé. */
    private static function luhnOk(string $number): bool
    {
        $sum = 0;
        $double = false;
        for ($i = strlen($number) - 1; $i >= 0; $i--) {
            $d = (int) $number[$i];
            if ($double) {
                $d *= 2;
                if ($d > 9) {
                    $d -= 9;
                }
            }
            $sum += $d;
            $double = !$double;
        }
        return $sum % 10 === 0;
    }

    /**
     * Valide l'adresse, le téléphone et le mode de paiement.
     * @param bool $carteDejaEnregistree true en modification si la commande a déjà une carte (les champs carte deviennent facultatifs)
     * @return array{0: array, 1: array} [erreurs par champ, données propres]
     */
    private function validateLivraison(array $post, bool $carteDejaEnregistree = false): array
    {
        $errors = [];
        $adresse = trim((string) ($post['adresse'] ?? ''));
        $ville = trim((string) ($post['ville'] ?? ''));
        $cp = trim((string) ($post['code_postal'] ?? ''));
        $tel = (string) ($post['telephone'] ?? '');
        $mode = (string) ($post['mode_paiement'] ?? '');

        if ($adresse === '') {
            $errors['adresse'] = 'L’adresse de livraison est obligatoire.';
        } elseif (textLength($adresse) < 8 || textLength($adresse) > 200) {
            $errors['adresse'] = 'Adresse exacte : 8 à 200 caractères (rue, numéro, immeuble, repère).';
        }
        if ($ville === '') {
            $errors['ville'] = 'La ville est obligatoire.';
        } elseif (!preg_match("/^[\p{L}][\p{L} '\-]{1,59}$/u", $ville)) {
            $errors['ville'] = 'Ville : 2 à 60 lettres (espaces, tirets et apostrophes acceptés).';
        }
        if ($cp === '') {
            $errors['code_postal'] = 'Le code postal est obligatoire.';
        } elseif (!preg_match('/^\d{4}$/', $cp)) {
            $errors['code_postal'] = 'Le code postal doit contenir 4 chiffres.';
        }
        if (($e = Validator::phone($tel)) !== null) {
            $errors['telephone'] = $e;
        }
        if (($e = Validator::inList($mode, self::MODES_PAIEMENT, 'mode de paiement')) !== null) {
            $errors['mode_paiement'] = 'Choisissez un mode de paiement : carte ou espèces.';
        }

        $data = [
            'adresse'         => $adresse,
            'ville'           => $ville,
            'code_postal'     => $cp,
            'telephone'       => Validator::normalizePhone($tel),
            'mode_paiement'   => $mode,
            'carte_titulaire' => null,
            'carte_derniers4' => null,
            'carte_nouvelle'  => false,
        ];

        if ($mode === 'carte') {
            $titulaire = trim((string) ($post['carte_titulaire'] ?? ''));
            $numero = preg_replace('/[\s\-]/', '', (string) ($post['carte_numero'] ?? '')) ?? '';
            $expiration = trim((string) ($post['carte_expiration'] ?? ''));
            $cvv = trim((string) ($post['carte_cvv'] ?? ''));
            $saisie = $titulaire !== '' || $numero !== '' || $expiration !== '' || $cvv !== '';

            // Carte déjà enregistrée et rien de nouveau saisi : on la garde telle quelle
            if ($carteDejaEnregistree && !$saisie) {
                return [$errors, $data];
            }

            if ($titulaire === '') {
                $errors['carte_titulaire'] = 'Le nom du titulaire de la carte est obligatoire.';
            } elseif (!preg_match("/^[\p{L}][\p{L} '\-]{1,59}$/u", $titulaire)) {
                $errors['carte_titulaire'] = 'Titulaire : 2 à 60 lettres (espaces, tirets et apostrophes acceptés).';
            }
            if ($numero === '') {
                $errors['carte_numero'] = 'Le numéro de carte est obligatoire.';
            } elseif (!preg_match('/^\d{13,19}$/', $numero) || !self::luhnOk($numero)) {
                $errors['carte_numero'] = 'Numéro de carte invalide (13 à 19 chiffres).';
            }
            if ($expiration === '') {
                $errors['carte_expiration'] = 'La date d’expiration est obligatoire.';
            } elseif (!preg_match('#^(0[1-9]|1[0-2])/(\d{2})$#', $expiration, $m)) {
                $errors['carte_expiration'] = 'Format attendu : MM/AA (ex : 09/28).';
            } else {
                // La carte est valable jusqu'à la fin du mois indiqué
                $fin = new DateTimeImmutable(sprintf('20%s-%s-01 00:00:00', $m[2], $m[1]));
                if ($fin->modify('last day of this month')->setTime(23, 59, 59) < new DateTimeImmutable('now')) {
                    $errors['carte_expiration'] = 'Cette carte est expirée.';
                }
            }
            if ($cvv === '') {
                $errors['carte_cvv'] = 'Le code de sécurité (CVV) est obligatoire.';
            } elseif (!preg_match('/^\d{3,4}$/', $cvv)) {
                $errors['carte_cvv'] = 'Le CVV contient 3 ou 4 chiffres.';
            }

            if (!isset($errors['carte_titulaire'], $errors['carte_numero'])) {
                $data['carte_titulaire'] = $titulaire;
                $data['carte_derniers4'] = substr($numero, -4);
                $data['carte_nouvelle'] = true;
            }
        }
        return [$errors, $data];
    }

    // ==============================================================
    // COMMANDE : valide le panier (transaction : tout ou rien)
    // ==============================================================

    /** @return array [erreurs (champ => message, 'global' => message général), id de la commande|null] */
    public function placeOrder(array $post, int $idAgriculteur): array
    {
        if (!self::csrfOk($post)) {
            return [['global' => 'Jeton de sécurité invalide.'], null];
        }
        $cart = $_SESSION['panier'] ?? [];
        if (!$cart) {
            return [['global' => 'Votre panier est vide.'], null];
        }
        [$errors, $d] = $this->validateLivraison($post);
        if ($errors) {
            return [$errors, null];
        }
        $paye = $d['mode_paiement'] === 'carte';

        $this->db->beginTransaction();
        try {
            $lignes = [];
            $total = 0.0;
            foreach ($cart as $id => $qty) {
                // FOR UPDATE : verrouille la ligne pour éviter que deux clients achètent le dernier exemplaire
                $stmt = $this->db->prepare('SELECT p.id_produit, p.nom, p.prix, p.stock, ' . PromotionController::SQL_COLONNE_PROMO
                    . ' FROM produit p WHERE p.id_produit = :id FOR UPDATE');
                $stmt->execute(['id' => (int) $id]);
                $p = $stmt->fetch();
                if (!$p) {
                    $this->db->rollBack();
                    return [['global' => 'Un produit de votre panier n’existe plus. Vérifiez votre panier.'], null];
                }
                if ((int) $p['stock'] < (int) $qty) {
                    $this->db->rollBack();
                    // [AgriNoVa+] commande refusée avec un message explicatif (quantité demandée / disponible)
                    return [['global' => StockController::messageInsuffisant((string) $p['nom'], (int) $qty, (int) $p['stock'])], null];
                }
                // [AgriNoVa+] prix facturé = prix promotionnel si une promotion est active aujourd'hui
                $prixFinal = ProduitModel::calculerPrixPromo((float) $p['prix'], (int) $p['promo_pourcentage']);
                $lignes[] = [$p, (int) $qty, $prixFinal];
                $total += $prixFinal * (int) $qty;
            }

            $this->db->prepare(
                'INSERT INTO commande (id_agriculteur, total, adresse, ville, code_postal, telephone,
                                       mode_paiement, statut_paiement, carte_titulaire, carte_derniers4)
                 VALUES (:a, :t, :adr, :v, :cp, :tel, :mode, :sp, :ct, :c4)'
            )->execute([
                'a' => $idAgriculteur, 't' => round($total, 2),
                'adr' => $d['adresse'], 'v' => $d['ville'], 'cp' => $d['code_postal'], 'tel' => $d['telephone'],
                'mode' => $d['mode_paiement'], 'sp' => $paye ? 'paye' : 'a_payer',
                'ct' => $d['carte_titulaire'], 'c4' => $d['carte_derniers4'],
            ]);
            $idCommande = (int) $this->db->lastInsertId();

            $insLigne = $this->db->prepare(
                'INSERT INTO ligne_commande (id_commande, id_produit, nom_produit, prix_unitaire, quantite)
                 VALUES (:c, :p, :n, :prix, :q)'
            );
            foreach ($lignes as [$p, $qty, $prixFinal]) {
                $insLigne->execute(['c' => $idCommande, 'p' => $p['id_produit'], 'n' => $p['nom'], 'prix' => $prixFinal, 'q' => $qty]);
                // [AgriNoVa+] le stock diminue automatiquement ; l'UPDATE gardé empêche tout stock négatif
                if (!StockController::decrementer($this->db, (int) $p['id_produit'], $qty)) {
                    throw new RuntimeException('Stock insuffisant pour le produit ' . $p['id_produit']);
                }
            }
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('Erreur commande : ' . $e->getMessage());
            return [['global' => 'Une erreur est survenue, la commande n’a pas été enregistrée.'], null];
        }
        unset($_SESSION['panier']);
        return [[], $idCommande];
    }

    // ==============================================================
    // LECTURE des commandes
    // ==============================================================

    private function loadLines(array $commandes): array
    {
        if (!$commandes) {
            return [];
        }
        $ids = array_map(fn(CommandeModel $c) => $c->getId(), $commandes);
        $in = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->db->prepare(
            'SELECT l.*, p.stock AS stock_dispo FROM ligne_commande l
             LEFT JOIN produit p ON p.id_produit = l.id_produit
             WHERE l.id_commande IN (' . $in . ') ORDER BY l.id_ligne'
        );
        $stmt->execute($ids);
        $byOrder = [];
        foreach ($stmt->fetchAll() as $l) {
            $byOrder[(int) $l['id_commande']][] = $l;
        }
        foreach ($commandes as $c) {
            $c->setLignes($byOrder[$c->getId()] ?? []);
        }
        return $commandes;
    }

    /** @return CommandeModel[] commandes de l'agriculteur connecté */
    public function myOrders(int $idAgriculteur): array
    {
        $stmt = $this->db->prepare(
            "SELECT c.*, CONCAT(u.prenom, ' ', u.nom) AS agriculteur_nom
             FROM commande c JOIN utilisateur u ON c.id_agriculteur = u.id_utilisateur
             WHERE c.id_agriculteur = :id ORDER BY c.date_commande DESC, c.id_commande DESC"
        );
        $stmt->execute(['id' => $idAgriculteur]);
        return $this->loadLines(array_map([CommandeModel::class, 'fromArray'], $stmt->fetchAll()));
    }

    /** Liste paginée pour le Back Office (filtre par statut). */
    public function search(array $query): array
    {
        $statut = (string) ($query['statut'] ?? '');
        $page   = max(1, (int) ($query['page'] ?? 1));
        $where = '';
        $params = [];
        if (in_array($statut, self::STATUTS, true)) {
            $where = ' WHERE c.statut = :statut';
            $params['statut'] = $statut;
        } else {
            $statut = '';
        }
        $count = $this->db->prepare('SELECT COUNT(*) FROM commande c' . $where);
        $count->execute($params);
        $total = (int) $count->fetchColumn();
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page  = min($page, $pages);

        $stmt = $this->db->prepare(
            "SELECT c.*, CONCAT(u.prenom, ' ', u.nom) AS agriculteur_nom
             FROM commande c JOIN utilisateur u ON c.id_agriculteur = u.id_utilisateur"
            . $where . ' ORDER BY c.date_commande DESC, c.id_commande DESC LIMIT ' . self::PER_PAGE
            . ' OFFSET ' . (($page - 1) * self::PER_PAGE)
        );
        $stmt->execute($params);
        $commandes = $this->loadLines(array_map([CommandeModel::class, 'fromArray'], $stmt->fetchAll()));
        return compact('commandes', 'total', 'page', 'pages', 'statut');
    }

    // ==============================================================
    // CHANGEMENT DE STATUT : confirmer / annuler (l'annulation remet le stock)
    // $ownerId : l'agriculteur ne peut annuler que ses propres commandes (admin : null)
    // ==============================================================

    public function changeStatus(int $id, string $newStatus, array $post, ?int $ownerId): ?string
    {
        if (!self::csrfOk($post)) {
            return 'Jeton de sécurité invalide.';
        }
        if (!in_array($newStatus, ['confirmee', 'annulee'], true)) {
            return 'Statut non autorisé.';
        }
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('SELECT * FROM commande WHERE id_commande = :id FOR UPDATE');
            $stmt->execute(['id' => $id]);
            $c = $stmt->fetch();
            if (!$c || ($ownerId !== null && (int) $c['id_agriculteur'] !== $ownerId)) {
                $this->db->rollBack();
                return 'Commande introuvable.';
            }
            if ($c['statut'] !== 'en_attente') {
                $this->db->rollBack();
                return 'Seule une commande en attente peut changer de statut.';
            }
            if ($newStatus === 'annulee') {
                $this->db->prepare(
                    'UPDATE produit p JOIN ligne_commande l ON l.id_produit = p.id_produit
                     SET p.stock = p.stock + l.quantite WHERE l.id_commande = :id'
                )->execute(['id' => $id]);
            }
            $this->db->prepare(
                "UPDATE commande SET statut = :s,
                        statut_paiement = IF(:s2 = 'annulee' AND statut_paiement = 'paye', 'rembourse', statut_paiement)
                 WHERE id_commande = :id"
            )->execute(['s' => $newStatus, 's2' => $newStatus, 'id' => $id]);
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('Erreur statut commande : ' . $e->getMessage());
            return 'Une erreur est survenue.';
        }
        return null;
    }

    // ==============================================================
    // [AgriNoVa+] SUIVI DE LIVRAISON d'une commande confirmée : expédiée → livrée
    // (colonne commande.statut_livraison, voir database/m2_sms_notifications.sql).
    // Le statut principal (en_attente / confirmee / annulee) et les méthodes ci-dessus ne changent pas.
    // À la livraison d'une commande payable en espèces, le paiement est considéré comme encaissé.
    // ==============================================================

    public const STATUTS_LIVRAISON = ['expediee', 'livree'];

    public static function livraisonLabel(?string $etape): string
    {
        return ['expediee' => 'Expédiée', 'livree' => 'Livrée'][$etape ?? ''] ?? 'En préparation';
    }

    public function changeDeliveryStatus(int $id, string $etape, array $post): ?string
    {
        if (!self::csrfOk($post)) {
            return 'Jeton de sécurité invalide.';
        }
        if (!in_array($etape, self::STATUTS_LIVRAISON, true)) {
            return 'Étape de livraison non autorisée.';
        }
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('SELECT statut, statut_livraison, mode_paiement, statut_paiement FROM commande WHERE id_commande = :id FOR UPDATE');
            $stmt->execute(['id' => $id]);
            $c = $stmt->fetch();
            if (!$c) {
                $this->db->rollBack();
                return 'Commande introuvable.';
            }
            if ($c['statut'] !== 'confirmee') {
                $this->db->rollBack();
                return 'Seule une commande confirmée peut être expédiée ou livrée.';
            }
            $attendu = $etape === 'expediee' ? null : 'expediee'; // ordre imposé : confirmée → expédiée → livrée
            if ($c['statut_livraison'] !== $attendu) {
                $this->db->rollBack();
                return $etape === 'expediee' ? 'Cette commande a déjà été expédiée.' : 'La commande doit d’abord être marquée « expédiée ».';
            }
            $encaisser = $etape === 'livree' && $c['mode_paiement'] === 'espece' && $c['statut_paiement'] === 'a_payer';
            $this->db->prepare(
                'UPDATE commande SET statut_livraison = :e' . ($encaisser ? ", statut_paiement = 'paye'" : '') . ' WHERE id_commande = :id'
            )->execute(['e' => $etape, 'id' => $id]);
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('Erreur livraison commande : ' . $e->getMessage());
            return 'Suivi de livraison indisponible (avez-vous exécuté database/m2_sms_notifications.sql ?).';
        }
        return null;
    }

    /** @return array<int, ?string> [id_commande => statut_livraison] pour l'affichage des listes */
    public function deliveryStatuses(array $ids): array
    {
        $ids = array_values(array_filter(array_map('intval', $ids)));
        if (!$ids) {
            return [];
        }
        try {
            $in = implode(',', array_fill(0, count($ids), '?'));
            $stmt = $this->db->prepare('SELECT id_commande, statut_livraison FROM commande WHERE id_commande IN (' . $in . ')');
            $stmt->execute($ids);
            $map = [];
            foreach ($stmt->fetchAll() as $r) {
                $map[(int) $r['id_commande']] = $r['statut_livraison'];
            }
            return $map;
        } catch (Throwable $e) {
            return []; // colonne absente (migration non exécutée) : les pages restent fonctionnelles
        }
    }

    // ==============================================================
    // READ d'UNE commande (pour le formulaire de modification)
    // $ownerId : l'agriculteur ne voit que ses commandes (admin : null)
    // ==============================================================

    public function findOrder(int $id, ?int $ownerId): ?CommandeModel
    {
        $stmt = $this->db->prepare(
            "SELECT c.*, CONCAT(u.prenom, ' ', u.nom) AS agriculteur_nom
             FROM commande c JOIN utilisateur u ON c.id_agriculteur = u.id_utilisateur
             WHERE c.id_commande = :id"
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        if (!$row || ($ownerId !== null && (int) $row['id_agriculteur'] !== $ownerId)) {
            return null;
        }
        return $this->loadLines([CommandeModel::fromArray($row)])[0];
    }

    // ==============================================================
    // UPDATE : modifier livraison, paiement et quantités tant que la commande est « en attente »
    // Le stock est recalculé dans la même transaction.
    // @return array erreurs (vide = succès)
    // ==============================================================

    public function updateOrder(int $id, array $post, ?int $ownerId): array
    {
        if (!self::csrfOk($post)) {
            return ['global' => 'Jeton de sécurité invalide.'];
        }
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('SELECT * FROM commande WHERE id_commande = :id FOR UPDATE');
            $stmt->execute(['id' => $id]);
            $c = $stmt->fetch();
            if (!$c || ($ownerId !== null && (int) $c['id_agriculteur'] !== $ownerId)) {
                $this->db->rollBack();
                return ['global' => 'Commande introuvable.'];
            }
            if ($c['statut'] !== 'en_attente') {
                $this->db->rollBack();
                return ['global' => 'Seule une commande en attente peut être modifiée.'];
            }

            $carteExiste = $c['mode_paiement'] === 'carte' && (string) $c['carte_derniers4'] !== '';
            [$errors, $d] = $this->validateLivraison($post, $carteExiste);
            if ($errors) {
                $this->db->rollBack();
                return $errors;
            }

            // --- quantités : on prépare tout, on n'écrit qu'après avoir tout vérifié ---
            $stmt = $this->db->prepare('SELECT * FROM ligne_commande WHERE id_commande = :id ORDER BY id_ligne');
            $stmt->execute(['id' => $id]);
            $plan = [];
            $total = 0.0;
            $restantes = 0;
            $quantites = is_array($post['quantites'] ?? null) ? $post['quantites'] : [];
            foreach ($stmt->fetchAll() as $l) {
                $ancienne = (int) $l['quantite'];
                $saisie = $quantites[$l['id_ligne']] ?? $ancienne;
                if (!is_scalar($saisie) || !preg_match('/^\d{1,3}$/', (string) $saisie) || (int) $saisie > self::MAX_QTY) {
                    $this->db->rollBack();
                    return ['global' => 'Quantité invalide pour « ' . $l['nom_produit'] . ' » (entier de 0 à ' . self::MAX_QTY . ').'];
                }
                $nouvelle = (int) $saisie;
                $diff = $nouvelle - $ancienne;
                if ($diff > 0) {
                    $s2 = $l['id_produit'] === null ? false : $this->db->prepare('SELECT stock FROM produit WHERE id_produit = :p FOR UPDATE');
                    if ($s2 === false) {
                        $this->db->rollBack();
                        return ['global' => 'Le produit « ' . $l['nom_produit'] . ' » n’existe plus : sa quantité ne peut pas augmenter.'];
                    }
                    $s2->execute(['p' => (int) $l['id_produit']]);
                    $stock = (int) $s2->fetchColumn();
                    if ($stock < $diff) {
                        $this->db->rollBack();
                        return ['global' => 'Stock insuffisant pour « ' . $l['nom_produit'] . ' » (encore ' . $stock . ' disponible(s) en plus).'];
                    }
                }
                if ($nouvelle > 0) {
                    $restantes++;
                    $total += (float) $l['prix_unitaire'] * $nouvelle;
                }
                $plan[] = [$l, $nouvelle, $diff];
            }
            if ($restantes === 0) {
                $this->db->rollBack();
                return ['global' => 'Une commande doit contenir au moins un article. Pour l’effacer, utilisez « Supprimer ».'];
            }

            $updLigne = $this->db->prepare('UPDATE ligne_commande SET quantite = :q WHERE id_ligne = :l');
            $delLigne = $this->db->prepare('DELETE FROM ligne_commande WHERE id_ligne = :l');
            $updStock = $this->db->prepare('UPDATE produit SET stock = stock - :diff WHERE id_produit = :p');
            foreach ($plan as [$l, $nouvelle, $diff]) {
                if ($diff === 0) {
                    continue;
                }
                if ($nouvelle === 0) {
                    $delLigne->execute(['l' => $l['id_ligne']]);
                } else {
                    $updLigne->execute(['q' => $nouvelle, 'l' => $l['id_ligne']]);
                }
                if ($l['id_produit'] !== null) {
                    $updStock->execute(['diff' => $diff, 'p' => (int) $l['id_produit']]); // diff négatif = remise en stock
                }
            }

            // --- paiement : carte = payé (simulation), espèces = à payer à la livraison ---
            if ($d['mode_paiement'] === 'carte') {
                $titulaire = $d['carte_nouvelle'] ? $d['carte_titulaire'] : $c['carte_titulaire'];
                $derniers4 = $d['carte_nouvelle'] ? $d['carte_derniers4'] : $c['carte_derniers4'];
                $statutPaiement = 'paye';
            } else {
                $titulaire = $derniers4 = null;
                $statutPaiement = 'a_payer';
            }
            $this->db->prepare(
                'UPDATE commande SET adresse = :adr, ville = :v, code_postal = :cp, telephone = :tel, total = :t,
                        mode_paiement = :mode, statut_paiement = :sp, carte_titulaire = :ct, carte_derniers4 = :c4
                 WHERE id_commande = :id'
            )->execute([
                'adr' => $d['adresse'], 'v' => $d['ville'], 'cp' => $d['code_postal'], 'tel' => $d['telephone'], 't' => $total,
                'mode' => $d['mode_paiement'], 'sp' => $statutPaiement, 'ct' => $titulaire, 'c4' => $derniers4, 'id' => $id,
            ]);
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('Erreur modification commande : ' . $e->getMessage());
            return ['global' => 'Une erreur est survenue, la commande n’a pas été modifiée.'];
        }
        return [];
    }

    // ==============================================================
    // DELETE : supprimer une commande (le stock d'une commande « en attente » est remis)
    // L'agriculteur ne peut pas supprimer une commande déjà confirmée ; l'admin le peut.
    // ==============================================================

    public function deleteOrder(int $id, array $post, ?int $ownerId): ?string
    {
        if (!self::csrfOk($post)) {
            return 'Jeton de sécurité invalide.';
        }
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('SELECT * FROM commande WHERE id_commande = :id FOR UPDATE');
            $stmt->execute(['id' => $id]);
            $c = $stmt->fetch();
            if (!$c || ($ownerId !== null && (int) $c['id_agriculteur'] !== $ownerId)) {
                $this->db->rollBack();
                return 'Commande introuvable.';
            }
            if ($ownerId !== null && $c['statut'] === 'confirmee') {
                $this->db->rollBack();
                return 'Une commande confirmée ne peut plus être supprimée. Contactez l’administrateur.';
            }
            if ($c['statut'] === 'en_attente') {
                $this->db->prepare(
                    'UPDATE produit p JOIN ligne_commande l ON l.id_produit = p.id_produit
                     SET p.stock = p.stock + l.quantite WHERE l.id_commande = :id'
                )->execute(['id' => $id]);
            }
            // ligne_commande est supprimée automatiquement (ON DELETE CASCADE)
            $this->db->prepare('DELETE FROM commande WHERE id_commande = :id')->execute(['id' => $id]);
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('Erreur suppression commande : ' . $e->getMessage());
            return 'Une erreur est survenue.';
        }
        return null;
    }
}
