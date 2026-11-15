<?php
require __DIR__.'/../bootstrap/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();
echo json_encode(\gesecole\Services\October2026Assignments::preview(), JSON_PRETTY_PRINT).PHP_EOL;
