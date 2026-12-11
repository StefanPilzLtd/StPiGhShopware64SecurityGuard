<?php declare(strict_types=1);

ini_set('memory_limit', '512M');
$project = getenv('SW64_KERNEL_PROJECT') ?: dirname(__DIR__) . '/.kernel-runtime';
$database = getenv('SW64_KERNEL_DATABASE_URL') ?: '';
if (!preg_match('~\A/sw64_guard_(?:fixture|kernel)\z~', (string) parse_url($database, PHP_URL_PATH))) {
    throw new RuntimeException('An explicitly configured disposable sw64_guard_fixture database is required.');
}
$version = '6.4.16.0';
$loader = require $project . '/vendor/autoload.php';
foreach (['DATABASE_URL' => $database, 'APP_ENV' => 'prod', 'APP_DEBUG' => '0', 'APP_URL' => 'https://shop.example.test', 'APP_SECRET' => 'synthetic-kernel-fixture-only', 'INSTANCE_ID' => 'synthetic-guard-fixture', 'BLUE_GREEN_DEPLOYMENT' => '0', 'MAILER_URL' => 'null://null', 'COMPOSER_PLUGIN_LOADER' => '0'] as $name => $value) {
    $_SERVER[$name] = $_ENV[$name] = $value;
    putenv($name . '=' . $value);
}
$class = in_array('--static-loader', $argv, true)
    ? Shopware\Core\Framework\Plugin\KernelPluginLoader\StaticKernelPluginLoader::class
    : Shopware\Core\Framework\Plugin\KernelPluginLoader\DbalKernelPluginLoader::class;
$connection = Shopware\Core\Kernel::getConnection();
$plugins = $class === Shopware\Core\Framework\Plugin\KernelPluginLoader\StaticKernelPluginLoader::class
    ? new $class($loader) : new $class($loader, null, $connection);
$kernel = new Shopware\Core\Kernel('prod', false, $plugins, 'sw64-guard-fixture', $version, $connection, $project);
$kernel->boot();
