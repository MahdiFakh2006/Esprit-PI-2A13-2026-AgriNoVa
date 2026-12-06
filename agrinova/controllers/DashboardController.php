<?php
/**
 * controllers/DashboardController.php
 * Tableau de bord du Back Office : vue d'ensemble des 7 modules (lecture seule).
 * Chaque requête est protégée : si la table d'un module n'existe pas encore sur un poste
 * (script SQL pas encore importé), l'indicateur affiche « — » au lieu de faire planter la page.
 */
require_once __DIR__ . '/AuthController.php';

class DashboardController
{
    public const PERIODES = [
        '7j'  => ['7 derniers jours', 7],
        '30j' => ['30 derniers jours', 30],
        '12m' => ['12 derniers mois', 365],
    ];
    public const RESPONSABLES = [
        'M1' => 'Mohamed Moalla', 'M2' => 'Eya Hammami', 'M3' => 'Mohamed Moalla', 'M4' => 'Mahdi Dhaouadi',
        'M5' => 'Tasnim Trimich', 'M6' => 'Mahdi Fakhfakh', 'M7' => 'Amine Kochbati',
    ];

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    /** Une valeur (COUNT, SUM…) ou null si la table du module n'est pas disponible. */
    private function valeur(string $sql, array $params = []): ?float
    {
        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            $v = $stmt->fetchColumn();
            return $v === false || $v === null ? 0.0 : (float) $v;
        } catch (PDOException $e) {
            return null;
        }
    }

    /** Des lignes, ou une liste vide si la table du module n'est pas disponible. */
    private function lignes(string $sql, array $params = []): array
    {
        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            return [];
        }
    }

    // ==============================================================
    // INDICATEURS CLÉS
    // ==============================================================

    public function indicateurs(): array
    {
        return [
            'utilisateurs' => $this->valeur("SELECT COUNT(*) FROM utilisateur WHERE statut = 'actif'"),
            'ventes'       => $this->valeur("SELECT SUM(total) FROM commande WHERE statut <> 'annulee'"),
            'commandes'    => $this->valeur("SELECT COUNT(*) FROM commande WHERE statut <> 'annulee'"),
            'analyses'     => $this->valeur('SELECT COUNT(*) FROM analyse'),
            'confiance'    => $this->valeur('SELECT AVG(confiance) FROM analyse'),
            'inscriptions' => $this->valeur("SELECT COUNT(*) FROM inscription WHERE statut <> 'annule'"),
            'parrainages'  => $this->valeur("SELECT COUNT(*) FROM parrainage WHERE statut = 'actif'"),
            'revenus'      => $this->valeur(
                "SELECT SUM(a.prix_annuel * p.duree_mois / 12) FROM parrainage p JOIN arbre a ON p.id_arbre = a.id_arbre
                 WHERE p.statut IN ('actif', 'termine')"
            ),
        ];
    }

    // ==============================================================
    // ACTIVITÉ : commandes, analyses IA, inscriptions aux formations par période
    // ==============================================================

    /**
     * Regroupe les dates en 7 jours, 5 semaines ou 12 mois (calcul en PHP : la même requête
     * fonctionne quelle que soit la base, sans fonction de date propre à MySQL).
     */
    public function activite(string $periode): array
    {
        $periode = array_key_exists($periode, self::PERIODES) ? $periode : '30j';
        [$libelle, $jours] = self::PERIODES[$periode];
        $debut = new DateTimeImmutable('today -' . ($jours - 1) . ' days');

        // Les tranches de l'axe horizontal
        $tranches = [];
        if ($periode === '7j') {
            $noms = ['Dim', 'Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam'];
            for ($i = 0; $i < 7; $i++) {
                $d = $debut->modify("+$i days");
                $tranches[] = ['cle' => $d->format('Y-m-d'), 'label' => $noms[(int) $d->format('w')]];
            }
            $cle = static fn(string $date): string => substr($date, 0, 10);
        } elseif ($periode === '30j') {
            for ($i = 0; $i < 5; $i++) {
                $d = $debut->modify('+' . ($i * 6) . ' days');
                $tranches[] = ['cle' => (string) $i, 'label' => $d->format('d/m')];
            }
            $cle = static fn(string $date): string => (string) min(4, intdiv((int) ((strtotime(substr($date, 0, 10)) - $debut->getTimestamp()) / 86400), 6));
        } else {
            $mois = ['', 'Janv.', 'Févr.', 'Mars', 'Avr.', 'Mai', 'Juin', 'Juil.', 'Août', 'Sept.', 'Oct.', 'Nov.', 'Déc.'];
            $debut = new DateTimeImmutable('first day of this month -11 months');
            for ($i = 0; $i < 12; $i++) {
                $d = $debut->modify("+$i months");
                $tranches[] = ['cle' => $d->format('Y-m'), 'label' => $mois[(int) $d->format('n')]];
            }
            $cle = static fn(string $date): string => substr($date, 0, 7);
        }

        $sources = [
            'commandes'    => 'SELECT date_commande AS d FROM commande WHERE date_commande >= :debut',
            'analyses'     => 'SELECT date_analyse AS d FROM analyse WHERE date_analyse >= :debut',
            'inscriptions' => 'SELECT date_inscription AS d FROM inscription WHERE date_inscription >= :debut',
        ];
        $series = [];
        foreach ($sources as $nom => $sql) {
            $compte = array_fill_keys(array_column($tranches, 'cle'), 0);
            foreach ($this->lignes($sql, ['debut' => $debut->format('Y-m-d 00:00:00')]) as $row) {
                $k = $cle((string) $row['d']);
                if (isset($compte[$k])) {
                    $compte[$k]++;
                }
            }
            $series[$nom] = array_values($compte);
        }
        return ['periode' => $periode, 'libelle' => $libelle, 'labels' => array_column($tranches, 'label'), 'series' => $series];
    }

    // ==============================================================
    // À TRAITER AUJOURD'HUI (liens directs vers les pages des modules)
    // ==============================================================

    public function aTraiter(): array
    {
        $taches = [
            ['Réclamations ouvertes', 'en attente d’une première réponse', "SELECT COUNT(*) FROM reclamation WHERE statut = 'ouverte'", 'admin_reclamations&statut=ouverte'],
            ['Commandes en attente', 'à confirmer ou annuler', "SELECT COUNT(*) FROM commande WHERE statut = 'en_attente'", 'admin_commandes&statut=en_attente'],
            ['Réservations à décider', 'en attente de réponse du vendeur', "SELECT COUNT(*) FROM reservation WHERE statut = 'en_attente'", 'admin_reservations&statut=en_attente'],
            ['Formations à valider', 'proposées par des vendeurs', "SELECT COUNT(*) FROM formation WHERE statut = 'en_attente'", 'admin_formations&statut=en_attente'],
            ['Oliviers à valider', 'avant publication aux parrains', "SELECT COUNT(*) FROM arbre WHERE statut = 'en_attente'", 'admin_arbres&statut=en_attente'],
            ['Maladies proposées', 'par les agriculteurs (M3)', "SELECT COUNT(*) FROM demande_maladie WHERE statut = 'en_attente'", 'admin_demandes_maladie&statut=en_attente'],
            ['Analyses IA à vérifier', 'confiance inférieure à 60 %', 'SELECT COUNT(*) FROM analyse WHERE confiance < 60', 'admin_analyses&etat=douteux'],
        ];
        $liste = [];
        foreach ($taches as [$titre, $detail, $sql, $action]) {
            $nb = $this->valeur($sql);
            if ($nb !== null) {
                $liste[] = ['titre' => $titre, 'detail' => $detail, 'nb' => (int) $nb, 'action' => $action];
            }
        }
        return $liste;
    }

    // ==============================================================
    // ÉTAT DES MODULES
    // ==============================================================

    public function modules(array $k): array
    {
        $nb = fn(?float $v, string $unite): string => $v === null ? 'Script SQL non importé' : number_format($v, 0, ',', ' ') . ' ' . $unite;
        $produits = $this->valeur('SELECT COUNT(*) FROM produit');
        $equipements = $this->valeur('SELECT COUNT(*) FROM equipement');
        $reservations = $this->valeur("SELECT COUNT(*) FROM reservation WHERE statut IN ('en_attente', 'acceptee')");
        $reclamations = $this->valeur("SELECT COUNT(*) FROM reclamation WHERE statut IN ('ouverte', 'en_cours')");
        $formations = $this->valeur("SELECT COUNT(*) FROM formation WHERE statut = 'validee'");
        $arbres = $this->valeur("SELECT COUNT(*) FROM arbre WHERE statut = 'valide'");
        return [
            ['M1', 'Utilisateurs', $nb($k['utilisateurs'], 'comptes actifs'), 'admin_users'],
            ['M2', 'Marketplace', $nb($produits, 'produits') . ' · ' . $nb($k['commandes'], 'commandes'), 'admin_produits'],
            ['M3', 'Diagnostic IA', $nb($k['analyses'], 'analyses') . ($k['confiance'] ? ' · confiance ' . round($k['confiance']) . ' %' : ''), 'admin_analyses'],
            ['M4', 'Location', $equipements === null ? 'Script SQL non importé' : $nb($equipements, 'équipements') . ' · ' . $nb($reservations, 'réservations actives'), 'admin_reservations'],
            ['M5', 'Réclamations', $nb($reclamations, 'en cours de traitement'), 'admin_reclamations'],
            ['M6', 'Formations', $nb($formations, 'validées') . ' · ' . $nb($k['inscriptions'], 'inscrits'), 'admin_formations'],
            ['M7', 'Adopte un olivier', $nb($arbres, 'oliviers') . ' · ' . $nb($k['parrainages'], 'parrainages actifs'), 'admin_parrainages'],
        ];
    }

    // ==============================================================
    // ACTIVITÉ RÉCENTE (événements de tous les modules, du plus récent au plus ancien)
    // ==============================================================

    public function recents(int $limite = 8): array
    {
        $sources = [
            ["SELECT CONCAT(prenom, ' ', nom) AS qui, 'a créé son compte' AS quoi, date_creation AS quand FROM utilisateur ORDER BY date_creation DESC LIMIT 8", 'M1'],
            ["SELECT CONCAT(u.prenom, ' ', u.nom) AS qui, CONCAT('a commandé pour ', c.total, ' DT') AS quoi, c.date_commande AS quand
              FROM commande c JOIN utilisateur u ON c.id_agriculteur = u.id_utilisateur ORDER BY c.date_commande DESC LIMIT 8", 'M2'],
            ["SELECT CONCAT(u.prenom, ' ', u.nom) AS qui, CONCAT('a analysé une feuille (', a.culture, ')') AS quoi, a.date_analyse AS quand
              FROM analyse a JOIN utilisateur u ON a.id_agriculteur = u.id_utilisateur ORDER BY a.date_analyse DESC LIMIT 8", 'M3'],
            ["SELECT CONCAT(u.prenom, ' ', u.nom) AS qui, CONCAT('a déposé une réclamation : ', r.sujet) AS quoi, r.date_creation AS quand
              FROM reclamation r JOIN utilisateur u ON r.id_utilisateur = u.id_utilisateur ORDER BY r.date_creation DESC LIMIT 8", 'M5'],
            ["SELECT CONCAT(u.prenom, ' ', u.nom) AS qui, CONCAT('s’est inscrit à « ', f.titre, ' »') AS quoi, i.date_inscription AS quand
              FROM inscription i JOIN utilisateur u ON i.id_agriculteur = u.id_utilisateur JOIN formation f ON i.id_formation = f.id_formation
              ORDER BY i.date_inscription DESC LIMIT 8", 'M6'],
            ["SELECT CONCAT(u.prenom, ' ', u.nom) AS qui, CONCAT('parraine un olivier ', a.variete, ' (', a.region, ')') AS quoi, p.date_debut AS quand
              FROM parrainage p JOIN utilisateur u ON p.id_parrain = u.id_utilisateur JOIN arbre a ON p.id_arbre = a.id_arbre
              ORDER BY p.date_debut DESC LIMIT 8", 'M7'],
        ];
        $tous = [];
        foreach ($sources as [$sql, $module]) {
            foreach ($this->lignes($sql) as $row) {
                if (strtotime((string) $row['quand']) > time()) {
                    continue;   // un parrainage qui commence plus tard n'est pas encore « arrivé »
                }
                $tous[] = ['qui' => (string) $row['qui'], 'quoi' => (string) $row['quoi'], 'quand' => (string) $row['quand'], 'module' => $module];
            }
        }
        usort($tous, fn($a, $b) => strcmp($b['quand'], $a['quand']));
        return array_slice($tous, 0, $limite);
    }
}
