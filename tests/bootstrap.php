<?php declare(strict_types=1);

$autoload = getenv('SW64_TEST_VENDOR_AUTOLOAD') ?: dirname(__DIR__) . '/vendor/autoload.php';
if (!is_file($autoload)) {
    throw new RuntimeException('Run composer install or set SW64_TEST_VENDOR_AUTOLOAD.');
}
$loader = require $autoload;
$loader->addPsr4('StPiGh\\Shopware64SecurityGuard\\', dirname(__DIR__) . '/src/');
