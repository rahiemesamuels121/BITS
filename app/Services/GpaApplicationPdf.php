<?php

namespace App\Services;

class GpaApplicationPdf
{
    /**
     * Render the applicant's record as a PDF using the built-in PDF fonts.
     *
     * @param  array<string, array{0: string, 1: array<string, string>}>  $sections
     */
    public function render(string $name, array $sections): string
    {
        $capacity = 47;
        $pages = [];
        $page = array_merge($this->lines('Applicant: '.$name), [['', false]]);
        foreach ($sections as $title => [$subtitle, $fields]) {
            $section = array_merge($this->lines($title, bold: true), $this->lines($subtitle));
            foreach ($fields as $label => $value) {
                array_push($section, ...$this->lines($label.': '.(blank($value) ? 'Not provided' : $value)));
            }
            $section[] = ['', false];
            foreach (array_chunk($section, $capacity) as $chunk) {
                if (count($page) + count($chunk) > $capacity) {
                    $pages[] = $page;
                    $page = [];
                }
                array_push($page, ...$chunk);
            }
        }
        $pages[] = $page;

        $objects = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            2 => '',
            3 => '<< /Type /Font /Subtype /Type1 /BaseFont /Courier /Encoding /WinAnsiEncoding >>',
            4 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>',
        ];
        $pageRefs = [];
        foreach ($pages as $index => $page) {
            $pageId = count($objects) + 1;
            $contentId = $pageId + 1;
            $pageRefs[] = $pageId.' 0 R';
            $content = "0.10 0.18 0.23 rg\nBT /F2 18 Tf 49 747 Td (GPA Caribbean) Tj 0 -23 Td /F2 13 Tf (Work & Travel Application Record) Tj ET\n";
            $content .= "BT /F1 9 Tf 49 706 Td (Summer 2027) Tj ET\n";
            $content .= "0 0.66 0.81 rg 49 695 514 2 re f\n0.10 0.18 0.23 rg\nBT 13 TL 49 675 Td\n";
            foreach ($page as [$line, $bold]) {
                $font = $bold ? '/F2 10 Tf' : '/F1 9 Tf';
                $content .= $font.' ('.strtr($line, ['\\' => '\\\\', '(' => '\\(', ')' => '\\)']).") Tj T*\n";
            }
            $content .= "ET\n0.99 0.72 0.07 rg 49 61 514 1 re f\n0.10 0.18 0.23 rg\n";
            $content .= "BT /F1 9 Tf 49 45 Td (GPA Caribbean | Work & Travel - Page ".($index + 1)." of ".count($pages).") Tj ET\n";
            $objects[$pageId] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents $contentId 0 R >>";
            $objects[$contentId] = '<< /Length '.strlen($content)." >>\nstream\n".$content.'endstream';
        }
        $objects[2] = '<< /Type /Pages /Kids ['.implode(' ', $pageRefs).'] /Count '.count($pageRefs).' >>';

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [];
        foreach ($objects as $number => $object) {
            $offsets[] = sprintf("%010d 00000 n \n", strlen($pdf));
            $pdf .= "$number 0 obj\n$object\nendobj\n";
        }
        $start = strlen($pdf);
        $size = count($objects) + 1;

        return $pdf."xref\n0 $size\n0000000000 65535 f \n".implode('', $offsets)."trailer\n<< /Size $size /Root 1 0 R >>\nstartxref\n$start\n%%EOF\n";
    }

    /** @return list<array{string, bool}> */
    private function lines(string $text, bool $bold = false): array
    {
        $text = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', trim($text)) ?? '';
        $encoded = mb_convert_encoding($text, 'Windows-1252', 'UTF-8');

        return array_map(fn (string $line): array => [$line, $bold], explode("\n", wordwrap($encoded, 88, "\n", true)));
    }
}
