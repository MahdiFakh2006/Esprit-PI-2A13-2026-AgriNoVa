<?php
/**
 * controllers/PDFService.php  —  [AgriNoVa+] MODULE 2 : génération des factures PDF
 *
 * Bibliothèque utilisée : lib/MiniPDF/MiniPDF.php, fourni avec le projet (aucune installation), avec la charte
 * commune des PDF (controllers/PdfCharte.php : logo vectoriel, bandeau, pied de page « Page x / y », cachet).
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

    /** @return string contenu binaire du PDF (charte AgriNoVa : controllers/PdfCharte.php) */
    public static function facturePdf(FactureModel $f): string
    {
        require_once __DIR__ . '/PdfCharte.php';
        $t = [PdfCharte::class, 't'];
        $pdf = PdfCharte::nouveauPdf();
        $pdf->SetTitle($t('Facture ' . $f->getNumero()));
        $pdf->SetAuthor($t(self::EMETTEUR['nom']));
        $pdf->SetMargins(15, 26, 15);
        $pdf->SetAutoPageBreak(true, 22);
        PdfCharte::piedDePage($pdf, self::EMETTEUR['nom'] . ' · ' . self::EMETTEUR['adresse'] . ' · ' . self::EMETTEUR['mf']);
        $pdf->AddPage();
        $dateFacture = date('d/m/Y', strtotime($f->getDateFacture()) ?: time());

        // ---------- Bandeau ----------
        PdfCharte::bandeau($pdf, 'Facture', 'N° ' . $f->getNumero(), 'Marketplace · ' . PdfCharte::dateLongue($f->getDateFacture()));

        // ---------- Émetteur / client ----------
        $y = 48;
        $pdf->SetFillColor(...PdfCharte::PAPIER);
        $pdf->SetDrawColor(...PdfCharte::LIGNE);
        $pdf->SetLineWidth(0.3);
        $pdf->RoundedRect(15, $y, 86, 38, 4, 'FD');
        $pdf->SetFillColor(...PdfCharte::CREME);
        $pdf->RoundedRect(109, $y, 86, 38, 4, 'F');

        $pdf->SetFont('Helvetica', 'B', 7.5);
        $pdf->SetTextColor(...PdfCharte::GRIS);
        $pdf->SetXY(20, $y + 5);
        $pdf->Cell(76, 4, $t('É M E T T E U R'), 0, 2);
        $pdf->SetFont('Helvetica', 'B', 11);
        $pdf->SetTextColor(...PdfCharte::ENCRE);
        $pdf->Cell(76, 7, $t(self::EMETTEUR['nom']), 0, 2);
        $pdf->SetFont('Helvetica', '', 8.5);
        $pdf->SetTextColor(...PdfCharte::TEXTE2);
        foreach (['adresse', 'contact', 'mf'] as $cle) {
            $pdf->Cell(76, 4.8, $t(self::EMETTEUR[$cle]), 0, 2);
        }

        $pdf->SetFont('Helvetica', 'B', 7.5);
        $pdf->SetTextColor(...PdfCharte::VERT);
        $pdf->SetXY(114, $y + 5);
        $pdf->Cell(76, 4, $t('F A C T U R É   À'), 0, 2);
        $pdf->SetFont('Helvetica', 'B', 11);
        $pdf->SetTextColor(...PdfCharte::ENCRE);
        $pdf->Cell(76, 7, $t($f->getClientNom()), 0, 2);
        $pdf->SetFont('Helvetica', '', 8.5);
        $pdf->SetTextColor(...PdfCharte::TEXTE2);
        $pdf->Cell(76, 4.8, $t($f->getClientEmail()), 0, 2);
        if ($f->getClientTelephone() !== '') {
            $pdf->Cell(76, 4.8, $t('Tél. : ' . $f->getClientTelephone()), 0, 2);
        }
        if ($f->getAdresseFacturation() !== '') {
            $adr = $pdf->WrapText(76, $t($f->getAdresseFacturation()));
            foreach (array_slice($adr, 0, 2) as $ligne) {
                $pdf->SetX(114);
                $pdf->Cell(76, 4.8, $ligne, 0, 2);
            }
        }

        // ---------- Informations ----------
        $y = 94;
        [$statutFond, $statutEncre] = match ($f->getStatut()) {
            'payee'   => [PdfCharte::MENTHE_PALE, PdfCharte::VERT],
            'annulee' => [[252, 228, 225], PdfCharte::ROUGE],
            default   => [[253, 239, 214], PdfCharte::AMBRE],
        };
        $infos = [
            ['Date de facture', $dateFacture],
            ['Commande', $f->getIdCommande() !== null ? 'n° ' . $f->getIdCommande() : '(supprimée)'],
            ['Paiement', $f->getModePaiement() === 'carte' ? 'Carte bancaire' : 'Espèces à la livraison'],
            ['Statut', null],
        ];
        foreach ($infos as $k => [$label, $valeur]) {
            $x = 15 + $k * 45.75;
            $pdf->SetFillColor(...PdfCharte::PAPIER);
            $pdf->SetDrawColor(...PdfCharte::LIGNE);
            $pdf->RoundedRect($x, $y, 43, 17, 3, 'FD');
            $pdf->SetFont('Helvetica', 'B', 6.8);
            $pdf->SetTextColor(...PdfCharte::GRIS);
            $pdf->SetXY($x + 3, $y + 2.5);
            $pdf->Cell(37, 4, $t(PdfCharte::maj($label)), 0, 0);
            if ($valeur === null) {
                PdfCharte::pastille($pdf, $x + 3.5, $y + 8.5, self::statutLabel($f->getStatut()), $statutFond, $statutEncre, 7.5);
            } else {
                $pdf->SetFont('Helvetica', 'B', 9.5);
                $pdf->SetTextColor(...PdfCharte::ENCRE);
                $pdf->SetXY($x + 3, $y + 8.5);
                $pdf->Cell(37, 5, $t($valeur), 0, 0);
            }
        }

        // ---------- Lignes ----------
        $y = 120;
        $cols = [['Désignation', 92, 'L'], ['Qté', 16, 'C'], ['Prix unit. TTC', 36, 'R'], ['Montant TTC', 36, 'R']];
        $pdf->SetFillColor(...PdfCharte::FORET);
        $pdf->RoundedRect(15, $y, 180, 10, 3, 'F');
        $pdf->SetTextColor(255, 255, 255);
        $pdf->SetFont('Helvetica', 'B', 8.5);
        $pdf->SetXY(15, $y);
        foreach ($cols as [$label, $w, $align]) {
            $pdf->Cell($w, 10, '  ' . $t($label) . ($align === 'R' ? '  ' : ''), 0, 0, $align);
        }
        $pdf->SetXY(15, $y + 11);
        $pdf->SetFont('Helvetica', '', 9);
        $alt = false;
        foreach ($f->getLignes() as $l) {
            $designation = $t((string) $l['designation']);
            $pdf->SetFont('Helvetica', 'B', 9);
            while ($pdf->GetStringWidth($designation) > 84 && strlen($designation) > 4) {
                $designation = substr($designation, 0, -4) . '...';
            }
            $pdf->SetFillColor(...($alt ? [250, 248, 243] : PdfCharte::PAPIER));
            $pdf->SetDrawColor(...PdfCharte::LIGNE);
            $pdf->SetTextColor(...PdfCharte::ENCRE);
            $pdf->Cell(92, 9, '  ' . $designation, 'B', 0, 'L', true);
            $pdf->SetFont('Helvetica', '', 9);
            $pdf->Cell(16, 9, (string) (int) $l['quantite'], 'B', 0, 'C', true);
            $pdf->SetTextColor(...PdfCharte::TEXTE2);
            $pdf->Cell(36, 9, $t(self::montant((float) $l['prix_unitaire'])) . '  ', 'B', 0, 'R', true);
            $pdf->SetTextColor(...PdfCharte::ENCRE);
            $pdf->SetFont('Helvetica', 'B', 9);
            $pdf->Cell(36, 9, $t(self::montant((float) $l['montant'])) . '  ', 'B', 1, 'R', true);
            $alt = !$alt;
        }

        // ---------- Totaux + cachet ----------
        $y = $pdf->GetY() + 8;
        if ($y + 44 > $pdf->GetBottomLimit()) {
            $pdf->AddPage();
            $y = PdfCharte::enTeteSuite($pdf, 'Facture N° ' . $f->getNumero()) + 2;
        }
        $pdf->SetFillColor(...PdfCharte::FORET);
        $pdf->RoundedRect(115, $y, 80, 40, 5, 'F');
        $taux = rtrim(rtrim(number_format($f->getTauxTva(), 2, ',', ''), '0'), ',');
        $lignesTotaux = [['Total HT', self::montant($f->getMontantHt())], ['TVA ' . $taux . ' %', self::montant($f->getMontantTva())]];
        foreach ($lignesTotaux as $k => [$label, $valeur]) {
            $pdf->SetFont('Helvetica', '', 9);
            $pdf->SetTextColor(200, 220, 210);
            $pdf->SetXY(121, $y + 5 + $k * 7);
            $pdf->Cell(34, 6, $t($label), 0, 0);
            $pdf->SetTextColor(255, 255, 255);
            $pdf->SetFont('Helvetica', 'B', 9.5);
            $pdf->Cell(34, 6, $t($valeur), 0, 0, 'R');
        }
        $pdf->SetDrawColor(46, 80, 62);
        $pdf->Line(121, $y + 21, 189, $y + 21);
        $pdf->SetFont('Helvetica', 'B', 8);
        $pdf->SetTextColor(...PdfCharte::MENTHE);
        $pdf->SetXY(121, $y + 24);
        $pdf->Cell(68, 4, $t('TOTAL TTC'), 0, 0);
        $pdf->SetFont('Helvetica', 'B', 17);
        $pdf->SetTextColor(255, 255, 255);
        $pdf->SetXY(121, $y + 29);
        $pdf->Cell(68, 8, $t(self::montant($f->getMontantTtc())), 0, 0, 'R');

        [$c1, $c2, $couleur] = match ($f->getStatut()) {
            'payee'   => ['PAYÉE', $f->getDatePaiement() !== '' ? 'le ' . date('d/m/Y', strtotime($f->getDatePaiement()) ?: time()) : 'Paiement reçu', PdfCharte::VERT],
            'annulee' => ['ANNULÉE', $f->getDateAnnulation() !== '' ? 'le ' . date('d/m/Y', strtotime($f->getDateAnnulation()) ?: time()) : 'Facture annulée', PdfCharte::ROUGE],
            default   => ['À PAYER', $f->getModePaiement() === 'carte' ? 'Paiement par carte' : 'À la livraison', PdfCharte::AMBRE],
        };
        PdfCharte::cachet($pdf, 58, $y + 18, $c1, $c2, $couleur);

        $y += 48;
        if ($f->isAnnulee() && $f->getMotifAnnulation() !== '') {
            $pdf->SetFillColor(252, 236, 233);
            $motif = $pdf->WrapText(170, $t('Motif d’annulation : ' . $f->getMotifAnnulation()));
            $pdf->RoundedRect(15, $y, 180, 6 + 5 * count($motif), 3, 'F');
            $pdf->SetFont('Helvetica', '', 9);
            $pdf->SetTextColor(...PdfCharte::ROUGE);
            foreach ($motif as $k => $ligne) {
                $pdf->SetXY(19, $y + 3 + $k * 5);
                $pdf->Cell(172, 5, $ligne, 0, 0);
            }
            $y += 10 + 5 * count($motif);
        }

        // ---------- Mentions ----------
        $pdf->SetFont('Helvetica', 'I', 7.8);
        $pdf->SetTextColor(...PdfCharte::GRIS);
        $pdf->SetXY(15, max($y, 262));
        $pdf->MultiCell(180, 4, $t('Prix exprimés en dinars tunisiens, TVA incluse. Facture générée automatiquement par AgriNoVa le '
            . $dateFacture . ' à partir de la commande enregistrée ; elle ne peut plus être modifiée. Merci pour votre confiance.'), 0, 'C');

        return $pdf->Output('S', $f->getNumero() . '.pdf');
    }
}
