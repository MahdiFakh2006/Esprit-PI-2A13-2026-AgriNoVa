<?php
/**
 * lib/MiniPDF/MiniPDF.php — petit générateur PDF autonome (PDF 1.4, polices standard Helvetica).  [AgriNoVa+]
 *
 * Il reprend le SOUS-ENSEMBLE de l'API de la bibliothèque FPDF utilisé par controllers/PDFService.php
 * (AddPage, SetFont, Cell, MultiCell, Rect, Line, SetXY, Output…). Ainsi :
 *   - si FPDF est installée dans lib/fpdf/fpdf.php, PDFService l'utilise ;
 *   - sinon, ce fichier prend le relais : le projet génère des PDF sans aucune installation.
 * Unité : millimètre, format A4 portrait. Texte attendu en Windows-1252 (comme FPDF).
 *
 * Ajouts pour les documents de la charte (factures, attestations, réclamations), toujours sans dépendance :
 *   - styles de police 'I' (italique) et 'BI' (gras italique) : Helvetica-Oblique / Helvetica-BoldOblique ;
 *   - RoundedRect, Circle, Polygon, Path (courbes de Bézier) pour le logo, les étoiles, les cachets ;
 *   - SetAlpha (transparence), Rotate / StopTransform (cachet incliné) ;
 *   - WrapText (découpe un texte en lignes pour mesurer un bloc avant de le dessiner) ;
 *   - SetFooter (pied de page appelé sur chaque page) et l'alias {nb} = nombre total de pages.
 * Les méthodes existantes ne changent pas de comportement.
 */
class MiniPDF
{
    private const K = 72 / 25.4;          // points par millimètre
    private const W = 210.0;              // largeur A4 (mm)
    private const H = 297.0;              // hauteur A4 (mm)

    /** Largeurs Helvetica / Helvetica-Bold (unités /1000 em) des caractères ASCII 32 à 126. */
    private const WIDTHS = [
        '' => [278, 278, 355, 556, 556, 889, 667, 191, 333, 333, 389, 584, 278, 333, 278, 278, 556, 556, 556, 556, 556, 556, 556, 556,
               556, 556, 278, 278, 584, 584, 584, 556, 1015, 667, 667, 722, 722, 667, 611, 778, 722, 278, 500, 667, 556, 833, 722, 778,
               667, 778, 722, 667, 611, 722, 667, 944, 667, 667, 611, 278, 278, 278, 469, 556, 333, 556, 556, 500, 556, 556, 278, 556,
               556, 222, 222, 500, 222, 833, 556, 556, 556, 556, 333, 500, 278, 556, 500, 722, 500, 500, 500, 334, 260, 334, 584],
        'B' => [278, 333, 474, 556, 556, 889, 722, 238, 333, 333, 389, 584, 278, 333, 278, 278, 556, 556, 556, 556, 556, 556, 556, 556,
                556, 556, 333, 333, 584, 584, 584, 611, 975, 722, 722, 722, 722, 667, 611, 778, 722, 278, 556, 722, 611, 833, 722, 778,
                667, 778, 722, 667, 611, 722, 667, 944, 667, 667, 611, 333, 278, 333, 584, 556, 333, 556, 611, 556, 611, 556, 333, 611,
                611, 278, 278, 556, 278, 889, 611, 611, 611, 611, 389, 556, 333, 611, 556, 778, 556, 556, 500, 389, 280, 389, 584],
    ];

    private array $pages = [];
    private int $page = 0;
    private float $x = 10.0;
    private float $y = 10.0;
    private float $lMargin = 10.0;
    private float $tMargin = 10.0;
    private float $rMargin = 10.0;
    private float $bMargin = 15.0;
    private bool $autoPageBreak = true;
    private string $fontStyle = '';
    private float $fontSizePt = 10.0;
    private string $textColor = '0 g';
    private string $fillColor = '0 g';
    private string $drawColor = '0 G';
    private float $lineWidth = 0.2;
    private float $lasth = 0.0;
    private float $cMargin = 1.0;
    private string $title = '';
    private string $author = '';
    /** @var array<string,float> états de transparence utilisés (nom => opacité) */
    private array $alphas = [];
    /** @var callable|null pied de page appelé à la fin de chaque page */
    private $footer = null;
    private bool $inFooter = false;
    private int $transformDepth = 0;

    public function __construct(string $orientation = 'P', string $unit = 'mm', string $size = 'A4')
    {
        // Seul le format A4 portrait en millimètres est pris en charge (suffisant pour une facture)
    }

    public function SetTitle(string $title, bool $isUTF8 = false): void { $this->title = $title; }
    public function SetAuthor(string $author, bool $isUTF8 = false): void { $this->author = $author; }
    public function SetMargins(float $left, float $top, ?float $right = null): void
    {
        $this->lMargin = $left;
        $this->tMargin = $top;
        $this->rMargin = $right ?? $left;
    }
    public function SetAutoPageBreak(bool $auto, float $margin = 0): void
    {
        $this->autoPageBreak = $auto;
        $this->bMargin = $margin;
    }

    public function AddPage(): void
    {
        if ($this->page > 0) {
            $this->closePage();
        }
        $this->page++;
        $this->pages[$this->page] = '';
        $this->x = $this->lMargin;
        $this->y = $this->tMargin;
        // l'état graphique est propre à chaque page : on le réécrit
        $this->out(sprintf('%.2F w', $this->lineWidth * self::K));
        $this->out($this->drawColor);
        $this->out($this->fillColor);
        $this->out(sprintf('BT /F%d %.2F Tf ET', self::fontIndex($this->fontStyle), $this->fontSizePt));
    }

    public function PageNo(): int { return $this->page; }

    public function SetFont(string $family, string $style = '', float $size = 0): void
    {
        $st = strtoupper($style);
        $this->fontStyle = (str_contains($st, 'B') ? 'B' : '') . (str_contains($st, 'I') ? 'I' : '');
        if ($size > 0) {
            $this->fontSizePt = $size;
        }
        if ($this->page > 0) {
            $this->out(sprintf('BT /F%d %.2F Tf ET', self::fontIndex($this->fontStyle), $this->fontSizePt));
        }
    }

    public function SetFontSize(float $size): void { $this->SetFont('Helvetica', $this->fontStyle, $size); }

    private static function color(int $r, ?int $g, ?int $b, string $op): string
    {
        if ($g === null || $b === null || ($r === $g && $g === $b)) {
            return sprintf('%.3F %s', $r / 255, $op === 'rg' ? 'g' : 'G'); // niveau de gris
        }
        return sprintf('%.3F %.3F %.3F %s', $r / 255, $g / 255, $b / 255, $op);
    }

    public function SetTextColor(int $r, ?int $g = null, ?int $b = null): void { $this->textColor = self::color($r, $g, $b, 'rg'); }
    public function SetFillColor(int $r, ?int $g = null, ?int $b = null): void
    {
        $this->fillColor = self::color($r, $g, $b, 'rg');
        if ($this->page > 0) {
            $this->out($this->fillColor);
        }
    }
    public function SetDrawColor(int $r, ?int $g = null, ?int $b = null): void
    {
        $this->drawColor = self::color($r, $g, $b, 'RG');
        if ($this->page > 0) {
            $this->out($this->drawColor);
        }
    }
    public function SetLineWidth(float $width): void
    {
        $this->lineWidth = $width;
        if ($this->page > 0) {
            $this->out(sprintf('%.2F w', $width * self::K));
        }
    }

    public function GetX(): float { return $this->x; }
    public function GetY(): float { return $this->y; }
    public function SetX(float $x): void { $this->x = $x >= 0 ? $x : self::W + $x; }
    public function SetY(float $y, bool $resetX = true): void
    {
        $this->y = $y >= 0 ? $y : self::H + $y;
        if ($resetX) {
            $this->x = $this->lMargin;
        }
    }
    public function SetXY(float $x, float $y): void
    {
        $this->SetY($y, false);
        $this->SetX($x);
    }
    public function GetPageWidth(): float { return self::W; }
    public function GetPageHeight(): float { return self::H; }

    public function GetStringWidth(string $s): float
    {
        $gras = str_contains($this->fontStyle, 'B');
        $widths = self::WIDTHS[$gras ? 'B' : ''];
        $w = 0;
        $len = strlen($s);
        for ($i = 0; $i < $len; $i++) {
            $c = ord($s[$i]);
            $w += ($c >= 32 && $c <= 126) ? $widths[$c - 32] : ($gras ? 611 : 556); // accents ≈ lettre de base
        }
        return $w * $this->fontSizePt / 1000 / self::K;
    }

    public function Ln(?float $h = null): void
    {
        $this->x = $this->lMargin;
        $this->y += $h ?? $this->lasth;
    }

    public function Line(float $x1, float $y1, float $x2, float $y2): void
    {
        $this->out(sprintf('%.2F %.2F m %.2F %.2F l S', $x1 * self::K, (self::H - $y1) * self::K, $x2 * self::K, (self::H - $y2) * self::K));
    }

    public function Rect(float $x, float $y, float $w, float $h, string $style = ''): void
    {
        $op = match (strtoupper($style)) { 'F' => 'f', 'FD', 'DF' => 'B', default => 'S' };
        $this->out(sprintf('%.2F %.2F %.2F %.2F re %s', $x * self::K, (self::H - $y) * self::K, $w * self::K, -$h * self::K, $op));
    }

    // ==============================================================
    // Ajouts : formes, transparence, transformations, mesure du texte
    // ==============================================================

    /** Numéro de la ressource police : 1 Helvetica, 2 gras, 3 italique, 4 gras italique. */
    private static function fontIndex(string $style): int
    {
        return match ($style) { 'B' => 2, 'I' => 3, 'BI' => 4, default => 1 };
    }

    private static function paintOp(string $style): string
    {
        return match (strtoupper($style)) { 'F' => 'f', 'FD', 'DF' => 'B', default => 'S' };
    }

    /** Rectangle à coins arrondis (rayon $r en mm). $style : '' contour, 'F' plein, 'FD' les deux. */
    public function RoundedRect(float $x, float $y, float $w, float $h, float $r, string $style = ''): void
    {
        $r = max(0.0, min($r, $w / 2, $h / 2));
        $c = 0.5523 * $r;
        $this->Path([
            ['M', $x + $r, $y], ['L', $x + $w - $r, $y], ['C', $x + $w - $r + $c, $y, $x + $w, $y + $r - $c, $x + $w, $y + $r],
            ['L', $x + $w, $y + $h - $r], ['C', $x + $w, $y + $h - $r + $c, $x + $w - $r + $c, $y + $h, $x + $w - $r, $y + $h],
            ['L', $x + $r, $y + $h], ['C', $x + $r - $c, $y + $h, $x, $y + $h - $r + $c, $x, $y + $h - $r],
            ['L', $x, $y + $r], ['C', $x, $y + $r - $c, $x + $r - $c, $y, $x + $r, $y], ['Z'],
        ], $style);
    }

    /** Cercle de centre ($x, $y) et de rayon $r (mm). */
    public function Circle(float $x, float $y, float $r, string $style = ''): void
    {
        $c = 0.5523 * $r;
        $this->Path([
            ['M', $x + $r, $y], ['C', $x + $r, $y + $c, $x + $c, $y + $r, $x, $y + $r], ['C', $x - $c, $y + $r, $x - $r, $y + $c, $x - $r, $y],
            ['C', $x - $r, $y - $c, $x - $c, $y - $r, $x, $y - $r], ['C', $x + $c, $y - $r, $x + $r, $y - $c, $x + $r, $y], ['Z'],
        ], $style);
    }

    /** Polygone fermé : $points = [[x, y], …] en mm. */
    public function Polygon(array $points, string $style = ''): void
    {
        $ops = [];
        foreach (array_values($points) as $i => [$px, $py]) {
            $ops[] = [$i === 0 ? 'M' : 'L', $px, $py];
        }
        $ops[] = ['Z'];
        $this->Path($ops, $style);
    }

    /** Tracé libre en mm : ['M', x, y], ['L', x, y], ['C', x1, y1, x2, y2, x, y], ['Z']. */
    public function Path(array $ops, string $style = ''): void
    {
        $k = self::K;
        $h = self::H;
        $s = '';
        foreach ($ops as $o) {
            $s .= match ($o[0]) {
                'M' => sprintf('%.2F %.2F m ', $o[1] * $k, ($h - $o[2]) * $k),
                'L' => sprintf('%.2F %.2F l ', $o[1] * $k, ($h - $o[2]) * $k),
                'C' => sprintf('%.2F %.2F %.2F %.2F %.2F %.2F c ', $o[1] * $k, ($h - $o[2]) * $k, $o[3] * $k, ($h - $o[4]) * $k, $o[5] * $k, ($h - $o[6]) * $k),
                default => 'h ',
            };
        }
        $this->out($s . self::paintOp($style));
    }

    /** Bouts des traits : 0 carrés (par défaut), 1 arrondis, 2 prolongés. */
    public function SetLineCap(int $style): void
    {
        $this->out(max(0, min(2, $style)) . ' J');
    }

    /** Opacité des tracés et du texte qui suivent (1 = opaque). */
    public function SetAlpha(float $alpha): void
    {
        $alpha = max(0.0, min(1.0, $alpha));
        $nom = 'GA' . (int) round($alpha * 100);
        $this->alphas[$nom] = $alpha;
        $this->out('/' . $nom . ' gs');
    }

    /** Rotation de $angle degrés (sens inverse des aiguilles) autour de ($x, $y) jusqu'à StopTransform(). */
    public function Rotate(float $angle, float $x, float $y): void
    {
        $a = deg2rad($angle);
        $cx = $x * self::K;
        $cy = (self::H - $y) * self::K;
        $this->out(sprintf('q %.5F %.5F %.5F %.5F %.2F %.2F cm', cos($a), sin($a), -sin($a), cos($a),
            $cx - cos($a) * $cx + sin($a) * $cy, $cy - sin($a) * $cx - cos($a) * $cy));
        $this->transformDepth++;
    }

    public function StopTransform(): void
    {
        if ($this->transformDepth > 0) {
            $this->out('Q');
            $this->transformDepth--;
            // le Q restaure aussi les couleurs et l'épaisseur d'avant : on remet l'état courant
            $this->out(sprintf('%.2F w', $this->lineWidth * self::K));
            $this->out($this->drawColor);
            $this->out($this->fillColor);
        }
    }

    /** Découpe $txt en lignes qui tiennent dans $w mm avec la police courante (texte en Windows-1252). */
    public function WrapText(float $w, string $txt): array
    {
        $max = $w - 2 * $this->cMargin;
        $lignes = [];
        foreach (explode("\n", str_replace("\r", '', $txt)) as $paragraphe) {
            $ligne = '';
            foreach (preg_split('/ +/', $paragraphe) ?: [''] as $mot) {
                $essai = $ligne === '' ? $mot : $ligne . ' ' . $mot;
                if ($ligne !== '' && $this->GetStringWidth($essai) > $max) {
                    $lignes[] = $ligne;
                    $ligne = $mot;
                } else {
                    $ligne = $essai;
                }
            }
            $lignes[] = $ligne;
        }
        return $lignes;
    }

    /** Pied de page : fonction appelée avec ce PDF à la fin de chaque page ({nb} = nombre de pages). */
    public function SetFooter(?callable $footer): void
    {
        $this->footer = $footer;
    }

    /** Marge basse utilisée par le saut de page automatique. */
    public function GetBottomLimit(): float
    {
        return self::H - $this->bMargin;
    }

    private function closePage(): void
    {
        while ($this->transformDepth > 0) {
            $this->StopTransform();
        }
        if ($this->footer !== null && !$this->inFooter) {
            $this->inFooter = true;
            $auto = $this->autoPageBreak;
            $this->autoPageBreak = false;
            ($this->footer)($this);
            $this->autoPageBreak = $auto;
            $this->inFooter = false;
        }
    }

    private static function escape(string $s): string
    {
        return str_replace(['\\', '(', ')', "\r"], ['\\\\', '\\(', '\\)', ''], $s);
    }

    public function Cell(float $w, float $h = 0, string $txt = '', int|string $border = 0, int $ln = 0, string $align = '', bool $fill = false, string $link = ''): void
    {
        $k = self::K;
        if ($this->autoPageBreak && $this->y + $h > self::H - $this->bMargin && $this->page > 0) {
            $x = $this->x;
            $this->AddPage();
            $this->x = $x;
        }
        if ($w == 0) {
            $w = self::W - $this->rMargin - $this->x;
        }
        $s = '';
        if ($fill || $border === 1 || $border === '1') {
            $op = $fill ? (($border === 1 || $border === '1') ? 'B' : 'f') : 'S';
            $s .= sprintf('%.2F %.2F %.2F %.2F re %s ', $this->x * $k, (self::H - $this->y) * $k, $w * $k, -$h * $k, $op);
        }
        if (is_string($border) && $border !== '1' && $border !== '0') {
            $x = $this->x;
            $y = $this->y;
            if (str_contains($border, 'L')) { $s .= sprintf('%.2F %.2F m %.2F %.2F l S ', $x * $k, (self::H - $y) * $k, $x * $k, (self::H - ($y + $h)) * $k); }
            if (str_contains($border, 'T')) { $s .= sprintf('%.2F %.2F m %.2F %.2F l S ', $x * $k, (self::H - $y) * $k, ($x + $w) * $k, (self::H - $y) * $k); }
            if (str_contains($border, 'R')) { $s .= sprintf('%.2F %.2F m %.2F %.2F l S ', ($x + $w) * $k, (self::H - $y) * $k, ($x + $w) * $k, (self::H - ($y + $h)) * $k); }
            if (str_contains($border, 'B')) { $s .= sprintf('%.2F %.2F m %.2F %.2F l S ', $x * $k, (self::H - ($y + $h)) * $k, ($x + $w) * $k, (self::H - ($y + $h)) * $k); }
        }
        if ($txt !== '') {
            $tw = $this->GetStringWidth($txt);
            $dx = match (strtoupper($align)) { 'R' => $w - $this->cMargin - $tw, 'C' => ($w - $tw) / 2, default => $this->cMargin };
            $fontSize = $this->fontSizePt / $k;
            $s .= sprintf('q %s BT %.2F %.2F Td (%s) Tj ET Q', $this->textColor, ($this->x + $dx) * $k,
                (self::H - ($this->y + 0.5 * $h + 0.3 * $fontSize)) * $k, self::escape($txt));
        }
        if ($s !== '') {
            $this->out($s);
        }
        $this->lasth = $h;
        if ($ln > 0) {
            $this->y += $h;
            if ($ln === 1) {
                $this->x = $this->lMargin;
            }
        } else {
            $this->x += $w;
        }
    }

    /** Texte sur plusieurs lignes avec retour automatique (coupure aux espaces). */
    public function MultiCell(float $w, float $h, string $txt, int|string $border = 0, string $align = 'L', bool $fill = false): void
    {
        if ($w == 0) {
            $w = self::W - $this->rMargin - $this->x;
        }
        $max = $w - 2 * $this->cMargin;
        $x = $this->x;
        foreach (explode("\n", str_replace("\r", '', $txt)) as $paragraphe) {
            $ligne = '';
            foreach (preg_split('/ +/', $paragraphe) ?: [''] as $mot) {
                $essai = $ligne === '' ? $mot : $ligne . ' ' . $mot;
                if ($ligne !== '' && $this->GetStringWidth($essai) > $max) {
                    $this->x = $x;
                    $this->Cell($w, $h, $ligne, $border, 2, $align, $fill);
                    $ligne = $mot;
                } else {
                    $ligne = $essai;
                }
            }
            $this->x = $x;
            $this->Cell($w, $h, $ligne, $border, 2, $align, $fill);
        }
        $this->x = $this->lMargin;
    }

    private function out(string $s): void
    {
        $this->pages[$this->page] .= $s . "\n";
    }

    /** Construit le fichier PDF. $dest : 'S' = renvoie la chaîne, 'I' = affiche, 'D' = téléchargement. */
    public function Output(string $dest = 'I', string $name = 'document.pdf'): string
    {
        if ($this->page === 0) {
            $this->AddPage();
        }
        $this->closePage();
        $n = count($this->pages);
        $nbOctets = (string) $n;
        $objets = [];
        $kids = [];
        for ($i = 0; $i < $n; $i++) {
            $kids[] = (6 + 2 * $i) . ' 0 R';
        }
        $objets[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objets[2] = sprintf('<< /Type /Pages /Kids [%s] /Count %d /MediaBox [0 0 %.2F %.2F] >>', implode(' ', $kids), $n, self::W * self::K, self::H * self::K);
        $objets[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objets[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
        $objets[5] = sprintf('<< /Producer (AgriNoVa MiniPDF) /Title (%s) /Author (%s) /CreationDate (D:%s) >>',
            self::escape($this->title), self::escape($this->author), date('YmdHis'));
        $fontsSup = 6 + 2 * $n;                 // Helvetica-Oblique et Helvetica-BoldOblique après les pages
        $objets[$fontsSup] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Oblique /Encoding /WinAnsiEncoding >>';
        $objets[$fontsSup + 1] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-BoldOblique /Encoding /WinAnsiEncoding >>';
        $gs = '';
        foreach ($this->alphas as $nom => $a) {
            $gs .= sprintf('/%s << /Type /ExtGState /ca %.2F /CA %.2F >> ', $nom, $a, $a);
        }
        $ressources = '<< /Font << /F1 3 0 R /F2 4 0 R /F3 ' . $fontsSup . ' 0 R /F4 ' . ($fontsSup + 1) . ' 0 R >>'
            . ($gs !== '' ? ' /ExtGState << ' . $gs . '>>' : '') . ' >>';
        $i = 0;
        foreach ($this->pages as $contenu) {
            $contenu = str_replace('{nb}', $nbOctets, $contenu);
            $num = 6 + 2 * $i;
            $flux = function_exists('gzcompress') ? gzcompress($contenu) : $contenu;
            $filtre = function_exists('gzcompress') ? ' /Filter /FlateDecode' : '';
            $objets[$num] = '<< /Type /Page /Parent 2 0 R /Resources ' . $ressources . ' /Contents ' . ($num + 1) . ' 0 R >>';
            $objets[$num + 1] = '<< /Length ' . strlen($flux) . $filtre . " >>\nstream\n" . $flux . "\nendstream";
            $i++;
        }
        ksort($objets);
        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [];
        foreach ($objets as $num => $obj) {
            $offsets[$num] = strlen($pdf);
            $pdf .= $num . " 0 obj\n" . $obj . "\nendobj\n";
        }
        $xref = strlen($pdf);
        $total = count($objets) + 1;
        $pdf .= "xref\n0 " . $total . "\n0000000000 65535 f \n";
        for ($j = 1; $j < $total; $j++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$j]);
        }
        $pdf .= "trailer\n<< /Size " . $total . " /Root 1 0 R /Info 5 0 R >>\nstartxref\n" . $xref . "\n%%EOF\n";

        if ($dest === 'S') {
            return $pdf;
        }
        header('Content-Type: application/pdf');
        header('Content-Disposition: ' . ($dest === 'D' ? 'attachment' : 'inline') . '; filename="' . basename($name) . '"');
        header('Content-Length: ' . strlen($pdf));
        echo $pdf;
        return '';
    }
}
