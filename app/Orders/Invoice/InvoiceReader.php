<?php

namespace App\Orders\Invoice;

use App\Orders\Refusal;
use App\Warehouse\Quantity;
use App\Warehouse\Text;
use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\Exception as ReaderException;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Throwable;

/**
 * Reads the shipment's document (D-AS-11 (6), the DPL's shape — program/analysis/orders/README.md § The invoice's standard):
 * an .xls / .xlsx whose sheet holds a header row with `SUPPLIED PARTS NO`, `DESCRIPTION`, `QTY`, `… UNIT PRICE (USD)`,
 * `… AMOUNT (USD)`, `ORDER NO` (and, when present, `CASE NO`, `PACKAGE NO`, `REMARK`) — the names compared ignoring case and
 * spaces, the currency taken from the price column's brackets. The sheet `PL` (the same boxes per case) is never read. A
 * row with neither a code nor an order number (the totals) is skipped. Every refusal lands on the field `file` (O7).
 */
final class InvoiceReader
{
    /** The header is looked for in the first rows only, and only so many columns are read (a styled sheet may reach XFD). */
    private const HEADER_ROWS = 20;

    private const MAX_COLUMNS = 80;

    public const MAX_ROWS = 5000;

    private const SKIP_SHEETS = ['PL'];

    /** @var array<string, string> the field => the header as the file writes it (named in a refusal) */
    private const NAMES = [
        'code' => 'SUPPLIED PARTS NO', 'description' => 'DESCRIPTION', 'quantity' => 'QTY', 'unit_price' => 'UNIT PRICE (USD)',
        'amount' => 'AMOUNT (USD)', 'order_no' => 'ORDER NO', 'case_no' => 'CASE NO', 'package_no' => 'PACKAGE NO', 'remark' => 'REMARK',
    ];

    private const REQUIRED = ['code', 'description', 'quantity', 'unit_price', 'amount', 'order_no'];

    /** Currencies without minor units; every other has two (USD cents — D-AS-10 (4)). */
    private const NO_MINOR = ['JPY', 'KRW', 'VND', 'CLP', 'ISK', 'UGX'];

    public function read(string $path): InvoiceFile
    {
        try {
            $reader = IOFactory::createReaderForFile($path, [IOFactory::READER_XLS, IOFactory::READER_XLSX]);
            $reader->setReadDataOnly(true);
            // the size first: a sheet longer than a shipment's list is refused before the whole book is loaded
            $rows = max(array_column($reader->listWorksheetInfo($path), 'totalRows') ?: [0]);
        } catch (ReaderException|Throwable) {
            throw Refusal::on('file', 'file_not_excel');
        }
        if ($rows > self::MAX_ROWS + self::HEADER_ROWS) {
            throw Refusal::on('file', 'file_too_long', ['max' => self::MAX_ROWS]);
        }
        try {
            $book = $reader->load($path);
        } catch (Throwable) {
            throw Refusal::on('file', 'file_not_excel');
        }

        $best = null;
        foreach ($book->getWorksheetIterator() as $sheet) {
            if (in_array(mb_strtoupper(trim($sheet->getTitle())), self::SKIP_SHEETS, true)) {
                continue;
            }
            $found = $this->header($sheet);
            if ($found !== null && ($best === null || count(array_intersect_key($found['columns'], array_flip(self::REQUIRED))) > count(array_intersect_key($best['columns'], array_flip(self::REQUIRED))))) {
                $best = $found + ['sheet' => $sheet];
            }
        }

        $missing = array_values(array_diff(self::REQUIRED, array_keys($best['columns'] ?? [])));
        if ($missing !== []) {
            throw Refusal::on('file', 'file_shape', ['columns' => implode(', ', array_map(fn ($f) => '«'.self::NAMES[$f].'»', $missing))]);
        }
        if ($best['currency']['unit_price'] !== $best['currency']['amount']) {
            throw Refusal::on('file', 'file_currency_mixed', ['price' => $best['currency']['unit_price'], 'amount' => $best['currency']['amount']]);
        }
        $currency = $best['currency']['unit_price'];

        $rows = $this->rows($best['sheet'], $best['row'], $best['columns'], $currency);
        if ($rows === []) {
            throw Refusal::on('file', 'file_empty');
        }

        return new InvoiceFile($currency, $rows);
    }

    /** «DPL 261119MS09131ED-AIR.xls» → «261119MS09131ED»: the first word with digits in it, cut at its first dash (O7's prefill). */
    public static function numberFromName(string $name): string
    {
        $base = Text::clean((string) preg_replace('/\.[A-Za-z0-9]{1,5}$/', '', basename($name)));
        foreach (preg_split('/[\s_]+/u', $base) ?: [] as $word) {
            if (preg_match('/\d{3,}/', $word)) {
                return mb_substr((string) preg_replace('/[-.].*$/u', '', $word), 0, 64);
            }
        }

        return mb_substr($base, 0, 64);
    }

    public static function minorDigits(string $currency): int
    {
        return in_array($currency, self::NO_MINOR, true) ? 0 : 2;
    }

    /**
     * The row of the sheet whose cells name the most required columns.
     *
     * @return array{row: int, columns: array<string, int>, currency: array{unit_price: ?string, amount: ?string}}|null
     */
    private function header(Worksheet $sheet): ?array
    {
        $lastColumn = min(Coordinate::columnIndexFromString($sheet->getHighestDataColumn()), self::MAX_COLUMNS);
        $lastRow = min($sheet->getHighestDataRow(), self::HEADER_ROWS);
        $best = null;
        for ($r = 1; $r <= $lastRow; $r++) {
            $columns = [];
            $currency = ['unit_price' => null, 'amount' => null];
            for ($c = 1; $c <= $lastColumn; $c++) {
                $value = $sheet->getCell([$c, $r])->getValue();
                if (! is_string($value)) {
                    continue;
                }
                $name = mb_strtoupper((string) preg_replace('/\s+/u', '', $value));
                $field = match (true) {
                    $name === 'SUPPLIEDPARTSNO' => 'code',
                    $name === 'DESCRIPTION' => 'description',
                    $name === 'QTY' => 'quantity',
                    $name === 'ORDERNO' => 'order_no',
                    $name === 'CASENO' => 'case_no',
                    $name === 'PACKAGENO' => 'package_no',
                    $name === 'REMARK' => 'remark',
                    (bool) preg_match('/UNITPRICE\(([A-Z]{3})\)$/', $name, $m) => 'unit_price',
                    (bool) preg_match('/AMOUNT\(([A-Z]{3})\)$/', $name, $m) => 'amount',
                    default => null,
                };
                if ($field !== null && ! isset($columns[$field])) {
                    $columns[$field] = $c;
                    if (isset($m[1]) && array_key_exists($field, $currency)) {
                        $currency[$field] = $m[1];
                    }
                }
                unset($m);
            }
            $score = count(array_intersect_key($columns, array_flip(self::REQUIRED)));
            if ($score > 0 && ($best === null || $score > $best['score'])) {
                $best = ['row' => $r, 'columns' => $columns, 'currency' => $currency, 'score' => $score];
            }
        }
        unset($best['score']);

        return $best;
    }

    /**
     * @param  array<string, int>  $columns
     * @return list<InvoiceRow>
     */
    private function rows(Worksheet $sheet, int $header, array $columns, string $currency): array
    {
        $digits = self::minorDigits($currency);
        $last = $sheet->getHighestDataRow();
        if ($last - $header > self::MAX_ROWS) {
            throw Refusal::on('file', 'file_too_long', ['max' => self::MAX_ROWS]);
        }
        $rows = [];
        for ($r = $header + 1; $r <= $last; $r++) {
            $cell = fn (string $field) => isset($columns[$field]) ? self::value($sheet, $columns[$field], $r) : null;
            $code = self::text($cell('code'));
            $orderNo = self::text($cell('order_no'));
            if ($code === null && $orderNo === null) {
                continue; // an empty row, or the totals under the list
            }
            if ($code === null || $orderNo === null) {
                throw Refusal::on('file', $code === null ? 'file_row_code' : 'file_row_order', ['row' => $r]);
            }
            if (mb_strlen($code) > 64 || mb_strlen($orderNo) > 64) {
                throw Refusal::on('file', 'file_row_long', ['row' => $r]);
            }
            try {
                $quantity = Quantity::toMilli(self::decimal($cell('quantity')) ?? '');
            } catch (InvalidArgumentException) {
                $quantity = 0;
            }
            if ($quantity <= 0) {
                throw Refusal::on('file', 'file_row_quantity', ['row' => $r]);
            }
            $price = self::minor(self::decimal($cell('unit_price')), $digits);
            $amount = self::minor(self::decimal($cell('amount')), $digits);
            if ($price === null || $amount === null) {
                throw Refusal::on('file', 'file_row_price', ['row' => $r, 'currency' => $currency, 'digits' => $digits]);
            }
            $rows[] = new InvoiceRow(
                rowNo: $r, code: $code, description: self::cut(self::text($cell('description'))), quantityMilli: $quantity,
                unitPrice: $price, amount: $amount, orderNo: $orderNo,
                caseNo: self::cut(self::text($cell('case_no')), 64), packageNo: self::cut(self::text($cell('package_no')), 64),
                remark: self::cut(self::text($cell('remark'))),
            );
        }

        return $rows;
    }

    /** A cell's value as Excel shows it: a formula (`=E2*F2`, common in an AMOUNT column) gives its last calculated result. */
    private static function value(Worksheet $sheet, int $column, int $row): mixed
    {
        $cell = $sheet->getCell([$column, $row]);
        if ($cell->getDataType() !== DataType::TYPE_FORMULA) {
            return $cell->getValue();
        }
        try {
            return $cell->getOldCalculatedValue() ?? $cell->getCalculatedValue();
        } catch (Throwable) {
            return null;
        }
    }

    private static function text(mixed $value): ?string
    {
        if ($value === null || is_bool($value)) {
            return null;
        }
        $text = Text::clean(is_float($value) ? (string) self::decimal($value) : (string) $value);

        return $text === '' ? null : $text;
    }

    private static function cut(?string $text, int $max = 255): ?string
    {
        return $text === null ? null : mb_substr($text, 0, $max);
    }

    /** A cell as a decimal string: a number as Excel holds it (no float noise), or a text «1,419.92» / «54.00». */
    private static function decimal(mixed $value): ?string
    {
        if ($value === null || is_bool($value)) {
            return null;
        }
        if (is_int($value)) {
            return (string) $value;
        }
        if (is_float($value)) {
            return rtrim(rtrim(number_format($value, 6, '.', ''), '0'), '.');
        }
        $text = (string) preg_replace('/[\s\x{00A0}]+/u', '', (string) $value);
        if (preg_match('/^\d{1,3}(,\d{3})+(\.\d+)?$/', $text)) {
            $text = str_replace(',', '', $text);
        }

        return $text === '' ? null : $text;
    }

    /** «54.00» → 5400 with two minor digits; null when it is not a number ≥ 0 or has more decimals than the currency has. */
    private static function minor(?string $decimal, int $digits): ?int
    {
        if ($decimal === null || ! preg_match('/^(\d{1,13})(?:\.(\d+))?$/', $decimal, $m)) {
            return null;
        }
        $fraction = rtrim($m[2] ?? '', '0');
        if (strlen($fraction) > $digits) {
            return null;
        }

        return (int) $m[1] * 10 ** $digits + (int) str_pad($fraction, $digits, '0');
    }
}
