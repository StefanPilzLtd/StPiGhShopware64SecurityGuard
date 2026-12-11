<?php declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
$arguments = array_values(array_filter(array_slice($argv, 1), static function ($x) { return $x !== '--static-loader'; }));
$app = new Symfony\Bundle\FrameworkBundle\Console\Application($kernel);
$app->setAutoExit(false);
$input = new Symfony\Component\Console\Input\ArgvInput(array_merge([$argv[0]], $arguments));
exit($app->run($input));
