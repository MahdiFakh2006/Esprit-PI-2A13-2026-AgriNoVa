<?php
/**
 * controllers/PdfCharte.php — charte graphique commune des PDF AgriNoVa (facture M2, réclamation M5, attestation M6).
 *
 * Fournit : les couleurs du site, le logo (feuille dessinée en vecteurs, aucune image), le bandeau d'en-tête,
 * le pied de page « Page x / y », des étiquettes de statut et la conversion UTF-8 → Windows-1252.
 * Fonctionne avec lib/MiniPDF (méthodes RoundedRect, Circle, Path…). Si FPDF était installée, ces méthodes
 * manqueraient : nouveauPdf() choisit donc toujours MiniPDF, qui est livré avec le projet.
 */
require_once __DIR__ . '/../lib/MiniPDF/MiniPDF.php';

final class PdfCharte
{
    public const FORET  = [11, 42, 28];    // #0B2A1C
    public const VERT   = [15, 81, 50];    // #0F5132
    public const MENTHE = [134, 227, 206]; // #86E3CE
    public const MENTHE_PALE = [226, 245, 238];
    public const ENCRE  = [11, 20, 16];
    public const TEXTE2 = [74, 90, 81];
    public const GRIS   = [124, 138, 130];
    public const LIGNE  = [222, 226, 220];
    public const CREME  = [246, 244, 238];
    public const PAPIER = [255, 255, 255];
    public const OR     = [227, 163, 59];
    public const ROUGE  = [180, 38, 26];
    public const AMBRE  = [180, 92, 0];

    public const SITE = 'AgriNoVa · Technopôle El Ghazala, 2083 Ariana, Tunisie · contact@agrinova.tn';

    public static function nouveauPdf(): MiniPDF
    {
        return new MiniPDF('P', 'mm', 'A4');
    }

    /** UTF-8 → Windows-1252 (polices standard du PDF). Les caractères absents (arabe…) deviennent « ? ». */
    public static function t(string $s): string
    {
        $s = strtr($s, ["\u{202F}" => ' ', "\u{00A0}" => ' ', '’' => "'", '‘' => "'", '•' => '-', '→' => '->', '★' => '*', '☆' => '-', '−' => '-', '≥' => '>=', '≤' => '<=', '✓' => 'v', '…' => '...']);
        if (function_exists('mb_convert_encoding')) {
            return (string) mb_convert_encoding($s, 'Windows-1252', 'UTF-8');
        }
        $r = function_exists('iconv') ? @iconv('UTF-8', 'Windows-1252//TRANSLIT', $s) : false;
        return $r === false ? (string) preg_replace('/[^\x20-\x7E]/', '?', $s) : $r;
    }

    /** Majuscules en UTF-8 (accents compris : « Thème » → « THÈME »), à faire AVANT t(). */
    public static function maj(string $s): string
    {
        return function_exists('mb_strtoupper') ? mb_strtoupper($s, 'UTF-8') : strtoupper($s);
    }

    public static function dateLongue(string $date): string
    {
        $mois = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
        $ts = strtotime($date) ?: time();
        return (int) date('j', $ts) . ' ' . $mois[(int) date('n', $ts) - 1] . ' ' . date('Y', $ts);
    }

    /**
     * Logo A « Connected leaf » : carré arrondi menthe + feuille vert profond dont les nervures (menthe) forment un circuit.
     * Même dessin que views/_logo.php et assets/img/logo-agrinova.svg (grille 100 × 100). $taille = côté du carré en mm.
     */
    public static function logo(MiniPDF $pdf, float $x, float $y, float $taille, array $fond = self::MENTHE, array $feuille = self::VERT, array $nervure = self::MENTHE): void
    {
        $pdf->SetFillColor(...$fond);
        $pdf->RoundedRect($x, $y, $taille, $taille, $taille * 0.26, 'F');
        self::feuille($pdf, $x + $taille * 0.14, $y + $taille * 0.12, $taille * 0.72, $feuille, $nervure);
    }

    /** La feuille seule (sans carré), dans un carré de $taille mm dont ($x, $y) est le coin haut gauche. */
    public static function feuille(MiniPDF $pdf, float $x, float $y, float $taille, array $feuille = self::VERT, array $nervure = self::MENTHE): void
    {
        $p = fn(float $vx, float $vy): array => [$x + $vx * $taille / 100, $y + $vy * $taille / 100];
        $pt = function (string $op, float ...$v) use ($p): array {
            $r = [$op];
            for ($k = 0; $k + 1 < count($v); $k += 2) {
                array_push($r, ...$p($v[$k], $v[$k + 1]));
            }
            return $r;
        };
        $pdf->SetFillColor(...$feuille);
        $pdf->Path([
            $pt('M', 50, 6), $pt('C', 78, 22, 88, 54, 66, 84), $pt('C', 58, 94, 42, 94, 34, 84), $pt('C', 12, 54, 22, 22, 50, 6), ['Z'],
        ], 'F');
        $pdf->SetDrawColor(...$nervure);
        $pdf->SetLineWidth($taille * 0.07);
        $pdf->SetLineCap(1);
        foreach ([[50, 90, 50, 26], [50, 62, 65, 48], [50, 46, 36, 34], [50, 76, 35, 66]] as [$x1, $y1, $x2, $y2]) {
            [$ax, $ay] = $p($x1, $y1);
            [$bx, $by] = $p($x2, $y2);
            $pdf->Line($ax, $ay, $bx, $by);
        }
        $pdf->SetLineCap(0);
        $pdf->SetFillColor(...$nervure);
        foreach ([[65, 48], [36, 34], [35, 66]] as [$cx, $cy]) {
            [$px, $py] = $p($cx, $cy);
            $pdf->Circle($px, $py, $taille * 0.07, 'F');
        }
        $pdf->SetLineWidth(0.2);
    }

    /** Mot-symbole « Agri » + « NoVa » (deux couleurs), comme sur le site. Renvoie sa largeur. */
    public static function motSymbole(MiniPDF $pdf, float $x, float $y, float $taille, array $agri, array $nova): float
    {
        $pdf->SetFont('Helvetica', 'B', $taille);
        $w1 = $pdf->GetStringWidth('Agri');
        $w2 = $pdf->GetStringWidth('NoVa');
        $h = $taille * 0.45;
        $pdf->SetTextColor(...$agri);
        $pdf->SetXY($x - 1, $y);
        $pdf->Cell($w1 + 2, $h, 'Agri', 0, 0);
        $pdf->SetTextColor(...$nova);
        $pdf->SetXY($x + $w1 - 1, $y);
        $pdf->Cell($w2 + 2, $h, 'NoVa', 0, 0);
        return $w1 + $w2;
    }

    /**
     * Bandeau d'en-tête vert forêt : logo + « AgriNoVa » à gauche, type de document et référence à droite.
     * Renvoie l'ordonnée sous le bandeau.
     */
    public static function bandeau(MiniPDF $pdf, string $type, string $reference, string $sousTitre = 'L’intelligence au service de la terre', float $h = 38): float
    {
        $pdf->SetFillColor(...self::FORET);
        $pdf->Rect(0, 0, 210, $h, 'F');
        // touche décorative : deux cercles menthe très légers
        $pdf->SetAlpha(0.10);
        $pdf->SetFillColor(...self::MENTHE);
        $pdf->Circle(196, 2, 26, 'F');
        $pdf->Circle(172, $h + 4, 14, 'F');
        $pdf->SetAlpha(1);

        self::logo($pdf, 15, ($h - 14) / 2, 14);
        self::motSymbole($pdf, 33, $h / 2 - 7, 18, [255, 255, 255], self::MENTHE);
        $pdf->SetFont('Helvetica', '', 8.5);
        $pdf->SetTextColor(200, 222, 212);
        $pdf->SetXY(32, $h / 2 + 1);
        $pdf->Cell(90, 5, self::t($sousTitre), 0, 0);

        $pdf->SetTextColor(...self::MENTHE);
        $pdf->SetFont('Helvetica', 'B', 8);
        $pdf->SetXY(110, $h / 2 - 8);
        $pdf->Cell(85, 4, self::t(implode(' ', preg_split('//u', self::maj($type), -1, PREG_SPLIT_NO_EMPTY))), 0, 0, 'R');
        $pdf->SetTextColor(255, 255, 255);
        $pdf->SetFont('Helvetica', 'B', 15);
        $pdf->SetXY(110, $h / 2 - 3);
        $pdf->Cell(85, 8, self::t($reference), 0, 0, 'R');
        return $h;
    }

    /** Petit en-tête des pages suivantes (rappel du document). Renvoie l'ordonnée de départ du contenu. */
    public static function enTeteSuite(MiniPDF $pdf, string $libelle): float
    {
        self::logo($pdf, 15, 10, 7);
        self::motSymbole($pdf, 25, 11, 9.5, self::ENCRE, self::VERT);
        $pdf->SetFont('Helvetica', '', 8.5);
        $pdf->SetTextColor(...self::GRIS);
        $pdf->SetXY(100, 10.5);
        $pdf->Cell(95, 6, self::t($libelle), 0, 0, 'R');
        $pdf->SetDrawColor(...self::LIGNE);
        $pdf->Line(15, 20, 195, 20);
        return 26;
    }

    /** Installe le pied de page : filet, coordonnées à gauche, « Page x / y » à droite. */
    public static function piedDePage(MiniPDF $pdf, string $mention = self::SITE): void
    {
        $pdf->SetFooter(function (MiniPDF $p) use ($mention): void {
            $p->SetDrawColor(...self::LIGNE);
            $p->SetLineWidth(0.3);
            $p->Line(15, 282, 195, 282);
            $p->SetFont('Helvetica', '', 7.5);
            $p->SetTextColor(...self::GRIS);
            $p->SetXY(15, 284);
            $p->Cell(150, 5, self::t($mention), 0, 0);
            $p->SetFont('Helvetica', 'B', 7.5);
            $p->SetXY(165, 284);
            $p->Cell(30, 5, 'Page ' . $p->PageNo() . ' / {nb}', 0, 0, 'R');
        });
    }

    /** Étiquette arrondie (statut, catégorie). Renvoie sa largeur. */
    public static function pastille(MiniPDF $pdf, float $x, float $y, string $texte, array $fond, array $encre, float $taille = 8): float
    {
        $pdf->SetFont('Helvetica', 'B', $taille);
        $t = self::t($texte);
        $w = $pdf->GetStringWidth($t) + 7;
        $h = $taille * 0.62;
        $pdf->SetFillColor(...$fond);
        $pdf->RoundedRect($x, $y, $w, $h, $h / 2, 'F');
        $pdf->SetTextColor(...$encre);
        $pdf->SetXY($x, $y);
        $pdf->Cell($w, $h, $t, 0, 0, 'C');
        return $w;
    }

    /** Petit titre de section avec puce menthe. */
    public static function titreSection(MiniPDF $pdf, float $y, string $titre, float $x = 15): void
    {
        $pdf->SetFillColor(...self::MENTHE);
        $pdf->Circle($x + 1.6, $y + 3, 1.6, 'F');
        $pdf->SetFont('Helvetica', 'B', 11.5);
        $pdf->SetTextColor(...self::ENCRE);
        $pdf->SetXY($x + 5, $y);
        $pdf->Cell(150, 6, self::t($titre), 0, 0);
    }

    /** Étoile pleine ou vide (notes d'avis). */
    public static function etoile(MiniPDF $pdf, float $cx, float $cy, float $r, bool $pleine): void
    {
        $pts = [];
        for ($k = 0; $k < 10; $k++) {
            $a = deg2rad(-90 + $k * 36);
            $rr = $k % 2 === 0 ? $r : $r * 0.45;
            $pts[] = [$cx + $rr * cos($a), $cy + $rr * sin($a)];
        }
        $pdf->SetFillColor(...($pleine ? self::OR : self::LIGNE));
        $pdf->Polygon($pts, 'F');
    }

    /** Cachet incliné (« PAYÉE », « ANNULÉE »…). */
    public static function cachet(MiniPDF $pdf, float $cx, float $cy, string $ligne1, string $ligne2, array $couleur): void
    {
        $pdf->Rotate(12, $cx, $cy);
        $pdf->SetAlpha(0.9);
        $pdf->SetDrawColor(...$couleur);
        $pdf->SetLineWidth(0.9);
        $pdf->RoundedRect($cx - 28, $cy - 10, 56, 20, 4);
        $pdf->SetLineWidth(0.35);
        $pdf->RoundedRect($cx - 26, $cy - 8, 52, 16, 3);
        $pdf->SetTextColor(...$couleur);
        $pdf->SetFont('Helvetica', 'B', 13);
        $pdf->SetXY($cx - 26, $cy - 6.5);
        $pdf->Cell(52, 7, self::t($ligne1), 0, 0, 'C');
        $pdf->SetFont('Helvetica', '', 7.5);
        $pdf->SetXY($cx - 26, $cy + 0.5);
        $pdf->Cell(52, 5, self::t($ligne2), 0, 0, 'C');
        $pdf->SetAlpha(1);
        $pdf->StopTransform();
        $pdf->SetLineWidth(0.2);
    }
}
