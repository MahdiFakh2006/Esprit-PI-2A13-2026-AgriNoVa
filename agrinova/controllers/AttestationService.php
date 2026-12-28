<?php
/**
 * controllers/AttestationService.php — MODULE 6 (Formations) : attestation de formation en PDF.
 *
 * Règle : l'attestation n'existe que pour une inscription dont la présence a été VALIDÉE par le formateur
 * (inscription.statut = 'present'), pour une formation non annulée. Rien n'est enregistré en base :
 * le PDF est reconstruit à chaque demande à partir de l'inscription (même contenu à chaque téléchargement).
 *
 * Bibliothèque : lib/MiniPDF avec la charte commune des PDF (controllers/PdfCharte.php), comme les factures.
 * Police standard Helvetica (Windows-1252) : les noms en arabe ne s'affichent pas dans le PDF (« ? »).
 */
require_once __DIR__ . '/../models/InscriptionModel.php';
require_once __DIR__ . '/../models/FormationModel.php';

class AttestationService
{
    /** Vrai si cette inscription donne droit à une attestation. */
    public static function estDisponible(InscriptionModel $i): bool
    {
        return $i->getStatut() === 'present' && $i->getStatutFormation() !== 'annulee';
    }

    /** Numéro lisible et stable de l'attestation (ex. AGN-F0007-I0042). */
    public static function numero(InscriptionModel $i): string
    {
        return sprintf('AGN-F%04d-I%04d', $i->getIdFormation(), $i->getId());
    }

    /** Construit le PDF (chaîne binaire). $formation apporte le formateur et le niveau. */
    public static function pdf(InscriptionModel $i, ?FormationModel $formation): string
    {
        require_once __DIR__ . '/PdfCharte.php';
        $t = [PdfCharte::class, 't'];
        $pdf = PdfCharte::nouveauPdf();
        $pdf->SetTitle($t('Attestation de formation - ' . $i->getTitreFormation()));
        $pdf->SetAuthor('AgriNoVa');
        $pdf->SetAutoPageBreak(false);
        $pdf->SetMargins(20, 20, 20);
        $pdf->AddPage();
        $formateur = $formation ? $formation->getNomFormateur() : 'Le formateur';
        $niveau = $formation ? (class_exists('FormationController') ? (FormationController::NIVEAUX[$formation->getNiveau()] ?? ucfirst($formation->getNiveau())) : ucfirst($formation->getNiveau())) : '—';

        // ---------- Fond, cadre et ornements ----------
        $pdf->SetFillColor(...PdfCharte::CREME);
        $pdf->Rect(0, 0, 210, 297, 'F');
        $pdf->SetAlpha(0.18);
        $pdf->SetFillColor(...PdfCharte::MENTHE);
        $pdf->Circle(0, 0, 46, 'F');
        $pdf->Circle(210, 297, 58, 'F');
        $pdf->SetAlpha(0.08);
        $pdf->SetFillColor(...PdfCharte::VERT);
        $pdf->Circle(210, 0, 34, 'F');
        $pdf->Circle(0, 297, 30, 'F');
        $pdf->SetAlpha(1);
        $pdf->SetDrawColor(...PdfCharte::FORET);
        $pdf->SetLineWidth(1.4);
        $pdf->RoundedRect(12, 12, 186, 273, 6);
        $pdf->SetDrawColor(...PdfCharte::VERT);
        $pdf->SetLineWidth(0.35);
        $pdf->RoundedRect(16, 16, 178, 265, 4.5);
        foreach ([[16, 16], [194, 16], [16, 281], [194, 281]] as [$cx, $cy]) {  // perles aux coins
            $pdf->SetFillColor(...PdfCharte::MENTHE);
            $pdf->Circle($cx, $cy, 2.2, 'F');
            $pdf->SetDrawColor(...PdfCharte::FORET);
            $pdf->SetLineWidth(0.5);
            $pdf->Circle($cx, $cy, 2.2);
        }

        // ---------- En-tête ----------
        PdfCharte::logo($pdf, 98, 28, 14);
        $pdf->SetFont('Helvetica', 'B', 13);
        $largeurMot = $pdf->GetStringWidth('AgriNoVa');
        PdfCharte::motSymbole($pdf, 105 - $largeurMot / 2, 45.5, 13, PdfCharte::FORET, PdfCharte::VERT);
        $pdf->SetFont('Helvetica', '', 8);
        $pdf->SetTextColor(...PdfCharte::GRIS);
        $pdf->SetXY(20, 51);
        $pdf->Cell(170, 5, $t('Formations agricoles · N° ' . self::numero($i)), 0, 0, 'C');

        // ---------- Titre ----------
        $pdf->SetFont('Helvetica', 'B', 10);
        $pdf->SetTextColor(...PdfCharte::VERT);
        $pdf->SetXY(20, 70);
        $pdf->Cell(170, 5, 'A T T E S T A T I O N', 0, 0, 'C');
        $pdf->SetFont('Helvetica', 'B', 30);
        $pdf->SetTextColor(...PdfCharte::ENCRE);
        $pdf->SetXY(20, 78);
        $pdf->Cell(170, 14, 'de formation', 0, 0, 'C');
        $pdf->SetDrawColor(...PdfCharte::MENTHE);
        $pdf->SetLineWidth(1.2);
        $pdf->Line(85, 98, 101, 98);
        $pdf->Line(109, 98, 125, 98);
        $pdf->SetFillColor(...PdfCharte::VERT);
        $pdf->Polygon([[105, 95.6], [107.4, 98], [105, 100.4], [102.6, 98]], 'F');

        // ---------- Bénéficiaire ----------
        $pdf->SetFont('Helvetica', '', 11);
        $pdf->SetTextColor(...PdfCharte::TEXTE2);
        $pdf->SetXY(20, 110);
        $pdf->Cell(170, 6, $t('Cette attestation est fièrement décernée à'), 0, 0, 'C');
        $nom = $t($i->getNomAgriculteur());
        $taille = 30;
        $pdf->SetFont('Helvetica', 'BI', $taille);
        while ($pdf->GetStringWidth($nom) > 150 && $taille > 16) {
            $pdf->SetFont('Helvetica', 'BI', --$taille);
        }
        $pdf->SetTextColor(...PdfCharte::FORET);
        $pdf->SetXY(20, 119);
        $pdf->Cell(170, 15, $nom, 0, 0, 'C');
        $pdf->SetDrawColor(...PdfCharte::VERT);
        $pdf->SetLineWidth(0.3);
        $pdf->Line(40, 138, 170, 138);

        // ---------- Formation ----------
        $pdf->SetFont('Helvetica', '', 10.5);
        $pdf->SetTextColor(...PdfCharte::TEXTE2);
        $pdf->SetXY(20, 146);
        $pdf->Cell(170, 6, $t('pour avoir suivi la formation, avec une présence validée par le formateur :'), 0, 0, 'C');
        $pdf->SetFont('Helvetica', 'B', 16);
        $titre = $pdf->WrapText(150, $t('« ' . $i->getTitreFormation() . ' »'));
        $pdf->SetFillColor(...PdfCharte::PAPIER);
        $pdf->SetDrawColor(...PdfCharte::LIGNE);
        $hTitre = 8 + 8 * count($titre);
        $pdf->RoundedRect(28, 156, 154, $hTitre, 5, 'FD');
        $pdf->SetTextColor(...PdfCharte::VERT);
        foreach ($titre as $k => $ligne) {
            $pdf->SetXY(28, 160 + $k * 8);
            $pdf->Cell(154, 8, $ligne, 0, 0, 'C');
        }

        // ---------- Détails ----------
        $y = 156 + $hTitre + 10;
        $details = [['Thème', $i->getThemeFormation()], ['Niveau', $niveau], ['Date', PdfCharte::dateLongue($i->getDateFormation())], ['Formateur', $formateur]];
        foreach ($details as $k => [$libelle, $valeur]) {
            $x = 24 + $k * 41;
            $pdf->SetFillColor(...PdfCharte::MENTHE_PALE);
            $pdf->RoundedRect($x, $y, 38, 21, 4, 'F');
            $pdf->SetFont('Helvetica', 'B', 6.8);
            $pdf->SetTextColor(...PdfCharte::VERT);
            $pdf->SetXY($x, $y + 3.5);
            $pdf->Cell(38, 4, $t(PdfCharte::maj($libelle)), 0, 0, 'C');
            $pdf->SetFont('Helvetica', 'B', 9.5);
            $pdf->SetTextColor(...PdfCharte::ENCRE);
            foreach (array_slice($pdf->WrapText(36, $t($valeur)), 0, 2) as $n => $ligne) {
                $pdf->SetXY($x + 1, $y + 9 + $n * 4.6);
                $pdf->Cell(36, 4.6, $ligne, 0, 0, 'C');
            }
        }

        // ---------- Sceau rond et signature ----------
        $ys = $y + 50;
        $pdf->SetFillColor(...PdfCharte::FORET);
        $pdf->Circle(62, $ys, 19, 'F');
        $pdf->SetDrawColor(...PdfCharte::MENTHE);
        $pdf->SetLineWidth(0.6);
        $pdf->Circle(62, $ys, 16.2);
        $pdf->SetLineWidth(0.25);
        $pdf->Circle(62, $ys, 14.6);
        for ($k = 0; $k < 5; $k++) {
            PdfCharte::etoile($pdf, 54 + $k * 4, $ys - 7.5, 1.4, true);
        }
        $pdf->SetFont('Helvetica', 'B', 10.5);
        $pdf->SetTextColor(255, 255, 255);
        $pdf->SetXY(43, $ys - 3.5);
        $pdf->Cell(38, 6, $t('VALIDÉE'), 0, 0, 'C');
        $pdf->SetFont('Helvetica', '', 6.3);
        $pdf->SetTextColor(...PdfCharte::MENTHE);
        $pdf->SetXY(43, $ys + 2.5);
        $pdf->Cell(38, 4, $t('Présence confirmée'), 0, 0, 'C');
        $pdf->SetXY(43, $ys + 6);
        $pdf->Cell(38, 4, date('Y', strtotime($i->getDateFormation()) ?: time()), 0, 0, 'C');

        $pdf->SetFont('Helvetica', 'I', 9);
        $pdf->SetTextColor(...PdfCharte::GRIS);
        $pdf->SetXY(110, $ys - 12);
        $pdf->Cell(66, 5, $t('Fait le ' . PdfCharte::dateLongue(date('Y-m-d'))), 0, 0, 'C');
        $pdf->SetDrawColor(...PdfCharte::ENCRE);
        $pdf->SetLineWidth(0.3);
        $pdf->Line(113, $ys + 4, 173, $ys + 4);
        $pdf->SetFont('Helvetica', 'B', 10.5);
        $pdf->SetTextColor(...PdfCharte::ENCRE);
        $pdf->SetXY(110, $ys + 6);
        $pdf->Cell(66, 5, $t($formateur), 0, 0, 'C');
        $pdf->SetFont('Helvetica', '', 8);
        $pdf->SetTextColor(...PdfCharte::GRIS);
        $pdf->SetXY(110, $ys + 11);
        $pdf->Cell(66, 4, $t('Formateur · plateforme AgriNoVa'), 0, 0, 'C');

        // ---------- Pied ----------
        $pdf->SetFont('Helvetica', '', 7.3);
        $pdf->SetTextColor(...PdfCharte::GRIS);
        $pdf->SetXY(20, 268);
        $pdf->Cell(170, 4, $t('Document généré par AgriNoVa à partir du registre de présence de la formation · N° ' . self::numero($i)), 0, 0, 'C');

        return $pdf->Output('S', self::numero($i) . '.pdf');
    }

    /** Envoie le PDF au navigateur (affiché si $inline, sinon téléchargé). */
    public static function envoyer(InscriptionModel $i, ?FormationModel $formation, bool $inline): void
    {
        $contenu = self::pdf($i, $formation);
        header_remove('Content-Security-Policy'); // la visionneuse PDF du navigateur n'en a pas besoin (comme les factures)
        header('Content-Type: application/pdf');
        header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . '; filename="Attestation-' . self::numero($i) . '.pdf"');
        header('Content-Length: ' . strlen($contenu));
        header('X-Content-Type-Options: nosniff');
        echo $contenu;
    }
}
