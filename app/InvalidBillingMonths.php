<?php

namespace App;

use RuntimeException;

class InvalidBillingMonths extends RuntimeException
{
    /** @param  list<string>  $invoiceNumbers */
    public function __construct(public readonly array $invoiceNumbers)
    {
        parent::__construct('Correct the billing month of these invoices to YYYY-MM before listing due tenants.');
    }
}
