<?php

// The warehouse (AS-002).
return [
    // The folder of TR-693's parts.csv, materials.csv, accessories.csv — read by `php artisan as:import-parts` and by the
    // import button of the warehouse page (scenario C7).
    'import_dir' => env('WAREHOUSE_IMPORT_DIR', '/home/mush/projects/zipup-board/trennity/analysis/autoservice-parts'),
];
