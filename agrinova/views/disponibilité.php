<?php
/**
 * Calendrier de disponibilité M4.
 * Variables attendues : $periodes, $equipement.
 * Les périodes en attente et acceptées bloquent les dates.
 */
$calendarToday = new DateTimeImmutable(todayDate());
$calendarStart = $calendarToday->modify('first day of this month');
$calendarMonths = 12;
$calendarWeekdays = ['L', 'M', 'M', 'J', 'V', 'S', 'D'];
$calendarMonthNames = [1 => 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
?>
<div class="l-calendar" data-availability-calendar data-unavailable="<?= $equipement->isDisponible() ? '0' : '1' ?>">
    <div class="l-calendar-head">
        <button type="button" class="btn btn-ghost l-calendar-nav" data-calendar-prev aria-label="Mois précédent">‹</button>
        <strong data-calendar-title></strong>
        <button type="button" class="btn btn-ghost l-calendar-nav" data-calendar-next aria-label="Mois suivant">›</button>
    </div>
    <div class="l-calendar-grid l-calendar-weekdays">
        <?php foreach ($calendarWeekdays as $weekday): ?><span><?= e($weekday) ?></span><?php endforeach; ?>
    </div>
    <?php for ($monthIndex = 0; $monthIndex < $calendarMonths; $monthIndex++):
        $month = $calendarStart->modify('+' . $monthIndex . ' months');
        $daysInMonth = (int) $month->format('t');
        $offset = (int) $month->format('N') - 1;
    ?>
        <div class="l-calendar-grid l-calendar-month<?= $monthIndex === 0 ? ' is-active' : '' ?>" data-calendar-month data-month-index="<?= $monthIndex ?>" data-month-label="<?= e($calendarMonthNames[(int)$month->format('n')] . ' ' . $month->format('Y')) ?>">
            <?php for ($blank = 0; $blank < $offset; $blank++): ?><span class="l-calendar-empty"></span><?php endfor; ?>
            <?php for ($day = 1; $day <= $daysInMonth; $day++):
                $date = $month->setDate((int)$month->format('Y'), (int)$month->format('m'), $day);
                $dateString = $date->format('Y-m-d');
                $isPast = $date < $calendarToday;
                $isReserved = false;
                foreach ($periodes as $period) {
                    if ($dateString >= $period['date_debut'] && $dateString <= $period['date_fin']) {
                        $isReserved = true;
                        break;
                    }
                }
                $isUnavailable = !$equipement->isDisponible();
                $class = $isPast ? 'is-past' : ($isUnavailable ? 'is-maintenance' : ($isReserved ? 'is-reserved' : 'is-free'));
                $label = $isPast ? 'Date passée' : ($isUnavailable ? 'Équipement indisponible' : ($isReserved ? 'Déjà réservé' : 'Disponible'));
            ?>
                <span class="l-calendar-day <?= $class ?>" title="<?= e($label) ?>" aria-label="<?= e(dateFr($dateString) . ' — ' . $label) ?>"><?= $day ?></span>
            <?php endfor; ?>
        </div>
    <?php endfor; ?>
    <div class="l-calendar-legend">
        <span><i class="is-free"></i> Disponible</span>
        <span><i class="is-reserved"></i> Réservé</span>
        <span><i class="is-maintenance"></i> Indisponible</span>
    </div>
    <p class="l-calendar-note">Les demandes en attente et les réservations acceptées bloquent les dates. Vérifiez toujours la disponibilité avant d'envoyer votre demande.</p>
</div>
