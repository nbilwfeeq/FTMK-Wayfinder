<?php

declare(strict_types=1);

require_once __DIR__ . '/../../vendor/autoload.php';

use OpenSpout\Writer\XLSX\Writer;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Common\Entity\Style\Color;

use Dompdf\Dompdf;
use Dompdf\Options;

final class ReportExportService
{
    private const PRIMARY = 'FAB61A';
    private const DARK = '171717';

    // ==========================================
    // MAIN EXPORT HANDLER
    // ==========================================

    public static function download(
        string $format,
        string $filename,
        string $title,
        array $metadata,
        array $headers,
        array $rows
    ): void {

        $filename = preg_replace(
            '/[^a-zA-Z0-9_-]/',
            '-',
            $filename
        ) ?: 'ftmk-wayfinder-report';

        switch ($format) {

            case 'csv':

                self::csv(
                    $filename,
                    $headers,
                    $rows
                );

                break;

            case 'xlsx':

                self::excel(
                    $filename,
                    $title,
                    $metadata,
                    $headers,
                    $rows
                );

                break;

            case 'pdf':

                self::pdf(
                    $filename,
                    $title,
                    $metadata,
                    $headers,
                    $rows
                );

                break;

            default:

                http_response_code(400);

                exit('Invalid export format.');
        }

        exit;
    }

    // ==========================================
    // GENERATED DATE
    // ==========================================

    private static function generatedAt(): string
    {
        return (new DateTimeImmutable(
            'now',
            new DateTimeZone('Asia/Kuala_Lumpur')
        ))->format('d M Y, h:i A');
    }

    // ==========================================
    // HTML ESCAPE
    // ==========================================

    private static function escape(mixed $value): string
    {
        return htmlspecialchars(
            (string) $value,
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8'
        );
    }

    // ==========================================
    // SPREADSHEET FORMULA PROTECTION
    // ==========================================

    private static function safeCell(mixed $value): mixed
    {
        if (
            is_string($value) &&
            preg_match(
                '/^[\s]*[=+\-@]/u',
                $value
            )
        ) {
            return "'" . $value;
        }

        return $value;
    }

    // ==========================================
    // CSV EXPORT
    // ==========================================

    private static function csv(
        string $filename,
        array $headers,
        array $rows
    ): void {

        header(
            'Content-Type: text/csv; charset=UTF-8'
        );

        header(
            'Content-Disposition: attachment; filename="'
            . $filename
            . '.csv"'
        );

        header('Cache-Control: no-store');

        $output = fopen('php://output', 'w');

        fwrite($output, "\xEF\xBB\xBF");

        fputcsv(
            $output,
            array_map(
                [self::class, 'safeCell'],
                array_values($headers)
            ),
            ',',
            '"',
            ''
        );

        foreach ($rows as $row) {

            fputcsv(
                $output,
                array_map(
                    [self::class, 'safeCell'],
                    array_values($row)
                ),
                ',',
                '"',
                ''
            );
        }

        fclose($output);
    }

    // ==========================================
    // EXCEL EXPORT - OPEN SPOUT
    // ==========================================

    private static function excel(
        string $filename,
        string $title,
        array $metadata,
        array $headers,
        array $rows
    ): void {

        $writer = new Writer();

        // BRAND STYLE

        $brandStyle = (new Style())
            ->setFontBold()
            ->setFontSize(20)
            ->setFontColor(self::DARK)
            ->setBackgroundColor(self::PRIMARY);

        // TITLE STYLE

        $titleStyle = (new Style())
            ->setFontBold()
            ->setFontSize(15)
            ->setFontColor(self::DARK);

        // SUBTITLE STYLE

        $subtitleStyle = (new Style())
            ->setFontSize(10)
            ->setFontColor('737373');

        // METADATA STYLE

        $metadataStyle = (new Style())
            ->setFontSize(11)
            ->setFontColor(self::DARK)
            ->setBackgroundColor('F5F5F7');

        // TABLE HEADER STYLE

        $headerStyle = (new Style())
            ->setFontBold()
            ->setFontSize(11)
            ->setFontColor(Color::WHITE)
            ->setBackgroundColor(self::DARK);

        // EVEN ROW STYLE

        $evenStyle = (new Style())
            ->setFontSize(11)
            ->setFontColor(self::DARK)
            ->setBackgroundColor('F5F5F7');

        // ODD ROW STYLE

        $oddStyle = (new Style())
            ->setFontSize(11)
            ->setFontColor(self::DARK)
            ->setBackgroundColor(Color::WHITE);

        // START DOWNLOAD

        header('Cache-Control: no-store');

        $writer->openToBrowser(
            $filename . '.xlsx'
        );

        $sheet = $writer->getCurrentSheet();

        $sheet->setName('Analytics Report');

        // ======================================
        // REPORT BRAND
        // ======================================

        $columnCount = max(
            2,
            count($headers)
        );

        $brandCells = array_fill(
            0,
            $columnCount,
            ''
        );

        $brandCells[0] = self::safeCell(APP_NAME);

        $writer->addRow(
            Row::fromValues(
                $brandCells,
                $brandStyle
            )
        );

        // REPORT TITLE

        $writer->addRow(
            Row::fromValues(
                [self::safeCell($title)],
                $titleStyle
            )
        );

        $writer->addRow(
            Row::fromValues(
                [
                    'FTMK Campus Navigation and Facility Locator System'
                ],
                $subtitleStyle
            )
        );

        $writer->addRow(
            Row::fromValues(
                ['Universiti Teknikal Malaysia Melaka'],
                $subtitleStyle
            )
        );

        $writer->addRow(
            Row::fromValues([''])
        );

        // ======================================
        // REPORT METADATA
        // ======================================

        $metadata['Generated At'] =
            self::generatedAt();

        foreach ($metadata as $label => $value) {

            $writer->addRow(
                Row::fromValues(
                    [
                        self::safeCell($label),
                        self::safeCell($value)
                    ],
                    $metadataStyle
                )
            );
        }

        $writer->addRow(
            Row::fromValues([''])
        );

        // ======================================
        // TABLE HEADERS
        // ======================================

        $writer->addRow(
            Row::fromValues(
                array_map(
                    [self::class, 'safeCell'],
                    array_values($headers)
                ),
                $headerStyle
            )
        );

        // ======================================
        // TABLE DATA
        // ======================================

        foreach ($rows as $index => $row) {

            $style = $index % 2 === 0
                ? $evenStyle
                : $oddStyle;

            $values = array_map(
                [self::class, 'safeCell'],
                array_values($row)
            );

            $writer->addRow(
                Row::fromValues(
                    $values,
                    $style
                )
            );
        }

        if (!$rows) {

            $writer->addRow(
                Row::fromValues(
                    ['No records found.'],
                    $oddStyle
                )
            );
        }

        // ======================================
        // CLOSE WORKBOOK
        // ======================================

        $writer->close();
    }

    // ==========================================
    // PDF EXPORT - DOMPDF
    // ==========================================

    private static function pdf(
        string $filename,
        string $title,
        array $metadata,
        array $headers,
        array $rows
    ): void {

        $safeTitle = self::escape($title);
        $safeBrand = self::escape(APP_NAME);

        $generatedAt = self::escape(
            self::generatedAt()
        );

        $metadataHtml = '';

        foreach ($metadata as $label => $value) {

            $metadataHtml .=
                '<tr>'
                . '<td class="meta-label">'
                . self::escape($label)
                . '</td>'
                . '<td>'
                . self::escape($value)
                . '</td>'
                . '</tr>';
        }

        $headersHtml = '';

        foreach ($headers as $header) {

            $headersHtml .=
                '<th>'
                . self::escape($header)
                . '</th>';
        }

        $rowsHtml = '';

        foreach ($rows as $row) {

            $rowsHtml .= '<tr>';

            foreach ($row as $value) {

                $class = is_int($value)
                    || is_float($value)
                    ? ' class="numeric"'
                    : '';

                $rowsHtml .=
                    '<td' . $class . '>'
                    . self::escape($value)
                    . '</td>';
            }

            $rowsHtml .= '</tr>';
        }

        if (!$rows) {

            $rowsHtml =
                '<tr><td colspan="'
                . count($headers)
                . '">No records found.</td></tr>';
        }

        $html = <<<HTML
<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <style>

        @page {
            margin: 35px 35px 55px;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 10px;
            color: #171717;
        }

        .brand {
            background: #FAB61A;
            padding: 18px 22px;
        }

        .brand-name {
            font-size: 24px;
            font-weight: bold;
        }

        .brand-description {
            font-size: 10px;
            margin-top: 5px;
        }

        h1 {
            font-size: 21px;
            margin: 24px 0 6px;
        }

        .subtitle {
            color: #737373;
            font-size: 10px;
        }

        .metadata {
            margin-top: 20px;
            margin-bottom: 25px;
            width: 100%;
            border-collapse: collapse;
        }

        .metadata td {
            padding: 7px 10px;
            border-bottom: 1px solid #E5E5E7;
        }

        .meta-label {
            width: 28%;
            font-weight: bold;
            background: #F5F5F7;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .data-table th {
            background: #171717;
            color: #FFFFFF;
            padding: 10px 7px;
            text-align: left;
            font-size: 9px;
        }

        .data-table td {
            padding: 8px 7px;
            border-bottom: 1px solid #E5E5E7;
            font-size: 9px;
            word-wrap: break-word;
        }

        .data-table tbody tr:nth-child(even) {
            background: #F5F5F7;
        }

        .data-table thead {
            display: table-header-group;
        }

        .data-table tr {
            page-break-inside: avoid;
        }

        .numeric {
            text-align: right;
        }

        .footer {
            position: fixed;
            bottom: -30px;
            left: 0;
            right: 0;
            border-top: 1px solid #E5E5E7;
            padding-top: 10px;
            color: #737373;
            font-size: 9px;
        }

    </style>

</head>

<body>

    <div class="brand">

        <div class="brand-name">
            {$safeBrand}
        </div>

        <div class="brand-description">
            FTMK Campus Navigation and Facility Locator System
        </div>

    </div>

    <h1>{$safeTitle}</h1>

    <div class="subtitle">
        Faculty of Information and Communication Technology
        | Universiti Teknikal Malaysia Melaka
    </div>

    <table class="metadata">

        {$metadataHtml}

        <tr>
            <td class="meta-label">
                Generated At
            </td>

            <td>
                {$generatedAt}
            </td>
        </tr>

    </table>

    <table class="data-table">

        <thead>
            <tr>{$headersHtml}</tr>
        </thead>

        <tbody>
            {$rowsHtml}
        </tbody>

    </table>

    <div class="footer">
        {$safeBrand} Administration System |
        Universiti Teknikal Malaysia Melaka
    </div>

</body>

</html>
HTML;

        $options = new Options();

        $options->set(
            'isRemoteEnabled',
            false
        );

        $options->set(
            'isPhpEnabled',
            false
        );

        $options->set(
            'isJavascriptEnabled',
            false
        );

        $options->set(
            'defaultFont',
            'DejaVu Sans'
        );

        $dompdf = new Dompdf($options);

        $dompdf->loadHtml(
            $html,
            'UTF-8'
        );

        $dompdf->setPaper(
            'A4',
            count($headers) > 5
                ? 'landscape'
                : 'portrait'
        );

        $dompdf->render();

        // PAGE NUMBER

        $canvas = $dompdf->getCanvas();

        $font = $dompdf
            ->getFontMetrics()
            ->getFont(
                'DejaVu Sans',
                'normal'
            );

        $canvas->page_text(
            $canvas->get_width() - 110,
            $canvas->get_height() - 30,
            'Page {PAGE_NUM} of {PAGE_COUNT}',
            $font,
            8,
            [0.45, 0.45, 0.45]
        );

        header('Cache-Control: no-store');

        $dompdf->stream(
            $filename . '.pdf',
            ['Attachment' => true]
        );
    }
}