<?php

namespace App\Warehouse\Import;

/**
 * The import window's «Ներբեռնել նմուշ» (B-IMPORT-9, AS-017): per kind, the header row and two real-looking rows of
 * the seeded makes (Changan, Deepal, Nevo — never BYD, D-AS-28). The header is `PartsImporter::COLUMNS`, the rows are
 * written by column name and laid out in that order, so a sample never drifts from what the importer reads. Each row
 * lands on a seeded model, section and kind, so the sample uploaded back checks as new rows.
 */
final class Samples
{
    /** @var array<string, list<array<string, string>>> kind => rows by column (a missing column is empty) */
    public const ROWS = [
        'parts' => [
            ['model' => 'Changan Eado', 'section' => 'Brakes', 'kind' => 'front brake pads', 'name_en' => 'Front brake pad set',
                'name_hy' => 'Առջևի արգելակային կոճղակներ', 'oem_code' => 'S201F280101-0400', 'other_codes' => 'GDB3612 | FDB4931'],
            ['model' => 'Deepal S07', 'section' => 'Suspension and steering', 'kind' => 'front shock absorber', 'name_en' => 'Front shock absorber, left',
                'name_hy' => 'Առջևի ամորտիզատոր, ձախ', 'oem_code' => 'C385F232901-0100'],
        ],
        'materials' => [
            ['model' => 'Deepal L07', 'section' => 'Fluids and materials', 'kind' => 'reducer oil', 'name_en' => 'Reducer oil 75W-90, 1 L',
                'name_hy' => 'Ռեդուկտորի յուղ 75W-90, 1 լ', 'oem_code' => 'C385F270801-0010'],
            ['model' => 'Nevo Q07', 'section' => 'Fluids and materials', 'kind' => 'brake fluid', 'name_en' => 'Brake fluid DOT 4, 1 L',
                'name_hy' => 'Արգելակային հեղուկ DOT 4, 1 լ', 'oem_code' => 'C395F260101-0020'],
        ],
        'accessories' => [
            ['model' => 'Nevo A07', 'section' => 'Accessories', 'kind' => 'floor mats', 'name_en' => 'Floor mats, set of 4',
                'name_hy' => 'Գորգեր, 4 հատ', 'oem_code' => 'C391F560101-0100'],
            ['model' => 'Changan Hunter', 'section' => 'Accessories', 'kind' => 'wiper blades', 'name_en' => 'Wiper blades, front pair',
                'name_hy' => 'Մաքրիչի խոզանակներ, առջևի զույգ', 'oem_code' => 'S311F520601-0300'],
        ],
    ];

    /** The sample's text: a UTF-8 byte-order mark (so Excel reads Armenian), the header, the rows; lines end in CRLF (RFC 4180). */
    public static function csv(string $kind): string
    {
        $out = fopen('php://temp', 'r+');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, PartsImporter::COLUMNS, eol: "\r\n", escape: '');
        foreach (self::ROWS[$kind] as $row) {
            fputcsv($out, array_map(fn ($column) => $row[$column] ?? '', PartsImporter::COLUMNS), eol: "\r\n", escape: '');
        }
        rewind($out);
        $text = (string) stream_get_contents($out);
        fclose($out);

        return $text;
    }
}
