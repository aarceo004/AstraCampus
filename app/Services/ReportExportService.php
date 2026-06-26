<?php

namespace App\Services;

use Symfony\Component\HttpFoundation\Response;

class ReportExportService
{
    public function excel(string $title, array $filters, array $headers, array $rows, ?array $summary = null, array $settings = []): Response
    {
        $html = view('exports.report-excel', [
            'title' => $title,
            'filters' => $filters,
            'headers' => $headers,
            'rows' => $rows,
            'summary' => $summary,
            'settings' => $settings,
            'generatedAt' => now()->format('M d, Y h:i A'),
        ])->render();

        return response($html, 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$this->filename($title, 'xls').'"',
            'Cache-Control' => 'max-age=0, no-cache, must-revalidate, proxy-revalidate',
        ]);
    }

    public function pdf(string $title, array $filters, array $headers, array $rows, ?array $summary = null, array $settings = []): Response
    {
        $pdf = $this->buildPdf($title, $filters, $headers, $rows, $summary, $settings);

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$this->filename($title, 'pdf').'"',
            'Cache-Control' => 'max-age=0, no-cache, must-revalidate, proxy-revalidate',
        ]);
    }

    private function buildPdf(string $title, array $filters, array $headers, array $rows, ?array $summary = null, array $settings = []): string
    {
        $pages = [];
        $page = [];
        $y = 560;

        $startPage = function () use (&$page, &$y, $title, $filters, $settings): void {
            $page = [];
            $y = 560;

            if (($settings['report_show_company_header'] ?? true) !== false) {
                $this->text($page, 36, $y, (string) ($settings['store_name'] ?? 'StoreWise'), 11, true);
                $y -= 13;
                if (! empty($settings['store_address'])) {
                    $this->text($page, 36, $y, (string) $settings['store_address'], 9);
                    $y -= 11;
                }

                $contactLine = trim(implode('    ', array_filter([
                    $settings['store_contact_no'] ?? '',
                    ! empty($settings['store_tin']) ? 'TIN: '.$settings['store_tin'] : '',
                ])));

                if ($contactLine !== '') {
                    $this->text($page, 36, $y, $contactLine, 9);
                    $y -= 14;
                }

                $y -= 4;
            }

            $this->text($page, 36, $y, $title, 16, true);
            $y -= 18;
            $this->text($page, 36, $y, 'Generated: '.now()->format('M d, Y h:i A'), 9);
            $y -= 12;
            $filterText = $this->filterText($filters);
            if ($filterText !== '') {
                $this->text($page, 36, $y, $filterText, 9);
                $y -= 14;
            }
            $y -= 6;
        };

        $finishPage = function () use (&$pages, &$page): void {
            $pages[] = implode("\n", $page);
        };

        $startPage();

        if ($summary !== null) {
            foreach ($summary as $label => $value) {
                $this->text($page, 36, $y, $label.': '.$value, 10, true);
                $y -= 13;
            }
            $y -= 6;
        }

        $columnWidths = $this->columnWidths($headers);
        $drawHeader = function () use (&$page, &$y, $headers, $columnWidths): void {
            $x = 36;
            $this->line($page, 36, $y + 7, 756, $y + 7);
            foreach ($headers as $index => $header) {
                $this->text($page, $x + 2, $y, $header, 8, true);
                $x += $columnWidths[$index];
            }
            $this->line($page, 36, $y - 5, 756, $y - 5);
            $y -= 18;
        };

        $drawHeader();

        foreach ($rows as $row) {
            if ($y < 46) {
                $finishPage();
                $startPage();
                $drawHeader();
            }

            $x = 36;
            foreach ($row as $index => $value) {
                $text = $this->truncate((string) $value, $this->columnChars($columnWidths[$index]));
                $this->text($page, $x + 2, $y, $text, 8);
                $x += $columnWidths[$index];
            }
            $this->line($page, 36, $y - 5, 756, $y - 5, '0.85');
            $y -= 16;
        }

        if (count($rows) === 0) {
            $this->text($page, 36, $y, 'No report rows found.', 9);
        }

        $finishPage();

        return $this->compilePdf($pages);
    }

    private function compilePdf(array $pageContents): string
    {
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>',
        ];
        $kids = [];
        $nextObject = 5;

        foreach ($pageContents as $content) {
            $kids[] = $nextObject.' 0 R';
            $streamObject = $nextObject + 1;
            $objects[] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 792 612] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents '.$streamObject.' 0 R >>';
            $objects[] = '<< /Length '.strlen($content)." >>\nstream\n".$content."\nendstream";
            $nextObject += 2;
        }

        $objects[1] = '<< /Type /Pages /Kids ['.implode(' ', $kids).'] /Count '.count($kids).' >>';

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $index => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($index + 1)." 0 obj\n".$object."\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objects) + 1)."\n";
        $pdf .= "0000000000 65535 f \n";
        for ($index = 1; $index <= count($objects); $index++) {
            $pdf .= str_pad((string) $offsets[$index], 10, '0', STR_PAD_LEFT)." 00000 n \n";
        }
        $pdf .= "trailer\n<< /Size ".(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n".$xrefOffset."\n%%EOF";

        return $pdf;
    }

    private function text(array &$page, float $x, float $y, string $text, int $size = 9, bool $bold = false): void
    {
        $font = $bold ? 'F2' : 'F1';
        $page[] = 'BT /'.$font.' '.$size.' Tf '.$x.' '.$y.' Td ('.$this->escapePdfText($text).') Tj ET';
    }

    private function line(array &$page, float $x1, float $y1, float $x2, float $y2, string $gray = '0.65'): void
    {
        $page[] = $gray.' G '.$x1.' '.$y1.' m '.$x2.' '.$y2.' l S 0 G';
    }

    private function columnWidths(array $headers): array
    {
        $columns = count($headers);
        $signature = implode('|', $headers);

        return match ($signature) {
            'Transaction No|Date|Cashier|Type|Value|Gross|Discount|Net|Status' => [128, 110, 88, 58, 58, 68, 72, 68, 70],
            'Transaction No|Sale Date|Void Date|Cashier|Voided By|Amount|Reason' => [128, 108, 108, 82, 82, 72, 140],
            default => match ($columns) {
                6 => [210, 85, 85, 85, 85, 90],
                7 => [190, 90, 75, 75, 100, 85, 95],
                default => array_fill(0, max($columns, 1), 720 / max($columns, 1)),
            },
        };
    }

    private function columnChars(float $width): int
    {
        return max(8, (int) floor($width / 4.6));
    }

    private function truncate(string $value, int $limit): string
    {
        $value = preg_replace('/\s+/', ' ', $value) ?? '';

        return strlen($value) > $limit ? substr($value, 0, max(0, $limit - 3)).'...' : $value;
    }

    private function filename(string $title, string $extension): string
    {
        $slug = strtolower(preg_replace('/[^A-Za-z0-9]+/', '-', $title) ?? 'report');
        $slug = trim($slug, '-');

        return $slug.'-'.now()->format('Ymd-His').'.'.$extension;
    }

    private function filterText(array $filters): string
    {
        return collect($filters)
            ->filter(fn ($value) => $value !== '' && $value !== null && $value !== false)
            ->map(fn ($value, $key) => str_replace('_', ' ', (string) $key).': '.($value === true ? 'Yes' : $value))
            ->implode(' | ');
    }

    private function escapePdfText(string $text): string
    {
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
    }
}
