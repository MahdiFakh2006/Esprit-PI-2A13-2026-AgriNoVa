<?php
require_once __DIR__ . '/AuthController.php';
require_once __DIR__ . '/EquipementController.php';
require_once __DIR__ . '/../models/ReservationModel.php';

class ReservationController
{
    public const PER_PAGE = 10;

    /** Status. */
    public const STATUTS = [
        'en_attente' => 'En attente',
        'acceptee'   => 'Acceptée',
        'refusee'    => 'Refusée',
        'annulee'    => 'Annulée',
        'terminee'   => 'Terminée',
    ];

    // ---------- RULES ----------
    public const JOURS_MAX = 30;          // durée maximale d'une location
    public const MAX_EN_ATTENTE = 3;      // demandes en attente simultanées par agriculteur
    public const DELAI_ANNULATION = 2;    // une réservation acceptée s'annule au plus tard 2 jours avant son début
    /** Tarif dégressif : [à partir de N jours => remise en %], du seuil le plus haut au plus bas. */
    public const REMISES = [15 => 15, 7 => 10];

    private const SELECT = "SELECT r.*, e.nom AS equipement_nom, e.type AS equipement_type, e.id_vendeur,
                                   CONCAT(u.prenom, ' ', u.nom) AS agriculteur_nom
                            FROM reservation r
                            JOIN equipement e ON e.id_equipement = r.id_equipement
                            JOIN utilisateur u ON u.id_utilisateur = r.id_agriculteur";

    private PDO $db;
    private EquipementController $equipements;

    public function __construct(EquipementController $equipements)
    {
        $this->db = Database::getConnexion();
        $this->equipements = $equipements;
    }

    // ==============================================================
    // secure
    // ==============================================================

    private static function csrfOk(array $post): bool
    {
        $token = $post['csrf_token'] ?? null;
        return is_string($token) && AuthController::verifyCsrfToken($token);
    }

    private static function str(array $post, string $key): string
    {
        $value = $post[$key] ?? '';
        return is_string($value) ? trim($value) : '';
    }

    /** Date AAAA-MM-JJ. */
    private static function parseDate(string $value): ?DateTimeImmutable
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        return ($date !== false && $date->format('Y-m-d') === $value) ? $date : null;
    }

    //============================================
    public static function remisesPourJs(): string
    {
        $parts = [];
        foreach (self::REMISES as $seuil => $pct) {
            $parts[] = $seuil . ':' . $pct;
        }
        return implode(',', $parts);
    }
    //=======================================================================
    public static function calculerMontant(float $tarifJour, int $jours): array
    {
        $brut = round($tarifJour * $jours, 2);
        $pct = 0;
        foreach (self::REMISES as $seuil => $remisePct) {
            if ($jours >= $seuil) {
                $pct = $remisePct;
                break;
            }
        }
        $remise = round($brut * $pct / 100, 2);
        return ['jours' => $jours, 'brut' => $brut, 'pct' => $pct, 'remise' => $remise, 'montant' => round($brut - $remise, 2)];
    }

    //=======================================
    public function syncStatuts(): void
    {
        $today = todayDate();
        $stmt = $this->db->prepare("UPDATE reservation SET statut = 'terminee' WHERE statut = 'acceptee' AND date_fin < :today");
        $stmt->execute(['today' => $today]);
        $stmt = $this->db->prepare("UPDATE reservation SET statut = 'annulee' WHERE statut = 'en_attente' AND date_debut < :today");
        $stmt->execute(['today' => $today]);
    }

    // ==============================================================
    // DISPONIBILITÉ
    // ==============================================================

    // Périodes déjà prises (en attente ou acceptées, non terminées)
    public function periodesReservees(int $idEquipement): array
    {
        $this->syncStatuts();
        $stmt = $this->db->prepare(
            "SELECT date_debut, date_fin, statut FROM reservation
             WHERE id_equipement = :id AND statut IN ('en_attente', 'acceptee') AND date_fin >= :today
             ORDER BY date_debut ASC"
        );
        $stmt->execute(['id' => $idEquipement, 'today' => todayDate()]);
        return $stmt->fetchAll();
    }

    // RÈGLE AVANCÉE : première date libre à partir d'aujourd'hui
    public function prochaineDateLibre(int $idEquipement, ?array $periodes = null): string
    {
        $libre = todayDate();
        foreach ($periodes ?? $this->periodesReservees($idEquipement) as $periode) {
            if ($periode['date_debut'] > $libre) {
                break; // un trou existe avant cette période
            }
            if ($periode['date_fin'] >= $libre) {
                $libre = (new DateTimeImmutable($periode['date_fin']))->modify('+1 day')->format('Y-m-d');
            }
        }
        return $libre;
    }

    /** RULE : deux réservations en attente ou acceptées d'un même équipement ne peuvent pas se chevaucher. */
    private function chevauche(int $idEquipement, string $debut, string $fin, ?int $sauf = null): bool
    {
        $sql = "SELECT COUNT(*) FROM reservation
                WHERE id_equipement = :id AND statut IN ('en_attente', 'acceptee')
                  AND date_debut <= :fin AND date_fin >= :debut";
        $params = ['id' => $idEquipement, 'fin' => $fin, 'debut' => $debut];
        if ($sauf !== null) {
            $sql .= ' AND id_reservation <> :sauf';
            $params['sauf'] = $sauf;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn() > 0;
    }

    private function countEnAttente(int $idAgriculteur): int
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM reservation WHERE id_agriculteur = :id AND statut = 'en_attente'");
        $stmt->execute(['id' => $idAgriculteur]);
        return (int) $stmt->fetchColumn();
    }

    // ==============================================================
    //DATES 
    // ==============================================================

    private function validerDates(array $post): array
    {
        $errors = [];
        $dd = self::str($post, 'date_debut');
        $df = self::str($post, 'date_fin');
        $debut = self::parseDate($dd);
        $fin = self::parseDate($df);

        if ($dd === '') {
            $errors['date_debut'] = 'La date de début est obligatoire.';
        } elseif ($debut === null) {
            $errors['date_debut'] = 'La date de début est invalide.';
        } elseif ($dd < todayDate()) {
            $errors['date_debut'] = 'La date de début ne peut pas être dans le passé.';
        }

        if ($df === '') {
            $errors['date_fin'] = 'La date de fin est obligatoire.';
        } elseif ($fin === null) {
            $errors['date_fin'] = 'La date de fin est invalide.';
        } elseif ($debut !== null && $df < $dd) {
            $errors['date_fin'] = 'La date de fin doit être égale ou postérieure à la date de début.';
        }

        $jours = 0;
        if (!$errors && $debut !== null && $fin !== null) {
            $jours = (int) $debut->diff($fin)->days + 1;
            if ($jours > self::JOURS_MAX) {
                $errors['date_fin'] = 'Une location ne peut pas dépasser ' . self::JOURS_MAX . ' jours.';
            }
        }
        return [$errors, $dd, $df, $jours];
    }

    // ==============================================================
    // (READ)
    // ==============================================================

    public function findOne(int $id): ?ReservationModel
    {
        $stmt = $this->db->prepare(self::SELECT . ' WHERE r.id_reservation = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? ReservationModel::fromArray($row) : null;
    }

    /** Réservation */
    public function findForUser(int $id, int $idAgriculteur): ?ReservationModel
    {
        $r = $this->findOne($id);
        return ($r !== null && $r->getIdAgriculteur() === $idAgriculteur) ? $r : null;
    }

    /** List. */
    private function lister(array $where, array $params, array $query): array
    {
        $this->syncStatuts();

        $statut = self::str($query, 'statut');
        if (!isset(self::STATUTS[$statut])) {
            $statut = '';
        }
        $q = self::str($query, 'q');

        if ($statut !== '') {
            $where[] = 'r.statut = :statut';
            $params['statut'] = $statut;
        }
        if ($q !== '') {
            $where[] = "(e.nom LIKE :q1 OR CONCAT(u.prenom, ' ', u.nom) LIKE :q2)";
            $params['q1'] = '%' . $q . '%';
            $params['q2'] = '%' . $q . '%';
        }
        $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
        $from = ' FROM reservation r
                  JOIN equipement e ON e.id_equipement = r.id_equipement
                  JOIN utilisateur u ON u.id_utilisateur = r.id_agriculteur';

        $count = $this->db->prepare('SELECT COUNT(*)' . $from . $whereSql);
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min($pages, max(1, (int) ($query['page'] ?? 1)));

        // Les demandes en attente d'abord, puis les plus récentes
        $stmt = $this->db->prepare(
            self::SELECT . $whereSql
            . " ORDER BY (r.statut = 'en_attente') DESC, r.date_debut DESC, r.id_reservation DESC"
            . ' LIMIT ' . self::PER_PAGE . ' OFFSET ' . (($page - 1) * self::PER_PAGE)
        );
        $stmt->execute($params);
        $reservations = array_map([ReservationModel::class, 'fromArray'], $stmt->fetchAll());

        return compact('reservations', 'total', 'page', 'pages', 'q', 'statut');
    }

    public function listForAgriculteur(int $idAgriculteur, array $query): array
    {
        return $this->lister(['r.id_agriculteur = :agriculteur'], ['agriculteur' => $idAgriculteur], $query);
    }

    public function listForVendeur(int $idVendeur, array $query): array
    {
        return $this->lister(['e.id_vendeur = :vendeur'], ['vendeur' => $idVendeur], $query);
    }

    public function listAll(array $query): array
    {
        return $this->lister([], [], $query);
    }

    /** Back Office : réservations (hors refusées et annulées) qui touchent la période [debut, fin], pour le planning. */
    public function planning(string $debut, string $fin): array
    {
        $stmt = $this->db->prepare(self::SELECT
            . " WHERE r.statut IN ('en_attente', 'acceptee', 'terminee') AND r.date_debut <= :fin AND r.date_fin >= :debut
                ORDER BY e.nom ASC, r.date_debut ASC");
        $stmt->execute(['debut' => $debut, 'fin' => $fin]);
        return array_map([ReservationModel::class, 'fromArray'], $stmt->fetchAll());
    }

    // ==============================================================
    //CREATE
    // ==============================================================

    public function create(array $post, int $idAgriculteur): array
    {
        if (!self::csrfOk($post)) {
            return ['global' => 'Jeton de sécurité invalide. Rechargez la page et réessayez.'];
        }
        $this->syncStatuts();

        // Règle : la réservation porte sur un équipement existant et disponible
        $equipement = $this->equipements->find((int) self::str($post, 'id_equipement'));
        if ($equipement === null) {
            return ['global' => 'Équipement introuvable.'];
        }
        if (!$equipement->isDisponible()) {
            return ['global' => 'Cet équipement n’est pas disponible à la location (maintenance ou hors service).'];
        }
        if ($equipement->getIdVendeur() === $idAgriculteur) {
            return ['global' => 'Vous ne pouvez pas réserver votre propre équipement.'];
        }

        [$errors, $debut, $fin, $jours] = $this->validerDates($post);
        if ($errors) {
            return $errors;
        }

        // Règle avancée : quota de demandes simultanées
        if ($this->countEnAttente($idAgriculteur) >= self::MAX_EN_ATTENTE) {
            return ['global' => 'Vous avez déjà ' . self::MAX_EN_ATTENTE . ' demandes en attente : attendez leur traitement ou annulez-en une.'];
        }

        $calcul = self::calculerMontant($equipement->getTarifJour(), $jours);

        // Transaction
        try {
            $this->db->beginTransaction();
            $lock = $this->db->prepare('SELECT id_equipement FROM equipement WHERE id_equipement = :id FOR UPDATE');
            $lock->execute(['id' => $equipement->getId()]);

            if ($this->chevauche($equipement->getId(), $debut, $fin)) {
                $this->db->rollBack();
                return ['global' => 'Cet équipement est déjà réservé sur tout ou partie de cette période. Prochaine date libre : '
                    . date('d/m/Y', strtotime($this->prochaineDateLibre($equipement->getId()))) . '.'];
            }

            $stmt = $this->db->prepare(
                "INSERT INTO reservation (id_equipement, id_agriculteur, date_debut, date_fin, montant, statut)
                 VALUES (:equipement, :agriculteur, :debut, :fin, :montant, 'en_attente')"
            );
            $stmt->execute([
                'equipement' => $equipement->getId(), 'agriculteur' => $idAgriculteur,
                'debut' => $debut, 'fin' => $fin, 'montant' => $calcul['montant'],
            ]);
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
        return [];
    }

    // ==============================================================
    // MODIFYY
    // ==============================================================

    public function update(int $id, array $post, int $idAgriculteur): array
    {
        if (!self::csrfOk($post)) {
            return ['global' => 'Jeton de sécurité invalide. Rechargez la page et réessayez.'];
        }
        $this->syncStatuts();

        $reservation = $this->findForUser($id, $idAgriculteur);
        if ($reservation === null) {
            return ['global' => 'Réservation introuvable.'];
        }
        if (!$reservation->isEnAttente()) {
            return ['global' => 'Seule une demande en attente peut être modifiée.'];
        }
        $equipement = $this->equipements->find($reservation->getIdEquipement());
        if ($equipement === null || !$equipement->isDisponible()) {
            return ['global' => 'Cet équipement n’est plus disponible à la location.'];
        }

        [$errors, $debut, $fin, $jours] = $this->validerDates($post);
        if ($errors) {
            return $errors;
        }
        $calcul = self::calculerMontant($equipement->getTarifJour(), $jours);

        try {
            $this->db->beginTransaction();
            $lock = $this->db->prepare('SELECT id_equipement FROM equipement WHERE id_equipement = :id FOR UPDATE');
            $lock->execute(['id' => $equipement->getId()]);

            // On ignore la réservation elle-même dans le contrôle de chevauchement
            if ($this->chevauche($equipement->getId(), $debut, $fin, $id)) {
                $this->db->rollBack();
                return ['global' => 'Cet équipement est déjà réservé sur tout ou partie de cette période.'];
            }

            $stmt = $this->db->prepare(
                "UPDATE reservation SET date_debut = :debut, date_fin = :fin, montant = :montant
                 WHERE id_reservation = :id AND id_agriculteur = :agriculteur AND statut = 'en_attente'"
            );
            $stmt->execute([
                'debut' => $debut, 'fin' => $fin, 'montant' => $calcul['montant'],
                'id' => $id, 'agriculteur' => $idAgriculteur,
            ]);
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
        return [];
    }

    // ==============================================================
    // CANCEL
    // ==============================================================

    public function cancel(int $id, array $post, int $userId, bool $isAdmin = false): ?string
    {
        if (!self::csrfOk($post)) {
            return 'Jeton de sécurité invalide. Rechargez la page et réessayez.';
        }
        $this->syncStatuts();

        $r = $this->findOne($id);
        if ($r === null || (!$isAdmin && $r->getIdAgriculteur() !== $userId)) {
            return 'Réservation introuvable.';
        }

        if ($r->isAcceptee() && !$isAdmin) {
            // Règle avancée : une réservation déjà acceptée ne s'annule plus à la dernière minute
            $limite = (new DateTimeImmutable(todayDate()))->modify('+' . self::DELAI_ANNULATION . ' days')->format('Y-m-d');
            if ($r->getDateDebut() < $limite) {
                return 'Une réservation acceptée ne peut être annulée que ' . self::DELAI_ANNULATION
                    . ' jours avant son début au plus tard. Contactez le vendeur.';
            }
        } elseif (!$r->isOuverte()) {
            return 'Cette réservation ne peut plus être annulée.';
        }

        $stmt = $this->db->prepare("UPDATE reservation SET statut = 'annulee' WHERE id_reservation = :id AND statut = :ancien");
        $stmt->execute(['id' => $id, 'ancien' => $r->getStatut()]);
        return $stmt->rowCount() === 1 ? null : 'Cette réservation vient d’être modifiée : actualisez la page.';
    }

    // ==============================================================
    // DÉCISION DU VENDEUR
    // ==============================================================

    public function decide(int $id, string $decision, array $post, int $idVendeur): ?string
    {
        if (!self::csrfOk($post)) {
            return 'Jeton de sécurité invalide. Rechargez la page et réessayez.';
        }
        if (!in_array($decision, ['acceptee', 'refusee'], true)) {
            return 'Action non autorisée.';
        }
        $this->syncStatuts();

        $r = $this->findOne($id);
        if ($r === null) {
            return 'Réservation introuvable.';
        }
        // Règle : seul le vendeur propriétaire de l'équipement décide
        if ($r->getIdVendeur() !== $idVendeur) {
            return 'Vous ne pouvez traiter que les demandes portant sur vos équipements.';
        }
        if (!$r->isEnAttente()) {
            return 'Cette demande a déjà été traitée.';
        }
        if ($decision === 'acceptee') {
            $equipement = $this->equipements->find($r->getIdEquipement());
            if ($equipement === null || !$equipement->isDisponible()) {
                return 'Remettez l’équipement « disponible » avant d’accepter cette demande.';
            }
        }

        $stmt = $this->db->prepare("UPDATE reservation SET statut = :statut WHERE id_reservation = :id AND statut = 'en_attente'");
        $stmt->execute(['statut' => $decision, 'id' => $id]);
        return $stmt->rowCount() === 1 ? null : 'Cette demande vient d’être traitée : actualisez la page.';
    }

    // ==============================================================
    // DEL
    // ==============================================================

    public function delete(int $id, array $post): ?string
    {
        if (!self::csrfOk($post)) {
            return 'Jeton de sécurité invalide. Rechargez la page et réessayez.';
        }
        $r = $this->findOne($id);
        if ($r === null) {
            return 'Réservation introuvable.';
        }
        if ($r->isOuverte()) {
            return 'Annulez d’abord cette réservation : seul l’historique clos (refusée, annulée, terminée) peut être supprimé.';
        }
        $stmt = $this->db->prepare('DELETE FROM reservation WHERE id_reservation = :id');
        $stmt->execute(['id' => $id]);
        return null;
    }

    // ==============================================================
    // STATS
    // ==============================================================

    public function stats(?int $idVendeur = null): array
    {
        $this->syncStatuts();
        $params = [];
        $where = '';
        if ($idVendeur !== null) {
            $where = ' WHERE e.id_vendeur = :vendeur';
            $params['vendeur'] = $idVendeur;
        }
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) AS total,
                    COALESCE(SUM(r.statut = 'en_attente'), 0) AS en_attente,
                    COALESCE(SUM(r.statut = 'acceptee'), 0)   AS acceptees,
                    COALESCE(SUM(r.statut = 'terminee'), 0)   AS terminees,
                    COALESCE(SUM(r.statut IN ('refusee', 'annulee')), 0) AS clos,
                    COALESCE(SUM(CASE WHEN r.statut IN ('acceptee', 'terminee') THEN r.montant ELSE 0 END), 0) AS ca
             FROM reservation r JOIN equipement e ON e.id_equipement = r.id_equipement" . $where
        );
        $stmt->execute($params);
        $row = $stmt->fetch();
        return [
            'total' => (int) $row['total'], 'en_attente' => (int) $row['en_attente'],
            'acceptees' => (int) $row['acceptees'], 'terminees' => (int) $row['terminees'],
            'clos' => (int) $row['clos'], 'ca' => (float) $row['ca'],
        ];
    }
}
