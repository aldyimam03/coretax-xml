<?php

declare(strict_types=1);

// Membuat ulang contoh XML di folder ini:  php examples/generate.php

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/examples.php';

foreach (\CoretaxXml\Examples\build() as $file => $xml) {
    file_put_contents(__DIR__ . '/' . $file, $xml);
    echo "tulis examples/{$file}\n";
}
