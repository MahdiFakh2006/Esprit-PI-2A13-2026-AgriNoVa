<?php
/**
 * lib/SimplePdf.php
 * Mini-générateur de PDF en PHP pur (aucune bibliothèque externe, aucune installation).
 * Texte uniquement, police Helvetica (jeu de caractères Windows-1252 : accents français OK),
 * retour à la ligne automatique, changement de page automatique, pied de page « Page x / y ».
 * Les caractères hors Windows-1252 (ex : l'arabe) sont remplacés par « ? » : la police standard
 * du PDF ne les contient pas.
 */
class SimplePdf
{
    private const W = 595.28;   // largeur A4 en points
    private const H = 841.89;   // hauteur A4 en points
    private const MARGIN = 50.0;

    /** Largeurs Helvetica (1/1000 d'em) pour les codes ASCII 32 à 126. */
    private const WIDTHS = [
        278, 278, 355, 556, 556, 889, 667, 191, 333, 333, 389, 584, 278, 333, 278, 278,
        556, 556, 556, 556, 556, 556, 556, 556, 556, 556, 278, 278, 584, 584, 584, 556,
        1015, 667, 667, 722, 722, 667, 611, 778, 722, 278, 500, 667, 556, 833, 722, 778,
        667, 778, 722, 667, 611, 722, 667, 944, 667, 667, 611, 278, 278, 278, 469, 556,
        333, 556, 556, 500, 556, 556, 278, 556, 556, 222, 222, 500, 222, 833, 556, 556,
        556, 556, 333, 500, 278, 556, 500, 722, 500, 500, 500, 334, 260, 334, 584,
    ];

    /** @var string[] contenu (opérateurs PDF) de chaque page */
    private array $pages = [];
    private string $content = '';
    private float $y;

    public function __construct()
    {
        $this->newPage();
    }

    private function newPage(): void
    {
        if ($this->content !== '' || $this->pages !== []) {
            $this->pages[] = $this->content;
        }
        $this->content = '';
        $this->y = self::H - self::MARGIN;
    }

    // ---------- Encodage et mesures ----------

    /** UTF-8 → Windows-1252 (les caractères impossibles deviennent « ? »). */
    private static function encode(string $text): string
    {
        $text = str_replace(["\r\n", "\r", "\t"], ["\n", "\n", '    '], $text);
        if (function_exists('mb_convert_encoding')) {
            return (string) mb_convert_encoding($text, 'Windows-1252', 'UTF-8');
        }
        if (function_exists('iconv')) {
            return (string) iconv('UTF-8', 'CP1252//TRANSLIT//IGNORE', $text);
        }
        return utf8_decode($text);
    }

    private static function escape(string $text): string
    {
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
    }

    private static function widthOf(string $text, float $size, bool $bold): float
    {
        $total = 0;
        $len = strlen($text);
        for ($i = 0; $i < $len; $i++) {
            $code = ord($text[$i]);
            $total += ($code >= 32 && $code <= 126) ? self::WIDTHS[$code - 32] : 556;
        }
        return $total / 1000 * $size * ($bold ? 1.08 : 1.0);
    }

    /** Découpe un texte en lignes qui tiennent dans la largeur disponible. */
    private static function wrap(string $text, float $size, bool $bold, float $maxWidth): array
    {
        $lines = [];
        foreach (explode("\n", $text) as $paragraph) {
            $current = '';
            foreach (preg_split('/ +/', $paragraph) ?: [] as $word) {
                // mot plus long qu'une ligne entière : on le coupe
                while ($word !== '' && self::widthOf($word, $size, $bold) > $maxWidth) {
                    $cut = strlen($word);
                    while ($cut > 1 && self::widthOf(substr($word, 0, $cut), $size, $bold) > $maxWidth) {
                        $cut--;
                    }
                    if ($current !== '') {
                        $lines[] = $current;
                        $current = '';
                    }
                    $lines[] = substr($word, 0, $cut);
                    $word = substr($word, $cut);
                }
                $candidate = $current === '' ? $word : $current . ' ' . $word;
                if ($current !== '' && self::widthOf($candidate, $size, $bold) > $maxWidth) {
                    $lines[] = $current;
                    $current = $word;
                } else {
                    $current = $candidate;
                }
            }
            $lines[] = $current;
        }
        return $lines;
    }

    // ---------- Dessin ----------

    /** Écrit un texte (avec retours à la ligne et sauts de page automatiques). */
    public function text(string $text, float $size = 11.0, bool $bold = false, array $rgb = [0, 0, 0], float $indent = 0.0): void
    {
        $lineHeight = $size * 1.4;
        $maxWidth = self::W - 2 * self::MARGIN - $indent;
        foreach (self::wrap(self::encode($text), $size, $bold, $maxWidth) as $line) {
            if ($this->y - $lineHeight < self::MARGIN + 20) {
                $this->newPage();
            }
            $this->y -= $lineHeight;
            if ($line !== '') {
                $this->content .= sprintf(
                    "BT %.3F %.3F %.3F rg /%s %.2F Tf %.2F %.2F Td (%s) Tj ET\n",
                    $rgb[0], $rgb[1], $rgb[2], $bold ? 'F2' : 'F1', $size,
                    self::MARGIN + $indent, $this->y, self::escape($line)
                );
            }
        }
    }

    public function space(float $height = 8.0): void
    {
        $this->y -= $height;
    }

    /** Trait horizontal sur toute la largeur utile. */
    public function rule(): void
    {
        $this->y -= 4;
        $this->content .= sprintf("0.8 0.8 0.8 RG 0.6 w %.2F %.2F m %.2F %.2F l S\n", self::MARGIN, $this->y, self::W - self::MARGIN, $this->y);
        $this->y -= 8;
    }

    // ---------- Assemblage du fichier ----------

    /** Renvoie le contenu binaire du PDF. */
    public function output(): string
    {
        $pages = $this->pages;
        $pages[] = $this->content;
        $count = count($pages);

        // Pied de page : numéro de page
        foreach ($pages as $i => $content) {
            $label = self::escape(self::encode('Page ' . ($i + 1) . ' / ' . $count));
            $pages[$i] = $content . sprintf("BT 0.5 0.5 0.5 rg /F1 8 Tf %.2F 30 Td (%s) Tj ET\n", self::W - self::MARGIN - 40, $label);
        }

        $objects = [];
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $kids = [];
        for ($i = 0; $i < $count; $i++) {
            $kids[] = (6 + 2 * $i) . ' 0 R';
        }
        $objects[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . $count . ' >>';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
        $objects[5] = '<< /Producer (AgriNoVa) >>';
        foreach ($pages as $i => $content) {
            $contentId = 7 + 2 * $i;
            $pageId = 6 + 2 * $i;
            $objects[$pageId] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ' . self::W . ' ' . self::H . '] '
                . '/Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents ' . $contentId . ' 0 R >>';
            $objects[$contentId] = '<< /Length ' . strlen($content) . " >>\nstream\n" . $content . 'endstream';
        }

        ksort($objects);
        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= $id . " 0 obj\n" . $body . "\nendobj\n";
        }
        $xref = strlen($pdf);
        $max = max(array_keys($objects));
        $pdf .= "xref\n0 " . ($max + 1) . "\n0000000000 65535 f \n";
        for ($id = 1; $id <= $max; $id++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$id]);
        }
        $pdf .= "trailer\n<< /Size " . ($max + 1) . " /Root 1 0 R /Info 5 0 R >>\nstartxref\n" . $xref . "\n%%EOF";
        return $pdf;
    }
}
