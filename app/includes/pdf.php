<?php

/**
 * Minimaler, dependency-freier PDF-Writer (Rev. 24).
 *
 * Creates single-page A4 documents with text (Helvetica/Helvetica-Bold),
 * lines and simple rectangles – deliberately without an external library
 * (project convention: no Composer/framework dependencies).
 * For the receipt layouts (booking confirmation, invoice) see includes/receipt.php.
 *
 * Encoding: texts are converted UTF-8 → Windows-1252 (umlauts etc.);
 * non-representable characters are dropped. Standard core fonts, no embedding.
 */

declare(strict_types=1);

class PdfWriter
{
    /** @var list<string> content prompts of the content stream */
    private array $befehle = [];

    /** Seitenformat A4 in PDF-Punkten (1 pt = 1/72 inch). */
    public const SEITE_BREITE = 595.28;
    public const SEITE_HOEHE  = 841.89;

    public float $randLinks  = 50.0;
    public float $randRechts = 545.0;
    public float $cursorY    = 790.0;   // Hilfts-Kursor „von oben“ in PDF-Punkten abzüglich Seitenhöhe? nein – siehe yObenNachPdf()

    /** Secure/escape a text string for the content stream. */
    private function escape(string $text): string
    {
        $cp = mb_convert_encoding($text, 'Windows-1252', 'UTF-8');
        $cp = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $cp);
        return $cp;
    }

    /** Place a text line (x,y in PDF points, y counted from the bottom!). */
    public function text(float $x, float $y, string $text, float $groesse = 10.0, bool $fett = false): void
    {
        if ($text === '') {
            return;
        }
        $font = $fett ? '/F2' : '/F1';
        $this->befehle[] = sprintf(
            'BT %s %.2F Tf %.2F %.2F Td (%s) Tj ET',
            $font,
            $groesse,
            $x,
            $y,
            $this->escape($text)
        );
    }

    /** Horizontale/vertikale Linie zeichnen. */
    public function linie(float $x1, float $y1, float $x2, float $y2, float $staerke = 0.5): void
    {
        $this->befehle[] = sprintf(
            '%.2F w %.2F J %.2F j %.2F %.2F m %.2F %.2F l S',
            $staerke,
            0,
            0,
            $x1,
            $y1,
            $x2,
            $y2
        );
    }

    /** Filled rectangle (e.g. header band). */
    public function rechteck(float $x, float $y, float $breite, float $hoehe, array $rgb = [0.1, 0.1, 0.1]): void
    {
        [$r, $g, $b] = $rgb;
        $this->befehle[] = sprintf('%.3F %.3F %.3F rg %.2F %.2F %.2F %.2F re f', $r, $g, $b, $x, $y, $breite, $hoehe);
        $this->befehle[] = '0 0 0 rg';   // Default zurücksetzen
    }

    /** Zeilenumbruch um X Punkte (Positionierung via yObenNachPdf()). */
    public function zeilumbruch(float $punkte = 14.0): void
    {
        $this->cursorY -= $punkte;
    }

    /** Y-Koordinate „von oben“ → PDF-Punkte (unten). */
    public static function yObenNachPdf(float $vonOben): float
    {
        return self::SEITE_HOEHE - $vonOben;
    }

    /** Finale PDF-Datei als Bytes-string assembled. */
    public function bauen(): string
    {
        $inhalt = implode("\n", $this->befehle);
        $objekte = [];
        $objekte[1] = "<< /Type /Catalog /Pages 2 0 R >>";
        $objekte[2] = "<< /Type /Pages /Kids [3 0 R] /Count 1 >>";
        $objekte[3] = sprintf(
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2F %.2F] '
            . '/Resources << /Font << /F1 5 0 R /F2 6 0 R >> >> /Contents 4 0 R >>',
            self::SEITE_BREITE,
            self::SEITE_HOEHE
        );
        $objekte[4] = sprintf("<< /Length %d >>\nstream\n%s\nendstream", strlen($inhalt), $inhalt);
        $objekte[5] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objekte[6] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';

        $pdf = "%PDF-1.4\n";
        $verschaeltnisse = [];
        foreach ($objekte as $nr => $inhaltObj) {
            $verschaeltnisse[$nr] = strlen($pdf);
            $pdf .= sprintf("%d 0 obj\n%s\nendobj\n", $nr, $inhaltObj);
        }
        $xrefStart = strlen($pdf);
        $pdf .= sprintf("xref\n0 %d\n0000000000 65535 f \n", count($objekte) + 1);
        foreach ($verschaeltnisse as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }
        $pdf .= sprintf(
            "trailer\n<< /Size %d /Root 1 0 R >>\nstartxref\n%d\n%%%%EOF\n",
            count($objekte) + 1,
            $xrefStart
        );
        return $pdf;
    }
}
