<?php
/**
 * controllers/AvisController.php  —  MODULE 2 : Système d'avis et de notation
 *
 * Règles métier :
 *   1. Seul un agriculteur peut noter, et seulement un produit qu'il a ACHETÉ et REÇU :
 *      le produit figure dans une de SES commandes au statut « confirmée » (STATUT_RECU).
 *   2. Note entière de 1 à 5 étoiles.
 *   3. Commentaire facultatif (1000 caractères maximum).
 *   4. Un seul avis par produit ET par commande (contrainte SQL UNIQUE + vérification PHP).
 *   5. La moyenne des notes est calculée automatiquement (SQL AVG) : jamais stockée, donc toujours juste.
 *   6. Les avis et la moyenne sont visibles sur la page du produit (agriculteurs et vendeurs).
 *   7. L'administrateur peut supprimer un avis inapproprié.
 */
require_once __DIR__ . '/AuthController.php';
require_once __DIR__ . '/../models/AvisModel.php';

class AvisController
{
    /**
     * Statut de commande qui signifie « reçue ». Le projet n'a pas de statut « livrée » :
     * l'administrateur confirme la commande. Si vous ajoutez « livree » plus tard, changez UNIQUEMENT cette ligne.
     */
    public const STATUT_RECU = 'confirmee';
    public const MAX_COMMENTAIRE = 1000;
    public const PER_PAGE_ADMIN = 10;

    /** Colonnes SQL ajoutées aux requêtes produit (alias « p ») : moyenne (1 décimale) et nombre d'avis. */
    public const SQL_COLONNES_AVIS =
        '(SELECT ROUND(AVG(a.note), 1) FROM avis a WHERE a.id_produit = p.id_produit) AS note_moyenne,
         (SELECT COUNT(*) FROM avis a WHERE a.id_produit = p.id_produit) AS nb_avis';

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
    // LECTURE : avis d'un produit + moyenne + répartition par note
    // @return array{avis: AvisModel[], moyenne: float, total: int, repartition: array<int,int>}
    // ==============================================================

    public function forProduit(int $idProduit): array
    {
        $stmt = $this->db->prepare(
            "SELECT a.*, CONCAT(u.prenom, ' ', UPPER(LEFT(u.nom, 1)), '.') AS auteur_nom
             FROM avis a JOIN utilisateur u ON u.id_utilisateur = a.id_agriculteur
             WHERE a.id_produit = :p ORDER BY a.date_avis DESC, a.id_avis DESC"
        );
        $stmt->execute(['p' => $idProduit]);
        $avis = array_map([AvisModel::class, 'fromArray'], $stmt->fetchAll());

        $stmt = $this->db->prepare('SELECT note, COUNT(*) AS nb FROM avis WHERE id_produit = :p GROUP BY note');
        $stmt->execute(['p' => $idProduit]);
        $repartition = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
        $somme = 0;
        $total = 0;
        foreach ($stmt->fetchAll() as $row) {
            $repartition[(int) $row['note']] = (int) $row['nb'];
            $somme += (int) $row['note'] * (int) $row['nb'];
            $total += (int) $row['nb'];
        }
        return [
            'avis' => $avis,
            'moyenne' => $total > 0 ? round($somme / $total, 1) : 0.0,
            'total' => $total,
            'repartition' => $repartition,
        ];
    }

    /**
     * Commandes de CET agriculteur qui contiennent ce produit, sont reçues (confirmées)
     * et pour lesquelles il n'a pas encore donné d'avis. Vide = il ne peut pas noter.
     * @return array<int, array{id_commande: int, date_commande: string}>
     */
    public function commandesEligibles(int $idAgriculteur, int $idProduit): array
    {
        $stmt = $this->db->prepare(
            'SELECT DISTINCT c.id_commande, c.date_commande
             FROM commande c JOIN ligne_commande l ON l.id_commande = c.id_commande
             WHERE c.id_agriculteur = :a AND l.id_produit = :p AND c.statut = :s
               AND NOT EXISTS (SELECT 1 FROM avis x WHERE x.id_commande = c.id_commande AND x.id_produit = :p2)
             ORDER BY c.date_commande DESC, c.id_commande DESC'
        );
        $stmt->execute(['a' => $idAgriculteur, 'p' => $idProduit, 's' => self::STATUT_RECU, 'p2' => $idProduit]);
        return $stmt->fetchAll();
    }

    /** @return array<string, true> clés « idCommande-idProduit » des avis déjà donnés (page « Mes commandes ») */
    public function pairesDeposees(int $idAgriculteur): array
    {
        $stmt = $this->db->prepare('SELECT id_commande, id_produit FROM avis WHERE id_agriculteur = :a');
        $stmt->execute(['a' => $idAgriculteur]);
        $set = [];
        foreach ($stmt->fetchAll() as $row) {
            $set[$row['id_commande'] . '-' . $row['id_produit']] = true;
        }
        return $set;
    }

    // ==============================================================
    // CRÉATION d'un avis (agriculteur)
    // @return array erreurs ('global' ou par champ) ; vide = succès
    // ==============================================================

    public function create(array $post, int $idAgriculteur): array
    {
        if (!self::csrfOk($post)) {
            return ['global' => 'Jeton de sécurité invalide. Rechargez la page et réessayez.'];
        }
        $idProduit = (int) ($post['id_produit'] ?? 0);
        $idCommande = (int) ($post['id_commande'] ?? 0);
        $noteRaw = trim((string) ($post['note'] ?? ''));
        $commentaire = trim((string) ($post['commentaire'] ?? ''));

        // --- contrôles de saisie ---
        $errors = [];
        if (!preg_match('/^[1-5]$/', $noteRaw)) {
            $errors['note'] = 'La note doit être comprise entre ' . AvisModel::NOTE_MIN . ' et ' . AvisModel::NOTE_MAX . ' étoiles.';
        }
        if (textLength($commentaire) > self::MAX_COMMENTAIRE) {
            $errors['commentaire'] = 'Le commentaire ne doit pas dépasser ' . self::MAX_COMMENTAIRE . ' caractères.';
        }
        if ($idProduit <= 0 || $idCommande <= 0) {
            $errors['global'] = 'Produit ou commande invalide.';
        }
        if ($errors) {
            return $errors;
        }

        // --- règles métier : acheté ET reçu ---
        $stmt = $this->db->prepare('SELECT statut FROM commande WHERE id_commande = :c AND id_agriculteur = :a');
        $stmt->execute(['c' => $idCommande, 'a' => $idAgriculteur]);
        $statut = $stmt->fetchColumn();
        if ($statut === false) {
            return ['global' => 'Commande introuvable.'];
        }
        $stmt = $this->db->prepare('SELECT 1 FROM ligne_commande WHERE id_commande = :c AND id_produit = :p LIMIT 1');
        $stmt->execute(['c' => $idCommande, 'p' => $idProduit]);
        if (!$stmt->fetchColumn()) {
            return ['global' => 'Vous ne pouvez pas noter un produit que vous n’avez pas acheté dans cette commande.'];
        }
        if ($statut !== self::STATUT_RECU) {
            return ['global' => 'Vous pourrez noter ce produit quand votre commande sera confirmée (reçue).'];
        }

        // --- un seul avis par produit et par commande ---
        $stmt = $this->db->prepare('SELECT 1 FROM avis WHERE id_commande = :c AND id_produit = :p LIMIT 1');
        $stmt->execute(['c' => $idCommande, 'p' => $idProduit]);
        if ($stmt->fetchColumn()) {
            return ['global' => 'Vous avez déjà donné votre avis sur ce produit pour cette commande.'];
        }

        try {
            $this->db->prepare(
                'INSERT INTO avis (id_produit, id_commande, id_agriculteur, note, commentaire)
                 VALUES (:p, :c, :a, :n, :com)'
            )->execute([
                'p' => $idProduit, 'c' => $idCommande, 'a' => $idAgriculteur,
                'n' => (int) $noteRaw, 'com' => $commentaire === '' ? null : $commentaire,
            ]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') { // violation de la contrainte UNIQUE (deux clics simultanés)
                return ['global' => 'Vous avez déjà donné votre avis sur ce produit pour cette commande.'];
            }
            error_log('Erreur avis : ' . $e->getMessage());
            return ['global' => 'Une erreur est survenue, votre avis n’a pas été enregistré.'];
        }
        return [];
    }

    // ==============================================================
    // BACK OFFICE : liste paginée (filtres : recherche, note) et suppression par l'administrateur
    // ==============================================================

    public function adminSearch(array $query): array
    {
        $q = trim((string) ($query['q'] ?? ''));
        $note = (int) ($query['note'] ?? 0);
        $page = max(1, (int) ($query['page'] ?? 1));
        $where = [];
        $params = [];
        if ($q !== '') {
            $where[] = '(p.nom LIKE :q1 OR a.commentaire LIKE :q2)';
            $params['q1'] = $params['q2'] = '%' . $q . '%';
        }
        if ($note >= AvisModel::NOTE_MIN && $note <= AvisModel::NOTE_MAX) {
            $where[] = 'a.note = :note';
            $params['note'] = $note;
        } else {
            $note = 0;
        }
        $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
        $from = ' FROM avis a JOIN produit p ON p.id_produit = a.id_produit
                  JOIN utilisateur u ON u.id_utilisateur = a.id_agriculteur';

        $count = $this->db->prepare('SELECT COUNT(*)' . $from . $whereSql);
        $count->execute($params);
        $total = (int) $count->fetchColumn();
        $pages = max(1, (int) ceil($total / self::PER_PAGE_ADMIN));
        $page = min($page, $pages);

        $stmt = $this->db->prepare(
            "SELECT a.*, p.nom AS produit_nom, CONCAT(u.prenom, ' ', u.nom) AS auteur_nom" . $from . $whereSql
            . ' ORDER BY a.date_avis DESC, a.id_avis DESC LIMIT ' . self::PER_PAGE_ADMIN
            . ' OFFSET ' . (($page - 1) * self::PER_PAGE_ADMIN)
        );
        $stmt->execute($params);
        return [
            'avis' => array_map([AvisModel::class, 'fromArray'], $stmt->fetchAll()),
            'total' => $total, 'page' => $page, 'pages' => $pages, 'q' => $q, 'note' => $note,
        ];
    }

    /** Suppression d'un avis inapproprié (l'appel est réservé à l'admin dans index.php). */
    public function delete(int $idAvis, array $post): ?string
    {
        if (!self::csrfOk($post)) {
            return 'Jeton de sécurité invalide.';
        }
        $stmt = $this->db->prepare('DELETE FROM avis WHERE id_avis = :id');
        $stmt->execute(['id' => $idAvis]);
        return $stmt->rowCount() === 1 ? null : 'Avis introuvable.';
    }
}
