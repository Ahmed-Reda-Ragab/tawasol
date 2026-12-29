<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use Illuminate\Http\UploadedFile;

/**
 * A one-page CV as a real PDF, written by hand so the demo needs no PDF library: a title, a
 * line under it and the text, in Helvetica. Latin text only, which is why the demo uploads
 * an English CV.
 */
final class DemoCv
{
    public function __construct(private readonly string $directory) {}

    /**
     * @param  list<string>  $lines  the CV text; an empty string leaves a blank line, and a line
     *                               starting with "# " is printed as a heading
     */
    public function upload(string $title, array $lines): UploadedFile
    {
        $text = "BT /F2 22 Tf 56 780 Td ({$this->escape($title)}) Tj ET\n0.2 0.4 0.6 RG 1.5 w 56 768 m 539 768 l S\n";
        $y = 740;

        foreach ($lines as $line) {
            if ($line !== '') {
                $heading = str_starts_with($line, '# ');
                $font = $heading ? '/F2 13' : '/F1 10.5';
                $value = $this->escape($heading ? substr($line, 2) : $line);
                $text .= "BT {$font} Tf 56 {$y} Td ({$value}) Tj ET\n";
            }

            $y -= str_starts_with($line, '# ') ? 20 : 15;
        }

        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R /F2 5 0 R >> >> /Contents 6 0 R >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>',
            '<< /Length '.strlen($text)." >>\nstream\n{$text}endstream",
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [];

        foreach ($objects as $index => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($index + 1)." 0 obj\n{$object}\nendobj\n";
        }

        $xref = strlen($pdf);
        $pdf .= 'xref'."\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";

        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }

        $pdf .= 'trailer << /Size '.(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF\n";

        $path = $this->directory.'/cv-'.bin2hex(random_bytes(4)).'.pdf';
        file_put_contents($path, $pdf);

        return new UploadedFile($path, 'cv.pdf', 'application/pdf', null, true);
    }

    private function escape(string $text): string
    {
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
    }
}
