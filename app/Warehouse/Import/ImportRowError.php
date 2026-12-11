<?php

namespace App\Warehouse\Import;

use RuntimeException;

/** One CSV row the import cannot take; its reason goes into the report and the other rows go on. */
final class ImportRowError extends RuntimeException {}
