<?php

namespace Tests\Unit\Orders;

use App\Orders\Invoice\InvoiceReader;
use Database\Seeders\OrdersDemoSeeder;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/** O7's reader (D-AS-11 (6), D-AS-15): the DPL's shape found by its headers, the currency from the brackets, the refusals on `file`. */
final class InvoiceReaderTest extends TestCase
{
    private function refusal(string $path): string
    {
        try {
            (new InvoiceReader)->read($path);
        } catch (ValidationException $e) {
            return $e->errors()['file'][0];
        }
        $this->fail('The file was not refused.');
    }

    public function test_the_owners_dpl_sample_is_read_three_rows_of_one_order(): void
    {
        $file = (new InvoiceReader)->read(base_path('program/analysis/orders/data/dpl-sample.xls'));

        $this->assertSame('USD', $file->currency);
        $this->assertCount(3, $file->rows); // the totals row under the list is skipped; the sheet PL is never read
        $this->assertSame(['261120MS09167ED'], array_values(array_unique(array_map(fn ($r) => $r->orderNo, $file->rows))));
        $first = $file->rows[0];
        $this->assertSame([2, 'C385F280703-0305', 'SMART KEY ASSY', 140000, 5400, 756000, 'P0001363954', 'C0006550162', 'Deepal'],
            [$first->rowNo, $first->code, $first->description, $first->quantityMilli, $first->unitPrice, $first->amount, $first->caseNo, $first->packageNo, $first->remark]);
        $this->assertSame(6766, $file->rows[1]->unitPrice); // 67.66 USD in cents, no float noise
        $this->assertSame(169150, $file->rows[1]->amount);
    }

    public function test_the_po_contract_is_refused_as_not_the_dpl_shape_naming_order_no(): void
    {
        $message = $this->refusal(base_path('program/analysis/orders/data/po-contract-sample.xlsx'));

        $this->assertStringContainsString('«ORDER NO»', $message);
        $this->assertStringContainsString('«SUPPLIED PARTS NO»', $message);
    }

    public function test_the_headers_are_found_ignoring_case_and_spaces_and_a_renamed_column_is_named(): void
    {
        $rows = [['A-1', 'X', 2, 1.5, 3, 'ORD1']];
        $loose = OrdersDemoSeeder::dpl($rows, 'USD', ['case no', 'Package No', 'supplied  parts no', 'Description', 'qty', 'Unit Price (USD)', 'amount (usd)', 'order no', 'remark']);
        $file = (new InvoiceReader)->read($loose);
        $this->assertSame([2000, 150, 300], [$file->rows[0]->quantityMilli, $file->rows[0]->unitPrice, $file->rows[0]->amount]);

        $renamed = OrdersDemoSeeder::dpl($rows, 'USD', ['CASE NO', 'PACKAGE NO', 'PART NUMBER', 'DESCRIPTION', 'QTY', 'UNIT PRICE (USD)', 'AMOUNT (USD)', 'ORDER NO', 'REMARK']);
        $this->assertSame('Ֆայլը առաքման ցանկ չէ․ բացակայում են «SUPPLIED PARTS NO» սյունակները։', $this->refusal($renamed));
    }

    public function test_the_currency_comes_from_the_brackets_and_must_be_one(): void
    {
        $this->assertSame('CNY', (new InvoiceReader)->read(OrdersDemoSeeder::dpl([['A-1', 'X', 1, 10, 10, 'O']], 'CNY'))->currency);

        $mixed = OrdersDemoSeeder::dpl([['A-1', 'X', 1, 10, 10, 'O']], 'USD', ['CASE NO', 'PACKAGE NO', 'SUPPLIED PARTS NO', 'DESCRIPTION', 'QTY', 'UNIT PRICE (USD)', 'AMOUNT (EUR)', 'ORDER NO', 'REMARK']);
        $this->assertStringContainsString('USD', $this->refusal($mixed));
    }

    public function test_an_empty_file_a_non_excel_file_and_bad_rows_are_refused(): void
    {
        $this->assertSame('Ֆայլում վերնագրից ներքև տողեր չկան։', $this->refusal(OrdersDemoSeeder::dpl([])));

        $text = tempnam(sys_get_temp_dir(), 'txt');
        file_put_contents($text, "SUPPLIED PARTS NO,QTY\nA,1\n");
        $this->assertSame('Սա Excel ֆայլ չէ (.xls կամ .xlsx)։ Ընտրեք առաքման ցանկը։', $this->refusal($text));
        unlink($text);

        $this->assertStringContainsString('2 տող', $this->refusal(OrdersDemoSeeder::dpl([['A-1', 'X', 0, 1, 1, 'O']])));
        $this->assertStringContainsString('2 տող', $this->refusal(OrdersDemoSeeder::dpl([['A-1', 'X', 1, 0.125, 1, 'O']]))); // a third of a cent
        $this->assertStringContainsString('3 տողում ORDER NO չկա', $this->refusal(OrdersDemoSeeder::dpl([['A-1', 'X', 1, 1, 1, 'O'], ['A-2', 'X', 1, 1, 1, '']])));
    }

    public function test_a_text_cell_with_thousands_is_a_number(): void
    {
        $file = (new InvoiceReader)->read(OrdersDemoSeeder::dpl([['A-1', 'X', '1.5', '1,419.92', '2,129.88', 'O']]));

        $this->assertSame([1500, 141992, 212988], [$file->rows[0]->quantityMilli, $file->rows[0]->unitPrice, $file->rows[0]->amount]);
    }

    public function test_a_formula_cell_is_read_as_its_value(): void
    {
        $book = new \PhpOffice\PhpSpreadsheet\Spreadsheet;
        $book->getActiveSheet()->fromArray([
            ['SUPPLIED PARTS NO', 'DESCRIPTION', 'QTY', 'UNIT PRICE (USD)', 'AMOUNT (USD)', 'ORDER NO'],
            ['A-1', 'X', 3, 54.5, '=C2*D2', 'O'],
        ]);
        $path = sys_get_temp_dir().'/formula-'.uniqid().'.xlsx';
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($book))->save($path); // Excel's way: the result cached beside the formula

        $file = (new InvoiceReader)->read($path);
        unlink($path);

        $this->assertSame(16350, $file->rows[0]->amount);
    }

    public function test_the_number_is_prefilled_from_the_file_name(): void
    {
        $this->assertSame('261119MS09131ED', InvoiceReader::numberFromName('DPL 261119MS09131ED-AIR.xls'));
        $this->assertSame('261206CQ00450', InvoiceReader::numberFromName('CI_261206CQ00450-SEA.xlsx'));
        $this->assertSame('shipment', InvoiceReader::numberFromName('shipment.xlsx'));
    }
}
