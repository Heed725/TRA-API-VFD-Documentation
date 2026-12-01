<?php
declare(strict_types=1);

use App\Services\TraVfd;

require __DIR__ . '/TraVfd.php';

if ($argc !== 4 || !in_array($argv[1], ['register', 'receipt', 'z-report'], true)) {
    fwrite(STDERR, "Usage: php submit.php register|receipt|z-report payload.xml new-ack.xml\n");
    exit(2);
}

try {
    (new TraVfd(getenv()))->submitFile($argv[1], $argv[2], $argv[3]);
    echo "TRA returned ACKCODE 0. Acknowledgment saved.\n";
} catch (RuntimeException $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
