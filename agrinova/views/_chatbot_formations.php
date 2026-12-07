<?php
/**
 * views/_chatbot_formations.php — M6 : fenêtre de l'assistant IA des formations (agriculteur).
 * Historique lu en base ; les nouveaux messages arrivent en JSON (assets/js/chatbot-formations.js).
 */
if (!$chatbotController->estInstalle()) {
    // Base pas encore à jour : on prévient au lieu de faire planter la page
    echo '<p class="alert alert-error">Assistant IA indisponible : importez <b>database/m6_chatbot_calendrier.sql</b> dans phpMyAdmin.</p>';
    return;
}
$cbMessages = $chatbotController->historique(AuthController::currentUserId());
$cbSuggestions = ['Je suis débutant, que me conseilles-tu ?', 'Résume ma dernière formation', 'Prochaines formations', 'Une formation sur les drones'];

/** Une bulle de message (même rendu que le JavaScript). */
$cbBulle = static function (string $auteur, string $texte, array $formations, string $heure): void { ?>
    <div class="cb-msg cb-<?= e($auteur) ?>">
        <div class="cb-bulle">
            <?php foreach (explode("\n", $texte) as $ligne): ?><p><?= e($ligne) ?></p><?php endforeach; ?>
            <?php foreach ($formations as $f): ?>
                <a class="cb-carte" href="index.php?action=formation_detail&amp;id=<?= (int) ($f['id'] ?? 0) ?>">
                    <span class="cb-carte-tags"><span><?= e((string) ($f['theme'] ?? '')) ?></span><span><?= e((string) ($f['niveau'] ?? '')) ?></span></span>
                    <b><?= e((string) ($f['titre'] ?? '')) ?></b>
                    <small><?= e((string) ($f['date'] ?? '')) ?><?= isset($f['places']) ? ' · ' . (int) $f['places'] . ' place(s)' : '' ?></small>
                    <?php if (!empty($f['raison'])): ?><em><?= e((string) $f['raison']) ?></em><?php endif; ?>
                </a>
            <?php endforeach; ?>
        </div>
        <time><?= e($heure) ?></time>
    </div>
<?php };
?>
<link rel="stylesheet" href="<?= asset('assets/css/chatbot.css') ?>">
<div class="cb" id="assistant" data-url="index.php?action=formation_chatbot" data-csrf="<?= e($csrfToken) ?>">
    <button type="button" class="cb-toggle" id="cb-toggle" aria-expanded="false" aria-controls="cb-panel">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/><path d="M8 9h8M8 13h5"/></svg>
        <span>Assistant formations</span>
    </button>

    <section class="cb-panel" id="cb-panel" hidden aria-label="Assistant des formations">
        <header class="cb-head">
            <span class="cb-avatar" aria-hidden="true">IA</span>
            <div>
                <b>Assistant formations</b>
                <small>Relié au catalogue AgriNoVa</small>
            </div>
            <button type="button" class="cb-close" id="cb-close" aria-label="Fermer l’assistant">×</button>
        </header>

        <div class="cb-msgs" id="cb-msgs" aria-live="polite">
            <?php if (!$cbMessages): ?>
                <?php $cbBulle('assistant', "Bonjour ! Je vous propose des formations selon votre niveau en agriculture et je résume celles que vous avez déjà suivies.\nPar quoi commençons-nous ?", [], date('H:i')); ?>
            <?php endif; ?>
            <?php foreach ($cbMessages as $m): ?>
                <?php $cbBulle($m->getAuteur(), $m->getTexte(), $m->getFormations(), date('H:i', strtotime($m->getDateMessage()))); ?>
            <?php endforeach; ?>
        </div>

        <div class="cb-chips" id="cb-chips">
            <?php foreach ($cbSuggestions as $s): ?>
                <button type="button" class="cb-chip" data-q="<?= e($s) ?>"><?= e($s) ?></button>
            <?php endforeach; ?>
        </div>

        <form class="cb-form" id="cb-form" novalidate>
            <label for="cb-input" class="sr-only">Votre question</label>
            <input type="text" id="cb-input" name="message" maxlength="<?= ChatbotFormationController::MESSAGE_MAX ?>"
                   placeholder="Posez votre question…" autocomplete="off">
            <button type="submit" class="cb-send" aria-label="Envoyer">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 2 11 13M22 2l-7 20-4-9-9-4 20-7z"/></svg>
            </button>
        </form>
        <p class="cb-erreur" id="cb-erreur" role="alert" hidden></p>

        <form method="post" action="index.php?action=formation_chatbot_effacer" class="cb-clear"
              data-confirm="Effacer toute la conversation avec l’assistant ?">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <button type="submit">Effacer la conversation</button>
        </form>
    </section>
</div>
<script src="<?= asset('assets/js/chatbot-formations.js') ?>" defer></script>
