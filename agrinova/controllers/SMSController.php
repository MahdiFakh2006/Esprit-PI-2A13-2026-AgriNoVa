<?php
/**
 * controllers/SMSController.php  —  [AgriNoVa+] MODULE 2 : système intelligent de notifications SMS
 *
 *  - SMS automatique à la création d'une commande et à chaque changement de statut
 *    (confirmée, expédiée, livrée, annulée) ;
 *  - historique complet en base (destinataire, contenu, date, statut en_attente / envoye / echec) ;
 *  - anti-doublon : une action = un seul SMS (contrainte UNIQUE sur cle_unicite) ;
 *  - validation du numéro avant l'envoi, erreurs Twilio enregistrées et lisibles ;
 *  - consentement obligatoire (opt-in) pour les SMS promotionnels ;
 *  - Back Office : consultation, filtres, renvoi d'un SMS en échec, actualisation du statut Twilio, test, campagne.
 *
 * Comme les autres contrôleurs : SQL préparé (PDO), CSRF, rôles vérifiés dans index.php.
 * Une erreur SMS ne bloque JAMAIS une commande : les déclencheurs attrapent toutes les exceptions.
 */
require_once __DIR__ . '/AuthController.php';
require_once __DIR__ . '/Validator.php';
require_once __DIR__ . '/SMSService.php';
require_once __DIR__ . '/../models/SMSModel.php';

class SMSController
{
    public const PER_PAGE = 15;
    public const TYPES = ['commande', 'statut', 'promotion', 'test'];
    public const STATUTS = ['en_attente', 'envoye', 'echec'];
    public const PROMO_MAX = 140;           // caractères saisis par l'admin (la mention de désinscription est ajoutée)
    public const PROMO_MENTION = ' Desinscription : Mes commandes > Preferences SMS sur AgriNoVa.';

    private PDO $db;
    private SMSService $service;

    public function __construct(?SMSService $service = null)
    {
        $this->db = Database::getConnexion();
        $this->service = $service ?? new SMSService();
    }

    public function getService(): SMSService
    {
        return $this->service;
    }

    private static function csrfOk(array $post): bool
    {
        return AuthController::verifyCsrfToken($post['csrf_token'] ?? null);
    }

    public static function statutLabel(string $statut): string
    {
        return ['en_attente' => 'En attente', 'envoye' => 'Envoyé', 'echec' => 'Échec'][$statut] ?? ucfirst($statut);
    }

    public static function typeLabel(string $type): string
    {
        return ['commande' => 'Commande', 'statut' => 'Suivi', 'promotion' => 'Promotion', 'test' => 'Test'][$type] ?? ucfirst($type);
    }

    // ==============================================================
    // DÉCLENCHEURS AUTOMATIQUES (appelés par index.php après un succès)
    // ==============================================================

    /** SMS de confirmation de réception d'une nouvelle commande. */
    public function notifierCommandeCreee(int $idCommande): void
    {
        $this->notifierCommande($idCommande, 'commande_creee');
    }

    /** SMS de changement de statut : confirmee, annulee, expediee, livree. */
    public function notifierStatutCommande(int $idCommande, string $statut): void
    {
        if (in_array($statut, ['confirmee', 'annulee', 'expediee', 'livree'], true)) {
            $this->notifierCommande($idCommande, 'statut_' . $statut);
        }
    }

    private function notifierCommande(int $idCommande, string $evenement): void
    {
        try {
            $stmt = $this->db->prepare(
                'SELECT c.id_commande, c.id_agriculteur, c.total, c.ville, c.telephone, c.mode_paiement, c.statut_paiement,
                        u.prenom, u.telephone AS telephone_compte
                 FROM commande c JOIN utilisateur u ON u.id_utilisateur = c.id_agriculteur
                 WHERE c.id_commande = :id'
            );
            $stmt->execute(['id' => $idCommande]);
            $c = $stmt->fetch();
            if (!$c) {
                return;
            }
            // Le téléphone de livraison (saisi et validé à la commande) est prioritaire sur celui du compte
            $tel = (string) $c['telephone'] !== '' ? (string) $c['telephone'] : (string) $c['telephone_compte'];
            $this->envoyerUnique([
                'id_utilisateur' => (int) $c['id_agriculteur'],
                'id_commande'    => $idCommande,
                'telephone'      => $tel,
                'type'           => $evenement === 'commande_creee' ? 'commande' : 'statut',
                'evenement'      => $evenement,
                'message'        => self::texteCommande($evenement, $c),
                'cle'            => 'cmd:' . $idCommande . ':' . $evenement,
            ]);
        } catch (Throwable $e) {
            error_log('SMS commande ' . $idCommande . ' (' . $evenement . ') : ' . $e->getMessage());
        }
    }

    /** Modèles de messages (courts : 1 SMS de 160 caractères GSM). */
    private static function texteCommande(string $evenement, array $c): string
    {
        $id = (int) $c['id_commande'];
        $prenom = trim((string) $c['prenom']);
        $total = number_format((float) $c['total'], 2, ',', ' ') . ' DT';
        return match ($evenement) {
            'commande_creee'   => "AgriNoVa : bonjour $prenom, votre commande #$id ($total) est bien recue. Vous serez informe(e) de son suivi par SMS.",
            'statut_confirmee' => "AgriNoVa : votre commande #$id est confirmee. Votre facture est disponible dans votre espace client.",
            'statut_expediee'  => "AgriNoVa : votre commande #$id a ete expediee" . ((string) $c['ville'] !== '' ? ' vers ' . $c['ville'] : '') . '. Livraison tres prochainement.',
            'statut_livree'    => "AgriNoVa : votre commande #$id a ete livree. Merci pour votre confiance ! Donnez votre avis sur le site.",
            'statut_annulee'   => "AgriNoVa : votre commande #$id a ete annulee." . ($c['statut_paiement'] === 'rembourse' ? ' Le montant paye par carte sera rembourse.' : ''),
            default            => "AgriNoVa : mise a jour de votre commande #$id.",
        };
    }

    // ==============================================================
    // CŒUR : enregistrer puis envoyer UNE SEULE FOIS
    // ==============================================================

    /**
     * 1) INSERT en « en_attente » (la clé UNIQUE refuse un 2e SMS pour la même action),
     * 2) contrôle du numéro, 3) appel Twilio, 4) mise à jour : envoye ou echec.
     * @return int|null id du SMS créé, null si c'était un doublon (rien n'est renvoyé)
     */
    private function envoyerUnique(array $d): ?int
    {
        $e164 = SMSService::normaliserNumero((string) $d['telephone']);
        $texte = SMSService::preparerTexte((string) $d['message']);
        try {
            $this->db->prepare(
                'INSERT INTO sms_notification (id_utilisateur, id_commande, telephone, type_sms, evenement, message,
                                               nb_segments, statut, mode_envoi, cle_unicite)
                 VALUES (:u, :c, :tel, :type, :ev, :msg, :seg, \'en_attente\', :mode, :cle)'
            )->execute([
                'u' => $d['id_utilisateur'], 'c' => $d['id_commande'],
                'tel' => mb_substr($e164 ?? Validator::normalizePhone((string) $d['telephone']), 0, 20),
                'type' => $d['type'], 'ev' => $d['evenement'], 'msg' => mb_substr($texte, 0, 640),
                'seg' => SMSService::segments($texte), 'mode' => $this->service->getMode(), 'cle' => $d['cle'],
            ]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000' && str_contains($e->getMessage(), 'uq_sms_cle')) {
                return null; // déjà envoyé (ou tenté) pour cette action : pas de doublon
            }
            throw $e;
        }
        $id = (int) $this->db->lastInsertId();

        if ($e164 === null) {
            $this->marquer($id, ['ok' => false, 'sid' => null, 'statut_twilio' => null, 'code' => 'NUM',
                'erreur' => SMSService::erreurNumero((string) $d['telephone'])]);
            return $id;
        }
        $this->marquer($id, $this->service->envoyer($e164, $texte));
        return $id;
    }

    /** Enregistre le résultat de l'appel Twilio. */
    private function marquer(int $id, array $r): void
    {
        $this->db->prepare(
            'UPDATE sms_notification
             SET statut = :s, twilio_sid = :sid, statut_twilio = :st, code_erreur = :code, message_erreur = :err,
                 tentatives = tentatives + 1, mode_envoi = :mode, date_envoi = IF(:ok = 1, NOW(), date_envoi)
             WHERE id_sms = :id'
        )->execute([
            's' => $r['ok'] ? 'envoye' : 'echec', 'sid' => $r['sid'], 'st' => $r['statut_twilio'],
            'code' => $r['code'] !== null ? mb_substr((string) $r['code'], 0, 10) : null,
            'err' => $r['erreur'] !== null ? mb_substr((string) $r['erreur'], 0, 255) : null,
            'mode' => $this->service->getMode(), 'ok' => $r['ok'] ? 1 : 0, 'id' => $id,
        ]);
    }

    private function findRow(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM sms_notification WHERE id_sms = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    // ==============================================================
    // BACK OFFICE : actions de l'administrateur
    // ==============================================================

    /** Renvoie un SMS en échec (même ligne : pas de doublon dans l'historique). */
    public function renvoyer(int $id, array $post): ?string
    {
        if (!self::csrfOk($post)) {
            return 'Jeton de sécurité invalide.';
        }
        $row = $this->findRow($id);
        if ($row === null) {
            return 'SMS introuvable.';
        }
        if ($row['statut'] !== 'echec') {
            return 'Seul un SMS en échec peut être renvoyé (un SMS déjà envoyé n’est jamais dupliqué).';
        }
        if ((int) $row['tentatives'] >= 5) {
            return 'Nombre maximal de tentatives atteint (5) pour ce SMS.';
        }
        if ($row['type_sms'] === 'promotion' && $row['id_utilisateur'] !== null && !$this->consentement((int) $row['id_utilisateur'])) {
            return 'Le client a retiré son consentement aux SMS promotionnels : renvoi interdit.';
        }
        $e164 = SMSService::normaliserNumero((string) $row['telephone']);
        if ($e164 === null) {
            return 'Numéro invalide : ' . SMSService::erreurNumero((string) $row['telephone']);
        }
        $this->db->prepare("UPDATE sms_notification SET statut = 'en_attente' WHERE id_sms = :id")->execute(['id' => $id]);
        $r = $this->service->envoyer($e164, (string) $row['message']);
        $this->marquer($id, $r);
        return $r['ok'] ? null : 'Nouvel échec : ' . $r['erreur'];
    }

    /** Interroge Twilio pour mettre à jour l'état de livraison (delivered, undelivered…). */
    public function actualiserStatut(int $id, array $post): ?string
    {
        if (!self::csrfOk($post)) {
            return 'Jeton de sécurité invalide.';
        }
        $row = $this->findRow($id);
        if ($row === null || (string) $row['twilio_sid'] === '') {
            return 'SMS introuvable ou jamais transmis à Twilio.';
        }
        $r = $this->service->consulterStatut((string) $row['twilio_sid']);
        if (!$r['ok']) {
            return $r['erreur'];
        }
        $echec = in_array($r['statut_twilio'], ['failed', 'undelivered'], true);
        $this->db->prepare(
            'UPDATE sms_notification SET statut_twilio = :st, statut = :s, code_erreur = :code, message_erreur = :err WHERE id_sms = :id'
        )->execute([
            'st' => mb_substr((string) $r['statut_twilio'], 0, 20), 's' => $echec ? 'echec' : 'envoye',
            'code' => $r['code'], 'err' => $r['erreur'] !== null ? mb_substr($r['erreur'], 0, 255) : null, 'id' => $id,
        ]);
        return null;
    }

    /** SMS de test vers un numéro saisi par l'admin. @return array erreurs par champ (vide = envoyé) */
    public function envoyerTest(array $post): array
    {
        if (!self::csrfOk($post)) {
            return ['global' => 'Jeton de sécurité invalide.'];
        }
        $tel = (string) ($post['telephone'] ?? '');
        $msg = trim((string) ($post['message'] ?? ''));
        $errors = [];
        if (($e = SMSService::erreurNumero($tel)) !== null) {
            $errors['telephone'] = $e;
        }
        if (textLength($msg) < 5 || textLength($msg) > 300) {
            $errors['message'] = 'Le message doit contenir entre 5 et 300 caractères.';
        }
        if ($errors) {
            return $errors;
        }
        $id = $this->envoyerUnique([
            'id_utilisateur' => null, 'id_commande' => null, 'telephone' => $tel, 'type' => 'test', 'evenement' => 'test_admin',
            'message' => $msg, 'cle' => 'test:' . bin2hex(random_bytes(8)),
        ]);
        $row = $id ? $this->findRow($id) : null;
        if ($row && $row['statut'] === 'echec') {
            return ['global' => 'Échec de l’envoi : ' . $row['message_erreur']];
        }
        return [];
    }

    /**
     * Campagne promotionnelle : UNIQUEMENT les clients (agriculteurs actifs) ayant donné leur consentement.
     * @return array{0: array, 1: array} [erreurs, ['envoyes' => n, 'echecs' => n, 'ignores' => n]]
     */
    public function envoyerCampagne(array $post): array
    {
        if (!self::csrfOk($post)) {
            return [['global' => 'Jeton de sécurité invalide.'], []];
        }
        $msg = trim((string) ($post['message'] ?? ''));
        if (textLength($msg) < 10 || textLength($msg) > self::PROMO_MAX) {
            return [['message' => 'Le message promotionnel doit contenir entre 10 et ' . self::PROMO_MAX . ' caractères.'], []];
        }
        set_time_limit(300);
        $campagne = substr(hash('sha256', $msg . date('Y-m-d')), 0, 16); // même texte le même jour = même campagne (anti-doublon)
        $stats = ['envoyes' => 0, 'echecs' => 0, 'ignores' => 0];
        foreach ($this->destinatairesPromo() as $u) {
            $id = $this->envoyerUnique([
                'id_utilisateur' => (int) $u['id_utilisateur'], 'id_commande' => null, 'telephone' => (string) $u['telephone'],
                'type' => 'promotion', 'evenement' => 'promo_' . $campagne, 'message' => $msg . self::PROMO_MENTION,
                'cle' => 'promo:' . $campagne . ':' . $u['id_utilisateur'],
            ]);
            if ($id === null) {
                $stats['ignores']++;
                continue;
            }
            $row = $this->findRow($id);
            $row && $row['statut'] === 'envoye' ? $stats['envoyes']++ : $stats['echecs']++;
        }
        return [[], $stats];
    }

    /** Clients actifs ayant accepté les SMS promotionnels. */
    private function destinatairesPromo(): array
    {
        return $this->db->query(
            "SELECT u.id_utilisateur, u.telephone
             FROM utilisateur u
             JOIN role r ON r.id_role = u.id_role
             JOIN sms_consentement s ON s.id_utilisateur = u.id_utilisateur AND s.promo_sms = 1
             WHERE r.libelle = 'agriculteur' AND u.statut = 'actif'"
        )->fetchAll();
    }

    public function nbConsentements(): int
    {
        try {
            return count($this->destinatairesPromo());
        } catch (Throwable $e) {
            return 0;
        }
    }

    // ==============================================================
    // CONSENTEMENT (Front Office)
    // ==============================================================

    public function consentement(int $idUtilisateur): bool
    {
        try {
            $stmt = $this->db->prepare('SELECT promo_sms FROM sms_consentement WHERE id_utilisateur = :id');
            $stmt->execute(['id' => $idUtilisateur]);
            return (int) $stmt->fetchColumn() === 1;
        } catch (Throwable $e) {
            return false;
        }
    }

    public function changerConsentement(int $idUtilisateur, array $post): ?string
    {
        if (!self::csrfOk($post)) {
            return 'Jeton de sécurité invalide.';
        }
        $accepte = !empty($post['promo_sms']) ? 1 : 0;
        $this->db->prepare(
            'INSERT INTO sms_consentement (id_utilisateur, promo_sms, date_consentement, date_retrait)
             VALUES (:id, :p, IF(:p1 = 1, NOW(), NULL), IF(:p2 = 0, NOW(), NULL))
             ON DUPLICATE KEY UPDATE promo_sms = VALUES(promo_sms),
                 date_consentement = IF(VALUES(promo_sms) = 1, NOW(), date_consentement),
                 date_retrait      = IF(VALUES(promo_sms) = 0, NOW(), date_retrait)'
        )->execute(['id' => $idUtilisateur, 'p' => $accepte, 'p1' => $accepte, 'p2' => $accepte]);
        return null;
    }

    /** Derniers SMS reçus par un client (affichés dans ses préférences). */
    public function historiqueClient(int $idUtilisateur, int $limit = 10): array
    {
        try {
            $stmt = $this->db->prepare(
                'SELECT * FROM sms_notification WHERE id_utilisateur = :id ORDER BY date_creation DESC, id_sms DESC LIMIT ' . (int) $limit
            );
            $stmt->execute(['id' => $idUtilisateur]);
            return array_map([SMSModel::class, 'fromArray'], $stmt->fetchAll());
        } catch (Throwable $e) {
            return [];
        }
    }

    // ==============================================================
    // LECTURE : historique paginé + statistiques (Back Office)
    // ==============================================================

    public function search(array $query): array
    {
        $statut = (string) ($query['statut'] ?? '');
        $type = (string) ($query['type'] ?? '');
        $q = trim((string) ($query['q'] ?? ''));
        $page = max(1, (int) ($query['page'] ?? 1));
        $where = [];
        $params = [];
        if (in_array($statut, self::STATUTS, true)) {
            $where[] = 's.statut = :statut';
            $params['statut'] = $statut;
        } else {
            $statut = '';
        }
        if (in_array($type, self::TYPES, true)) {
            $where[] = 's.type_sms = :type';
            $params['type'] = $type;
        } else {
            $type = '';
        }
        if ($q !== '') {
            $where[] = "(s.telephone LIKE :q1 OR s.message LIKE :q2 OR CONCAT(u.prenom, ' ', u.nom) LIKE :q3 OR s.id_commande = :qid)";
            $params['q1'] = $params['q2'] = $params['q3'] = '%' . $q . '%';
            $params['qid'] = ctype_digit($q) ? (int) $q : -1;
        }
        $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
        $from = ' FROM sms_notification s LEFT JOIN utilisateur u ON u.id_utilisateur = s.id_utilisateur';

        $count = $this->db->prepare('SELECT COUNT(*)' . $from . $whereSql);
        $count->execute($params);
        $total = (int) $count->fetchColumn();
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min($page, $pages);

        $stmt = $this->db->prepare(
            "SELECT s.*, CONCAT(u.prenom, ' ', u.nom) AS destinataire_nom" . $from . $whereSql
            . ' ORDER BY s.date_creation DESC, s.id_sms DESC LIMIT ' . self::PER_PAGE . ' OFFSET ' . (($page - 1) * self::PER_PAGE)
        );
        $stmt->execute($params);
        $sms = array_map([SMSModel::class, 'fromArray'], $stmt->fetchAll());
        return compact('sms', 'total', 'page', 'pages', 'statut', 'type', 'q');
    }

    public function stats(): array
    {
        $row = $this->db->query(
            "SELECT COUNT(*) AS total,
                    COALESCE(SUM(statut = 'envoye'), 0) AS envoyes,
                    COALESCE(SUM(statut = 'echec'), 0) AS echecs,
                    COALESCE(SUM(statut = 'en_attente'), 0) AS attente,
                    COALESCE(SUM(mode_envoi = 'simulation'), 0) AS simules,
                    COALESCE(SUM(CASE WHEN statut = 'envoye' THEN nb_segments ELSE 0 END), 0) AS segments
             FROM sms_notification"
        )->fetch();
        return array_map('intval', $row ?: []);
    }

    /** Pour admin_commandes / mes_commandes : [id_commande => [evenement => statut]] */
    public function statutsParCommande(array $ids): array
    {
        $ids = array_values(array_filter(array_map('intval', $ids)));
        if (!$ids) {
            return [];
        }
        try {
            $in = implode(',', array_fill(0, count($ids), '?'));
            $stmt = $this->db->prepare('SELECT id_commande, evenement, statut FROM sms_notification WHERE id_commande IN (' . $in . ')');
            $stmt->execute($ids);
            $map = [];
            foreach ($stmt->fetchAll() as $r) {
                $map[(int) $r['id_commande']][(string) $r['evenement']] = (string) $r['statut'];
            }
            return $map;
        } catch (Throwable $e) {
            return []; // migration SQL non exécutée : la page des commandes reste fonctionnelle
        }
    }
}
