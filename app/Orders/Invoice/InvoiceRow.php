<?php

namespace App\Orders\Invoice;

/** One row of the invoice's file as read (D-AS-11 (6)): the money in the currency's minor units, the quantity in thousandths. */
final readonly class InvoiceRow
{
    public function __construct(
        public int $rowNo,
        public string $code,
        public ?string $description,
        public int $quantityMilli,
        public int $unitPrice,
        public int $amount,
        public string $orderNo,
        public ?string $caseNo,
        public ?string $packageNo,
        public ?string $remark,
    ) {}
}
