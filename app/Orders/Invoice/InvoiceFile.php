<?php

namespace App\Orders\Invoice;

/** What the reader found in a file: the currency of its price columns and its rows. */
final readonly class InvoiceFile
{
    /** @param list<InvoiceRow> $rows */
    public function __construct(public string $currency, public array $rows) {}
}
