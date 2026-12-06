<?php
/**
 * controllers/FactureController.php  —  [AgriNoVa+] MODULE 2 : système intelligent de facturation automatique
 *
 * Règles métier :
 *  - une facture est générée AUTOMATIQUEMENT quand une commande est validée (statut « confirmee ») ;
 *    à partir de là la commande n'est plus modifiable dans le Marketplace, donc la facture reste cohérente ;
 *  - une seule facture par commande (contrainte UNIQUE + vérification sous verrou) ;
 *  - numéro unique et continu par année : FAC-2026-001, FAC-2026-002… ;
 *  - client (utilisateur + adresse de la commande), produits, quantités et prix lus en BASE (ligne_commande),
 *    jamais dans le formulaire ; le total est recalculé à partir des lignes ;
 *  - statut : « payee » si la commande est déjà payée (carte) ou dès qu'elle est encaissée (espèces à la livraison),
 *    sinon « en_attente » ; « annulee » par l'admin (motif obligatoire) ou si la commande est supprimée ;
 *  - une facture payée ou annulée est définitive (et les montants/lignes sont protégés par des déclencheurs SQL) ;
 *  - un client ne voit QUE ses factures ; l'admin voit tout.
 */
require_once __DIR__ . '/AuthController.php';
require_once __DIR__ . '/PDFService.php';
require_once __DIR__ . '/../models/FactureModel.php';

class FactureController
{
    public const STATUTS = ['en_attente', 'payee', 'annulee'];
    public const PREFIXE = 'FAC';
    public const TAUX_TVA = 19.0;   // TVA tunisienne standard ; les prix du Marketplace sont TTC
    public const PER_PAGE = 10;

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    private static function csrfOk(array $post): bool
    {
        return AuthController::verifyCsrfToken($post['csrf_token'] ?? null);
    }

    public static function statutLabel(string $statut): string
    {
        return ['en_attente' => 'En attente', 'payee' => 'Payée', 'annulee' => 'Annulée'][$statut] ?? ucfirst($statut);
    }

    // ==============================================================
    // GÉNÉRATION AUTOMATIQUE
    // ==============================================================

    /**
     * Crée la facture d'une commande confirmée (idempotent : ne fait rien si elle existe déjà).
     * @return string|null message d'erreur, null si la facture existe (créée maintenant ou avant)
     */
    public function genererPourCommande(int $idCommande, int $tentative = 0): ?string
    {
        try {
            $this->db->beginTransaction();
            $stmt = $this->db->prepare(
                "SELECT c.*, u.nom, u.prenom, u.email, u.telephone AS telephone_compte
                 FROM commande c JOIN utilisateur u ON u.id_utilisateur = c.id_agriculteur
                 WHERE c.id_commande = :id FOR UPDATE"
            );
            $stmt->execute(['id' => $idCommande]);
            $c = $stmt->fetch();
            if (!$c) {
                $this->db->rollBack();
                return 'Commande introuvable.';
            }
            if ($c['statut'] !== 'confirmee') {
                $this->db->rollBack();
                return 'Seule une commande confirmée peut être facturée.';
            }
            $existe = $this->db->prepare('SELECT id_facture FROM facture WHERE id_commande = :id');
            $existe->execute(['id' => $idCommande]);
            if ($existe->fetchColumn() !== false) {
                $this->db->rollBack();
                return null; // déjà facturée : jamais de deuxième facture
            }

            // Lignes et montants : uniquement depuis la base
            $lignesStmt = $this->db->prepare('SELECT id_produit, nom_produit, prix_unitaire, quantite FROM ligne_commande WHERE id_commande = :id ORDER BY id_ligne');
            $lignesStmt->execute(['id' => $idCommande]);
            $lignes = $lignesStmt->fetchAll();
            if (!$lignes) {
                $this->db->rollBack();
                return 'Commande sans article : facture impossible.';
            }
            $ttc = 0.0;
            foreach ($lignes as &$l) {
                $l['montant'] = round((float) $l['prix_unitaire'] * (int) $l['quantite'], 2);
                $ttc += $l['montant'];
            }
            unset($l);
            $ttc = round($ttc, 2);
            if (abs($ttc - (float) $c['total']) > 0.01) {
                error_log("Facture commande $idCommande : total commande {$c['total']} ≠ somme des lignes $ttc (les lignes font foi).");
            }
            $ht = round($ttc / (1 + self::TAUX_TVA / 100), 2);
            $tva = round($ttc - $ht, 2);

            // Numéro FAC-AAAA-NNN : séquence lue sous verrou (FOR UPDATE) pour éviter deux numéros identiques
            $annee = (int) date('Y');
            $seqStmt = $this->db->prepare('SELECT COALESCE(MAX(sequence), 0) + 1 FROM facture WHERE annee = :a FOR UPDATE');
            $seqStmt->execute(['a' => $annee]);
            $sequence = (int) $seqStmt->fetchColumn();
            $numero = sprintf('%s-%d-%03d', self::PREFIXE, $annee, $sequence);

            $adresse = trim((string) $c['adresse']) !== ''
                ? $c['adresse'] . ', ' . $c['code_postal'] . ' ' . $c['ville']
                : '';
            $payee = $c['statut_paiement'] === 'paye';
            $this->db->prepare(
                'INSERT INTO facture (numero, annee, sequence, id_commande, id_client, client_nom, client_email, client_telephone,
                                      adresse_facturation, mode_paiement, taux_tva, montant_ht, montant_tva, montant_ttc, statut, date_paiement)
                 VALUES (:num, :annee, :seq, :cmd, :client, :nom, :email, :tel, :adr, :mode, :taux, :ht, :tva, :ttc, :statut, ' . ($payee ? 'NOW()' : 'NULL') . ')'
            )->execute([
                'num' => $numero, 'annee' => $annee, 'seq' => $sequence, 'cmd' => $idCommande, 'client' => (int) $c['id_agriculteur'],
                'nom' => mb_substr(trim($c['prenom'] . ' ' . $c['nom']), 0, 101), 'email' => (string) $c['email'],
                'tel' => mb_substr((string) ($c['telephone'] !== '' ? $c['telephone'] : $c['telephone_compte']), 0, 20),
                'adr' => mb_substr($adresse, 0, 300), 'mode' => $c['mode_paiement'] === 'carte' ? 'carte' : 'espece',
                'taux' => self::TAUX_TVA, 'ht' => $ht, 'tva' => $tva, 'ttc' => $ttc, 'statut' => $payee ? 'payee' : 'en_attente',
            ]);
            $idFacture = (int) $this->db->lastInsertId();

            $ins = $this->db->prepare(
                'INSERT INTO ligne_facture (id_facture, id_produit, designation, prix_unitaire, quantite, montant)
                 VALUES (:f, :p, :d, :pu, :q, :m)'
            );
            foreach ($lignes as $l) {
                $ins->execute([
                    'f' => $idFacture, 'p' => $l['id_produit'] !== null ? (int) $l['id_produit'] : null, 'd' => $l['nom_produit'],
                    'pu' => $l['prix_unitaire'], 'q' => (int) $l['quantite'], 'm' => $l['montant'],
                ]);
            }
            $this->db->commit();
            return null;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            if ($e instanceof PDOException && $e->getCode() === '23000') {
                if (str_contains($e->getMessage(), 'uq_facture_commande')) {
                    return null; // course : une autre requête vient de créer la facture de cette commande
                }
                if ($tentative < 3) {
                    return $this->genererPourCommande($idCommande, $tentative + 1); // numéro pris entre-temps : on recommence
                }
            }
            error_log('Erreur génération facture commande ' . $idCommande . ' : ' . $e->getMessage());
            return 'La facture n’a pas pu être générée (avez-vous exécuté database/m2_factures.sql ?).';
        }
    }

    /** Back Office : génère les factures des commandes confirmées qui n'en ont pas encore (ex. anciennes commandes). */
    public function genererManquantes(array $post): array
    {
        if (!self::csrfOk($post)) {
            return [0, 'Jeton de sécurité invalide.'];
        }
        $ids = $this->db->query(
            "SELECT c.id_commande FROM commande c LEFT JOIN facture f ON f.id_commande = c.id_commande
             WHERE c.statut = 'confirmee' AND f.id_facture IS NULL ORDER BY c.date_commande, c.id_commande"
        )->fetchAll(PDO::FETCH_COLUMN);
        $nb = 0;
        foreach ($ids as $id) {
            if ($this->genererPourCommande((int) $id) === null) {
                $nb++;
            }
        }
        return [$nb, null];
    }

    // ==============================================================
    // SYNCHRONISATION avec les commandes
    // ==============================================================

    /** Après la livraison : si la commande est désormais payée (espèces encaissées), la facture passe à « payée ». */
    public function synchroniserPaiement(int $idCommande): void
    {
        try {
            $this->db->prepare(
                "UPDATE facture f JOIN commande c ON c.id_commande = f.id_commande
                 SET f.statut = 'payee', f.date_paiement = NOW()
                 WHERE f.id_commande = :id AND f.statut = 'en_attente' AND c.statut_paiement = 'paye'"
            )->execute(['id' => $idCommande]);
        } catch (Throwable $e) {
            error_log('Synchronisation facture ' . $idCommande . ' : ' . $e->getMessage());
        }
    }

    public function idPourCommande(int $idCommande): ?int
    {
        try {
            $stmt = $this->db->prepare('SELECT id_facture FROM facture WHERE id_commande = :id');
            $stmt->execute(['id' => $idCommande]);
            $id = $stmt->fetchColumn();
            return $id === false ? null : (int) $id;
        } catch (Throwable $e) {
            return null;
        }
    }

    /** La commande a été supprimée par l'admin : la facture est conservée (historique) mais annulée. */
    public function annulerSuiteSuppression(?int $idFacture, int $idCommande): void
    {
        if ($idFacture === null) {
            return;
        }
        try {
            $this->db->prepare(
                "UPDATE facture SET statut = 'annulee', date_annulation = NOW(), motif_annulation = :m
                 WHERE id_facture = :id AND statut <> 'annulee'"
            )->execute(['m' => 'Commande n° ' . $idCommande . ' supprimée par l’administrateur.', 'id' => $idFacture]);
        } catch (Throwable $e) {
            error_log('Annulation facture ' . $idFacture . ' : ' . $e->getMessage());
        }
    }

    /** @return array<int, array{id: int, numero: string, statut: string}> [id_commande => facture] */
    public function mapParCommande(array $ids): array
    {
        $ids = array_values(array_filter(array_map('intval', $ids)));
        if (!$ids) {
            return [];
        }
        try {
            $in = implode(',', array_fill(0, count($ids), '?'));
            $stmt = $this->db->prepare('SELECT id_facture, id_commande, numero, statut FROM facture WHERE id_commande IN (' . $in . ')');
            $stmt->execute($ids);
            $map = [];
            foreach ($stmt->fetchAll() as $r) {
                $map[(int) $r['id_commande']] = ['id' => (int) $r['id_facture'], 'numero' => (string) $r['numero'], 'statut' => (string) $r['statut']];
            }
            return $map;
        } catch (Throwable $e) {
            return []; // table absente (migration non exécutée) : la liste des commandes reste fonctionnelle
        }
    }

    // ==============================================================
    // LECTURE
    // ==============================================================

    /** Une facture avec ses lignes. $ownerId : un client n'accède qu'à SES factures (admin : null). */
    public function find(int $id, ?int $ownerId): ?FactureModel
    {
        $stmt = $this->db->prepare('SELECT * FROM facture WHERE id_facture = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        if (!$row || ($ownerId !== null && (int) ($row['id_client'] ?? 0) !== $ownerId)) {
            return null;
        }
        $f = FactureModel::fromArray($row);
        $l = $this->db->prepare('SELECT * FROM ligne_facture WHERE id_facture = :id ORDER BY id_ligne_facture');
        $l->execute(['id' => $id]);
        $f->setLignes($l->fetchAll());
        return $f;
    }

    /** @return FactureModel[] factures du client connecté */
    public function mesFactures(int $idClient): array
    {
        $stmt = $this->db->prepare('SELECT * FROM facture WHERE id_client = :id ORDER BY date_facture DESC, id_facture DESC');
        $stmt->execute(['id' => $idClient]);
        return array_map([FactureModel::class, 'fromArray'], $stmt->fetchAll());
    }

    public function search(array $query): array
    {
        $statut = (string) ($query['statut'] ?? '');
        $q = trim((string) ($query['q'] ?? ''));
        $annee = (int) ($query['annee'] ?? 0);
        $page = max(1, (int) ($query['page'] ?? 1));
        $where = [];
        $params = [];
        if (in_array($statut, self::STATUTS, true)) {
            $where[] = 'statut = :statut';
            $params['statut'] = $statut;
        } else {
            $statut = '';
        }
        if ($q !== '') {
            $where[] = '(numero LIKE :q1 OR client_nom LIKE :q2 OR client_email LIKE :q3 OR id_commande = :qid)';
            $params['q1'] = $params['q2'] = $params['q3'] = '%' . $q . '%';
            $params['qid'] = ctype_digit($q) ? (int) $q : -1;
        }
        if ($annee >= 2000 && $annee <= 2100) {
            $where[] = 'annee = :annee';
            $params['annee'] = $annee;
        } else {
            $annee = 0;
        }
        $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
        $count = $this->db->prepare('SELECT COUNT(*) FROM facture' . $whereSql);
        $count->execute($params);
        $total = (int) $count->fetchColumn();
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min($page, $pages);
        $stmt = $this->db->prepare(
            'SELECT * FROM facture' . $whereSql . ' ORDER BY annee DESC, sequence DESC LIMIT ' . self::PER_PAGE
            . ' OFFSET ' . (($page - 1) * self::PER_PAGE)
        );
        $stmt->execute($params);
        $factures = array_map([FactureModel::class, 'fromArray'], $stmt->fetchAll());
        $annees = array_map('intval', $this->db->query('SELECT DISTINCT annee FROM facture ORDER BY annee DESC')->fetchAll(PDO::FETCH_COLUMN));
        return compact('factures', 'total', 'page', 'pages', 'statut', 'q', 'annee', 'annees');
    }

    public function stats(): array
    {
        $row = $this->db->query(
            "SELECT COUNT(*) AS nb,
                    COALESCE(SUM(CASE WHEN statut = 'payee' THEN montant_ttc END), 0) AS encaisse,
                    COALESCE(SUM(CASE WHEN statut = 'en_attente' THEN montant_ttc END), 0) AS attente,
                    COALESCE(SUM(statut = 'annulee'), 0) AS annulees
             FROM facture"
        )->fetch();
        $manquantes = (int) $this->db->query(
            "SELECT COUNT(*) FROM commande c LEFT JOIN facture f ON f.id_commande = c.id_commande
             WHERE c.statut = 'confirmee' AND f.id_facture IS NULL"
        )->fetchColumn();
        return [
            'nb' => (int) $row['nb'], 'encaisse' => (float) $row['encaisse'], 'attente' => (float) $row['attente'],
            'annulees' => (int) $row['annulees'], 'manquantes' => $manquantes,
        ];
    }

    // ==============================================================
    // ACTIONS ADMIN : encaisser / annuler (une facture payée ou annulée est définitive)
    // ==============================================================

    public function marquerPayee(int $id, array $post): ?string
    {
        if (!self::csrfOk($post)) {
            return 'Jeton de sécurité invalide.';
        }
        $f = $this->find($id, null);
        if ($f === null) {
            return 'Facture introuvable.';
        }
        if (!$f->isEnAttente()) {
            return 'Seule une facture en attente peut être marquée payée.';
        }
        $this->db->prepare("UPDATE facture SET statut = 'payee', date_paiement = NOW() WHERE id_facture = :id AND statut = 'en_attente'")
            ->execute(['id' => $id]);
        if ($f->getIdCommande() !== null) {
            // cohérence avec la commande : le paiement en espèces est enregistré comme encaissé
            $this->db->prepare("UPDATE commande SET statut_paiement = 'paye' WHERE id_commande = :c AND statut_paiement = 'a_payer'")
                ->execute(['c' => $f->getIdCommande()]);
        }
        return null;
    }

    public function annuler(int $id, array $post): array
    {
        if (!self::csrfOk($post)) {
            return ['global' => 'Jeton de sécurité invalide.'];
        }
        $f = $this->find($id, null);
        if ($f === null) {
            return ['global' => 'Facture introuvable.'];
        }
        if (!$f->isEnAttente()) {
            return ['global' => 'Une facture payée ou déjà annulée est protégée : elle ne peut plus être annulée.'];
        }
        $motif = trim((string) ($post['motif'] ?? ''));
        if (textLength($motif) < 5 || textLength($motif) > 255) {
            return ['motif' => 'Le motif d’annulation doit contenir entre 5 et 255 caractères.'];
        }
        $this->db->prepare(
            "UPDATE facture SET statut = 'annulee', date_annulation = NOW(), motif_annulation = :m WHERE id_facture = :id AND statut = 'en_attente'"
        )->execute(['m' => $motif, 'id' => $id]);
        return [];
    }

    // ==============================================================
    // PDF
    // ==============================================================

    /** Envoie le PDF au navigateur. $inline : affichage (true) ou téléchargement (false). */
    public function envoyerPdf(FactureModel $f, bool $inline): void
    {
        $pdf = PDFService::facturePdf($f);
        header_remove('Content-Security-Policy'); // la visionneuse PDF intégrée du navigateur n'en a pas besoin
        header('Content-Type: application/pdf');
        header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . '; filename="' . $f->getNumero() . '.pdf"');
        header('Content-Length: ' . strlen($pdf));
        header('X-Content-Type-Options: nosniff');
        echo $pdf;
    }
}
