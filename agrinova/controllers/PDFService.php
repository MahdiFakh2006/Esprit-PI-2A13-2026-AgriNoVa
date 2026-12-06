<?php
/**
 * controllers/PDFService.php  —  [AgriNoVa+] MODULE 2 : génération des factures PDF
 *
 * Bibliothèque utilisée :
 *   - FPDF (http://www.fpdf.org) si le fichier lib/fpdf/fpdf.php est présent ;
 *   - sinon lib/MiniPDF/MiniPDF.php, fourni avec le projet, qui expose la même API (aucune installation).
 * Le PDF est reconstruit à chaque demande à partir de la facture ENREGISTRÉE (montants figés en base) :
 * deux téléchargements de la même facture donnent donc exactement le même contenu.
 */
require_once __DIR__ . '/../models/FactureModel.php';

class PDFService
{
    /** Coordonnées de l'émetteur affichées sur la facture (à adapter). */
    public const EMETTEUR = [
        'nom'     => 'AgriNoVa Marketplace',
        'adresse' => 'Technopôle El Ghazala, 2083 Ariana, Tunisie',
        'contact' => 'contact@agrinova.tn · +216 70 000 000',
        'mf'      => 'MF : 0000000/A/M/000',
    ];

    private const VERT = [62, 122, 85];
    private const ENCRE = [35, 35, 35];
    private const GRIS = [107, 107, 107];

    /** Création de l'objet PDF : FPDF si disponible, sinon MiniPDF (même API). */
    private static function nouveauPdf(): object
    {
        if (is_file(__DIR__ . '/../lib/fpdf/fpdf.php')) {
            require_once __DIR__ . '/../lib/fpdf/fpdf.php';
            if (class_exists('FPDF')) {
                return new FPDF('P', 'mm', 'A4');
            }
        }
        require_once __DIR__ . '/../lib/MiniPDF/MiniPDF.php';
        return new MiniPDF('P', 'mm', 'A4');
    }

    /** UTF-8 → Windows-1252 (encodage des polices standard PDF). Les caractères absents deviennent « ? ». */
    private static function t(string $s): string
    {
        $s = strtr($s, ["\u{202F}" => ' ', "\u{00A0}" => ' ', '’' => "'", '•' => '-', '·' => '-']);
        if (function_exists('mb_convert_encoding')) {
            return (string) mb_convert_encoding($s, 'Windows-1252', 'UTF-8');
        }
        $r = function_exists('iconv') ? @iconv('UTF-8', 'Windows-1252//TRANSLIT', $s) : false;
        return $r === false ? (string) preg_replace('/[^\x20-\x7E]/', '?', $s) : $r;
    }

    private static function montant(float $v): string
    {
        return number_format($v, 2, ',', ' ') . ' DT';
    }

    public static function statutLabel(string $statut): string
    {
        return ['en_attente' => 'En attente de paiement', 'payee' => 'Payée', 'annulee' => 'Annulée'][$statut] ?? $statut;
    }

    /** @return string contenu binaire du PDF */
    public static function facturePdf(FactureModel $f): string
    {
        $pdf = self::nouveauPdf();
        $pdf->SetTitle(self::t('Facture ' . $f->getNumero()));
        $pdf->SetAuthor(self::t(self::EMETTEUR['nom']));
        $pdf->SetMargins(15, 15, 15);
        $pdf->SetAutoPageBreak(true, 20);
        $pdf->AddPage();

        // ---------- Bandeau ----------
        $pdf->SetFillColor(...self::VERT);
        $pdf->Rect(0, 0, 210, 32, 'F');
        $pdf->SetTextColor(255, 255, 255);
        $pdf->SetFont('Helvetica', 'B', 22);
        $pdf->SetXY(15, 8);
        $pdf->Cell(100, 10, 'AgriNoVa', 0, 2);
        $pdf->SetFont('Helvetica', '', 9);
        $pdf->Cell(100, 5, self::t('L’intelligence au service de la terre'), 0, 0);
        $pdf->SetFont('Helvetica', 'B', 18);
        $pdf->SetXY(110, 8);
        $pdf->Cell(85, 10, 'FACTURE', 0, 2, 'R');
        $pdf->SetFont('Helvetica', '', 11);
        $pdf->Cell(85, 6, self::t('N° ' . $f->getNumero()), 0, 0, 'R');

        // ---------- Émetteur / client ----------
        $pdf->SetTextColor(...self::ENCRE);
        $y = 42;
        $pdf->SetXY(15, $y);
        $pdf->SetFont('Helvetica', 'B', 9);
        $pdf->SetTextColor(...self::GRIS);
        $pdf->Cell(85, 5, self::t('ÉMETTEUR'), 0, 2);
        $pdf->SetTextColor(...self::ENCRE);
        $pdf->SetFont('Helvetica', 'B', 11);
        $pdf->Cell(85, 6, self::t(self::EMETTEUR['nom']), 0, 2);
        $pdf->SetFont('Helvetica', '', 9);
        foreach (['adresse', 'contact', 'mf'] as $cle) {
            $pdf->Cell(85, 5, self::t(self::EMETTEUR[$cle]), 0, 2);
        }

        $pdf->SetFillColor(239, 236, 231);
        $pdf->Rect(110, $y - 2, 85, 34, 'F');
        $pdf->SetXY(113, $y);
        $pdf->SetFont('Helvetica', 'B', 9);
        $pdf->SetTextColor(...self::GRIS);
        $pdf->Cell(80, 5, self::t('FACTURÉ À'), 0, 2);
        $pdf->SetTextColor(...self::ENCRE);
        $pdf->SetFont('Helvetica', 'B', 11);
        $pdf->Cell(80, 6, self::t($f->getClientNom()), 0, 2);
        $pdf->SetFont('Helvetica', '', 9);
        $pdf->Cell(80, 5, self::t($f->getClientEmail()), 0, 2);
        if ($f->getClientTelephone() !== '') {
            $pdf->Cell(80, 5, self::t('Tél. : ' . $f->getClientTelephone()), 0, 2);
        }
        if ($f->getAdresseFacturation() !== '') {
            $pdf->MultiCell(80, 5, self::t($f->getAdresseFacturation()));
        }

        // ---------- Informations de la facture ----------
        $pdf->SetXY(15, 82);
        $infos = [
            'Date de facture' => date('d/m/Y', strtotime($f->getDateFacture()) ?: time()),
            'Commande'        => $f->getIdCommande() !== null ? 'n° ' . $f->getIdCommande() : '(supprimée)',
            'Paiement'        => $f->getModePaiement() === 'carte' ? 'Carte bancaire' : 'Espèces à la livraison',
            'Statut'          => self::statutLabel($f->getStatut()),
        ];
        $pdf->SetDrawColor(218, 213, 204);
        foreach ($infos as $label => $valeur) {
            $pdf->SetFont('Helvetica', 'B', 8);
            $pdf->SetTextColor(...self::GRIS);
            $pdf->Cell(45, 5, self::t(strtoupper($label)), 0, 0);
        }
        $pdf->Ln(5);
        foreach ($infos as $valeur) {
            $pdf->SetFont('Helvetica', '', 10);
            $pdf->SetTextColor(...self::ENCRE);
            $pdf->Cell(45, 6, self::t($valeur), 'B', 0);
        }
        $pdf->Ln(12);

        // ---------- Lignes ----------
        $cols = [['Désignation', 92, 'L'], ['Qté', 16, 'C'], ['Prix unit. TTC', 36, 'R'], ['Montant TTC', 36, 'R']];
        $pdf->SetFillColor(...self::ENCRE);
        $pdf->SetTextColor(255, 255, 255);
        $pdf->SetFont('Helvetica', 'B', 9);
        foreach ($cols as [$label, $w, $align]) {
            $pdf->Cell($w, 8, self::t($label), 0, 0, $align, true);
        }
        $pdf->Ln();
        $pdf->SetTextColor(...self::ENCRE);
        $pdf->SetFont('Helvetica', '', 9);
        $pdf->SetFillColor(250, 248, 243);
        $alt = false;
        foreach ($f->getLignes() as $l) {
            $designation = self::t((string) $l['designation']);
            while ($pdf->GetStringWidth($designation) > 88 && strlen($designation) > 4) {
                $designation = substr($designation, 0, -4) . '...';
            }
            $pdf->Cell(92, 7, $designation, 'B', 0, 'L', $alt);
            $pdf->Cell(16, 7, (string) (int) $l['quantite'], 'B', 0, 'C', $alt);
            $pdf->Cell(36, 7, self::t(self::montant((float) $l['prix_unitaire'])), 'B', 0, 'R', $alt);
            $pdf->Cell(36, 7, self::t(self::montant((float) $l['montant'])), 'B', 1, 'R', $alt);
            $alt = !$alt;
        }

        // ---------- Totaux ----------
        $pdf->Ln(4);
        $totaux = [
            ['Total HT', self::montant($f->getMontantHt()), false],
            ['TVA ' . rtrim(rtrim(number_format($f->getTauxTva(), 2, ',', ''), '0'), ',') . ' %', self::montant($f->getMontantTva()), false],
            ['TOTAL TTC', self::montant($f->getMontantTtc()), true],
        ];
        foreach ($totaux as [$label, $valeur, $fort]) {
            $pdf->SetX(115);
            $pdf->SetFont('Helvetica', $fort ? 'B' : '', $fort ? 12 : 10);
            if ($fort) {
                $pdf->SetFillColor(207, 243, 232);
            }
            $pdf->Cell(44, $fort ? 10 : 7, self::t($label), 0, 0, 'L', $fort);
            $pdf->Cell(36, $fort ? 10 : 7, self::t($valeur), 0, 1, 'R', $fort);
        }

        // ---------- Cachet de statut ----------
        $pdf->Ln(6);
        [$texte, $couleur] = match ($f->getStatut()) {
            'payee'   => ['PAYÉE' . ($f->getDatePaiement() !== '' ? ' LE ' . date('d/m/Y', strtotime($f->getDatePaiement()) ?: time()) : ''), self::VERT],
            'annulee' => ['ANNULÉE', [192, 57, 43]],
            default   => ['EN ATTENTE DE PAIEMENT', [180, 120, 0]],
        };
        $pdf->SetDrawColor(...$couleur);
        $pdf->SetTextColor(...$couleur);
        $pdf->SetLineWidth(0.6);
        $pdf->SetFont('Helvetica', 'B', 12);
        $pdf->SetX(15);
        $pdf->Cell(90, 10, self::t($texte), 1, 1, 'C');
        $pdf->SetLineWidth(0.2);
        if ($f->isAnnulee() && $f->getMotifAnnulation() !== '') {
            $pdf->SetFont('Helvetica', '', 9);
            $pdf->MultiCell(180, 5, self::t('Motif d’annulation : ' . $f->getMotifAnnulation()));
        }

        // ---------- Pied de page ----------
        $pdf->SetAutoPageBreak(false);
        $pdf->SetTextColor(...self::GRIS);
        $pdf->SetFont('Helvetica', '', 8);
        $pdf->SetXY(15, 280);
        $pdf->MultiCell(180, 4, self::t('Prix exprimés en dinars tunisiens, TVA incluse. Facture générée automatiquement par AgriNoVa le '
            . date('d/m/Y', strtotime($f->getDateFacture()) ?: time()) . ' à partir de la commande enregistrée ; elle ne peut plus être modifiée.'), 0, 'C');

        return $pdf->Output('S', $f->getNumero() . '.pdf');
    }
}
